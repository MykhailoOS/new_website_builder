<?php

namespace JustSite\Services;

use DateTimeImmutable;
use JustSite\DB\DB;
use JustSite\Exceptions\HttpException;
use PDO;
use ZipArchive;

class ProjectService
{
    private PDO $pdo;
    private ComponentService $components;
    private CompileService $compiler;

    public function __construct(ComponentService $components, CompileService $compiler)
    {
        $this->pdo = DB::conn();
        $this->components = $components;
        $this->compiler = $compiler;
    }

    public function list(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, updated_at FROM projects ORDER BY updated_at DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function save(array $payload): array
    {
        $name = trim((string)($payload['name'] ?? 'Untitled project'));
        if ($name === '') {
            throw HttpException::badRequest('Project name is required');
        }
        $pages = $payload['pages'] ?? [];
        if (!is_array($pages)) {
            throw HttpException::badRequest('Pages payload must be an array');
        }
        $assets = $payload['assets'] ?? [];
        if (!is_array($assets)) {
            throw HttpException::badRequest('Assets payload must be an array');
        }
        $projectId = $payload['projectId'] ?? bin2hex(random_bytes(6));
        $projectId = strtolower(preg_replace('/[^a-z0-9\-]+/i', '-', $projectId));
        if ($projectId === '' || $projectId === '-') {
            throw HttpException::badRequest('Invalid projectId');
        }

        $now = (new DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(DateTimeImmutable::ATOM);
        $data = [
            'projectId' => $projectId,
            'name' => $name,
            'updatedAt' => $now,
            'pages' => $pages,
            'assets' => $assets,
        ];
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->pdo->prepare('INSERT INTO projects (id, name, created_at, updated_at, data) VALUES (:id, :name, :created, :updated, :data)
            ON CONFLICT(id) DO UPDATE SET name = excluded.name, updated_at = excluded.updated_at, data = excluded.data')
            ->execute([
                ':id' => $projectId,
                ':name' => $name,
                ':created' => $now,
                ':updated' => $now,
                ':data' => $json,
            ]);

        $this->syncPages($projectId, $pages, $now);

        return ['projectId' => $projectId];
    }

    public function load(string $projectId): array
    {
        $projectId = strtolower(preg_replace('/[^a-z0-9\-]+/i', '-', $projectId));
        $stmt = $this->pdo->prepare('SELECT data FROM projects WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $projectId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw HttpException::notFound('Project not found');
        }
        $data = json_decode($row['data'], true);
        if (!is_array($data)) {
            throw HttpException::badRequest('Project corrupted');
        }
        return $data;
    }

    public function export(string $projectId): array
    {
        $project = $this->load($projectId);
        $pages = $project['pages'] ?? [];
        if (!$pages) {
            throw HttpException::badRequest('Project has no pages to export');
        }
        $page = $pages[0];
        $components = $page['components'] ?? [];
        if (!$components) {
            throw HttpException::badRequest('Page has no components');
        }

        $sectionsHtml = [];
        foreach ($components as $component) {
            $componentId = $component['component'] ?? null;
            if (!$componentId) {
                continue;
            }
            $definition = $this->components->get($componentId);
            $data = $component['data'] ?? $definition['json'] ?? [];
            if (!is_array($data)) {
                $data = $definition['json'] ?? [];
                if (!is_array($data)) {
                    $data = [];
                }
            }
            $hbs = $component['hbs'] ?? null;
            if (!is_string($hbs) || trim($hbs) === '') {
                $hbs = $definition['hbs'];
            }
            $result = $this->compiler->compile($componentId, $data, $hbs, ['sanitize' => true]);
            $wrapperClass = $component['wrapperClass'] ?? ('component-' . $componentId);
            $sectionsHtml[] = '<section class="js-section ' . htmlspecialchars($wrapperClass, ENT_QUOTES) . '">' . $result['html'] . '</section>';
        }

        $doc = $this->buildExportHtml($project, $sectionsHtml);

        $assetsMap = [
            'fonts' => [
                ['name' => 'Bitcount Single', 'source' => 'fallback'],
            ],
            'scripts' => [],
            'images' => array_values(array_unique(array_filter(array_map(function ($component) {
                $image = $component['data']['image']['src'] ?? null;
                return is_string($image) && $image !== '' ? $image : null;
            }, $components)))),
        ];

        $zipPath = tempnam(sys_get_temp_dir(), 'justsite_export');
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            throw HttpException::badRequest('Unable to create export archive');
        }
        $zip->addFromString('index.html', $doc);
        $zip->addFromString('assets-map.json', json_encode($assetsMap, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->close();

        $contents = file_get_contents($zipPath);
        @unlink($zipPath);
        $filename = $project['name'] ? preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($project['name'])) . '.zip' : 'project.zip';

        return [
            'filename' => $filename,
            'base64' => base64_encode($contents),
        ];
    }

    private function syncPages(string $projectId, array $pages, string $timestamp): void
    {
        $this->pdo->prepare('DELETE FROM pages WHERE project_id = :project')->execute([':project' => $projectId]);
        $insert = $this->pdo->prepare('INSERT INTO pages (id, project_id, name, data, created_at, updated_at) VALUES (:id, :project, :name, :data, :created, :updated)');
        foreach ($pages as $page) {
            $pageId = $page['id'] ?? bin2hex(random_bytes(6));
            $name = $page['name'] ?? 'Page';
            $data = json_encode($page, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $insert->execute([
                ':id' => strtolower(preg_replace('/[^a-z0-9\-]+/i', '-', $pageId)),
                ':project' => $projectId,
                ':name' => $name,
                ':data' => $data,
                ':created' => $timestamp,
                ':updated' => $timestamp,
            ]);
        }
    }

    private function buildExportHtml(array $project, array $sections): string
    {
        $title = htmlspecialchars($project['name'] ?? 'JustSite export', ENT_QUOTES);
        $accent = '#35ffd8';
        return '<!doctype html>' . "\n" .
            '<html lang="ru">' . "\n" .
            '<head>' . "\n" .
            '  <meta charset="utf-8" />' . "\n" .
            '  <meta name="viewport" content="width=device-width, initial-scale=1" />' . "\n" .
            '  <title>' . $title . '</title>' . "\n" .
            '  <meta name="description" content="Собрано в JustSite." />' . "\n" .
            '  <style>' . $this->exportCss($accent) . '</style>' . "\n" .
            '</head>' . "\n" .
            '<body>' . "\n" .
            '  <main class="page">' . implode("\n", $sections) . '</main>' . "\n" .
            '</body>' . "\n" .
            '</html>';
    }

    private function exportCss(string $accent): string
    {
        return <<<CSS
:root { --accent: {$accent}; font-family: "Inter", "Segoe UI", "Roboto", "Helvetica Neue", Arial, sans-serif; background: #060b14; color: #e7f2ff; }
body { margin: 0; min-height: 100vh; background: radial-gradient(circle at 20% 20%, rgba(53,255,216,0.12), transparent 55%), radial-gradient(circle at 80% 0%, rgba(112,152,255,0.16), transparent 60%), #060b14; }
.page { width: min(1100px, 92vw); margin: 0 auto; padding: 80px 0 120px; display: grid; gap: 64px; }
.js-section { background: rgba(255,255,255,0.05); border-radius: 24px; padding: 48px; box-shadow: 0 40px 120px rgba(0,0,0,0.35); backdrop-filter: blur(18px); border: 1px solid rgba(255,255,255,0.14); }
.js-section h1, .js-section h2, .js-section h3 { font-family: "Bitcount Single", "Inter", "Segoe UI", sans-serif; letter-spacing: 0.04em; }
.js-section a { color: var(--accent); text-decoration: none; font-weight: 600; }
@media (max-width: 768px) { .js-section { padding: 32px 24px; } }
CSS;
    }
}

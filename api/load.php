<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');

$base = __DIR__ . '/../data/projects';
if (!is_dir($base)) mkdir($base, 0777, true);

$id = isset($_GET['id']) ? strtolower(preg_replace('/[^a-z0-9\-]+/','-', $_GET['id'])) : null;

try {
  if ($id) {
    $path = $base . '/' . $id . '.json';
    if (!file_exists($path)) throw new Exception('Not found');
    $data = json_decode(file_get_contents($path), true);
    echo json_encode($data);
    exit;
  }

  $files = array_values(array_filter(scandir($base), function($f) { return substr($f, -5) === '.json'; }));
  $ids = array_map(function($f) { return basename($f, '.json'); }, $files);
  echo json_encode($ids);
} catch (Throwable $e) {
  http_response_code(404);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

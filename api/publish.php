<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
  $raw = file_get_contents('php://input');
  $payload = json_decode($raw, true);
  if (!$payload || !isset($payload['id']) || !isset($payload['data'])) throw new Exception('Invalid payload');

  $id = strtolower(preg_replace('/[^a-z0-9\-]+/','-', $payload['id']));
  if ($id === '' || $id === '-') throw new Exception('Invalid id');

  $outDir = __DIR__ . '/../public/sites/' . $id;
  if (!is_dir($outDir)) mkdir($outDir, 0777, true);

  // Build HTML from sections
  $sections = $payload['data']['sections'] ?? [];
  $htmlSections = '';
  foreach ($sections as $s) {
    $h = isset($s['html']) ? $s['html'] : '';
    // Strip draggable attributes for published output
    $h = preg_replace('/\sdraggable=\"true\"/i', '', $h);
    $htmlSections .= $h . "\n";
  }

  $doc = '<!doctype html>\n'
       . '<html lang="en">\n<head>\n'
       . '  <meta charset="utf-8" />\n'
       . '  <meta name="viewport" content="width=device-width, initial-scale=1" />\n'
       . '  <title>' . htmlspecialchars($id) . ' — JustSite</title>\n'
       . '  <meta name="description" content="Published with JustSite — Make it simple." />\n'
       . '  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>\n'
       . '  <link rel="preconnect" href="https://fonts.googleapis.com">\n'
       . '  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">\n'
       . '  <link rel="stylesheet" href="/assets/css/style.css" />\n'
       . '</head>\n<body>\n'
       . '  <main class="canvas" data-theme="' . htmlspecialchars($payload['data']['theme'] ?? 'dark') . '">\n'
       . $htmlSections
       . '  </main>\n'
       . '  <script>document.documentElement.style.setProperty("--accent", ' . json_encode($payload['data']['accent'] ?? '#33ffd2') . ');</script>\n'
       . '</body>\n</html>';

  file_put_contents($outDir . '/index.html', $doc);

  echo json_encode(['ok' => true, 'url' => '/public/sites/' . $id . '/']);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

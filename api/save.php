<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
  $raw = file_get_contents('php://input');
  $payload = json_decode($raw, true);
  if (!$payload || !isset($payload['id']) || !isset($payload['data'])) throw new Exception('Invalid payload');

  $id = strtolower(preg_replace('/[^a-z0-9\-]+/','-', $payload['id']));
  if ($id === '' || $id === '-') throw new Exception('Invalid id');

  $base = __DIR__ . '/../data/projects';
  if (!is_dir($base)) mkdir($base, 0777, true);
  $path = $base . '/' . $id . '.json';

  $data = [
    'savedAt' => date('c'),
    'data' => $payload['data']
  ];
  file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

  echo json_encode(['ok' => true, 'id' => $id]);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

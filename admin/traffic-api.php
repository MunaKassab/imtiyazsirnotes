<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    $ch = curl_init('http://127.0.0.1:3000/api/mongodb/analytics');

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        throw new Exception('MongoDB API unavailable');
    }

    $data = json_decode($response, true);

    if (!is_array($data) || empty($data['success'])) {
        throw new Exception('Invalid MongoDB analytics response');
    }

    $recent = [];

    foreach (($data['recent'] ?? []) as $item) {
        $recent[] = [
            'page_path' => $item['page'] ?? '/',
            'visited_at' => $item['visitedAt'] ?? ''
        ];
    }

    echo json_encode([
        'success' => true,
        'source' => 'MongoDB Atlas',
        'today' => $data['today'] ?? ['views' => 0, 'visitors' => 0],
        'total' => $data['total'] ?? ['views' => 0, 'visitors' => 0],
        'days' => $data['days'] ?? [],
        'recent' => $recent
    ]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'message' => 'Could not load MongoDB analytics'
    ]);
}

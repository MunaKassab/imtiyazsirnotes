<?php

if (PHP_SAPI === 'cli') {
    return;
}

require_once __DIR__ . '/database.php';

$secretFile = dirname(__DIR__) . '/../imtiyazsirnotes_private/visitor_secret';

if (!is_file($secretFile)) {
    return;
}

$secret = trim(file_get_contents($secretFile));

if ($secret === '') {
    return;
}

$isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

if (
    empty($_COOKIE['site_visitor']) ||
    !preg_match('/^[a-f0-9]{64}$/', $_COOKIE['site_visitor'])
) {
    $visitorId = bin2hex(random_bytes(32));

    setcookie('site_visitor', $visitorId, [
        'expires' => time() + 31536000,
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
} else {
    $visitorId = $_COOKIE['site_visitor'];
}

$visitorHash = hash_hmac('sha256', $visitorId, $secret);

$page = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$page = substr($page, 0, 255);

// Save visitor in MySQL
try {
    $stmt = $pdo->prepare(
        "INSERT INTO site_visits (visit_date, visitor_hash, page_path)
         VALUES (CURDATE(), ?, ?)"
    );
    $stmt->execute([$visitorHash, $page]);
} catch (Throwable $e) {
    error_log('MySQL visitor tracking failed: ' . $e->getMessage());
}

// Also save visitor in MongoDB
try {
    if (function_exists('curl_init')) {
        $ch = curl_init('http://127.0.0.1:3000/api/mongodb/visitor');

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'visitorHash' => $visitorHash,
                'page' => $page
            ]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5
        ]);

        $response = curl_exec($ch);

        if ($response === false) {
            error_log('MongoDB visitor API failed: ' . curl_error($ch));
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($httpCode !== 200) {
                error_log('MongoDB visitor API HTTP error: ' . $httpCode . ' Response: ' . $response);
            }
        }

        // curl_close omitted for PHP 8.5 compatibility
    }
} catch (Throwable $e) {
    error_log('MongoDB visitor tracking failed: ' . $e->getMessage());
}

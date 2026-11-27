<?php
require_once __DIR__ . '/backend/database.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($host === '') {
    http_response_code(400);
    exit;
}
$base = ($https ? 'https://' : 'http://') . $host;
$base .= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$base = rtrim($base, '/');

header('Content-Type: application/xml; charset=utf-8');

function xmlUrl($url) {
    return htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

$urls = [
    $base . '/',
    $base . '/about.php',
    $base . '/contact.php',
    $base . '/notes.php'
];

try {
    $rows = $pdo->query("SELECT id FROM categories")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($rows as $id) $urls[] = $base . '/notes.php?category_id=' . (int)$id;

    $rows = $pdo->query("SELECT id FROM subjects")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($rows as $id) $urls[] = $base . '/subject.php?id=' . (int)$id;

    $rows = $pdo->query("SELECT id FROM chapters")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($rows as $id) $urls[] = $base . '/chapter.php?id=' . (int)$id;
} catch (Throwable $e) {
    error_log('Sitemap generation failed: ' . $e->getMessage());
}

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach (array_unique($urls) as $url) {
    echo '<url><loc>' . xmlUrl($url) . '</loc></url>';
}
echo '</urlset>';

<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/database.php';

header('Content-Type: application/json; charset=utf-8');

function countRows($pdo, $table) {
    $allowed = ['categories','subjects','chapters','posts','admins','messages'];
    if (!in_array($table, $allowed, true)) return 0;
    return (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
}

$stats = [];
foreach (['categories','subjects','chapters','posts','admins','messages'] as $table) {
    $stats[$table] = countRows($pdo, $table);
}

$stats['published_notes'] = (int)$pdo->query(
    "SELECT COUNT(*) FROM posts WHERE status='published'"
)->fetchColumn();

$stats['draft_notes'] = (int)$pdo->query(
    "SELECT COUNT(*) FROM posts WHERE status='draft'"
)->fetchColumn();

$stats['pdf_files'] = 0;
$stats['pdf_size'] = 0;

$base = realpath(__DIR__ . '/../uploads/pdf');
if ($base && is_dir($base)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $item) {
        if ($item->isFile() && strtolower($item->getExtension()) === 'pdf') {
            $stats['pdf_files']++;
            $stats['pdf_size'] += $item->getSize();
        }
    }
}

$stats['pdf_size_mb'] = round($stats['pdf_size'] / 1048576, 2);

echo json_encode($stats, JSON_PRETTY_PRINT);

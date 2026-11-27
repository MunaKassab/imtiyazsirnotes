<?php
require_once __DIR__ . '/../backend/database.php';

$dashboardStats = [];
$tables = ['categories', 'subjects', 'chapters', 'posts', 'admins', 'messages'];

foreach ($tables as $table) {
    $dashboardStats[$table] = (int)$pdo->query(
        "SELECT COUNT(*) FROM `$table`"
    )->fetchColumn();
}

$dashboardStats['published'] = (int)$pdo->query(
    "SELECT COUNT(*) FROM posts WHERE status='published'"
)->fetchColumn();

$dashboardStats['drafts'] = (int)$pdo->query(
    "SELECT COUNT(*) FROM posts WHERE status='draft'"
)->fetchColumn();

$pdfCount = 0;
$pdfBytes = 0;
$pdfDir = realpath(__DIR__ . '/../uploads/pdf');

if ($pdfDir && is_dir($pdfDir)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($pdfDir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $item) {
        if ($item->isFile() && strtolower($item->getExtension()) === 'pdf') {
            $pdfCount++;
            $pdfBytes += $item->getSize();
        }
    }
}
?>
<section style="margin:25px 0;padding:20px;background:#f3f6fb;border-radius:15px">
<h2 style="color:#0756c9">Website Overview</h2>
<p style="color:#64748b">Live database statistics</p>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:13px">
<?php
$items = [
    ['Categories', $dashboardStats['categories']],
    ['Subjects', $dashboardStats['subjects']],
    ['Chapters', $dashboardStats['chapters']],
    ['Total Notes', $dashboardStats['posts']],
    ['Published Notes', $dashboardStats['published']],
    ['Draft Notes', $dashboardStats['drafts']],
    ['PDF Files', $pdfCount],
    ['Admins', $dashboardStats['admins']],
    ['Messages', $dashboardStats['messages']]
];
foreach ($items as $item):
?>
<div style="background:white;padding:17px;border-radius:12px;box-shadow:0 2px 9px #0000000b">
<div style="font-size:13px;color:#64748b"><?= htmlspecialchars($item[0]) ?></div>
<strong style="font-size:26px;color:#0756c9"><?= number_format($item[1]) ?></strong>
</div>
<?php endforeach; ?>
</div>

<div style="background:white;padding:16px;border-radius:12px;margin-top:14px">
<strong>PDF Storage Used:</strong>
<?= round($pdfBytes / 1048576, 2) ?> MB
</div>
</section>

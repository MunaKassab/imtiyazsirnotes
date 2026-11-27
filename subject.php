<?php
require_once __DIR__ . "/backend/visitor-tracker.php";
require_once __DIR__ . '/backend/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT subjects.*, categories.name AS category_name FROM subjects LEFT JOIN categories ON categories.id=subjects.category_id WHERE subjects.id=?");
$stmt->execute([$id]);
$subject = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$subject) { http_response_code(404); exit('Subject not found.'); }

$stmt = $pdo->prepare("SELECT * FROM chapters WHERE subject_id=? ORDER BY id ASC");
$stmt->execute([$id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM posts WHERE subject_id=? AND status='published' AND (chapter_id IS NULL OR chapter_id=0) ORDER BY id DESC");
$stmt->execute([$id]);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
$siteName = get_setting('site_name', 'Imtiyaz Sir Notes');
?>
<!DOCTYPE html>
<html lang="en"><head>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($subject['name']) ?> - <?= e($siteName) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f7fc;font-family:Arial;color:#20304a}
header{background:#0756c9;color:white;padding:18px 5%}header a{color:white}
main{max-width:950px;margin:30px auto;padding:0 16px}.item{background:white;padding:20px;margin:14px 0;border-radius:12px;box-shadow:0 3px 12px #0001}
.btn{display:inline-block;background:#0756c9;color:white;padding:10px 14px;border-radius:7px;text-decoration:none;margin:5px 5px 0 0}
<link rel="stylesheet" href="includes/theme.css">
<style>
:root {
--site-primary: <?= htmlspecialchars(get_setting("primary_color", "#0756c9"), ENT_QUOTES, "UTF-8") ?>;
--site-secondary: <?= htmlspecialchars(get_setting("secondary_color", "#1689ed"), ENT_QUOTES, "UTF-8") ?>;
}
header { background: var(--primary) !important; }
h1,h2,h3 { color: var(--primary); }
.btn,button { background: var(--primary); }
</style>
</style></head><body>
<header><strong>📚 <?= e($siteName) ?></strong> &nbsp; <a href="notes.php">All Subjects</a></header>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<main>
<h1><?= e($subject['name']) ?></h1>
<p><?= e($subject['description'] ?? '') ?></p>
<h2>Chapters</h2>
<?php foreach ($chapters as $chapter): ?>
<div class="item">
<h3><?= e($chapter['name']) ?></h3>
<p><?= e($chapter['description'] ?? '') ?></p>
<a class="btn" href="chapter.php?id=<?= (int)$chapter['id'] ?>">Open Chapter</a>
</div>
<?php endforeach; ?>
<?php if (!$chapters): ?><p>No chapters added yet.</p><?php endif; ?>

<?php if ($posts): ?>
<h2>Other Notes</h2>
<?php foreach ($posts as $post): ?>
<div class="item">
<h3><?= e($post['title']) ?></h3>
<?php if (!empty($post['content'])): ?><p><?= nl2br(e($post['content'])) ?></p><?php endif; ?>
<?php if (!empty($post['pdf_file'])): ?>
<a class="btn" href="uploads/pdf/<?= rawurlencode(basename($post['pdf_file'])) ?>" target="_blank">View / Download PDF</a>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
</main></body></html>

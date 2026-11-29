<?php
require_once __DIR__ . "/backend/visitor-tracker.php";
require_once __DIR__ . '/backend/functions.php';
$page = get_page('about');
$siteName = get_setting('site_name', 'Imtiyaz Sir Notes');
$title = $page['page_title'] ?? 'About Us';
$content = $page['page_content'] ?? 'Welcome to our learning platform.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - <?= e($siteName) ?></title>
<style>
body{margin:0;font-family:Arial;background:#f4f7fc;color:#20304a}
header,footer{background:#0756c9;color:white;padding:20px}
header a{color:white}main{max-width:850px;margin:30px auto;padding:20px}
article{background:white;padding:25px;border-radius:12px;line-height:1.8}
</style>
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
</head>
<body>
<header><strong><?= e($siteName) ?></strong> | <a href="index.php">Home</a></header>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<main><article>
<h1><?= e($title) ?></h1>
<?= nl2br(e($content)) ?>
</article></main>
<footer><?= e(get_setting('footer_text','All Rights Reserved.')) ?></footer>
<script src="/button-sound.js" defer></script>
</body>
</html>

<?php
require_once __DIR__ . "/backend/visitor-tracker.php";
require_once __DIR__ . '/backend/functions.php';

$siteName = get_setting('site_name', 'Imtiyaz Sir Notes');
$tagline = get_setting('tagline', 'Your Learning Partner');
$heroTitle = get_setting('hero_title', 'Welcome to Imtiyaz Sir Notes');
$heroDescription = get_setting('hero_description', 'Notes, Study Materials & PDFs');
$footerText = get_setting('footer_text', 'All Rights Reserved.');
$primary = get_setting('primary_color', '#0756c9');
$secondary = get_setting('secondary_color', '#1689ed');
$logo = get_setting('site_logo', '');
$favicon = get_setting('site_favicon', '');

$cards = $pdo->query("SELECT * FROM homepage_cards WHERE status='published' ORDER BY sort_order ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($siteName) ?></title>
<?php if ($favicon): ?><link rel="icon" href="<?= e($favicon) ?>"><?php endif; ?>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial;background:#f4f7fc;color:#1d2b44}
header{background:<?= e($primary) ?>;color:white;padding:18px 5%;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap}
header a{color:white;text-decoration:none;margin:8px}
.brand{display:flex;align-items:center;gap:10px}.brand img{max-width:55px;max-height:45px;object-fit:contain}
.hero{background:linear-gradient(130deg,<?= e($primary) ?>,<?= e($secondary) ?>);color:white;text-align:center;padding:65px 18px}
.hero h1{font-size:clamp(28px,5vw,44px);margin:0 0 12px}.hero p{font-size:17px}
main{max-width:1100px;margin:30px auto;padding:0 16px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:17px}
.card{background:white;padding:22px;border-radius:13px;box-shadow:0 3px 14px #0001}
.card h3{color:<?= e($primary) ?>;margin-top:0}.card a{display:inline-block;background:<?= e($primary) ?>;color:white;text-decoration:none;padding:10px 15px;border-radius:7px}
section{margin:35px 0}footer{text-align:center;background:#102b50;color:white;padding:22px;margin-top:40px}
</style>
</head>
<body>
<header>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<div class="brand">
<?php if ($logo): ?><img src="<?= e($logo) ?>" alt="Logo"><?php endif; ?>
<div><strong><?= e($siteName) ?></strong><br><small><?= e($tagline) ?></small></div>
</div>
<nav><a href="index.php">Home</a><a href="notes.php">Notes</a><a href="about.php">About</a><a href="contact.php">Contact</a></nav>
</header>
<div class="hero">
<h1><?= e($heroTitle) ?></h1>
<p><?= e($heroDescription) ?></p>
<a href="notes.php" style="background:white;color:<?= e($primary) ?>;padding:12px 22px;border-radius:8px;text-decoration:none">Explore Notes</a>
</div>
<main>
<?php if ($cards): ?>
<section><h2>Explore Our Website</h2><div class="grid">
<?php foreach ($cards as $card): ?>
<div class="card">
<h3><?= e(($card['icon'] ?? '📘').' '.$card['title']) ?></h3>
<p><?= e($card['description'] ?? '') ?></p>
<a href="<?= e($card['link'] ?: 'notes.php') ?>">Explore</a>
</div>
<?php endforeach; ?>
</div></section>
<?php endif; ?>

<section><h2>Study Categories</h2><div class="grid">
<?php foreach ($categories as $category): ?>
<div class="card">
<h3><?= e($category['name']) ?></h3>
<a href="notes.php?category_id=<?= (int)$category['id'] ?>">View Subjects</a>
</div>
<?php endforeach; ?>
<?php if (!$categories): ?><div class="card"><p>Study materials will be available here soon.</p></div><?php endif; ?>
</div></section>
</main>
<footer><?= e($footerText) ?> | <?= e($siteName) ?></footer>
</body>
</html>

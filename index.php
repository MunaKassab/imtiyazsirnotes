<?php
require_once __DIR__ . "/backend/visitor-tracker.php";
require_once __DIR__ . "/backend/functions.php";

$siteName = get_setting('site_name', 'Imtiyaz Sir Notes');
$tagline = get_setting('tagline', 'Your Learning Partner');
$heroTitle = get_setting('hero_title', 'Welcome to Imtiyaz Sir Notes');
$heroDescription = get_setting('hero_description', 'Notes, Study Materials & PDFs');
$footerText = get_setting('footer_text', '💥 CREDIT BY :- 👨‍💻 Developer Mujeeb Soudagar. ✨');
$primary = get_setting('primary_color', '#0756c9');
$secondary = get_setting('secondary_color', '#1689ed');
$logo = get_setting('site_logo', '');
$favicon = get_setting('site_favicon', '');

$effectsEnabled = get_setting('effects_enabled', '0') === '1';
$themeEffect = get_setting('theme_effect', 'none');
$customCss = get_setting('custom_css', '');
$customJs = get_setting('custom_js', '');

$cards = $pdo->query("SELECT * FROM homepage_cards WHERE status='published' ORDER BY sort_order ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title><?= e($siteName) ?></title>
<?php if ($favicon): ?>
<link rel="icon" href="<?= e($favicon) ?>">
<?php endif; ?>

<style>
:root {
 --site-primary: <?= e($primary) ?>;
 --site-secondary: <?= e($secondary) ?>;
}
<?php if ($effectsEnabled && $themeEffect === 'custom'): ?>
<?= $customCss ?>
<?php endif; ?>
</style>
<link rel="stylesheet" href="includes/theme.css">
</head>

<body>

<header class="site-header">
 <a class="brand" href="index.php">
  <?php if ($logo): ?>
   <img src="<?= e($logo) ?>" alt="Website Logo">
  <?php else: ?>
   <span class="brand-icon">📘</span>
  <?php endif; ?>
  <span class="brand-copy">
   <strong><?= e($siteName) ?></strong>
   <small><?= e($tagline) ?></small>
  </span>
 </a>

 <button class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false">☰</button>

 <nav class="main-nav" id="mainNav">
  <a class="active" href="index.php"><span class="nav-icon">⌂</span><span>Home</span></a>
  <a href="notes.php"><span class="nav-icon">▤</span><span>All Subjects</span></a>
  <a href="about.php"><span class="nav-icon">ⓘ</span><span>About</span></a>
  <a href="contact.php"><span class="nav-icon">✉</span><span>Contact</span></a>
 </nav>

 <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">☾</button>
</header>

<section class="hero">
 <div class="hero-inner">
  <div class="hero-content">
   <span class="hero-kicker">WELCOME TO YOUR LEARNING SPACE</span>
   <h1><?= e($heroTitle) ?></h1>
   <p><?= e($heroDescription) ?></p>
   <a class="hero-button" href="notes.php">▤ &nbsp; Explore Notes <span>→</span></a>
   
  </div>

  <div class="hero-art canvas-slot" aria-label="Canva design area"></div>
 </div>
</section>

<main class="home-main">

<?php if ($cards): ?>
<section class="featured-section">
 <div class="section-heading">
  <span class="heading-line"></span>
  <div><h2>Explore Our Website</h2><p>Discover more learning resources</p></div>
  <span class="heading-line"></span>
 </div>
 <div class="featured-grid">
  <?php foreach ($cards as $card): ?>
  <a class="featured-card" href="<?= e($card['link'] ?: 'notes.php') ?>">
   <span class="featured-icon"><?= e($card['icon'] ?? '📘') ?></span>
   <span class="featured-copy">
    <strong><?= e($card['title']) ?></strong>
    <small><?= e($card['description'] ?? '') ?></small>
   </span>
   <span class="card-arrow">›</span>
  </a>
  <?php endforeach; ?>
 </div>
</section>
<?php endif; ?>

<section class="categories-section">
 <div class="section-heading">
  <span class="heading-line"></span>
  <div>
   <h2><span class="heading-icon">▤</span> Study Categories</h2>
   <p>Find your subject and start learning</p>
  </div>
  <span class="heading-line"></span>
 </div>

 <div class="category-grid">
  <?php
  $categoryIcons = ['💻','🧮','⚛️','📖','👥','📚'];
  $i = 0;
  foreach ($categories as $category):
   $categoryIcon = $categoryIcons[$i % count($categoryIcons)];
   $i++;
  ?>
  <a class="category-card" href="notes.php?category_id=<?= (int)$category['id'] ?>">
   <span class="category-icon icon-color-<?= ($i - 1) % 6 ?>"><?= $categoryIcon ?></span>
   <strong><?= e($category['name']) ?></strong>
   <span class="category-arrow">›</span>
  </a>
  <?php endforeach; ?>

  <?php if (!$categories): ?>
  <div class="empty-message">
   <span>📚</span>
   <strong>Study materials will be available here soon.</strong>
   <small>Stay connected for latest updates!</small>
  </div>
  <?php endif; ?>
 </div>
</section>

<section class="announcement">
 <span class="announcement-icon">📢</span>
 <div>
  <strong>Study materials will be available here soon.</strong>
  <p>Stay connected for latest updates!</p>
 </div>
 <span class="announcement-spark">✦</span>
</section>

</main>

<footer class="developer-credit">
 <span class="footer-line"></span>
 <span class="footer-text"><?= e($footerText) ?></span>
 <span class="footer-line"></span>
</footer>

<?php if ($effectsEnabled && in_array($themeEffect, ['snow','stars','bubbles'], true)): ?>
<div id="theme-effects" aria-hidden="true"></div>
<script>
(function(){
 const type=<?= json_encode($themeEffect) ?>;
 const layer=document.getElementById('theme-effects');
 const symbols={snow:'❄',stars:'✦',bubbles:'○'};
 const count=type==='snow'?45:30;
 for(let i=0;i<count;i++){
  const item=document.createElement('span');
  item.className='theme-particle';
  item.textContent=symbols[type];
  item.style.left=Math.random()*100+'%';
  item.style.animationDuration=(6+Math.random()*10)+'s';
  item.style.animationDelay=(-Math.random()*15)+'s';
  item.style.fontSize=(10+Math.random()*17)+'px';
  item.style.opacity=(0.3+Math.random()*0.7).toString();
  item.style.color=type==='stars'?'#ffd700':type==='bubbles'?'#75cfff':'#fff';
  layer.appendChild(item);
 }
})();
</script>
<?php elseif ($effectsEnabled && $themeEffect === 'custom' && trim($customJs) !== ''): ?>
<script><?= $customJs ?></script>
<?php endif; ?>

<script>
const menuToggle=document.getElementById('menuToggle');
const mainNav=document.getElementById('mainNav');

menuToggle.addEventListener('click',function(){
 const opened=mainNav.classList.toggle('nav-open');
 menuToggle.setAttribute('aria-expanded',opened?'true':'false');
 menuToggle.textContent=opened?'✕':'☰';
});

const themeToggle=document.getElementById('themeToggle');
if(localStorage.getItem('ims-theme')==='dark'){
 document.body.classList.add('dark-mode');
 themeToggle.textContent='☀';
}
themeToggle.addEventListener('click',function(){
 document.body.classList.toggle('dark-mode');
 const dark=document.body.classList.contains('dark-mode');
 localStorage.setItem('ims-theme',dark?'dark':'light');
 themeToggle.textContent=dark?'☀':'☾';
});
</script>

<script src="/button-sound.js" defer></script>
</body>
</html>

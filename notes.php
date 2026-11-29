<?php
require_once __DIR__ . "/backend/visitor-tracker.php";
require_once __DIR__ . '/backend/functions.php';

$categoryId = (int)($_GET['category_id'] ?? 0);

if ($categoryId) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id=?");
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT * FROM subjects WHERE category_id=? ORDER BY id DESC");
    $stmt->execute([$categoryId]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $category = null;
    $subjects = $pdo->query("
        SELECT subjects.*, categories.name AS category_name
        FROM subjects
        LEFT JOIN categories ON categories.id=subjects.category_id
        ORDER BY subjects.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

$siteName = get_setting('site_name', 'Imtiyaz Sir Notes');
$primary = get_setting('primary_color', '#0756c9');
$secondary = get_setting('secondary_color', '#1689ed');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0756c9">
<title><?= $category ? e($category['name']) : 'Study Notes & Subjects' ?> - <?= e($siteName) ?></title>

<style>
:root{
 --site-primary:<?= e($primary) ?>;
 --site-secondary:<?= e($secondary) ?>;
 --blue:#0756c9;
 --blue2:#1689ed;
 --ink:#14213d;
 --muted:#718096;
 --surface:#ffffff;
 --bg:#f5f8ff;
 --line:#e8edf6;
}
</style>
<link rel="stylesheet" href="includes/theme.css">

<style>
*{box-sizing:border-box}
body{background:#f5f8ff}
.site-header{
 position:sticky;top:0;z-index:50;
 background:rgba(255,255,255,.96);
 backdrop-filter:blur(14px);
 border-bottom:1px solid #e8edf6;
}
.notes-nav a{border-radius:10px}
.notes-nav a.active{background:#edf4ff;color:#0756c9}

main{
 width:min(1160px,calc(100% - 36px));
 margin:32px auto 65px;
}
.hero{
 position:relative;overflow:hidden;
 min-height:245px;
 padding:42px 42px;
 border-radius:25px;
 color:white;
 background:linear-gradient(120deg,#063c9b,#0756c9 55%,#1689ed);
 box-shadow:0 18px 45px rgba(7,86,201,.18);
 display:flex;align-items:center;justify-content:space-between;
 gap:20px;
}
.hero:before,.hero:after{
 content:"";position:absolute;border-radius:50%;
 background:rgba(255,255,255,.08);
 pointer-events:none;
}
.hero:before{width:300px;height:300px;right:100px;top:-190px}
.hero:after{width:220px;height:220px;right:-65px;bottom:-145px}
.hero-content{position:relative;z-index:1;max-width:650px}
.hero-tag{
 display:inline-flex;align-items:center;gap:7px;
 padding:7px 13px;border:1px solid #ffffff45;
 background:#ffffff18;border-radius:30px;
 font-size:12px;font-weight:700;letter-spacing:.6px;
 margin-bottom:17px;
}
.hero h1{
 color:white!important;font-size:clamp(29px,4vw,43px);
 line-height:1.15;margin:0 0 12px;font-weight:800;
}
.hero p{color:#e5efff;margin:0;line-height:1.7;font-size:15px}
.hero-art{
 position:relative;z-index:1;
 width:135px;height:135px;flex-shrink:0;
 border-radius:30px;background:#ffffff19;
 border:1px solid #ffffff45;
 display:grid;place-items:center;font-size:68px;
 transform:rotate(5deg);
 box-shadow:0 12px 30px #00377b35;
}
.section-head{
 display:flex;justify-content:space-between;
 align-items:end;gap:15px;margin:35px 0 20px;
}
.section-head h2{margin:0;color:#14213d;font-size:25px;font-weight:800}
.section-head p{margin:6px 0 0;color:#718096;font-size:14px}
.subject-count{
 background:#eaf2ff;color:#0756c9;
 padding:7px 13px;border-radius:30px;
 font-size:12px;font-weight:800;white-space:nowrap;
}
.toolbar{
 display:flex;gap:12px;margin-bottom:22px;
}
.search-box{
 position:relative;flex:1;
}
.search-box span{
 position:absolute;left:16px;top:50%;
 transform:translateY(-50%);font-size:18px;
}
.search-box input{
 width:100%;height:50px;padding:0 16px 0 47px;
 border:1px solid #e2e9f4;border-radius:14px;
 background:#fff;color:#14213d;font-size:14px;
 outline:none;transition:.2s;
}
.search-box input:focus{
 border-color:#1689ed;
 box-shadow:0 0 0 4px #1689ed18;
}
.filter-select{
 min-width:155px;height:50px;padding:0 13px;
 border:1px solid #e2e9f4;border-radius:14px;
 background:#fff;color:#34445e;font-size:13px;
 outline:none;
}
.subject-grid{
 display:grid;
 grid-template-columns:repeat(3,minmax(0,1fr));
 gap:19px;
}
.subject-card{
 position:relative;overflow:hidden;
 min-height:225px;padding:23px;
 background:white;border:1px solid #e9eef7;
 border-radius:19px;
 display:flex;flex-direction:column;
 transition:transform .25s,box-shadow .25s,border-color .25s;
 animation:appear .45s ease both;
}
.subject-card:hover{
 transform:translateY(-6px);
 border-color:#c9dcff;
 box-shadow:0 17px 35px rgba(24,73,145,.10);
}
.subject-icon{
 width:53px;height:53px;border-radius:16px;
 display:grid;place-items:center;
 color:white;font-size:25px;
 background:linear-gradient(135deg,#0756c9,#39a0f5);
 box-shadow:0 7px 16px #0756c92b;
 margin-bottom:17px;
}
.subject-card:nth-child(3n+2) .subject-icon{
 background:linear-gradient(135deg,#6746d9,#a17af7);
}
.subject-card:nth-child(3n) .subject-icon{
 background:linear-gradient(135deg,#078b83,#39c5a8);
}
.category-label{
 display:inline-block;width:max-content;
 max-width:100%;overflow:hidden;text-overflow:ellipsis;
 white-space:nowrap;
 color:#0756c9;background:#edf4ff;
 border-radius:30px;padding:5px 10px;
 font-size:11px;font-weight:700;margin-bottom:10px;
}
.subject-card h3{
 color:#172744;font-size:19px;
 margin:0 0 9px;font-weight:800;
}
.subject-card p{
 color:#718096;font-size:13px;
 line-height:1.7;margin:0 0 20px;flex:1;
}
.subject-link{
 display:inline-flex;align-items:center;gap:8px;
 width:max-content;
 text-decoration:none;
 color:#0756c9;background:#edf4ff;
 padding:10px 14px;border-radius:10px;
 font-size:13px;font-weight:800;
 transition:.2s;
}
.subject-link:hover{background:#0756c9;color:white}
.empty-state{
 grid-column:1/-1;text-align:center;
 padding:55px 20px;background:white;
 border:1px solid #e9eef7;border-radius:20px;
}
.empty-state .icon{font-size:48px}
.empty-state h3{color:#172744;margin:12px 0 7px}
.empty-state p{color:#718096;font-size:14px}
.empty-state a{
 display:inline-block;margin-top:12px;
 padding:11px 18px;background:#0756c9;
 color:white;border-radius:10px;text-decoration:none;
}
.no-result{display:none}
footer{
 text-align:center;padding:25px 15px;
 background:#101f3b;color:#dce7fa;
 font-size:13px;
}
@keyframes appear{
 from{opacity:0;transform:translateY(12px)}
 to{opacity:1;transform:translateY(0)}
}
@media(max-width:850px){
 .subject-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
 .hero-art{width:105px;height:105px;font-size:52px}
}
@media(max-width:560px){
 main{width:calc(100% - 24px);margin:19px auto 42px}
 .hero{min-height:210px;padding:27px 22px;border-radius:20px}
 .hero-art{width:72px;height:72px;border-radius:20px;font-size:37px}
 .hero h1{font-size:28px}
 .hero p{font-size:13px}
 .section-head{margin:27px 0 16px}
 .section-head h2{font-size:21px}
 .toolbar{flex-direction:column}
 .filter-select{width:100%}
 .subject-grid{grid-template-columns:1fr;gap:13px}
 .subject-card{min-height:195px;padding:19px}
}
</style>
</head>

<body>
<header class="site-header">
 <a class="brand" href="index.php">
  <span class="brand-icon">📘</span>
  <span class="brand-copy">
   <strong><?= e($siteName) ?></strong>
   <small>Your Learning Partner</small>
  </span>
 </a>
 <nav class="main-nav notes-nav">
  <a href="index.php"><span class="nav-icon">⌂</span><span>Home</span></a>
  <a class="active" href="notes.php"><span class="nav-icon">▤</span><span>All Subjects</span></a>
 </nav>
</header>

<main>
<section class="hero">
 <div class="hero-content">
  <span class="hero-tag">✦ YOUR LEARNING SPACE</span>
  <h1><?= $category ? e($category['name']) : 'Explore Study Subjects' ?></h1>
  <p><?= $category ? 'Choose a subject and explore its chapters, notes and study materials.' : 'Everything you need to study, learn and prepare — all in one place.' ?></p>
 </div>
 <div class="hero-art">📚</div>
</section>

<div class="section-head">
 <div>
  <h2><?= $category ? 'Available Subjects' : 'Study Categories' ?></h2>
  <p>Choose your subject and continue learning.</p>
 </div>
 <span class="subject-count"><?= count($subjects) ?> Subjects</span>
</div>

<div class="toolbar">
 <div class="search-box">
  <span>⌕</span>
  <input type="search" id="subjectSearch" placeholder="Search subjects..." aria-label="Search subjects">
 </div>
 <?php if (!$category): ?>
 <select class="filter-select" id="categoryFilter" aria-label="Filter category">
  <option value="">All Categories</option>
  <?php
  $categoryNames = [];
  foreach ($subjects as $s) {
      if (!empty($s['category_name'])) $categoryNames[$s['category_name']] = true;
  }
  foreach (array_keys($categoryNames) as $name):
  ?>
   <option value="<?= e($name) ?>"><?= e($name) ?></option>
  <?php endforeach; ?>
 </select>
 <?php endif; ?>
</div>

<div class="subject-grid" id="subjectGrid">
<?php foreach ($subjects as $subject): ?>
<article class="subject-card"
 data-name="<?= e(mb_strtolower($subject['name'])) ?>"
 data-category="<?= e($subject['category_name'] ?? ($category['name'] ?? '')) ?>">
 <div class="subject-icon">📘</div>

 <?php if (!$category && !empty($subject['category_name'])): ?>
 <span class="category-label"><?= e($subject['category_name']) ?></span>
 <?php endif; ?>

 <h3><?= e($subject['name']) ?></h3>
 <p><?= e($subject['description'] ?? 'Explore chapters and study materials.') ?></p>
 <a class="subject-link" href="subject.php?id=<?= (int)$subject['id'] ?>">
  Open Subject <span>→</span>
 </a>
</article>
<?php endforeach; ?>

<?php if (!$subjects): ?>
<div class="empty-state">
 <div class="icon">📚</div>
 <h3>No Subjects Available</h3>
 <p>Study materials will be added here soon.</p>
 <a href="index.php">Back to Home</a>
</div>
<?php endif; ?>

<div class="empty-state no-result" id="noResults">
 <div class="icon">🔎</div>
 <h3>No matching subjects</h3>
 <p>Try another subject name or category.</p>
</div>
</div>
</main>

<footer>
© <?= date('Y') ?> <?= e($siteName) ?>. All Rights Reserved.
</footer>

<script>
const search = document.getElementById('subjectSearch');
const filter = document.getElementById('categoryFilter');
const cards = [...document.querySelectorAll('.subject-card')];
const noResults = document.getElementById('noResults');

function filterSubjects(){
 const term = (search.value || '').toLowerCase().trim();
 const category = filter ? filter.value : '';
 let visible = 0;

 cards.forEach(card => {
  const matchesName = card.dataset.name.includes(term);
  const matchesCategory = !category || card.dataset.category === category;
  const show = matchesName && matchesCategory;
  card.style.display = show ? 'flex' : 'none';
  if(show) visible++;
 });

 if(noResults) noResults.style.display = visible === 0 ? 'block' : 'none';
}

search.addEventListener('input', filterSubjects);
if(filter) filter.addEventListener('change', filterSubjects);
</script>
<script src="/button-sound.js" defer></script>
</body>
</html>

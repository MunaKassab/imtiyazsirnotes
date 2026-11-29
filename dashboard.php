<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();

function dash_count(PDO $pdo, string $sql): int {
    try { return (int)$pdo->query($sql)->fetchColumn(); }
    catch (Throwable $e) { return 0; }
}
function de($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$mongoAnalytics = null;
$mongoConnected = false;

try {
    $ch = curl_init('http://127.0.0.1:3000/api/mongodb/analytics');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response !== false && $httpCode === 200) {
        $result = json_decode($response, true);
        if (is_array($result) && !empty($result['success'])) {
            $mongoAnalytics = $result;
            $mongoConnected = true;
        }
    }
} catch (Throwable $e) {}

$mongoTotalViews = (int)($mongoAnalytics['total']['views'] ?? 0);
$mongoTodayViews = (int)($mongoAnalytics['today']['views'] ?? 0);
$mongoTodayVisitors = (int)($mongoAnalytics['today']['visitors'] ?? 0);

$stats = [
    ['📂','Categories',dash_count($pdo,"SELECT COUNT(*) FROM categories"),'categories.php'],
    ['📚','Subjects',dash_count($pdo,"SELECT COUNT(*) FROM subjects"),'subjects.php'],
    ['📖','Chapters',dash_count($pdo,"SELECT COUNT(*) FROM chapters"),'chapters.php'],
    ['📄','Total Notes',dash_count($pdo,"SELECT COUNT(*) FROM posts"),'posts.php'],
    ['✅','Published',dash_count($pdo,"SELECT COUNT(*) FROM posts WHERE status='published'"),'posts.php'],
    ['📝','Drafts',dash_count($pdo,"SELECT COUNT(*) FROM posts WHERE status='draft'"),'posts.php'],
    ['👁️','Total Visits',$mongoTotalViews,'traffic-stats.php'],
    ['📨','Messages',dash_count($pdo,"SELECT COUNT(*) FROM messages"),'messages.php']
];

$todayVisits = $mongoTodayViews;
$adminName = $_SESSION['admin_username'] ?? 'Administrator';

try {
    $recent = $pdo->query("
        SELECT p.id,p.title,p.status,p.created_at,
               s.name AS subject_name
        FROM posts p
        LEFT JOIN subjects s ON s.id=p.subject_id
        ORDER BY p.id DESC LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $recent = []; }

$menu = [
 ['⌂','Overview','dashboard.php'],
 ['🏠','Homepage Manager','homepage.php'],
 ['📂','Categories','categories.php'],
 ['📚','Subjects','subjects.php'],
 ['📖','Chapters','chapters.php'],
 ['📄','Notes & PDFs','posts.php'],
 ['🖼️','Pages Manager','pages.php'],
 ['⚙️','Website Settings','settings.php'],
 ['🎨','Theme & Effects','theme.php'],
 ['🔎','SEO Manager','seo.php'],
 ['📨','Messages','messages.php'],
 ['👥','Admin Accounts','admins.php'],
 ['👤','Admin Profile','profile.php'],
 ['📱','Mobile Security','mobile-security.php'],
 ['📊','Traffic Analytics','traffic-stats.php'],
 ['💾','Database Backup','backup.php']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard | Imtiyaz Sir Notes</title>
<style>
*{box-sizing:border-box}
:root{
 --blue:#1769ff;--cyan:#00c6ff;--navy:#081a3b;
 --ink:#172b4d;--muted:#8291aa;--line:#e8eef8;
 --glass:rgba(255,255,255,.83);
}
body{
 margin:0;font-family:Inter,system-ui,-apple-system,Arial,sans-serif;
 color:var(--ink);
 background:
 radial-gradient(circle at 85% 5%,rgba(0,174,255,.13),transparent 27%),
 radial-gradient(circle at 15% 80%,rgba(55,100,255,.09),transparent 28%),
 #f3f7ff;
}
a{text-decoration:none;color:inherit}
.sidebar{
 position:fixed;inset:0 auto 0 0;width:258px;padding:23px 16px;
 background:linear-gradient(165deg,#071936,#092d65 65%,#0756a9);
 color:white;z-index:20;overflow-y:auto;
 box-shadow:12px 0 40px rgba(5,30,80,.16);
}
.logo{display:flex;align-items:center;gap:12px;padding:5px 8px 24px}
.logo-icon{
 width:44px;height:44px;border-radius:15px;display:grid;place-items:center;
 font-size:23px;background:linear-gradient(135deg,#168aff,#00c9ff);
 box-shadow:0 0 25px #168aff80;
}
.logo strong{display:block;font-size:15px}
.logo small{color:#a9c8f8;font-size:11px}
.menu-label{padding:12px 11px 8px;color:#83a8dc;font-size:10px;
 letter-spacing:2px;font-weight:800}
.menu a{
 display:flex;align-items:center;gap:12px;padding:11px 13px;
 margin:4px 0;border:1px solid transparent;border-radius:12px;
 color:#d6e6ff;font-size:13px;font-weight:650;transition:.25s;
}
.menu a span:first-child{width:23px;text-align:center;font-size:17px}
.menu a:hover,.menu a.active{
 color:white;background:linear-gradient(100deg,#1475ff,#087fc8);
 border-color:#66c4ff66;box-shadow:0 5px 20px #008cff40;
 transform:translateX(3px);
}
.side-bottom{margin-top:22px;border-top:1px solid #ffffff22;padding-top:14px}
.side-bottom a{display:block;padding:12px;color:#d6e6ff;font-size:13px}
.main{margin-left:258px;min-height:100vh;padding:27px 32px 45px}
.topbar{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:27px}
.welcome h1{margin:0;font-size:25px;letter-spacing:-.8px}
.welcome p{margin:6px 0 0;color:var(--muted);font-size:13px}
.top-actions{display:flex;align-items:center;gap:10px}
.profile-pill{
 display:flex;align-items:center;gap:10px;background:var(--glass);
 border:1px solid white;border-radius:16px;padding:9px 14px;
 box-shadow:0 8px 25px #173c7710;font-size:12px;font-weight:750;
}
.avatar{width:34px;height:34px;border-radius:12px;display:grid;place-items:center;
 background:linear-gradient(135deg,#1769ff,#00c6ff);color:white;font-size:16px}
.icon-btn{border:0;border-radius:12px;padding:12px 14px;background:white;
 color:var(--blue);font-size:18px;cursor:pointer;box-shadow:0 5px 20px #173c7710}
.hero-panel{
 position:relative;overflow:hidden;padding:27px 30px;border-radius:23px;
 color:white;background:linear-gradient(110deg,#0752c8,#087edc 65%,#00a9d5);
 box-shadow:0 16px 40px #0865cf35;margin-bottom:25px;
}
.hero-panel:after{content:"✦";position:absolute;right:55px;top:-42px;
 font-size:180px;color:#ffffff16;transform:rotate(15deg)}
.hero-panel h2{margin:0 0 8px;font-size:22px}
.hero-panel p{margin:0;color:#d9efff;font-size:13px;max-width:570px}
.hero-links{display:flex;flex-wrap:wrap;gap:10px;margin-top:19px;position:relative;z-index:1}
.hero-links a{background:#ffffff20;border:1px solid #ffffff55;
 padding:10px 15px;border-radius:11px;font-size:12px;font-weight:750;
 transition:.25s}
.hero-links a:hover{background:white;color:#0756c9;transform:translateY(-3px)}
.section-title{display:flex;align-items:center;justify-content:space-between;margin:26px 0 15px}
.section-title h2{font-size:17px;margin:0}
.section-title span{font-size:11px;color:var(--muted)}
.stats{
 display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;
}
.stat{
 position:relative;overflow:hidden;padding:19px;border-radius:19px;
 background:var(--glass);border:1px solid #fff;
 box-shadow:0 10px 30px #173c7710;transition:.28s;
}
.stat:hover{transform:translateY(-6px);box-shadow:0 16px 34px #1769ff20}
.stat-top{display:flex;justify-content:space-between;align-items:center}
.stat-icon{width:42px;height:42px;border-radius:14px;display:grid;place-items:center;
 background:linear-gradient(135deg,#e6f1ff,#d8f7ff);font-size:21px}
.stat-arrow{color:#9aacc6;font-size:18px}
.stat strong{display:block;font-size:27px;margin-top:13px;letter-spacing:-1px}
.stat small{display:block;color:var(--muted);font-size:12px;margin-top:3px}
.stat:after{content:"";position:absolute;width:90px;height:90px;border-radius:50%;
 right:-45px;bottom:-55px;background:#168cff12}
.today{
 display:flex;align-items:center;gap:15px;padding:17px 20px;
 border-radius:17px;background:#e5f2ff;border:1px solid #cce5ff;
 margin-top:16px;color:#1554a0;
}
.today b{font-size:25px}.today span{font-size:12px}
.content-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(240px,.8fr);gap:17px}
.panel{
 background:var(--glass);border:1px solid white;border-radius:20px;
 padding:20px;box-shadow:0 10px 30px #173c7710;min-width:0;
}
.panel h3{font-size:15px;margin:0 0 16px}
.table-wrap{overflow-x:auto}
table{border-collapse:collapse;width:100%;font-size:12px;min-width:390px}
th{text-align:left;color:#8795aa;font-size:10px;letter-spacing:.7px;padding:10px;border-bottom:1px solid var(--line)}
td{padding:13px 10px;border-bottom:1px solid #edf1f8}
tr:last-child td{border:0}
.status{padding:5px 9px;border-radius:20px;font-size:10px;font-weight:800}
.published{background:#dcfce9;color:#14804a}
.draft{background:#fff1d5;color:#a56a00}
.quick-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.quick{
 display:flex;align-items:center;gap:10px;padding:13px 11px;
 border-radius:13px;background:#f2f7ff;border:1px solid #e4edff;
 font-size:12px;font-weight:750;transition:.2s;
}
.quick:hover{background:#e2f1ff;border-color:#8cc7ff;transform:translateY(-3px)}
.quick span{font-size:19px}
.footer{text-align:center;color:#9aa8bb;font-size:11px;padding:30px 0 0}
.mobile-head{display:none}
@media(max-width:1100px){.stats{grid-template-columns:repeat(3,1fr)}}
@media(max-width:800px){
 .sidebar{width:265px;transform:translateX(-105%);transition:.3s}
 .sidebar.open{transform:translateX(0)}
 .main{margin-left:0;padding:18px 15px 35px}
 .mobile-head{display:flex;align-items:center;gap:12px;margin-bottom:20px}
 .topbar{margin-bottom:20px}
 .stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
 .stat{padding:15px}.stat strong{font-size:23px}
 .content-grid{grid-template-columns:1fr}
 .welcome h1{font-size:20px}
 .hero-panel{padding:23px 20px}
}
@media(max-width:420px){
 .profile-pill{padding:7px}.profile-pill .profile-name{display:none}
 .stats{gap:9px}.stat{padding:13px;border-radius:15px}
 .stat-icon{width:36px;height:36px}
 .stat strong{font-size:21px}
}
</style>
</head>
<body>

<aside class="sidebar" id="sidebar">
 <div class="logo">
  <div class="logo-icon">📘</div>
  <div><strong>IMTIYAZ SIR NOTES</strong><small>PREMIUM ADMIN PANEL</small></div>
 </div>
 <div class="menu-label">MAIN MENU</div>
 <nav class="menu">
 <?php foreach($menu as $i=>$item): ?>
 <a href="<?=de($item[2])?>" class="<?= $i===0?'active':'' ?>">
  <span><?=de($item[0])?></span><span><?=de($item[1])?></span>
 </a>
 <?php endforeach; ?>
 </nav>
 <div class="side-bottom">
  <a href="../index.php">🌐 View Student Website</a>
  <a href="logout.php">↪ Logout</a>
 </div>
</aside>

<div class="main">
 <div class="mobile-head">
  <button class="icon-btn" onclick="toggleMenu()">☰</button>
  <strong>Imtiyaz Sir Notes</strong>
 </div>

 <div class="topbar">
  <div class="welcome">
   <h1>Dashboard Overview</h1>
   <p>Welcome back, <?=de($adminName)?>. Here's your website summary.</p>
  </div>
  <div class="top-actions">
   <a href="profile.php#owner-details" class="profile-pill" style="text-decoration:none;color:inherit;cursor:pointer">
    <div class="avatar">👤</div>
    <span class="profile-name"><?=de($adminName)?></span>
   </a>
  </div>
 </div>

 <section class="hero-panel">
  <h2>Welcome to your Control Center ✨</h2>
  <p>Manage your learning website, study materials, students' content and website appearance from one place.</p>
  <div class="hero-links">
   <a href="posts.php">＋ Upload New Notes</a>
   <a href="homepage.php">✦ Edit Homepage</a>
   <a href="../index.php">↗ Visit Website</a>
  </div>
 </section>

 <div class="section-title">
  <h2>Website Statistics</h2><span>Live database counts</span>
 </div>
 <section class="stats">
 <?php foreach($stats as $s): ?>
  <a class="stat" href="<?=de($s[3])?>">
   <div class="stat-top"><div class="stat-icon"><?=de($s[0])?></div><span class="stat-arrow">↗</span></div>
   <strong<?= $s[1] === 'Total Visits' ? ' id="dashboard-total-visits"' : '' ?>><?=number_format($s[2])?></strong>
   <small><?=de($s[1])?></small>
  </a>
 <?php endforeach; ?>
 </section>

 <div class="today">
  <b id="dashboard-today-visits"><?=number_format($todayVisits)?></b>
  <span><strong>Today's Visits</strong><br><span id="dashboard-today-visitors"><?=number_format($mongoTodayVisitors)?></span> unique visitors recorded today</span>
 </div>

 <div style="margin:12px 0;font-size:12px;color:<?= $mongoConnected ? '#14804a' : '#b45309' ?>;">
  <span id="mongo-dashboard-status"><?= $mongoConnected ? '● MongoDB Atlas Connected' : '● MongoDB API Offline' ?></span>
  · Auto refresh every 30 seconds
 </div>
 <div class="section-title">
  <h2>Manage Your Website</h2><span>Quick access</span>
 </div>
 <section class="content-grid">
  <div class="panel">
   <h3>🕘 Recently Added Notes</h3>
   <div class="table-wrap">
    <table>
     <thead><tr><th>NOTE TITLE</th><th>SUBJECT</th><th>STATUS</th></tr></thead>
     <tbody>
     <?php if(!$recent): ?>
      <tr><td colspan="3">No notes found yet.</td></tr>
     <?php else: foreach($recent as $r): ?>
      <tr>
       <td><?=de($r['title'])?></td>
       <td><?=de($r['subject_name'] ?? '—')?></td>
       <td><span class="status <?= $r['status']==='published'?'published':'draft' ?>"><?=de(ucfirst($r['status']))?></span></td>
      </tr>
     <?php endforeach; endif; ?>
     </tbody>
    </table>
   </div>
  </div>
  <div class="panel">
   <h3>⚡ Quick Actions</h3>
   <div class="quick-grid">
    <a class="quick" href="posts.php"><span>📤</span>Upload Notes</a>
    <a class="quick" href="posts.php"><span>🔗</span>Add PDF / Website Link</a>
    <a class="quick" href="categories.php"><span>📂</span>Categories</a>
    <a class="quick" href="subjects.php"><span>📚</span>Subjects</a>
    <a class="quick" href="chapters.php"><span>📖</span>Chapters</a>
    <a class="quick" href="messages.php"><span>✉️</span>Messages</a>
    <a class="quick" href="backup.php"><span>💾</span>Backup</a>
    <a class="quick" href="theme.php"><span>🎨</span>Appearance</a>
    <a class="quick" href="settings.php"><span>⚙️</span>Settings</a>
   </div>
  </div>
 </section>
 <div class="footer">IMTIYAZ SIR NOTES · ADMIN CONTROL CENTER</div>
</div>

<script>
function toggleMenu(){
 document.getElementById('sidebar').classList.toggle('open');
}

async function refreshMongoDashboard(){
 try {
  const response = await fetch('traffic-api.php', {cache:'no-store',credentials:'same-origin'});
  if(!response.ok) throw new Error('API unavailable');
  const data = await response.json();
  if(!data.success) throw new Error('Analytics unavailable');

  const total = document.getElementById('dashboard-total-visits');
  const today = document.getElementById('dashboard-today-visits');
  const visitors = document.getElementById('dashboard-today-visitors');
  const status = document.getElementById('mongo-dashboard-status');

  if(total) total.textContent = Number(data.total.views || 0).toLocaleString();
  if(today) today.textContent = Number(data.today.views || 0).toLocaleString();
  if(visitors) visitors.textContent = Number(data.today.visitors || 0).toLocaleString();
  if(status) {
   status.textContent = '● MongoDB Atlas Connected';
   status.style.color = '#14804a';
  }
 } catch(error) {
  const status = document.getElementById('mongo-dashboard-status');
  if(status) {
   status.textContent = '● MongoDB temporarily unavailable';
   status.style.color = '#b45309';
  }
 }
}

setInterval(refreshMongoDashboard, 30000);
document.addEventListener('click',function(e){
 const side=document.getElementById('sidebar');
 if(window.innerWidth<=800 && side.classList.contains('open')
 && !side.contains(e.target) && !e.target.closest('.mobile-head button')){
  side.classList.remove('open');
 }
});
</script>
</body>
</html>

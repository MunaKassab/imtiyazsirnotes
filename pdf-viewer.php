<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/functions.php';
require_once __DIR__ . '/backend/pdf-storage.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$isAdmin = !empty($_SESSION['admin_id']);

if (!$id) {
    http_response_code(400);
    exit('Invalid PDF request.');
}

$stmt = $pdo->prepare("SELECT title, pdf_file, status FROM posts WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post || (!$isAdmin && $post['status'] !== 'published')) {
    http_response_code(404);
    exit('PDF not found.');
}

$file = basename((string)$post['pdf_file']);
$base = realpath(PDF_STORAGE_DIR);
$path = realpath(PDF_STORAGE_DIR . DIRECTORY_SEPARATOR . $file);

if (!$file || !$base || !$path || dirname($path) !== $base || !is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('PDF unavailable.');
}

$title = $post['title'];
$watermark = trim((string)get_setting('pdf_watermark_text', 'Imtiyaz Sir Notes'));
if ($watermark === '') $watermark = 'Imtiyaz Sir Notes';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - PDF Viewer</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#e8edf5;color:#17243a}
header{height:58px;background:#14243d;color:white;display:flex;align-items:center;justify-content:space-between;padding:0 14px;gap:10px}
.brand{font-weight:bold;font-size:15px}
header button,header a,.toolbar button{border:0;border-radius:6px;padding:9px 12px;background:#2459a8;color:white;text-decoration:none;cursor:pointer;font-size:14px}
header a{background:#16834a}
.layout{display:flex;height:calc(100vh - 58px)}
.sidebar{width:190px;background:#dce3ed;overflow:auto;padding:12px;flex-shrink:0}
.thumb{background:white;padding:5px;margin-bottom:12px;border:2px solid transparent;cursor:pointer;text-align:center;border-radius:5px}
.thumb.active{border-color:#1769d2}
.thumb canvas{width:100%;display:block}
.thumb span{font-size:12px}
.main{flex:1;min-width:0;display:flex;flex-direction:column}
.toolbar{background:#fff;padding:9px;display:flex;align-items:center;justify-content:center;gap:7px;flex-wrap:wrap;box-shadow:0 2px 5px #0001}
.toolbar button{background:#243b5d}
.toolbar input{width:55px;padding:7px;border:1px solid #ccd4df;border-radius:5px}
.toolbar input.search{width:150px}
.pages{flex:1;overflow:auto;padding:20px;display:flex;align-items:center;flex-direction:column;gap:18px;touch-action:pan-y}
.page-wrap{position:relative;background:white;box-shadow:0 3px 15px #0003;flex-shrink:0}
.page-wrap canvas{display:block;max-width:none;height:auto}
.preview-mark{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%) rotate(-30deg);font-size:clamp(22px,4vw,48px);font-weight:bold;color:rgba(30,70,130,.17);white-space:nowrap;pointer-events:none;user-select:none}
body.dark{background:#111827;color:#eee}
body.dark .sidebar{background:#1e293b}
body.dark .toolbar{background:#263449}
body.dark .pages{background:#111827}
body.dark .thumb{background:#34445c;color:white}
@media(max-width:650px){
 .sidebar{width:95px;padding:6px}
 header{padding:0 8px}
 .brand{font-size:12px}
 header button,header a{padding:8px;font-size:12px}
 .toolbar{gap:5px;padding:7px}
 .toolbar button{padding:8px;font-size:12px}
 .toolbar input.search{width:105px}
 .pages{padding:9px}
}

.text-layer{position:absolute;inset:0;overflow:hidden;line-height:1;user-select:text;-webkit-user-select:text}
.text-layer span{position:absolute;color:transparent;white-space:pre;transform-origin:0 0;cursor:text;user-select:text;-webkit-user-select:text}
.text-layer span::selection{background:rgba(40,120,255,.35)}
.text-layer span.search-hit{background:rgba(255,220,0,.65);outline:1px solid rgba(220,150,0,.5)}


/* Responsive PDF reader improvements */
html,body{height:100%;overflow:hidden}
.layout{height:calc(100dvh - 58px);min-height:0}
.main{min-height:0}
.pages{min-width:0;min-height:0;overflow:auto;scroll-behavior:smooth}
.page-wrap{margin:0 auto}
.page-wrap canvas{display:block}
.toolbar{position:relative;z-index:5}
.toolbar button{min-height:36px}
.sidebar{transition:width .2s,padding .2s}
body.hide-thumbs .sidebar{display:none}
body.reader-fullscreen header{display:none}
body.reader-fullscreen .layout{height:100dvh}
body.reader-fullscreen .toolbar{position:sticky;top:0}
@media(min-width:900px){
 .sidebar{width:210px}
 .pages{padding:24px}
 .toolbar{justify-content:flex-start;padding:12px}
}
@media(max-width:650px){
 .layout{height:calc(100dvh - 58px)}
 .sidebar{width:88px;padding:5px}
 .thumb{padding:3px;margin-bottom:8px}
 .thumb span{font-size:10px}
 .pages{padding:6px;align-items:flex-start}
 .page-wrap{margin:0 auto}
 .toolbar{justify-content:flex-start;gap:5px;padding:6px}
 .toolbar button{padding:8px 9px;font-size:12px;min-height:36px}
 .toolbar input{width:43px;padding:7px 3px}
 .toolbar input.search{width:min(115px,30vw)}
 #searchStatus{font-size:11px}
 body.mobile-thumbs-hidden .sidebar{display:none}
 body.mobile-thumbs-hidden .pages{padding:5px}
 body.reader-fullscreen .toolbar{gap:4px}
}


/* Mobile reading mode */
@media(max-width:650px){
 body:not(.mobile-thumbs-visible) .sidebar{display:none!important}
 body.mobile-thumbs-visible .sidebar{display:block!important;width:88px;flex:0 0 88px}
 #toggleThumbs{display:none!important}
 .layout{width:100%;overflow:hidden}
 .pages{width:100%;padding:5px;touch-action:pan-y}
 .page-wrap{max-width:none}
}

</style>
</head>
<body>
<header>
 <div class="brand">📘 IMTIYAZ SIR NOTES</div>
 <div>
  <button onclick="history.back()">← Back</button>
  <a href="pdf-file.php?id=<?= (int)$id ?>&mode=download">⬇ Download</a>
 </div>
</header>
<div class="layout">
 <aside class="sidebar" id="thumbs">Loading pages...</aside>
 <section class="main">
  <div class="toolbar">
   <button id="toggleThumbs" title="Show or hide thumbnails">☰ Pages</button>
   <button id="prev">◀</button>
   <input id="pageNum" type="number" min="1" value="1">
   <span id="total">/ ...</span>
   <button id="next">▶</button>
   <button id="minus">−</button>
   <span id="zoom">100%</span>
   <button id="plus">+</button>
   <button id="fit">Fit</button>
   <input class="search" id="search" placeholder="Search PDF text">
   <button id="find">Find</button><button id="nextMatch">Next Match</button><span id="searchStatus"></span>
   <button id="dark">🌙</button>
   <button id="full">⛶</button>
  </div>
  <div class="pages" id="pages">
   <p>Loading PDF...</p>
  </div>
 </section>
</div>
<script type="module">
import * as pdfjsLib from 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.10.38/pdf.min.mjs';
pdfjsLib.GlobalWorkerOptions.workerSrc =
'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.10.38/pdf.worker.min.mjs';

const url = 'pdf-file.php?id=<?= (int)$id ?>&mode=preview&v=<?= time() ?>';

const pages = document.getElementById('pages');
const thumbs = document.getElementById('thumbs');
const pageNum = document.getElementById('pageNum');
const total = document.getElementById('total');
let pdf, current = 1, scale = 1, pageElements = [], textEntries = [], searchMatches = [], searchIndex = -1;

function goTo(n) {
 current = Math.max(1, Math.min(pdf.numPages, n));
 pageNum.value = current;
 pageElements[current-1]?.scrollIntoView({behavior:'smooth',block:'start'});
 document.querySelectorAll('.thumb').forEach((el,i)=>el.classList.toggle('active',i===current-1));
}
async function renderPage(n) {
 const page = await pdf.getPage(n);
 const viewport = page.getViewport({scale});
 const canvas = document.createElement('canvas');
 const dpr = Math.max(1, Math.min(window.devicePixelRatio || 1, 3));
 const ctx = canvas.getContext('2d', { alpha: false });

 canvas.width = Math.round(viewport.width * dpr);
 canvas.height = Math.round(viewport.height * dpr);
 canvas.style.width = viewport.width + 'px';
 canvas.style.height = viewport.height + 'px';

 const wrap = document.createElement('div');
 wrap.className = 'page-wrap';
 wrap.style.width = viewport.width + 'px';
 wrap.style.height = viewport.height + 'px';
 wrap.appendChild(canvas);

 const textLayer = document.createElement('div');
 textLayer.className = 'text-layer';
 textLayer.style.width = viewport.width + 'px';
 textLayer.style.height = viewport.height + 'px';
 wrap.appendChild(textLayer);

 const content = await page.getTextContent();
 const entries = [];
 let offset = 0;

 for (const item of content.items) {
  if (!item.str) continue;
  const tx = pdfjsLib.Util.transform(viewport.transform, item.transform);
  const fontHeight = Math.hypot(tx[2], tx[3]);
  const span = document.createElement('span');
  span.textContent = item.str;
  span.style.left = tx[4] + 'px';
  span.style.top = (tx[5] - fontHeight * 0.8) + 'px';
  span.style.fontSize = fontHeight + 'px';
  span.style.fontFamily = 'sans-serif';
  span.style.transform = 'rotate(' + Math.atan2(tx[1], tx[0]) + 'rad)';
  span.style.width = (item.width * scale) + 'px';
  textLayer.appendChild(span);

  entries.push({span, start:offset, end:offset + item.str.length});
  offset += item.str.length + 1;
 }

 textEntries[n-1] = entries;

 const mark = document.createElement('div');
 mark.className = 'preview-mark';
 mark.textContent = <?= json_encode($watermark, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
 wrap.appendChild(mark);

 pages.appendChild(wrap);
 pageElements[n-1] = wrap;
 await page.render({
  canvasContext: ctx,
  viewport,
  transform: dpr === 1 ? null : [dpr, 0, 0, dpr, 0, 0]
 }).promise;
}
async function renderThumb(n) {
 const page = await pdf.getPage(n);
 const viewport = page.getViewport({scale:0.22});
 const canvas = document.createElement('canvas');
 canvas.width = viewport.width;
 canvas.height = viewport.height;
 await page.render({canvasContext:canvas.getContext('2d'),viewport}).promise;
 const item = document.createElement('div');
 item.className = 'thumb' + (n===1?' active':'');
 item.innerHTML = '';
 item.appendChild(canvas);
 const label = document.createElement('span');
 label.textContent = 'Page ' + n;
 item.appendChild(label);
 item.onclick = ()=>goTo(n);
 thumbs.appendChild(item);
}
try {
 pdf = await pdfjsLib.getDocument(url).promise;
 const firstPage = await pdf.getPage(1);
 const naturalWidth = firstPage.getViewport({scale:1}).width;
 scale = Math.max(.5, Math.min(2.5, (pages.clientWidth - 24) / naturalWidth));
 document.getElementById('zoom').textContent = Math.round(scale * 100) + '%';
 total.textContent = '/ ' + pdf.numPages;
 thumbs.textContent = '';
 pages.textContent = '';
 for(let n=1;n<=pdf.numPages;n++){
  await renderPage(n);
  await renderThumb(n);
 }
 pageNum.max = pdf.numPages;
} catch(e) {
 pages.textContent = 'PDF could not be loaded. Please refresh and try again.';
 console.error(e);
}
document.getElementById('prev').onclick=()=>goTo(current-1);
document.getElementById('next').onclick=()=>goTo(current+1);
pageNum.onchange=()=>goTo(Number(pageNum.value));
async function redraw() {
 const savedPage = current;
 pages.innerHTML = '';
 pageElements = [];
 textEntries = [];
 for (let n = 1; n <= pdf.numPages; n++) await renderPage(n);
 document.getElementById('zoom').textContent = Math.round(scale * 100) + '%';
 goTo(savedPage);
}
async function changeZoom(amount) {
 if (!pdf) return;
 scale = Math.max(.5, Math.min(4, scale + amount));
 await redraw();
}
document.getElementById('plus').onclick = () => changeZoom(.15);
document.getElementById('minus').onclick = () => changeZoom(-.15);
document.getElementById('fit').onclick = async () => {
 if (!pdf) return;
 const page = await pdf.getPage(current);
 const base = page.getViewport({scale:1});
 scale = Math.max(.5, Math.min(4, (pages.clientWidth - 40) / base.width));
 await redraw();
};

// Two-finger pinch zoom for mobile
let pinchStartDistance = 0;
let pinchStartScale = 1;
let pinchActive = false;

function fingerDistance(touches) {
 const dx = touches[0].clientX - touches[1].clientX;
 const dy = touches[0].clientY - touches[1].clientY;
 return Math.hypot(dx, dy);
}

pages.addEventListener('touchstart', (e) => {
 if (e.touches.length === 2) {
  pinchActive = true;
  pinchStartDistance = fingerDistance(e.touches);
  pinchStartScale = scale;
 }
}, {passive:true});

pages.addEventListener('touchmove', (e) => {
 if (!pinchActive || e.touches.length !== 2) return;
 e.preventDefault();

 const distance = fingerDistance(e.touches);
 const ratio = distance / pinchStartDistance;
 const newScale = Math.max(.5, Math.min(4, pinchStartScale * ratio));
 const visualRatio = newScale / scale;

 pages.querySelectorAll('.page-wrap').forEach(el => {
  el.style.transform = 'scale(' + visualRatio + ')';
  el.style.transformOrigin = 'center top';
 });
 document.getElementById('zoom').textContent =
  Math.round(newScale * 100) + '%';
}, {passive:false});

pages.addEventListener('touchend', async (e) => {
 if (pinchActive && e.touches.length < 2) {
  const distance = pinchStartDistance;
  if (distance > 0) {
   const currentDistance = distance;
   // Final scale was calculated from the last two-finger movement.
   const label = document.getElementById('zoom').textContent;
   const finalScale = parseInt(label, 10) / 100;
   if (Number.isFinite(finalScale)) scale = Math.max(.5, Math.min(4, finalScale));
  }
  pinchActive = false;
  pages.querySelectorAll('.page-wrap').forEach(el => {
   el.style.transform = '';
   el.style.transformOrigin = '';
  });
  await redraw();
 }
}, {passive:true});


// Mobile sidebar swipe: swipe right from left edge to open,
// swipe left to close. Tapping the PDF closes the sidebar.
let sidebarTouchStartX = 0;
let sidebarTouchStartY = 0;

document.querySelector('.layout').addEventListener('touchstart', (e) => {
 if (e.touches.length !== 1) return;
 sidebarTouchStartX = e.touches[0].clientX;
 sidebarTouchStartY = e.touches[0].clientY;
}, {passive:true});

document.querySelector('.layout').addEventListener('touchend', (e) => {
 if (window.innerWidth > 650 || e.changedTouches.length !== 1) return;
 const dx = e.changedTouches[0].clientX - sidebarTouchStartX;
 const dy = e.changedTouches[0].clientY - sidebarTouchStartY;
 if (Math.abs(dy) > 70 || Math.abs(dx) < 65) return;

 if (sidebarTouchStartX < 35 && dx > 0) {
  document.body.classList.add('mobile-thumbs-visible');
 } else if (dx < 0) {
  document.body.classList.remove('mobile-thumbs-visible');
 }
}, {passive:true});

pages.addEventListener('click', () => {
 if (window.innerWidth <= 650) {
  document.body.classList.remove('mobile-thumbs-visible');
 }
});

pages.addEventListener('scroll', () => {
 if (!pageElements.length) return;
 const center = pages.getBoundingClientRect().top + pages.clientHeight / 2;
 let best = 0, distance = Infinity;
 pageElements.forEach((el,i) => {
  const r = el.getBoundingClientRect();
  const d = Math.abs((r.top + r.bottom) / 2 - center);
  if (d < distance) { distance = d; best = i; }
 });
 current = best + 1;
 pageNum.value = current;
 document.querySelectorAll('.thumb').forEach((el,i)=>el.classList.toggle('active',i===best));
});
document.getElementById('dark').onclick=()=>document.body.classList.toggle('dark');

const layout = document.querySelector('.layout');
const fullButton = document.getElementById('full');

fullButton.onclick = async () => {
 try {
  if (!document.fullscreenElement) {
   await layout.requestFullscreen();
  } else {
   await document.exitFullscreen();
  }
 } catch (err) {
  console.error('Fullscreen error:', err);
 }
};

document.addEventListener('fullscreenchange', () => {
 const active = !!document.fullscreenElement;
 document.body.classList.toggle('reader-fullscreen', active);
 fullButton.textContent = active ? '⛶ Exit' : '⛶ Full';
});

document.getElementById('toggleThumbs').onclick = () => {
 if (window.innerWidth <= 650) {
  document.body.classList.toggle('mobile-thumbs-visible');
 } else {
  document.body.classList.toggle('hide-thumbs');
 }
};

async function runSearch() {
 const term = document.getElementById('search').value.trim().toLowerCase();
 const status = document.getElementById('searchStatus');
 searchMatches = [];
 searchIndex = -1;
 document.querySelectorAll('.text-layer span.search-hit').forEach(el=>el.classList.remove('search-hit'));

 if (!term || !pdf) {
  status.textContent = '';
  return;
 }

 for (let n = 1; n <= pdf.numPages; n++) {
  const entries = textEntries[n-1] || [];
  const fullText = entries.map(x=>x.span.textContent).join(' ').toLowerCase();
  let position = 0;

  while ((position = fullText.indexOf(term, position)) !== -1) {
   const finish = position + term.length;
   const matched = entries.filter(x=>x.end > position && x.start < finish);
   matched.forEach(x=>x.span.classList.add('search-hit'));
   searchMatches.push({page:n, spans:matched});
   position = finish;
  }
 }

 if (!searchMatches.length) {
  status.textContent = 'No results found';
  return;
 }

 status.textContent = searchMatches.length + ' result(s)';
 searchIndex = 0;
 goTo(searchMatches[0].page);
}

function nextSearchMatch() {
 if (!searchMatches.length) return;
 searchIndex = (searchIndex + 1) % searchMatches.length;
 const match = searchMatches[searchIndex];
 goTo(match.page);
 document.getElementById('searchStatus').textContent =
  (searchIndex + 1) + ' / ' + searchMatches.length;
}

document.getElementById('find').onclick = runSearch;
document.getElementById('nextMatch').onclick = nextSearchMatch;
document.getElementById('search').addEventListener('keydown', e => {
 if (e.key === 'Enter') runSearch();
});
</script>
<script src="/button-sound.js" defer></script>
</body>
</html>

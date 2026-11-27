<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/functions.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slug = trim($_POST['slug']);
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    $stmt = $pdo->prepare(
        "INSERT INTO pages (page_slug,page_title,page_content) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE page_title=VALUES(page_title),page_content=VALUES(page_content)"
    );
    $stmt->execute([$slug,$title,$content]);
    header('Location: pages.php?success=1');
    exit;
}

$pages = $pdo->query("SELECT * FROM pages ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$edit = null;

if(isset($_GET['edit'])){
    $stmt=$pdo->prepare("SELECT * FROM pages WHERE id=?");
    $stmt->execute([intval($_GET['edit'])]);
    $edit=$stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pages Manager</title>
<style>
*{box-sizing:border-box}body{font-family:Arial;background:#f1f5fb;padding:18px}
.box{max-width:850px;margin:auto;background:white;padding:20px;border-radius:12px}
input,textarea{width:100%;padding:12px;margin:8px 0 16px;border:1px solid #ccd5e2;border-radius:7px}
button,a{display:inline-block;background:#0756c9;color:white;padding:10px 15px;border:0;border-radius:6px;text-decoration:none}
.item{border:1px solid #ddd;padding:14px;margin:12px 0;border-radius:8px}
</style>
</head>
<body>
<div class="box">
<h2>Website Pages Manager</h2>
<a href="dashboard.php">← Dashboard</a>
<?php if(isset($_GET['success'])): ?><p style="color:green">Page saved successfully!</p><?php endif; ?>
<h3><?= $edit ? 'Edit Page' : 'Add New Page' ?></h3>
<form method="post">
<label>Page Slug (example: about)</label>
<input name="slug" required value="<?= e($edit['page_slug'] ?? '') ?>" <?= $edit ? 'readonly' : '' ?>>
<label>Page Title</label>
<input name="title" required value="<?= e($edit['page_title'] ?? '') ?>">
<label>Page Content</label>
<textarea name="content" rows="8" required><?= e($edit['page_content'] ?? '') ?></textarea>
<button type="submit">Save Page</button>
</form>
<h3>Existing Pages</h3>
<?php foreach($pages as $page): ?>
<div class="item">
<strong><?= e($page['page_title']) ?></strong>
<p><?= e($page['page_slug']) ?></p>
<a href="?edit=<?= (int)$page['id'] ?>">Edit Page</a>
</div>
<?php endforeach; ?>
</div>
</body>
</html>

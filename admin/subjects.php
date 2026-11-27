<?php
require_once __DIR__.'/../backend/auth.php';
require_admin();
require_once __DIR__.'/../backend/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['subjects_csrf'])) {
    $_SESSION['subjects_csrf'] = bin2hex(random_bytes(32));
}

function sub_h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['subjects_csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Security check failed. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $category = (int)($_POST['category_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');

            $check = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id=?");
            $check->execute([$category]);

            if (!$category || !$check->fetchColumn()) {
                $error = 'Please select a valid category.';
            } elseif ($name === '' || strlen($name) > 150) {
                $error = 'Enter a subject name (maximum 150 characters).';
            } elseif ($id) {
                $check = $pdo->prepare("SELECT id FROM subjects WHERE id=?");
                $check->execute([$id]);

                if (!$check->fetch()) {
                    $error = 'Subject not found.';
                } else {
                    $stmt = $pdo->prepare("UPDATE subjects SET category_id=?,name=?,description=? WHERE id=?");
                    $stmt->execute([$category,$name,$description,$id]);
                    $success = 'Subject updated successfully.';
                }
            } else {
                $stmt = $pdo->prepare("INSERT INTO subjects(category_id,name,description) VALUES(?,?,?)");
                $stmt->execute([$category,$name,$description]);
                $success = 'Subject added successfully.';
            }
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);

            $p = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE subject_id=?");
            $p->execute([$id]);

            $c = $pdo->prepare("SELECT COUNT(*) FROM chapters WHERE subject_id=?");
            $c->execute([$id]);

            if ($p->fetchColumn() > 0 || $c->fetchColumn() > 0) {
                $error = 'This subject contains chapters or notes. Remove them first.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM subjects WHERE id=?");
                $stmt->execute([$id]);
                $success = 'Subject deleted successfully.';
            }
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM subjects WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$edit) $error = 'Subject not found.';
}

$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$items = $pdo->query("
    SELECT s.*, c.name AS category,
    (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id=s.id) AS chapter_count,
    (SELECT COUNT(*) FROM posts p WHERE p.subject_id=s.id) AS post_count
    FROM subjects s
    LEFT JOIN categories c ON c.id=s.category_id
    ORDER BY s.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Subjects Manager</title>
<style>
*{box-sizing:border-box}
body{margin:0;padding:22px;background:radial-gradient(circle at top right,#dceaff,transparent 35%),#f3f6fc;color:#172b4d;font-family:Arial,sans-serif}
.wrap{max-width:1100px;margin:auto}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:24px}
.heading h1{margin:0;font-size:27px;color:#123b80}
.heading p{margin:7px 0;color:#71809a}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 16px;border:0;border-radius:10px;text-decoration:none;font-weight:bold;cursor:pointer;background:linear-gradient(135deg,#1265e9,#0744a8);color:white;box-shadow:0 5px 15px #0756c933;transition:.2s}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px #0756c955}
.btn.light{background:white;color:#1455ad;border:1px solid #dbe6f6;box-shadow:none}
.btn.danger{background:linear-gradient(135deg,#f05262,#c91d38);box-shadow:0 4px 12px #e33b4b33}
.layout{display:grid;grid-template-columns:minmax(270px,.85fr) minmax(0,1.5fr);gap:20px;align-items:start}
.panel{background:#ffffffed;border:1px solid #e3ebf8;border-radius:19px;padding:22px;box-shadow:0 12px 35px #193b7010}
.panel h2{font-size:19px;margin:0 0 18px;color:#123b80}
label{display:block;font-weight:bold;font-size:13px;margin:16px 0 7px;color:#405675}
input,textarea,select{width:100%;padding:14px;border:1px solid #d7e2f1;border-radius:11px;background:#f9fbff;font-size:15px;outline:none;font-family:inherit}
textarea{min-height:110px;resize:vertical}
input:focus,textarea:focus,select:focus{border-color:#2476ed;box-shadow:0 0 0 4px #2476ed18;background:white}
.full{width:100%;margin-top:20px}
.alert{padding:13px 15px;border-radius:11px;margin-bottom:18px;font-size:14px}
.error{background:#fff0f1;color:#b42336;border:1px solid #ffd1d7}
.success{background:#eafaf1;color:#167444;border:1px solid #bdebd0}
.stats{display:flex;gap:10px;margin-bottom:17px}
.stat{flex:1;padding:13px;background:#f0f6ff;border-radius:12px;color:#315887;font-size:13px}
.stat strong{display:block;font-size:23px;color:#1256ba;margin-bottom:3px}
.subject{border:1px solid #e5edf8;border-radius:14px;padding:16px;margin-top:12px;background:white;transition:.2s}
.subject:hover{border-color:#a8c9ff;box-shadow:0 7px 20px #164d9610;transform:translateY(-2px)}
.sub-head{display:flex;justify-content:space-between;gap:10px;align-items:center}
.sub-name{font-weight:bold;font-size:16px;color:#1d3d70}
.category{font-size:12px;color:#1459b6;background:#eaf2ff;padding:6px 10px;border-radius:20px}
.desc{font-size:13px;color:#71809a;line-height:1.5;margin:10px 0}
.meta{display:flex;gap:8px;flex-wrap:wrap;font-size:11px;color:#657b9a}
.meta span{background:#f2f6fc;padding:6px 9px;border-radius:8px}
.actions{display:flex;gap:8px;margin-top:13px;flex-wrap:wrap}
.actions .btn{padding:8px 12px;font-size:12px}
.actions form{margin:0}
.empty{text-align:center;padding:35px 10px;color:#8290a7}
@media(max-width:750px){body{padding:14px}.layout{grid-template-columns:1fr}.heading h1{font-size:23px}.panel{padding:17px}}
</style>
</head>
<body>
<div class="wrap">

<div class="top">
    <div class="heading">
        <h1>📖 Subjects Manager</h1>
        <p>Organize subjects under your study categories</p>
    </div>
    <a class="btn light" href="dashboard.php">← Dashboard</a>
</div>

<?php if($error): ?>
<div class="alert error">⚠️ <?=sub_h($error)?></div>
<?php endif; ?>

<?php if($success): ?>
<div class="alert success">✓ <?=sub_h($success)?></div>
<?php endif; ?>

<div class="layout">

<section class="panel">
<h2><?= $edit ? '✏️ Edit Subject' : '＋ Add New Subject' ?></h2>

<?php if(!$cats): ?>
<div class="empty">
📂 No categories available.<br><br>
<a class="btn" href="categories.php">＋ Create Category</a>
</div>
<?php else: ?>

<form method="post">
<input type="hidden" name="csrf" value="<?=sub_h($_SESSION['subjects_csrf'])?>">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>">

<label>Choose Category</label>
<select name="category_id" required>
<option value="">Select Category</option>
<?php foreach($cats as $c): ?>
<option value="<?=(int)$c['id']?>" <?=((int)($edit['category_id']??0)===(int)$c['id'])?'selected':''?>>
<?=sub_h($c['name'])?>
</option>
<?php endforeach; ?>
</select>

<label>Subject Name</label>
<input name="name" maxlength="150" required placeholder="Example: Python Programming" value="<?=sub_h($edit['name']??'')?>">

<label>Subject Description</label>
<textarea name="description" placeholder="Write a short description..."><?=sub_h($edit['description']??'')?></textarea>

<button class="btn full" type="submit">
<?= $edit ? '💾 Update Subject' : '＋ Save Subject' ?>
</button>

<?php if($edit): ?>
<a class="btn light full" href="subjects.php">Cancel Editing</a>
<?php endif; ?>
</form>
<?php endif; ?>
</section>

<section class="panel">
<h2>📚 All Subjects</h2>

<div class="stats">
<div class="stat"><strong><?=count($items)?></strong>Total Subjects</div>
<div class="stat"><strong><?=array_sum(array_column($items,'chapter_count'))?></strong>Total Chapters</div>
<div class="stat"><strong><?=array_sum(array_column($items,'post_count'))?></strong>Total Notes</div>
</div>

<?php if(!$items): ?>
<div class="empty">📖 No subjects yet.<br>Add your first subject.</div>
<?php endif; ?>

<?php foreach($items as $x): ?>
<div class="subject">
<div class="sub-head">
<div class="sub-name"><?=sub_h($x['name'])?></div>
<span class="category"><?=sub_h($x['category']??'No category')?></span>
</div>

<?php if(trim($x['description']??'')!==''): ?>
<div class="desc"><?=nl2br(sub_h($x['description']))?></div>
<?php endif; ?>

<div class="meta">
<span>📑 <?= (int)$x['chapter_count'] ?> Chapters</span>
<span>📚 <?= (int)$x['post_count'] ?> Notes</span>
</div>

<div class="actions">
<a class="btn" href="?edit=<?=(int)$x['id']?>">✏️ Edit</a>

<form method="post" onsubmit="return confirm('Are you sure you want to delete this subject?')">
<input type="hidden" name="csrf" value="<?=sub_h($_SESSION['subjects_csrf'])?>">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="id" value="<?=(int)$x['id']?>">
<button class="btn danger" type="submit">🗑 Delete</button>
</form>
</div>
</div>
<?php endforeach; ?>
</section>

</div>
</div>
</body>
</html>

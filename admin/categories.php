<?php
require_once __DIR__.'/../backend/auth.php';
require_admin();
require_once __DIR__.'/../backend/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['category_csrf'])) {
    $_SESSION['category_csrf'] = bin2hex(random_bytes(32));
}

function cat_h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['category_csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Security check failed. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $slug = strtolower(trim($_POST['slug'] ?? ''));

            if ($name === '' || strlen($name) > 100) {
                $error = 'Enter a category name (maximum 100 characters).';
            } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
                $error = 'Slug must contain lowercase letters, numbers and hyphens only.';
            } else {
                $check = $pdo->prepare("SELECT id FROM categories WHERE slug=? AND id!=?");
                $check->execute([$slug, $id]);

                if ($check->fetch()) {
                    $error = 'This slug already exists. Choose another one.';
                } else {
                    if ($id) {
                        $stmt = $pdo->prepare("UPDATE categories SET name=?, slug=? WHERE id=?");
                        $stmt->execute([$name, $slug, $id]);
                        $success = 'Category updated successfully.';
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO categories(name,slug) VALUES(?,?)");
                        $stmt->execute([$name, $slug]);
                        $success = 'Category added successfully.';
                    }
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);

            $check = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE category_id=?");
            $check->execute([$id]);

            if ($check->fetchColumn() > 0) {
                $error = 'This category has subjects. Remove or move them before deleting.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
                $stmt->execute([$id]);
                $success = 'Category deleted successfully.';
            }
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$edit) $error = 'Category not found.';
}

$items = $pdo->query("
    SELECT c.*, COUNT(s.id) AS subject_count
    FROM categories c
    LEFT JOIN subjects s ON s.category_id=c.id
    GROUP BY c.id
    ORDER BY c.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Categories Manager</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:radial-gradient(circle at top right,#dceaff,transparent 35%),#f3f6fc;color:#172b4d;font-family:Arial,sans-serif;padding:22px}
.wrap{max-width:1050px;margin:auto}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:25px}
.heading h1{margin:0;font-size:27px;color:#123b80}
.heading p{color:#71809a;margin:7px 0}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 17px;border:0;border-radius:10px;text-decoration:none;font-weight:bold;cursor:pointer;background:linear-gradient(135deg,#1265e9,#0744a8);color:white;box-shadow:0 5px 15px #0756c933;transition:.2s}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px #0756c955}
.btn.light{background:white;color:#1455ad;border:1px solid #dbe6f6;box-shadow:none}
.btn.danger{background:linear-gradient(135deg,#f05262,#c91d38);box-shadow:0 4px 12px #e33b4b33}
.layout{display:grid;grid-template-columns:minmax(270px,.85fr) minmax(0,1.5fr);gap:20px;align-items:start}
.panel{background:#ffffffed;border:1px solid #e3ebf8;border-radius:19px;padding:22px;box-shadow:0 12px 35px #193b7010}
.panel h2{font-size:19px;margin:0 0 18px;color:#123b80}
label{display:block;font-weight:bold;font-size:13px;margin:16px 0 7px;color:#405675}
input{width:100%;padding:14px;border:1px solid #d7e2f1;border-radius:11px;background:#f9fbff;font-size:15px;outline:none}
input:focus{border-color:#2476ed;box-shadow:0 0 0 4px #2476ed18;background:white}
.hint{font-size:12px;color:#8492a8;margin-top:7px}
.full{width:100%;margin-top:20px}
.alert{padding:13px 15px;border-radius:11px;margin-bottom:18px;font-size:14px}
.error{background:#fff0f1;color:#b42336;border:1px solid #ffd1d7}
.success{background:#eafaf1;color:#167444;border:1px solid #bdebd0}
.stats{display:flex;gap:10px;margin-bottom:17px}
.stat{flex:1;padding:13px;background:#f0f6ff;border-radius:12px;color:#315887;font-size:13px}
.stat strong{display:block;font-size:23px;color:#1256ba;margin-bottom:3px}
.category{border:1px solid #e5edf8;border-radius:14px;padding:15px;margin-top:12px;transition:.2s;background:white}
.category:hover{border-color:#a8c9ff;box-shadow:0 7px 20px #164d9610;transform:translateY(-2px)}
.cat-head{display:flex;justify-content:space-between;gap:10px;align-items:center}
.cat-name{font-weight:bold;font-size:16px;color:#1d3d70}
.slug{font-size:12px;color:#7c8da8;margin-top:6px}
.count{background:#eaf2ff;color:#1459b6;padding:6px 10px;border-radius:20px;font-size:11px;white-space:nowrap}
.actions{display:flex;gap:8px;margin-top:13px;flex-wrap:wrap}
.actions .btn{padding:8px 12px;font-size:12px}
.actions form{margin:0}
.empty{text-align:center;padding:35px 10px;color:#8290a7}
@media(max-width:700px){body{padding:14px}.layout{grid-template-columns:1fr}.heading h1{font-size:23px}.panel{padding:17px}.top{align-items:flex-start}}
</style>
</head>
<body>
<div class="wrap">
    <div class="top">
        <div class="heading">
            <h1>📂 Categories Manager</h1>
            <p>Create and organize your study categories</p>
        </div>
        <a class="btn light" href="dashboard.php">← Dashboard</a>
    </div>

    <?php if($error): ?><div class="alert error">⚠️ <?=cat_h($error)?></div><?php endif; ?>
    <?php if($success): ?><div class="alert success">✓ <?=cat_h($success)?></div><?php endif; ?>

    <div class="layout">
        <section class="panel">
            <h2><?= $edit ? '✏️ Edit Category' : '＋ Add New Category' ?></h2>
            <form method="post">
                <input type="hidden" name="csrf" value="<?=cat_h($_SESSION['category_csrf'])?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>">

                <label>Category Name</label>
                <input id="catName" name="name" maxlength="100" required placeholder="Example: BCA" value="<?=cat_h($edit['name']??'')?>">

                <label>Category Slug</label>
                <input id="catSlug" name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="Example: bca" value="<?=cat_h($edit['slug']??'')?>">
                <div class="hint">Only lowercase letters, numbers and hyphens. Auto-generated from name; you can edit it.</div>

                <button class="btn full" type="submit"><?= $edit ? '💾 Update Category' : '＋ Save Category' ?></button>

                <?php if($edit): ?>
                    <a class="btn light full" href="categories.php">Cancel Editing</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="panel">
            <h2>📚 All Categories</h2>
            <div class="stats">
                <div class="stat"><strong><?=count($items)?></strong>Total Categories</div>
                <div class="stat"><strong><?=array_sum(array_column($items,'subject_count'))?></strong>Total Subjects</div>
            </div>

            <?php if(!$items): ?>
                <div class="empty">📂 No categories yet.<br>Add your first category.</div>
            <?php endif; ?>

            <?php foreach($items as $x): ?>
                <div class="category">
                    <div class="cat-head">
                        <div>
                            <div class="cat-name"><?=cat_h($x['name'])?></div>
                            <div class="slug">🔗 <?=cat_h($x['slug'])?></div>
                        </div>
                        <span class="count"><?= (int)$x['subject_count'] ?> Subjects</span>
                    </div>
                    <div class="actions">
                        <a class="btn" href="?edit=<?=(int)$x['id']?>">✏️ Edit</a>
                        <form method="post" onsubmit="return confirm('Are you sure you want to delete this category?')">
                            <input type="hidden" name="csrf" value="<?=cat_h($_SESSION['category_csrf'])?>">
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
<script>
const nameInput=document.getElementById('catName');
const slugInput=document.getElementById('catSlug');
let slugEdited=slugInput.value!=='';
nameInput.addEventListener('input',()=>{
 if(!slugEdited){
  slugInput.value=nameInput.value.trim().toLowerCase()
   .replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
 }
});
slugInput.addEventListener('input',()=>slugEdited=true);
</script>
</body>
</html>

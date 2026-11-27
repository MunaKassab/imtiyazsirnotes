<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO homepage_cards (title,description,link,icon,sort_order) VALUES (?,?,?,?,?)");
        $stmt->execute([trim($_POST['title']),trim($_POST['description']),trim($_POST['link']),trim($_POST['icon']),intval($_POST['sort_order'])]);
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM homepage_cards WHERE id=?");
        $stmt->execute([intval($_POST['id'])]);
    }

    if ($action === 'edit') {
        $stmt = $pdo->prepare("UPDATE homepage_cards SET title=?,description=?,link=?,icon=?,sort_order=? WHERE id=?");
        $stmt->execute([trim($_POST['title']),trim($_POST['description']),trim($_POST['link']),trim($_POST['icon']),intval($_POST['sort_order']),intval($_POST['id'])]);
    }

    header('Location: homepage.php');
    exit;
}

$cards = $pdo->query("SELECT * FROM homepage_cards ORDER BY sort_order,id")->fetchAll(PDO::FETCH_ASSOC);
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM homepage_cards WHERE id=?");
    $stmt->execute([intval($_GET['edit'])]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Homepage Manager</title>
<style>
*{box-sizing:border-box}body{font-family:Arial;background:#f1f5fb;margin:0;padding:18px;color:#20304a}
.box{max-width:850px;margin:15px auto;background:white;padding:20px;border-radius:12px}
input,textarea{width:100%;padding:12px;margin:7px 0 15px;border:1px solid #ccd5e2;border-radius:7px}
button,a{padding:10px 14px;border:0;border-radius:6px;background:#0756c9;color:white;text-decoration:none;cursor:pointer;display:inline-block}
.delete{background:#dc3333}.item{border:1px solid #ddd;padding:15px;border-radius:9px;margin:12px 0}
</style>
</head>
<body>
<div class="box">
<h2>Homepage Cards Manager</h2>
<a href="dashboard.php">← Dashboard</a>
<h3><?= $edit ? 'Edit Card' : 'Add New Card' ?></h3>
<form method="post">
<input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
<?php if($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Card Title</label>
<input name="title" required value="<?= e($edit['title'] ?? '') ?>">
<label>Description</label>
<textarea name="description" required><?= e($edit['description'] ?? '') ?></textarea>
<label>Link</label>
<input name="link" value="<?= e($edit['link'] ?? 'notes.php') ?>">
<label>Icon / Emoji</label>
<input name="icon" value="<?= e($edit['icon'] ?? '📚') ?>">
<label>Display Order</label>
<input type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? '0') ?>">
<button type="submit">Save Card</button>
</form>
<h3>Existing Homepage Cards</h3>
<?php foreach($cards as $card): ?>
<div class="item">
<strong><?= e($card['icon']) ?> <?= e($card['title']) ?></strong>
<p><?= e($card['description']) ?></p>
<a href="?edit=<?= (int)$card['id'] ?>">Edit</a>
<form method="post" style="display:inline" onsubmit="return confirm('Delete this card?')">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="id" value="<?= (int)$card['id'] ?>">
<button class="delete">Delete</button>
</form>
</div>
<?php endforeach; ?>
</div>
</body>
</html>

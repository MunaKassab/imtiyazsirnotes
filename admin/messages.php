<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM messages WHERE id=?");
    $stmt->execute([(int)$_GET['delete']]);
    header('Location: messages.php');
    exit;
}

$messages = $pdo->query("SELECT * FROM messages ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Contact Messages</title>
<style>
body{font-family:Arial;background:#f2f5fa;margin:0;color:#20304a}
header{background:#0756c9;color:white;padding:20px}
main{max-width:950px;margin:25px auto;padding:15px}
.card{background:white;padding:20px;margin:15px 0;border-radius:12px;overflow-wrap:anywhere}
a{color:#0756c9} .delete{color:#c22}
</style>
</head>
<body>
<header><h2>Contact Messages</h2><a style="color:white" href="dashboard.php">← Dashboard</a></header>
<main>
<h2>Received Messages (<?= count($messages) ?>)</h2>
<?php foreach ($messages as $m): ?>
<div class="card">
<h3><?= htmlspecialchars($m['name'],ENT_QUOTES,'UTF-8') ?></h3>
<p>Email: <?= htmlspecialchars($m['email'],ENT_QUOTES,'UTF-8') ?></p>
<p><?= nl2br(htmlspecialchars($m['message'],ENT_QUOTES,'UTF-8')) ?></p>
<small><?= htmlspecialchars($m['created_at'],ENT_QUOTES,'UTF-8') ?></small>
<p><a class="delete" href="messages.php?delete=<?= (int)$m['id'] ?>" onclick="return confirm('Delete this message?')">Delete Message</a></p>
</div>
<?php endforeach; ?>
<?php if (!$messages): ?><p>No messages received yet.</p><?php endif; ?>
</main>
</body>
</html>

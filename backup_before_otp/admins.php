<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please refresh the page.';
    } elseif (($_POST['action'] ?? '') === 'create') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,100}$/', $username)) {
            $error = 'Username must be 3-100 characters. Use letters, numbers, dot, dash or underscore.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must contain at least 8 characters.';
        } else {
            $check = $pdo->prepare("SELECT id FROM admins WHERE username=?");
            $check->execute([$username]);

            if ($check->fetch()) {
                $error = 'This username already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admins (username,password) VALUES (?,?)");
                $stmt->execute([$username, $hash]);
                $success = 'New Admin account created successfully.';
            }
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $deleteId = (int)($_POST['admin_id'] ?? 0);

        if ($deleteId === (int)$_SESSION['admin_id']) {
            $error = 'You cannot delete your own logged-in account.';
        } else {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

            if ($count <= 1) {
                $error = 'The last Admin account cannot be deleted.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM admins WHERE id=?");
                $stmt->execute([$deleteId]);
                $success = $stmt->rowCount() ? 'Admin account deleted.' : 'Admin account not found.';
            }
        }
    }
}

$admins = $pdo->query("SELECT id, username, created_at FROM admins ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Management</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f2f5fa;font-family:Arial;color:#20304a}
header{background:#0756c9;color:white;padding:20px}
header a{color:white}
main{max-width:850px;margin:25px auto;padding:15px}
.card{background:white;padding:22px;border-radius:12px;margin-bottom:18px;box-shadow:0 3px 12px #0001}
input{width:100%;padding:12px;margin:8px 0 16px;border:1px solid #ccd5e2;border-radius:7px}
button{padding:10px 15px;border:0;border-radius:7px;background:#0756c9;color:white}
.delete{background:#c62828}
.success{color:green}.error{color:#c22}
.admin{border-top:1px solid #eee;padding:14px 0;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
small{color:#667}
</style>
</head>
<body>
<header>
<h2>Admin Management</h2>
<a href="dashboard.php">← Back to Dashboard</a>
</header>
<main>
<?php if ($success): ?><p class="success"><?= htmlspecialchars($success,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>

<div class="card">
<h2>Create New Admin</h2>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="create">

<label>Username</label>
<input name="username" minlength="3" maxlength="100" pattern="[a-zA-Z0-9_.-]+" required>

<label>Password (minimum 8 characters)</label>
<input type="password" name="password" minlength="8" required>

<button type="submit">Create Admin</button>
</form>
</div>

<div class="card">
<h2>Admin Accounts (<?= count($admins) ?>)</h2>
<?php foreach ($admins as $admin): ?>
<div class="admin">
<div>
<strong><?= htmlspecialchars($admin['username'],ENT_QUOTES,'UTF-8') ?></strong>
<?php if ((int)$admin['id'] === (int)$_SESSION['admin_id']): ?>
<small> — You (Logged in)</small>
<?php endif; ?>
<br><small>Created: <?= htmlspecialchars($admin['created_at'],ENT_QUOTES,'UTF-8') ?></small>
</div>
<?php if ((int)$admin['id'] !== (int)$_SESSION['admin_id'] && count($admins) > 1): ?>
<form method="post" onsubmit="return confirm('Are you sure you want to delete this Admin?')">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="admin_id" value="<?= (int)$admin['id'] ?>">
<button class="delete" type="submit">Delete</button>
</form>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
</main>
</body>
</html>

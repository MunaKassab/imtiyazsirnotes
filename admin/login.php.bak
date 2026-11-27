<?php
require_once __DIR__ . '/../backend/auth.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#eef3fb;font-family:Arial;display:grid;place-items:center;min-height:100vh;padding:20px}
.login{background:white;padding:30px;border-radius:15px;width:100%;max-width:390px;box-shadow:0 8px 30px #0001}
h2{text-align:center;color:#0756c9}input,button{width:100%;padding:13px;margin-top:14px;border:1px solid #d5ddeb;border-radius:8px;font-size:16px}
button{background:#0756c9;color:white;border:0;font-weight:bold;cursor:pointer}.error{color:#c62828;text-align:center}
</style>
</head>
<body>
<div class="login">
<h2>Admin Login</h2>
<p style="text-align:center">Imtiyaz Sir Notes</p>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post">
<input name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Login</button>
</form>
</div>
</body>
</html>

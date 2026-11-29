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

    if ($admin && password_verify($password, $admin['password']) && ($admin['status'] ?? 'active') === 'active') {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: dashboard.php');
        exit;
    } elseif ($admin && password_verify($password, $admin['password']) && ($admin['status'] ?? 'active') === 'suspended') {
        $error = 'Your Admin account is suspended. Contact the Owner.';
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
*{box-sizing:border-box}
body{margin:0;background:#eef3fb;font-family:Arial;display:grid;place-items:center;min-height:100vh;padding:20px}
.login{background:white;padding:30px;border-radius:15px;width:100%;max-width:390px;box-shadow:0 8px 30px #0001}
h2{text-align:center;color:#0756c9}
input,button{width:100%;padding:13px;margin-top:14px;border:1px solid #d5ddeb;border-radius:8px;font-size:16px}
button{background:#0756c9;color:white;border:0;font-weight:bold;cursor:pointer}
.error{color:#c62828;text-align:center}
.forgot{text-align:right;margin-top:12px}
.forgot a{color:#0756c9;text-decoration:none;font-size:14px}
.password-wrap{position:relative}
.password-wrap input{padding-right:55px}
.password-wrap .eye{position:absolute;right:5px;top:14px;width:45px;height:43px;margin:0;padding:0;background:transparent;color:#0756c9;font-size:20px;border:0;cursor:pointer}
</style>
</head>
<body>
<div class="login">
<h2>Admin Login</h2>
<p style="text-align:center">Imtiyaz Sir Notes</p>
<?php if ($error): ?>
<p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<form method="post">
<input name="username" placeholder="Username" required>
<div class="password-wrap">
<input type="password" id="loginPassword" name="password" placeholder="Password" required>
<button type="button" class="eye" onclick="togglePassword()" aria-label="Show password">👁</button>
</div>
<div class="forgot">
<a href="forgot-password.php">Forgot Password?</a>
</div>
<button type="submit">Login</button>
</form>
</div>
<script>
function togglePassword(){
 const p=document.getElementById("loginPassword");
 p.type=p.type==="password"?"text":"password";
}
</script>
</body>
</html>

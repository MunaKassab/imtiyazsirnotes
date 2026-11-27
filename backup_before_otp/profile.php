<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($username === '' || strlen($username) > 100) {
        $error = 'Please enter a valid username.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE id=?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin || !password_verify($current, $admin['password'])) {
            $error = 'Current password is incorrect.';
        } elseif ($new !== '' && strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== '' && $new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $check = $pdo->prepare("SELECT id FROM admins WHERE username=? AND id<>?");
            $check->execute([$username, $_SESSION['admin_id']]);

            if ($check->fetch()) {
                $error = 'This username is already taken.';
            } else {
                if ($new !== '') {
                    $hash = password_hash($new, PASSWORD_DEFAULT);
                    $update = $pdo->prepare("UPDATE admins SET username=?, password=? WHERE id=?");
                    $update->execute([$username, $hash, $_SESSION['admin_id']]);
                } else {
                    $update = $pdo->prepare("UPDATE admins SET username=? WHERE id=?");
                    $update->execute([$username, $_SESSION['admin_id']]);
                }

                $_SESSION['admin_username'] = $username;
                $success = 'Profile updated successfully.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Profile</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f2f5fa;font-family:Arial;color:#20304a}
header{background:#0756c9;color:white;padding:20px}
main{max-width:600px;margin:30px auto;padding:15px}
.card{background:white;padding:25px;border-radius:13px;box-shadow:0 4px 15px #0001}
input{width:100%;padding:13px;margin:8px 0 18px;border:1px solid #ccd5e2;border-radius:7px}
button{background:#0756c9;color:white;border:0;padding:13px 20px;border-radius:7px;font-size:15px}
.success{color:green}.error{color:#c22}
a{color:white}
</style>
</head>
<body>
<header>
<h2>Admin Profile</h2>
<a href="dashboard.php">← Back to Dashboard</a>
</header>
<main>
<div class="card">
<h2>Account Settings</h2>

<?php if ($success): ?><p class="success"><?= htmlspecialchars($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

<form method="post">
<label>New Username</label>
<input type="text" name="username" maxlength="100"
value="<?= htmlspecialchars($_SESSION['admin_username'],ENT_QUOTES,'UTF-8') ?>" required>

<hr>
<h3>Change Password</h3>
<p>Leave new password fields blank if you only want to change username.</p>

<label>Current Password</label>
<input type="password" name="current_password" required>

<label>New Password</label>
<input type="password" name="new_password" minlength="8">

<label>Confirm New Password</label>
<input type="password" name="confirm_password" minlength="8">

<button type="submit">Save Changes</button>
</form>
</div>
</main>
</body>
</html>

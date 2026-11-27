<?php
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/otp-service.php';
require_admin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';
$stage = $_SESSION['register_stage'] ?? 'form';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please refresh the page.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'send_otp') {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (!preg_match('/^[a-zA-Z0-9_.-]{3,100}$/', $username)) {
                $error = 'Invalid username. Use 3-100 letters, numbers, dot, dash or underscore.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid email address.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must contain at least 8 characters.';
            } else {
                $check = $pdo->prepare(
                    "SELECT id FROM admins WHERE username = ? OR email = ?"
                );
                $check->execute([$username, $email]);

                if ($check->fetch()) {
                    $error = 'Username or email already exists.';
                } else {
                    $sent = request_admin_otp($pdo, null, $email, 'register');

                    if ($sent) {
                        $_SESSION['register_username'] = $username;
                        $_SESSION['register_email'] = $email;
                        $_SESSION['register_password'] = password_hash($password, PASSWORD_DEFAULT);
                        $_SESSION['register_stage'] = 'otp';
                        $stage = 'otp';
                        $success = 'OTP sent. Check your email inbox.';
                    } else {
                        $error = 'OTP could not be sent. Please wait and try again.';
                    }
                }
            }
        }

        elseif ($action === 'verify_otp' && $stage === 'otp') {
            $email = $_SESSION['register_email'] ?? '';
            $result = verify_admin_otp(
                $pdo,
                $email,
                'register',
                trim($_POST['otp'] ?? '')
            );

            if (!empty($result['success'])) {
                $check = $pdo->prepare(
                    "SELECT id FROM admins WHERE username = ? OR email = ?"
                );
                $check->execute([
                    $_SESSION['register_username'],
                    $email
                ]);

                if ($check->fetch()) {
                    $error = 'Username or email already exists.';
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO admins
                         (username, password, email, email_verified_at)
                         VALUES (?, ?, ?, NOW())"
                    );
                    $stmt->execute([
                        $_SESSION['register_username'],
                        $_SESSION['register_password'],
                        $email
                    ]);

                    unset(
                        $_SESSION['register_username'],
                        $_SESSION['register_email'],
                        $_SESSION['register_password'],
                        $_SESSION['register_stage']
                    );

                    $stage = 'form';
                    $success = 'Email verified. New Admin account created successfully.';
                }
            } else {
                $error = 'Invalid or expired OTP. Please try again.';
            }
        }

        elseif ($action === 'cancel_registration') {
            unset(
                $_SESSION['register_username'],
                $_SESSION['register_email'],
                $_SESSION['register_password'],
                $_SESSION['register_stage']
            );
            $stage = 'form';
        }

        elseif ($action === 'delete') {
            $deleteId = (int)($_POST['admin_id'] ?? 0);

            if ($deleteId === (int)$_SESSION['admin_id']) {
                $error = 'You cannot delete your own logged-in account.';
            } else {
                $count = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

                if ($count <= 1) {
                    $error = 'The last Admin account cannot be deleted.';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
                    $stmt->execute([$deleteId]);
                    $success = $stmt->rowCount()
                        ? 'Admin account deleted.'
                        : 'Admin account not found.';
                }
            }
        }
    }
}

$admins = $pdo->query(
    "SELECT id, username, email, email_verified_at, created_at
     FROM admins ORDER BY id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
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
button{padding:12px 15px;border:0;border-radius:7px;background:#0756c9;color:white;cursor:pointer}
button.delete{background:#c62828}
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

<?php if ($success): ?><p class="success"><?= h($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

<div class="card">
<h2>Create New Admin</h2>

<?php if ($stage === 'otp'): ?>
<p>OTP sent to: <strong><?= h($_SESSION['register_email'] ?? '') ?></strong></p>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="verify_otp">
<label>Enter 6-digit Email OTP</label>
<input name="otp" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required placeholder="Enter OTP">
<button type="submit">Verify OTP & Create Admin</button>
</form>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="cancel_registration">
<button type="submit" style="background:#777">Cancel</button>
</form>
<?php else: ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="send_otp">

<label>Username</label>
<input name="username" minlength="3" maxlength="100" pattern="[a-zA-Z0-9_.-]+" required>

<label>Registered Email</label>
<input type="email" name="email" maxlength="254" required>

<label>Password (minimum 8 characters)</label>
<input type="password" name="password" minlength="8" required>

<button type="submit">Send Email OTP</button>
</form>
<?php endif; ?>
</div>

<div class="card">
<h2>Admin Accounts (<?= count($admins) ?>)</h2>
<?php foreach ($admins as $admin): ?>
<div class="admin">
<div>
<strong><?= h($admin['username']) ?></strong>
<?php if ((int)$admin['id'] === (int)$_SESSION['admin_id']): ?>
<small> — You (Logged in)</small>
<?php endif; ?>
<br><small><?= h($admin['email'] ?? 'No email') ?></small>
<br><small><?= !empty($admin['email_verified_at']) ? 'Email verified' : 'Email not verified' ?></small>
<br><small>Created: <?= h($admin['created_at']) ?></small>
</div>
<?php if ((int)$admin['id'] !== (int)$_SESSION['admin_id'] && count($admins) > 1): ?>
<form method="post" onsubmit="return confirm('Are you sure you want to delete this Admin?')">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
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

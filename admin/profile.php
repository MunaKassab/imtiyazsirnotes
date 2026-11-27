<?php
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/otp-service.php';
require_admin();

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM admins WHERE id=?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    exit('Admin account not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['profile_csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Invalid request. Please refresh.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save_profile') {
            $username = trim($_POST['username'] ?? '');
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (!preg_match('/^[a-zA-Z0-9_.-]{3,100}$/', $username)) {
                $error = 'Username must be 3-100 valid characters.';
            } elseif (!password_verify($current, $admin['password'])) {
                $error = 'Current password is incorrect.';
            } elseif ($new !== '' && strlen($new) < 8) {
                $error = 'New password must be at least 8 characters.';
            } elseif ($new !== '' && $new !== $confirm) {
                $error = 'New passwords do not match.';
            } else {
                $check = $pdo->prepare(
                    "SELECT id FROM admins WHERE username=? AND id<>?"
                );
                $check->execute([$username, $_SESSION['admin_id']]);

                if ($check->fetch()) {
                    $error = 'This username is already taken.';
                } else {
                    if ($new !== '') {
                        $hash = password_hash($new, PASSWORD_DEFAULT);
                        $update = $pdo->prepare(
                            "UPDATE admins SET username=?, password=? WHERE id=?"
                        );
                        $update->execute([$username, $hash, $_SESSION['admin_id']]);
                    } else {
                        $update = $pdo->prepare(
                            "UPDATE admins SET username=? WHERE id=?"
                        );
                        $update->execute([$username, $_SESSION['admin_id']]);
                    }

                    $_SESSION['admin_username'] = $username;
                    $success = 'Profile updated successfully.';
                }
            }
        }

        elseif ($action === 'send_email_otp') {
            $newEmail = trim($_POST['email'] ?? '');

            if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid email address.';
            } else {
                $check = $pdo->prepare(
                    "SELECT id FROM admins WHERE email=? AND id<>?"
                );
                $check->execute([$newEmail, $_SESSION['admin_id']]);

                if ($check->fetch()) {
                    $error = 'This email is already used by another admin.';
                } else {
                    $sent = request_admin_otp(
                        $pdo,
                        (int)$_SESSION['admin_id'],
                        $newEmail,
                        'email_verify'
                    );

                    if ($sent) {
                        $_SESSION['profile_pending_email'] = $newEmail;
                        $success = 'OTP sent. Check your new email address.';
                    } else {
                        $error = 'OTP could not be sent. Please wait and try again.';
                    }
                }
            }
        }

        elseif ($action === 'verify_email_otp') {
            $pendingEmail = $_SESSION['profile_pending_email'] ?? '';
            $otp = trim($_POST['otp'] ?? '');

            if (!$pendingEmail) {
                $error = 'Please request an email OTP first.';
            } else {
                $result = verify_admin_otp(
                    $pdo,
                    $pendingEmail,
                    'email_verify',
                    $otp
                );

                if (
                    !empty($result['success']) &&
                    (int)$result['admin_id'] === (int)$_SESSION['admin_id']
                ) {
                    $update = $pdo->prepare(
                        "UPDATE admins SET email=?, email_verified_at=NOW() WHERE id=?"
                    );
                    $update->execute([$pendingEmail, $_SESSION['admin_id']]);

                    unset($_SESSION['profile_pending_email']);
                    $success = 'Email verified and updated successfully.';
                } else {
                    $error = 'Invalid or expired OTP.';
                }
            }
        }
    }

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id=?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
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
header a{color:white}
main{max-width:600px;margin:30px auto;padding:15px}
.card{background:white;padding:25px;border-radius:13px;box-shadow:0 4px 15px #0001;margin-bottom:18px}
input{width:100%;padding:13px;margin:8px 0 18px;border:1px solid #ccd5e2;border-radius:7px}
button{background:#0756c9;color:white;border:0;padding:13px 20px;border-radius:7px;font-size:15px;cursor:pointer}
.success{color:green}.error{color:#c22}
small{color:#667}
</style>
</head>
<body>
<header>
<h2>Admin Profile</h2>
<a href="dashboard.php">← Back to Dashboard</a>
</header>
<main>

<?php if ($success): ?><p class="success"><?= htmlspecialchars($success,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>

<div class="card">
<h2>Account Settings</h2>
<form method="post">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['profile_csrf']) ?>">
<input type="hidden" name="action" value="save_profile">

<label>Username</label>
<input name="username" maxlength="100" value="<?= htmlspecialchars($admin['username'],ENT_QUOTES,'UTF-8') ?>" required>

<hr>
<h3>Change Password</h3>
<p><small>Leave new password fields blank if you only want to change username.</small></p>

<label>Current Password</label>
<input type="password" name="current_password" required>

<label>New Password</label>
<input type="password" name="new_password" minlength="8">

<label>Confirm New Password</label>
<input type="password" name="confirm_password" minlength="8">

<button type="submit">Save Changes</button>
</form>
</div>

<div class="card">
<h2>Registered Email</h2>
<p><?= htmlspecialchars($admin['email'] ?? 'No email registered',ENT_QUOTES,'UTF-8') ?></p>
<p><small><?= !empty($admin['email_verified_at']) ? 'Email verified' : 'Email not verified' ?></small></p>

<form method="post">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['profile_csrf']) ?>">
<input type="hidden" name="action" value="send_email_otp">
<label>New Email Address</label>
<input type="email" name="email" maxlength="254" placeholder="Enter email address" required>
<button type="submit">Send Verification OTP</button>
</form>

<?php if (!empty($_SESSION['profile_pending_email'])): ?>
<hr>
<p>OTP sent to: <strong><?= htmlspecialchars($_SESSION['profile_pending_email'],ENT_QUOTES,'UTF-8') ?></strong></p>
<form method="post">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['profile_csrf']) ?>">
<input type="hidden" name="action" value="verify_email_otp">
<label>Enter 6-digit OTP</label>
<input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
<button type="submit">Verify Email</button>
</form>
<?php endif; ?>
</div>

</main>
</body>
</html>

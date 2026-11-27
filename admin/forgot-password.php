<?php
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/otp-service.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

if (empty($_SESSION['csrf_forgot'])) {
    $_SESSION['csrf_forgot'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';
$stage = $_SESSION['forgot_stage'] ?? 'request';
$email = $_SESSION['forgot_email'] ?? '';
$adminId = $_SESSION['forgot_admin_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_forgot'], $_POST['csrf'] ?? '')) {
        $error = 'Invalid request. Please refresh the page.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'send_otp') {
            $identity = trim($_POST['identity'] ?? '');

            $stmt = $pdo->prepare(
                "SELECT id, username, email FROM admins
                 WHERE username = ? OR email = ? LIMIT 1"
            );
            $stmt->execute([$identity, $identity]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$admin || empty($admin['email'])) {
                $error = 'Account not found or registered email is unavailable.';
            } else {
                $sent = request_admin_otp(
                    $pdo,
                    (int)$admin['id'],
                    $admin['email'],
                    'password_reset'
                );

                if ($sent) {
                    $_SESSION['forgot_stage'] = 'otp';
                    $_SESSION['forgot_email'] = $admin['email'];
                    $_SESSION['forgot_admin_id'] = (int)$admin['id'];
                    $stage = 'otp';
                    $email = $admin['email'];
                    $adminId = (int)$admin['id'];
                    $success = 'OTP sent to your registered email. Check your inbox.';
                } else {
                    $error = 'OTP could not be sent. Please wait and try again.';
                }
            }
        }

        elseif ($action === 'verify_otp' && $stage === 'otp' && $adminId) {
            $otp = trim($_POST['otp'] ?? '');

            $result = verify_admin_otp(
                $pdo,
                $email,
                'password_reset',
                $otp
            );

            if (
                !empty($result['success']) &&
                (int)$result['admin_id'] === (int)$adminId
            ) {
                $mark = $pdo->prepare(
                    "UPDATE admins
                     SET email_verified_at = COALESCE(email_verified_at, NOW())
                     WHERE id = ?"
                );
                $mark->execute([$adminId]);

                $_SESSION['forgot_stage'] = 'reset';
                $stage = 'reset';
                $success = 'OTP verified. Now create your new password.';
            } else {
                $error = 'Invalid or expired OTP. Please try again.';
            }
        }

        elseif ($action === 'change_password' && $stage === 'reset' && $adminId) {
            $password = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare(
                    "UPDATE admins SET password = ? WHERE id = ?"
                );
                $update->execute([$hash, $adminId]);

                unset(
                    $_SESSION['forgot_stage'],
                    $_SESSION['forgot_email'],
                    $_SESSION['forgot_admin_id']
                );

                header('Location: login.php?reset=success');
                exit;
            }
        }
    }
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Forgot Password - Imtiyaz Sir Notes</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#eef3fb;font-family:Arial,sans-serif;display:grid;place-items:center;min-height:100vh;padding:18px}
.card{background:#fff;padding:26px;border-radius:15px;width:100%;max-width:410px;box-shadow:0 8px 30px #0001}
h2{text-align:center;color:#0756c9;margin-top:0}
.brand{text-align:center;color:#555;margin-bottom:22px}
input,button{width:100%;padding:13px;margin-top:13px;border:1px solid #d5ddeb;border-radius:8px;font-size:16px}
button{background:#0756c9;color:white;border:0;font-weight:bold;cursor:pointer}
.msg{padding:11px;border-radius:7px;margin:12px 0;font-size:14px}
.error{background:#ffebee;color:#b71c1c}
.success{background:#e8f5e9;color:#1b5e20}
a{color:#0756c9;text-decoration:none}
.back{text-align:center;margin-top:20px;font-size:14px}
.note{font-size:13px;color:#666;margin-top:8px}
</style>
</head>
<body>
<div class="card">
<h2>Forgot Password?</h2>
<div class="brand">Imtiyaz Sir Notes</div>

<?php if ($error): ?>
<div class="msg error"><?= h($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="msg success"><?= h($success) ?></div>
<?php endif; ?>

<?php if ($stage === 'request'): ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= h($_SESSION['csrf_forgot']) ?>">
<input type="hidden" name="action" value="send_otp">
<label>Username or registered email</label>
<input name="identity" placeholder="Enter username or email" required>
<button type="submit">Send OTP</button>
</form>

<?php elseif ($stage === 'otp'): ?>
<label>Registered email</label>
<input value="<?= h($email) ?>" readonly>
<form method="post">
<input type="hidden" name="csrf" value="<?= h($_SESSION['csrf_forgot']) ?>">
<input type="hidden" name="action" value="verify_otp">
<label>Enter OTP</label>
<input name="otp" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="Enter 6-digit OTP" required>
<button type="submit">Verify OTP</button>
</form>
<p class="note">OTP is valid for 5 minutes.</p>

<form method="post" id="resendForm">
<input type="hidden" name="csrf" value="<?= h($_SESSION['csrf_forgot']) ?>">
<input type="hidden" name="action" value="send_otp">
<input type="hidden" name="identity" value="<?= h($email) ?>">
<button type="submit" id="resendButton" disabled>Resend OTP (25s)</button>
</form>
<p class="note" id="timerText">Resend OTP available in 25 seconds.</p>
<script>
(function(){
    let seconds = 25;
    const button = document.getElementById('resendButton');
    const text = document.getElementById('timerText');

    function updateTimer(){
        if(seconds <= 0){
            button.disabled = false;
            button.textContent = 'Resend OTP';
            text.textContent = 'You can now request another OTP.';
            return;
        }
        button.disabled = true;
        button.textContent = 'Resend OTP (' + seconds + 's)';
        text.textContent = 'Resend OTP available in ' + seconds + ' seconds.';
        seconds--;
        setTimeout(updateTimer, 1000);
    }
    updateTimer();
})();
</script>

<?php elseif ($stage === 'reset'): ?>
<label>Email verified</label>
<input value="<?= h($email) ?>" readonly>
<form method="post">
<input type="hidden" name="csrf" value="<?= h($_SESSION['csrf_forgot']) ?>">
<input type="hidden" name="action" value="change_password">
<label>New Password</label>
<input type="password" name="new_password" placeholder="Enter new password" minlength="8" required>
<label>Confirm Password</label>
<input type="password" name="confirm_password" placeholder="Re-enter new password" minlength="8" required>
<button type="submit">Change Password</button>
</form>
<?php endif; ?>

<div class="back"><a href="login.php">← Back to Login</a></div>
</div>
</body>
</html>

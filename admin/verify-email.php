<?php
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/otp-service.php';

require_admin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

$adminStmt = $pdo->prepare(
    "SELECT id, username, email, email_verified_at FROM admins WHERE id=?"
);
$adminStmt->execute([$_SESSION['admin_id']]);
$admin = $adminStmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    http_response_code(403);
    exit('Admin account not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please refresh the page.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'send') {
            $email = strtolower(trim($_POST['email'] ?? ''));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $check = $pdo->prepare(
                    "SELECT id FROM admins WHERE email=? AND id<>? LIMIT 1"
                );
                $check->execute([$email, $admin['id']]);

                if ($check->fetch()) {
                    $error = 'This email is already linked to another admin.';
                } else {
                    $sent = request_admin_otp(
                        $pdo,
                        (int)$admin['id'],
                        $email,
                        'email_verify'
                    );

                    if ($sent) {
                        $_SESSION['pending_admin_email'] = $email;
                        $_SESSION['pending_email_admin_id'] = (int)$admin['id'];
                        $_SESSION['pending_email_expiry'] = time() + 600;
                        $success = 'OTP sent. Check your email inbox.';
                    } else {
                        $error = 'OTP could not be sent. Check the email or wait before requesting another OTP.';
                    }
                }
            }
        } elseif ($action === 'verify') {
            $otp = trim($_POST['otp'] ?? '');
            $pendingEmail = $_SESSION['pending_admin_email'] ?? '';
            $pendingAdminId = (int)($_SESSION['pending_email_admin_id'] ?? 0);
            $pendingExpiry = (int)($_SESSION['pending_email_expiry'] ?? 0);

            if (
                !$pendingEmail ||
                $pendingAdminId !== (int)$admin['id'] ||
                $pendingExpiry < time()
            ) {
                $error = 'Verification session expired. Please request a new OTP.';
            } else {
                $result = verify_admin_otp(
                    $pdo,
                    $pendingEmail,
                    'email_verify',
                    $otp
                );

                if (
                    $result['success'] &&
                    $result['admin_id'] === (int)$admin['id']
                ) {
                    try {
                        $update = $pdo->prepare("
                            UPDATE admins
                            SET email=?, email_verified_at=NOW()
                            WHERE id=?
                        ");
                        $update->execute([$pendingEmail, $admin['id']]);

                        unset(
                            $_SESSION['pending_admin_email'],
                            $_SESSION['pending_email_admin_id'],
                            $_SESSION['pending_email_expiry']
                        );

                        $success = 'Email verified and linked successfully.';
                        $admin['email'] = $pendingEmail;
                        $admin['email_verified_at'] = date('Y-m-d H:i:s');
                    } catch (PDOException $e) {
                        error_log('Admin email update failed.');
                        $error = 'This email could not be saved. It may already be in use.';
                    }
                } else {
                    $error = 'Incorrect or expired OTP. Please try again.';
                }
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
<title>Verify Admin Email</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f2f5fa;font-family:Arial;color:#20304a}
header{background:#0756c9;color:white;padding:20px}
header a{color:white}
main{max-width:550px;margin:30px auto;padding:15px}
.card{background:white;padding:24px;border-radius:13px;box-shadow:0 4px 15px #0001}
input,button{width:100%;padding:13px;margin:9px 0 17px;border:1px solid #ccd5e2;border-radius:7px;font-size:16px}
button{background:#0756c9;color:white;border:0;font-weight:bold}
.success{color:green}.error{color:#c22}
small{color:#667}
</style>
</head>
<body>
<header>
<h2>Admin Email Verification</h2>
<a href="profile.php">← Back to Profile</a>
</header>
<main>
<div class="card">
<h2>Verify Your Email</h2>

<?php if ($success): ?>
<p class="success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($error): ?>
<p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if (!empty($admin['email_verified_at'])): ?>
<p class="success">Your email is verified.</p>
<p><strong>Email:</strong>
<?= htmlspecialchars($admin['email'], ENT_QUOTES, 'UTF-8') ?></p>
<?php else: ?>
<p><small>Enter your email address. We will send a 6-digit OTP to verify it.</small></p>

<form method="post">
<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="action" value="send">

<label>Email address</label>
<input type="email" name="email"
value="<?= htmlspecialchars($_SESSION['pending_admin_email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
placeholder="Enter your Gmail address" required>

<button type="submit">Send Email OTP</button>
</form>

<hr>

<form method="post">
<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="action" value="verify">

<label>Enter 6-digit OTP</label>
<input type="text" name="otp" inputmode="numeric"
pattern="[0-9]{6}" maxlength="6" placeholder="000000" required>

<button type="submit">Verify Email</button>
</form>
<?php endif; ?>
</div>
</main>
</body>
</html>

<?php
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/otp-service.php';
require_admin();

const PERMANENT_OWNER_EMAIL = 'soudagarmujeeb0@gmail.com';
const OWNER_ADMIN_ID = 1;

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';
$isOwner = ((int)$_SESSION['admin_id'] === OWNER_ADMIN_ID);

function pe($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS owner_recovery_emails (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(254) NOT NULL UNIQUE,
            verified_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch (Throwable $e) {
    $error = 'Recovery email database setup failed. Please check database permissions.';
}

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
            if ($isOwner) {
                $error = 'Permanent Owner email cannot be changed here.';
            } else {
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

        elseif ($action === 'send_owner_otp') {
            if (!$isOwner) {
                $error = 'Only Owner can verify the permanent owner email.';
            } elseif (($admin['email'] ?? '') === PERMANENT_OWNER_EMAIL &&
                     !empty($admin['email_verified_at'])) {
                $success = 'Permanent Owner email is already verified.';
            } else {
                $sent = request_admin_otp(
                    $pdo,
                    OWNER_ADMIN_ID,
                    PERMANENT_OWNER_EMAIL,
                    'owner_recovery'
                );

                if ($sent) {
                    $_SESSION['pending_owner_email'] = PERMANENT_OWNER_EMAIL;
                    $success = 'OTP sent to the permanent Owner email.';
                } else {
                    $error = 'OTP could not be sent. Please wait and try again.';
                }
            }
        }

        elseif ($action === 'verify_owner_otp') {
            $otp = trim($_POST['otp'] ?? '');

            if (!$isOwner || empty($_SESSION['pending_owner_email'])) {
                $error = 'Please request Owner email verification OTP first.';
            } else {
                $result = verify_admin_otp(
                    $pdo,
                    PERMANENT_OWNER_EMAIL,
                    'owner_recovery',
                    $otp
                );

                if (
                    !empty($result['success']) &&
                    (int)$result['admin_id'] === OWNER_ADMIN_ID
                ) {
                    $update = $pdo->prepare(
                        "UPDATE admins SET email=?, email_verified_at=NOW() WHERE id=?"
                    );
                    $update->execute([PERMANENT_OWNER_EMAIL, OWNER_ADMIN_ID]);

                    unset($_SESSION['pending_owner_email']);
                    $success = 'Permanent Owner email verified successfully.';
                } else {
                    $error = 'Invalid or expired OTP.';
                }
            }
        }

        elseif ($action === 'send_recovery_otp') {
            if (!$isOwner) {
                $error = 'Only Owner can manage recovery emails.';
            } else {
                $email = trim($_POST['recovery_email'] ?? '');

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Enter a valid recovery email address.';
                } elseif (strcasecmp($email, PERMANENT_OWNER_EMAIL) === 0) {
                    $error = 'This is the permanent Owner email.';
                } else {
                    $check = $pdo->prepare(
                        "SELECT id FROM owner_recovery_emails WHERE email=?"
                    );
                    $check->execute([$email]);

                    if ($check->fetch()) {
                        $error = 'This recovery email is already registered.';
                    } else {
                        $sent = request_admin_otp(
                            $pdo,
                            OWNER_ADMIN_ID,
                            $email,
                            'owner_recovery'
                        );

                        if ($sent) {
                            $_SESSION['pending_recovery_email'] = $email;
                            $success = 'OTP sent to the recovery email.';
                        } else {
                            $error = 'OTP could not be sent. Please wait and try again.';
                        }
                    }
                }
            }
        }

        elseif ($action === 'verify_recovery_otp') {
            $email = $_SESSION['pending_recovery_email'] ?? '';
            $otp = trim($_POST['otp'] ?? '');

            if (!$isOwner || !$email) {
                $error = 'Please request a recovery email OTP first.';
            } else {
                $result = verify_admin_otp(
                    $pdo,
                    $email,
                    'owner_recovery',
                    $otp
                );

                if (
                    !empty($result['success']) &&
                    (int)$result['admin_id'] === OWNER_ADMIN_ID
                ) {
                    try {
                        $insert = $pdo->prepare(
                            "INSERT INTO owner_recovery_emails (email, verified_at)
                             VALUES (?, NOW())"
                        );
                        $insert->execute([$email]);

                        unset($_SESSION['pending_recovery_email']);
                        $success = 'Recovery email verified and added successfully.';
                    } catch (Throwable $e) {
                        $error = 'This email may already be registered.';
                    }
                } else {
                    $error = 'Invalid or expired OTP.';
                }
            }
        }

        elseif ($action === 'remove_recovery_email') {
            if (!$isOwner) {
                $error = 'Only Owner can remove recovery emails.';
            } else {
                $recoveryId = (int)($_POST['recovery_id'] ?? 0);

                $delete = $pdo->prepare(
                    "DELETE FROM owner_recovery_emails WHERE id=?"
                );
                $delete->execute([$recoveryId]);

                $success = $delete->rowCount()
                    ? 'Recovery email removed successfully.'
                    : 'Recovery email not found.';
            }
        }
    }

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id=?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
}

$ownerEmailVerified = $isOwner &&
    ($admin['email'] ?? '') === PERMANENT_OWNER_EMAIL &&
    !empty($admin['email_verified_at']);

$recoveryEmails = [];
if ($isOwner) {
    try {
        $recoveryEmails = $pdo->query(
            "SELECT id,email,verified_at,created_at
             FROM owner_recovery_emails ORDER BY id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $error = 'Could not load recovery email list.';
    }
}

function mask_email(string $email): string {
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) return '***';

    $name = $parts[0];
    $masked = strlen($name) <= 2
        ? substr($name, 0, 1) . '***'
        : substr($name, 0, 3) . '****' . substr($name, -1);

    return $masked . '@' . $parts[1];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Profile | Imtiyaz Sir Notes</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f2f5fa;font-family:Arial,sans-serif;color:#20304a}
header{background:#0756c9;color:white;padding:20px}
header a{color:white;text-decoration:none}
main{max-width:700px;margin:30px auto;padding:15px}
.card{background:white;padding:25px;border-radius:13px;box-shadow:0 4px 15px #0001;margin-bottom:18px}
input{width:100%;padding:13px;margin:8px 0 18px;border:1px solid #ccd5e2;border-radius:7px}
button{background:#0756c9;color:white;border:0;padding:13px 20px;border-radius:7px;font-size:14px;cursor:pointer}
button.danger{background:#c62828}
.success{color:green}.error{color:#c22}
small{color:#667}
.owner{border:2px solid #1769ff}
.owner-top{display:flex;justify-content:space-between;gap:10px;align-items:center}
.status{display:inline-block;padding:6px 10px;border-radius:20px;background:#e4f8eb;color:#168044;font-size:12px;font-weight:bold}
.unverified{background:#fff1d9;color:#9b6500}
.email-row{padding:14px 0;border-bottom:1px solid #e8edf4;display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}
.email-row:last-child{border-bottom:0}
.email-row form{margin:0}
.email-row button{padding:9px 13px}
</style>
</head>
<body>
<header>
<h2>Admin Profile</h2>
<a href="dashboard.php">← Back to Dashboard</a>
</header>

<main>

<?php if ($success): ?>
<p class="success"><?=pe($success)?></p>
<?php endif; ?>

<?php if ($error): ?>
<p class="error"><?=pe($error)?></p>
<?php endif; ?>

<?php if ($isOwner): ?>
<div class="card owner" id="owner-details">
    <div class="owner-top">
        <h2>👑 Owner Details</h2>
        <span class="status">OWNER</span>
    </div>

    <h3>Mujeeb Soudagar</h3>
    <p><strong>Permanent Email:</strong>
        <?=pe(mask_email(PERMANENT_OWNER_EMAIL))?>
    </p>

    <p>
        <span class="status <?= $ownerEmailVerified ? '' : 'unverified' ?>">
            <?= $ownerEmailVerified ? '✓ Verified' : 'Not Verified' ?>
        </span>
    </p>

    <p><small>
        Verification date:
        <?= $ownerEmailVerified
            ? pe($admin['email_verified_at'])
            : 'Not verified yet' ?>
    </small></p>

    <?php if (!$ownerEmailVerified): ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?=pe($_SESSION['profile_csrf'])?>">
        <input type="hidden" name="action" value="send_owner_otp">
        <button type="submit">Send Owner Email OTP</button>
    </form>

    <?php if (!empty($_SESSION['pending_owner_email'])): ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?=pe($_SESSION['profile_csrf'])?>">
        <input type="hidden" name="action" value="verify_owner_otp">
        <label>Enter Owner Email OTP</label>
        <input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
        <button type="submit">Verify Permanent Email</button>
    </form>
    <?php endif; ?>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Multi-Access / Recovery Emails</h2>
    <p><small>New recovery emails OTP verification ke baad hi add honge. Permanent Owner email is list se remove nahi ho sakta.</small></p>

    <form method="post">
        <input type="hidden" name="csrf" value="<?=pe($_SESSION['profile_csrf'])?>">
        <input type="hidden" name="action" value="send_recovery_otp">
        <label>Add Recovery Email</label>
        <input type="email" name="recovery_email" maxlength="254"
               placeholder="Enter another email address" required>
        <button type="submit">Send OTP</button>
    </form>

    <?php if (!empty($_SESSION['pending_recovery_email'])): ?>
    <hr>
    <p>OTP sent to: <strong><?=pe($_SESSION['pending_recovery_email'])?></strong></p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?=pe($_SESSION['profile_csrf'])?>">
        <input type="hidden" name="action" value="verify_recovery_otp">
        <label>Enter 6-digit OTP</label>
        <input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
        <button type="submit">Verify and Add Email</button>
    </form>
    <?php endif; ?>

    <hr>
    <h3>Registered Recovery Emails</h3>

    <?php if (!$recoveryEmails): ?>
        <p><small>No additional recovery emails registered.</small></p>
    <?php else: ?>
        <?php foreach ($recoveryEmails as $recovery): ?>
        <div class="email-row">
            <div>
                <strong><?=pe($recovery['email'])?></strong><br>
                <small>Verified: <?=pe($recovery['verified_at'] ?? '')?></small>
            </div>

            <form method="post" onsubmit="return confirm('Remove this recovery email?')">
                <input type="hidden" name="csrf" value="<?=pe($_SESSION['profile_csrf'])?>">
                <input type="hidden" name="action" value="remove_recovery_email">
                <input type="hidden" name="recovery_id" value="<?= (int)$recovery['id'] ?>">
                <button type="submit" class="danger">Remove</button>
            </form>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
<h2>Account Settings</h2>
<form method="post">
<input type="hidden" name="csrf" value="<?=pe($_SESSION['profile_csrf'])?>">
<input type="hidden" name="action" value="save_profile">

<label>Username</label>
<input name="username" maxlength="100" value="<?=pe($admin['username'])?>" required>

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

<?php if ($isOwner): ?>
<p><?=pe(PERMANENT_OWNER_EMAIL)?></p>
<p><small>Permanent Owner email. It cannot be changed from this form.</small></p>
<?php else: ?>
<p><?=pe($admin['email'] ?? 'No email registered')?></p>
<p><small><?=!empty($admin['email_verified_at']) ? 'Email verified' : 'Email not verified'?></small></p>

<form method="post">
<input type="hidden" name="csrf" value="<?=pe($_SESSION['profile_csrf'])?>">
<input type="hidden" name="action" value="send_email_otp">
<label>New Email Address</label>
<input type="email" name="email" maxlength="254" placeholder="Enter email address" required>
<button type="submit">Send Verification OTP</button>
</form>

<?php if (!empty($_SESSION['profile_pending_email'])): ?>
<hr>
<p>OTP sent to: <strong><?=pe($_SESSION['profile_pending_email'])?></strong></p>
<form method="post">
<input type="hidden" name="csrf" value="<?=pe($_SESSION['profile_csrf'])?>">
<input type="hidden" name="action" value="verify_email_otp">
<label>Enter 6-digit OTP</label>
<input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
<button type="submit">Verify Email</button>
</form>
<?php endif; ?>
<?php endif; ?>
</div>

</main>
</body>
</html>

<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/database.php';

$adminId = (int)$_SESSION['admin_id'];

if (empty($_SESSION['mobile_csrf'])) {
    $_SESSION['mobile_csrf'] = bin2hex(random_bytes(32));
}

$stmt = $pdo->prepare("SELECT username, phone_e164, phone_verified_at FROM admins WHERE id=?");
$stmt->execute([$adminId]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    http_response_code(403);
    exit('Admin account not found.');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['mobile_csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid request. Reload the page.');
    }

    if ($admin['phone_verified_at']) {
        $error = 'Verified mobile number cannot be changed here. Re-verification is required.';
    } else {
        $phone = preg_replace('/[\s()-]/', '', trim($_POST['phone'] ?? ''));

        if (preg_match('/^[6-9][0-9]{9}$/', $phone)) {
            $phone = '+91' . $phone;
        } elseif (!preg_match('/^\+91[6-9][0-9]{9}$/', $phone)) {
            $error = 'Enter a valid Indian 10-digit mobile number.';
        }

        if ($error === '') {
            try {
                $stmt = $pdo->prepare(
                    "UPDATE admins SET phone_e164=? WHERE id=? AND phone_verified_at IS NULL"
                );
                $stmt->execute([$phone, $adminId]);
                $success = 'Mobile number saved. OTP verification is still pending.';
                $admin['phone_e164'] = $phone;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'This mobile number is already registered with another admin.';
                } else {
                    error_log('Admin mobile registration failed: ' . $e->getMessage());
                    $error = 'Could not save mobile number. Please try again.';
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
<title>Admin Mobile Security</title>
<style>
body{font-family:Arial,sans-serif;background:#f3f6fb;margin:0;padding:18px;color:#172033}
.box{max-width:520px;margin:35px auto;background:white;padding:24px;border-radius:14px}
input{width:100%;box-sizing:border-box;padding:13px;border:1px solid #ccd4e0;border-radius:8px;margin:10px 0 18px}
button,a{display:inline-block;padding:12px 18px;border:0;border-radius:8px;background:#0756c9;color:white;text-decoration:none}
.msg{padding:12px;border-radius:8px;background:#e5f8e9;color:#176b2c}
.err{padding:12px;border-radius:8px;background:#ffe9e9;color:#a00}
small{color:#687386}
</style>
</head>
<body>
<div class="box">
<h2>Admin Mobile Security</h2>
<p>Admin: <strong><?= htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8') ?></strong></p>

<?php if ($success): ?><p class="msg"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php if ($error): ?><p class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

<?php if ($admin['phone_verified_at']): ?>
    <p class="msg">Mobile number verified.</p>
    <p>Registered number: <?= htmlspecialchars($admin['phone_e164'], ENT_QUOTES, 'UTF-8') ?></p>
<?php else: ?>
    <p>Register your personal mobile number for future OTP login verification.</p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['mobile_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <label for="phone">Mobile number</label>
        <input id="phone" name="phone" type="tel" inputmode="numeric"
               maxlength="16" required
               placeholder="10-digit Indian mobile number"
               value="<?= htmlspecialchars($admin['phone_e164'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <small>Enter 10 digits or a number starting with +91.</small><br><br>
        <button type="submit">Save Mobile Number</button>
    </form>
    <p class="err">Not verified yet. OTP login is not active until SMS verification is implemented.</p>
<?php endif; ?>

<p><a href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>

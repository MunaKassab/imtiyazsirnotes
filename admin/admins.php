<?php
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/otp-service.php';

require_admin();

define('OWNER_ADMIN_ID', 1);

if ((int)$_SESSION['admin_id'] !== OWNER_ADMIN_ID) {
    http_response_code(403);
    exit(<<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#030907">
<title>403 | Access Denied</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;background:#020805;color:#eafff1;
font-family:Arial,sans-serif;display:grid;place-items:center;
overflow:hidden;padding:22px}
#matrix{position:fixed;inset:0;width:100%;height:100%;opacity:.30;z-index:0}
body:after{content:"";position:fixed;inset:0;pointer-events:none;z-index:1;
background:radial-gradient(ellipse at center,transparent 5%,#020805 100%)}
.scan{position:fixed;z-index:2;left:0;right:0;height:2px;top:-5px;
background:linear-gradient(90deg,transparent,#35ff91,transparent);
box-shadow:0 0 18px #35ff91;animation:scan 5s linear infinite;pointer-events:none}
@keyframes scan{to{top:105%}}
.card{position:relative;z-index:3;width:100%;max-width:470px;
padding:34px 25px;border:1px solid #1b7548;border-radius:22px;
background:rgba(5,19,13,.91);box-shadow:0 0 35px #00ff7130, inset 0 0 25px #00ff7108;
text-align:center;backdrop-filter:blur(10px);animation:appear .9s ease both}
@keyframes appear{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:translateY(0)}}
.status{font-size:11px;letter-spacing:2px;color:#54ff9b}
.dot{display:inline-block;width:7px;height:7px;border-radius:50%;
background:#45ff91;box-shadow:0 0 10px #45ff91;margin-right:7px}
.shield{width:76px;height:76px;margin:22px auto 12px;border:1px solid #35d980;
border-radius:50%;display:grid;place-items:center;color:#5aff9b;font-size:38px;
box-shadow:0 0 25px #20ff8030;animation:pulse 2.5s ease-in-out infinite}
@keyframes pulse{50%{box-shadow:0 0 35px #20ff8070;transform:scale(1.04)}}
h1{font-size:clamp(28px,8vw,39px);margin:8px 0;color:#ff637c;
text-shadow:2px 0 #00ff99,-2px 0 #ff365f;animation:glitch 4s infinite}
@keyframes glitch{0%,94%,100%{transform:translate(0)}95%{transform:translate(2px,-1px)}
97%{transform:translate(-2px,1px)}}
h2{font-size:20px;margin:12px 0;color:#fff}
.desc{font-size:14px;line-height:1.7;color:#b3c9bb;margin:0 auto 18px}
.tag{display:inline-block;padding:8px 14px;border:1px solid #278d59;
border-radius:30px;color:#63ffa5;font-size:10px;letter-spacing:1.5px}
.contact{margin-top:26px;padding:22px 14px;border:1px solid #205a3b;
border-radius:15px;background:rgba(11,49,29,.55);animation:appear 1.5s ease both}
.small{font-size:10px;letter-spacing:2px;color:#70e9a2}
.contact h2{font-size:19px;margin:10px 0 5px}
.help{font-size:12px;color:#a7c5b2;margin:0 0 19px}
.line{height:1px;background:linear-gradient(90deg,transparent,#318653,transparent)}
.name{font-size:clamp(22px,6vw,27px);font-weight:700;margin:13px 0 8px;color:#fff}
.role{display:inline-block;padding:7px 13px;border-radius:20px;
background:#123d28;color:#8bffb8;font-size:12px}
.footer{margin-top:23px;color:#68977b;font-size:10px;letter-spacing:1.5px}
@media(max-width:380px){.card{padding:27px 17px}.contact{padding:19px 10px}}
@media(prefers-reduced-motion:reduce){*,*:before,*:after{animation:none!important;scroll-behavior:auto!important}}
</style>
</head>
<body>
<canvas id="matrix" aria-hidden="true"></canvas>
<div class="scan" aria-hidden="true"></div>
<main class="card">
  <div class="status"><span class="dot"></span> SYSTEM SECURITY ACTIVE</div>
  <div class="shield" aria-hidden="true">⛨</div>
  <h1>403 — ACCESS DENIED</h1>
  <h2>Access Restricted</h2>
  <p class="desc">Only the Owner can manage Admin accounts.</p>
  <div class="tag">🔒 OWNER ACCESS ONLY</div>
  <section class="contact">
    <div class="small">NEED ACCESS?</div>
    <h2>Contact Our Developer</h2>
    <p class="help">For access permissions or assistance</p>
    <div class="line"></div>
    <div class="small" style="margin-top:17px">DEVELOPED BY</div>
    <div class="name">Mujeeb Soudagar</div>
    <div class="role">👨‍💻 Developer</div>
  </section>
  <div class="footer">IMTIYAZ SIR NOTES · SECURITY SYSTEM</div>
</main>
<script>
(()=>{
 const c=document.getElementById('matrix'),ctx=c.getContext('2d');
 const chars='01ABCDEFGHIJKLMNOPQRSTUVWXYZ{}[]<>/アイウエオカキクケコ';
 let drops=[],font=14,cols=0;
 function resize(){
   const d=Math.min(window.devicePixelRatio||1,2);
   c.width=innerWidth*d;c.height=innerHeight*d;
   c.style.width=innerWidth+'px';c.style.height=innerHeight+'px';
   ctx.setTransform(d,0,0,d,0,0);
   cols=Math.ceil(innerWidth/font);
   drops=Array.from({length:cols},()=>Math.random()*-innerHeight/font);
 }
 function draw(){
   ctx.fillStyle='rgba(2,8,5,.10)';
   ctx.fillRect(0,0,innerWidth,innerHeight);
   ctx.fillStyle='#36ff87';ctx.font=font+'px monospace';
   for(let i=0;i<drops.length;i++){
     const ch=chars[Math.floor(Math.random()*chars.length)];
     ctx.fillText(ch,i*font,drops[i]*font);
     if(drops[i]*font>innerHeight&&Math.random()>.975)drops[i]=0;
     drops[i]+=.55+Math.random()*.35;
   }
   requestAnimationFrame(draw);
 }
 if(!matchMedia('(prefers-reduced-motion: reduce)').matches){
   resize();addEventListener('resize',resize);draw();
 }
})();
</script>
</body>
</html>
HTML);
}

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
                $error = 'Invalid username.';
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
        } elseif ($action === 'verify_otp' && $stage === 'otp') {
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
                        (username, password, email, email_verified_at, status)
                        VALUES (?, ?, ?, NOW(), 'active')"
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
        } elseif ($action === 'cancel_registration') {
            unset(
                $_SESSION['register_username'],
                $_SESSION['register_email'],
                $_SESSION['register_password'],
                $_SESSION['register_stage']
            );
            $stage = 'form';
        } elseif ($action === 'delete') {
            $deleteId = (int)($_POST['admin_id'] ?? 0);

            if ($deleteId === OWNER_ADMIN_ID) {
                $error = 'Owner account cannot be deleted.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
                $stmt->execute([$deleteId]);

                $success = $stmt->rowCount()
                    ? 'Admin account deleted.'
                    : 'Admin account not found.';
            }
        } elseif ($action === 'change_status') {
            $targetId = (int)($_POST['admin_id'] ?? 0);
            $newStatus = $_POST['status'] ?? '';

            if ($targetId === OWNER_ADMIN_ID) {
                $error = 'Owner account cannot be suspended.';
            } elseif (!in_array($newStatus, ['active', 'suspended'], true)) {
                $error = 'Invalid account status.';
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE admins SET status = ? WHERE id = ?"
                );
                $stmt->execute([$newStatus, $targetId]);

                $success = $stmt->rowCount()
                    ? 'Admin status updated.'
                    : 'No change made or Admin not found.';
            }
        }
    }
}

$admins = $pdo->query(
    "SELECT id, username, email, email_verified_at, created_at, status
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
button{padding:10px 13px;border:0;border-radius:7px;background:#0756c9;color:white;cursor:pointer}
button.delete{background:#c62828}
button.suspend{background:#e68a00}
button.activate{background:#16834a}
.success{color:green}
.error{color:#c22}
.admin{border-top:1px solid #eee;padding:14px 0;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
small{color:#667}
.badge{font-size:12px;padding:4px 8px;border-radius:5px;background:#e5f5e9;color:#16834a}
.badge.off{background:#ffe8e8;color:#c62828}
.actions{display:flex;gap:7px;flex-wrap:wrap}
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

<?php if ((int)$admin['id'] === OWNER_ADMIN_ID): ?>
<span class="badge">OWNER</span>
<?php endif; ?>

<?php if ((int)$admin['id'] === (int)$_SESSION['admin_id']): ?>
<small> — You (Logged in)</small>
<?php endif; ?>

<br><small><?= h($admin['email'] ?? 'No email') ?></small>
<br><small><?= !empty($admin['email_verified_at']) ? 'Email verified' : 'Email not verified' ?></small>
<br><small>Created: <?= h($admin['created_at']) ?></small>
<br><small>Status:
<?php if (($admin['status'] ?? 'active') === 'active'): ?>
<span class="badge">Active</span>
<?php else: ?>
<span class="badge off">Suspended</span>
<?php endif; ?>
</small>
</div>

<?php if ((int)$admin['id'] !== OWNER_ADMIN_ID): ?>
<div class="actions">
<form method="post">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="change_status">
<input type="hidden" name="admin_id" value="<?= (int)$admin['id'] ?>">

<?php if (($admin['status'] ?? 'active') === 'active'): ?>
<input type="hidden" name="status" value="suspended">
<button class="suspend" type="submit">Suspend</button>
<?php else: ?>
<input type="hidden" name="status" value="active">
<button class="activate" type="submit">Activate</button>
<?php endif; ?>
</form>

<form method="post" onsubmit="return confirm('Are you sure you want to delete this Admin?')">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="admin_id" value="<?= (int)$admin['id'] ?>">
<button class="delete" type="submit">Delete</button>
</form>
</div>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
</main>
</body>
</html>

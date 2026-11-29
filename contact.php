<?php
require_once __DIR__ . "/backend/visitor-tracker.php";
require_once __DIR__ . '/backend/functions.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        $error = 'Please enter valid details.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO messages (name,email,message) VALUES (?,?,?)");
        $stmt->execute([$name,$email,$message]);
        $success = 'Your message has been sent successfully.';
    }
}

$page = get_page('contact');
$siteName = get_setting('site_name', 'Imtiyaz Sir Notes');
$title = $page['page_title'] ?? 'Contact Us';
$content = $page['page_content'] ?? 'Contact us for help and information.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - <?= e($siteName) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial;background:#f4f7fc;color:#20304a}
header,footer{background:#0756c9;color:white;padding:20px}
header a{color:white}main{max-width:800px;margin:30px auto;padding:16px}
article,.formbox{background:white;padding:24px;border-radius:12px;margin-bottom:20px}
input,textarea{width:100%;padding:13px;margin:8px 0 15px;border:1px solid #ccd5e2;border-radius:7px;font:inherit}
button{background:#0756c9;color:white;border:0;padding:13px 22px;border-radius:7px;font-size:16px}
.success{color:green}.error{color:#c22}
</style>
<link rel="stylesheet" href="includes/theme.css">
<style>
:root {
--site-primary: <?= htmlspecialchars(get_setting("primary_color", "#0756c9"), ENT_QUOTES, "UTF-8") ?>;
--site-secondary: <?= htmlspecialchars(get_setting("secondary_color", "#1689ed"), ENT_QUOTES, "UTF-8") ?>;
}
header { background: var(--primary) !important; }
h1,h2,h3 { color: var(--primary); }
.btn,button { background: var(--primary); }
</style>
</head>
<body>
<header><strong><?= e($siteName) ?></strong> | <a href="index.php">Home</a></header>
<?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
<main>
<article>
<h1><?= e($title) ?></h1>
<?= nl2br(e($content)) ?>
</article>
<div class="formbox">
<h2>Send Us a Message</h2>
<?php if ($success): ?><p class="success"><?= e($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<form method="post">
<label>Your Name</label>
<input name="name" maxlength="150" required>
<label>Email Address</label>
<input type="email" name="email" maxlength="190" required>
<label>Your Message</label>
<textarea name="message" rows="5" required></textarea>
<button type="submit">Send Message</button>
</form>
</div>
</main>
<footer><?= e(get_setting('footer_text','All Rights Reserved.')) ?></footer>
<script src="/button-sound.js" defer></script>
</body>
</html>

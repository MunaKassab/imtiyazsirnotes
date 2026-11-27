<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/functions.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'site_name', 'tagline', 'hero_title',
        'hero_description', 'footer_text',
        'primary_color', 'secondary_color'
    ];

    foreach ($fields as $field) {
        $value = trim($_POST[$field] ?? '');
        if (in_array($field, ['primary_color','secondary_color'], true)) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                $error = 'Please select valid theme colors.';
                break;
            }
        }
        update_setting($field, $value);
    }

    if (!$error) {
        foreach (['logo' => 'site_logo', 'favicon' => 'site_favicon'] as $input => $setting) {
            if (!isset($_FILES[$input]) || $_FILES[$input]['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $file = $_FILES[$input];
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
                $error = 'Image upload failed or file is larger than 3 MB.';
                break;
            }

            $info = @getimagesize($file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!$info || !isset($allowed[$info['mime']])) {
                $error = 'Only JPG, PNG and WEBP images are allowed.';
                break;
            }

            $filename = $input . '_' . bin2hex(random_bytes(12)) . '.' . $allowed[$info['mime']];
            $destination = __DIR__ . '/../uploads/images/' . $filename;

            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                $error = 'Could not save uploaded image.';
                break;
            }

            update_setting($setting, 'uploads/images/' . $filename);
        }
    }

    if (!$error) {
        $success = 'Website settings saved successfully.';
    }
}

$siteName = get_setting('site_name', 'Imtiyaz Sir Notes');
$tagline = get_setting('tagline', 'Your Learning Partner');
$heroTitle = get_setting('hero_title', 'Welcome to Imtiyaz Sir Notes');
$heroDescription = get_setting('hero_description', '');
$footerText = get_setting('footer_text', 'All Rights Reserved.');
$primary = get_setting('primary_color', '#0756c9');
$secondary = get_setting('secondary_color', '#1689ed');
$logo = get_setting('site_logo', '');
$favicon = get_setting('site_favicon', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Website Settings</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f2f5fa;font-family:Arial;color:#20304a}
header{background:#0756c9;color:white;padding:20px}header a{color:white}
main{max-width:750px;margin:25px auto;padding:15px}
.card{background:white;padding:24px;border-radius:12px}
input,textarea{width:100%;padding:12px;margin:7px 0 17px;border:1px solid #ccd5e2;border-radius:7px}
input[type=color]{height:48px;padding:4px}
input[type=file]{border:0;padding:8px}
button{background:#0756c9;color:white;border:0;padding:13px 20px;border-radius:7px}
img{max-width:150px;max-height:90px;object-fit:contain;display:block;margin:10px 0}
.success{color:green}.error{color:#c22}
</style>
</head>
<body>
<header>
<h2>Website Customization</h2>
<a href="dashboard.php">← Dashboard</a>
</header>
<main><div class="card">
<?php if ($success): ?><p class="success"><?= e($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>

<form method="post" enctype="multipart/form-data">
<label>Website Name</label>
<input name="site_name" value="<?= e($siteName) ?>" required>

<label>Tagline</label>
<input name="tagline" value="<?= e($tagline) ?>">

<label>Homepage Heading</label>
<input name="hero_title" value="<?= e($heroTitle) ?>">

<label>Homepage Description</label>
<textarea name="hero_description" rows="3"><?= e($heroDescription) ?></textarea>

<label>Footer Text</label>
<input name="footer_text" value="<?= e($footerText) ?>">

<hr>
<h3>Logo</h3>
<?php if ($logo): ?><img src="../<?= e($logo) ?>" alt="Current logo"><?php endif; ?>
<input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
<small>JPG, PNG or WEBP. Maximum 3 MB.</small>

<h3>Favicon</h3>
<?php if ($favicon): ?><img src="../<?= e($favicon) ?>" alt="Current favicon"><?php endif; ?>
<input type="file" name="favicon" accept="image/png,image/jpeg,image/webp">
<small>Square PNG recommended. Maximum 3 MB.</small>

<hr>
<h3>Website Theme Colors</h3>
<label>Primary Color</label>
<input type="color" name="primary_color" value="<?= e($primary) ?>">

<label>Secondary Color</label>
<input type="color" name="secondary_color" value="<?= e($secondary) ?>">

<button type="submit">Save Website Settings</button>
</form>
</div></main>
</body>
</html>

<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['csrf_settings'])) {
    $_SESSION['csrf_settings'] = bin2hex(random_bytes(32));
}

$fields = [
    'site_name', 'tagline', 'hero_title', 'hero_description',
    'footer_text', 'contact_email', 'contact_phone',
    'contact_address', 'whatsapp_number',
    'facebook_url', 'instagram_url', 'youtube_url',
    'primary_color', 'secondary_color',
    'pdf_watermark_enabled', 'pdf_watermark_text',
    'pdf_watermark_font_size', 'pdf_watermark_text_color',
    'pdf_watermark_bottom_margin'
];

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_settings'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please refresh the page.';
    } else {
        $values = [];

        foreach ($fields as $field) {
            $values[$field] = trim($_POST[$field] ?? '');
        }

        $values['pdf_watermark_enabled'] =
            isset($_POST['pdf_watermark_enabled']) ? '1' : '0';

        if (
            $values['pdf_watermark_text'] === '' || strlen($values['pdf_watermark_text']) > 100 ||
            !ctype_digit($values['pdf_watermark_font_size']) ||
            (int)$values['pdf_watermark_font_size'] < 8 ||
            (int)$values['pdf_watermark_font_size'] > 18 ||
            !preg_match('/^#[0-9a-fA-F]{6}$/', $values['pdf_watermark_text_color']) ||
            !ctype_digit($values['pdf_watermark_bottom_margin']) ||
            (int)$values['pdf_watermark_bottom_margin'] < 3 ||
            (int)$values['pdf_watermark_bottom_margin'] > 25
        ) {
            $error = 'Invalid PDF watermark settings.';
        } elseif ($values['site_name'] === '') {
            $error = 'Website name is required.';
        } elseif (
            !preg_match('/^#[0-9a-fA-F]{6}$/', $values['primary_color']) ||
            !preg_match('/^#[0-9a-fA-F]{6}$/', $values['secondary_color'])
        ) {
            $error = 'Please select valid theme colors.';
        } elseif (
            $values['contact_email'] !== '' &&
            !filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL)
        ) {
            $error = 'Please enter a valid contact email.';
        } else {
            foreach (['facebook_url', 'instagram_url', 'youtube_url'] as $urlField) {
                if ($values[$urlField] !== '' &&
                    (!filter_var($values[$urlField], FILTER_VALIDATE_URL) ||
                     !in_array(parse_url($values[$urlField], PHP_URL_SCHEME), ['http', 'https'], true))) {
                    $error = 'Please enter valid social media links.';
                    break;
                }
            }
        }

        if (!$error) {
            try {
                foreach ($values as $key => $value) {
                    update_setting($key, $value);
                }

                $uploadDir = __DIR__ . '/../uploads/images/';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                    throw new RuntimeException('Upload directory could not be created.');
                }

                foreach (['logo' => 'site_logo', 'favicon' => 'site_favicon'] as $input => $setting) {
                    if (!isset($_FILES[$input]) || $_FILES[$input]['error'] === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }

                    $file = $_FILES[$input];

                    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
                        throw new RuntimeException('Image upload failed or file is larger than 3 MB.');
                    }

                    $info = @getimagesize($file['tmp_name']);
                    $allowed = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!$info || !isset($allowed[$info['mime']])) {
                        throw new RuntimeException('Only JPG, PNG and WEBP images are allowed.');
                    }

                    if ($input === 'favicon' && $info[0] !== $info[1]) {
                        throw new RuntimeException('Favicon must be a square image.');
                    }

                    $filename = $input . '_' . bin2hex(random_bytes(12)) . '.' . $allowed[$info['mime']];
                    $destination = $uploadDir . $filename;

                    if (!move_uploaded_file($file['tmp_name'], $destination)) {
                        throw new RuntimeException('Could not save uploaded image.');
                    }

                    update_setting($setting, 'uploads/images/' . $filename);
                }

                $success = 'Website settings saved successfully.';
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
    }
}

$defaults = [
    'site_name' => 'Imtiyaz Sir Notes',
    'tagline' => 'Your Learning Partner',
    'hero_title' => 'Welcome to Imtiyaz Sir Notes',
    'hero_description' => '',
    'footer_text' => 'All Rights Reserved.',
    'contact_email' => '',
    'contact_phone' => '',
    'contact_address' => '',
    'whatsapp_number' => '',
    'facebook_url' => '',
    'instagram_url' => '',
    'youtube_url' => '',
    'primary_color' => '#0756c9',
    'secondary_color' => '#1689ed',
    'pdf_watermark_enabled' => '1',
    'pdf_watermark_text' => 'Imtiyaz Sir Notes',
    'pdf_watermark_font_size' => '12',
    'pdf_watermark_text_color' => '#0756c9',
    'pdf_watermark_bottom_margin' => '5',
    'site_logo' => '',
    'site_favicon' => ''
];

$s = [];
foreach ($defaults as $key => $default) {
    $s[$key] = get_setting($key, $default);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Website Settings</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f2f5fa;font-family:Arial;color:#20304a}
header{background:#0756c9;color:white;padding:18px}
header a{color:white;text-decoration:none}
main{max-width:850px;margin:24px auto;padding:14px}
.card{background:white;padding:22px;border-radius:12px;box-shadow:0 3px 14px #0001}
h3{color:#0756c9;margin-top:25px}
label{display:block;font-weight:bold;margin-top:14px}
input,textarea{width:100%;padding:12px;margin:7px 0;border:1px solid #ccd5e2;border-radius:7px;font-size:15px}
input[type=color]{height:48px;padding:4px}
input[type=file]{border:0}
button{background:#0756c9;color:white;border:0;padding:14px 20px;border-radius:7px;font-size:16px;width:100%;margin-top:20px}
img{max-width:150px;max-height:90px;object-fit:contain;display:block;margin:10px 0}
.success{color:green}.error{color:#c22}
small{color:#68778d}
</style>
</head>
<body>
<header>
<h2>⚙️ Website Settings</h2>
<a href="dashboard.php">← Back to Dashboard</a>
</header>
<main>
<div class="card">
<?php if ($success): ?><p class="success"><?= e($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>

<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_settings']) ?>">

<h3>Website Information</h3>
<label>Website Name</label>
<input name="site_name" value="<?= e($s['site_name']) ?>" required>

<label>Tagline</label>
<input name="tagline" value="<?= e($s['tagline']) ?>">

<label>Homepage Heading</label>
<input name="hero_title" value="<?= e($s['hero_title']) ?>">

<label>Homepage Description</label>
<textarea name="hero_description" rows="3"><?= e($s['hero_description']) ?></textarea>

<h3>Contact Information</h3>
<label>Contact Email</label>
<input type="email" name="contact_email" value="<?= e($s['contact_email']) ?>">

<label>Phone Number</label>
<input type="tel" name="contact_phone" value="<?= e($s['contact_phone']) ?>">

<label>WhatsApp Number (with country code)</label>
<input type="tel" name="whatsapp_number" value="<?= e($s['whatsapp_number']) ?>" placeholder="91XXXXXXXXXX">

<label>Address</label>
<textarea name="contact_address" rows="2"><?= e($s['contact_address']) ?></textarea>

<h3>Social Media Links</h3>
<label>Facebook URL</label>
<input type="url" name="facebook_url" value="<?= e($s['facebook_url']) ?>">

<label>Instagram URL</label>
<input type="url" name="instagram_url" value="<?= e($s['instagram_url']) ?>">

<label>YouTube URL</label>
<input type="url" name="youtube_url" value="<?= e($s['youtube_url']) ?>">

<h3>Footer</h3>
<label>Footer Text</label>
<input name="footer_text" value="<?= e($s['footer_text']) ?>">

<h3>Logo</h3>
<?php if ($s['site_logo']): ?><img src="../<?= e($s['site_logo']) ?>" alt="Current logo"><?php endif; ?>
<input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
<small>JPG, PNG or WEBP. Maximum 3 MB.</small>

<h3>Favicon</h3>
<?php if ($s['site_favicon']): ?><img src="../<?= e($s['site_favicon']) ?>" alt="Current favicon"><?php endif; ?>
<input type="file" name="favicon" accept="image/png,image/jpeg,image/webp">
<small>Square image recommended. Maximum 3 MB.</small>

<h3>Website Theme Colors</h3>
<label>Primary Color</label>
<input type="color" name="primary_color" value="<?= e($s['primary_color']) ?>">

<label>Secondary Color</label>
<input type="color" name="secondary_color" value="<?= e($s['secondary_color']) ?>">

<h3>PDF Watermark Settings</h3>
<label>
<input type="checkbox" name="pdf_watermark_enabled" value="1"
style="width:auto" <?= $s['pdf_watermark_enabled'] === '1' ? 'checked' : '' ?>>
Enable watermark on every PDF page
</label>

<label>Watermark Text</label>
<input type="text" name="pdf_watermark_text" maxlength="100" value="<?= e($s['pdf_watermark_text']) ?>" required>

<label>Watermark Font Size (8–18)</label>
<input type="number" name="pdf_watermark_font_size" min="8" max="18"
value="<?= e($s['pdf_watermark_font_size']) ?>" required>

<label>Watermark Text Color</label>
<input type="color" name="pdf_watermark_text_color"
value="<?= e($s['pdf_watermark_text_color']) ?>">

<label>Bottom Margin (3–25 mm)</label>
<input type="number" name="pdf_watermark_bottom_margin" min="3" max="25"
value="<?= e($s['pdf_watermark_bottom_margin']) ?>" required>

<button type="submit">Save All Website Settings</button>
</form>
</div>
</main>
</body>
</html>

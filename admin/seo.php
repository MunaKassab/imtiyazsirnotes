<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/functions.php';

if (empty($_SESSION['seo_csrf'])) {
    $_SESSION['seo_csrf'] = bin2hex(random_bytes(32));
}

$fields = [
    'seo_title' => 160,
    'seo_description' => 500,
    'seo_keywords' => 500,
    'seo_author' => 150,
    'seo_canonical' => 500
];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['seo_csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid request. Reload the page.');
    }

    $robots = $_POST['seo_robots'] ?? 'index, follow';

    if (!in_array($robots, ['index, follow', 'noindex, follow', 'noindex, nofollow'], true)) {
        $error = 'Invalid robots policy.';
    }

    $canonical = trim($_POST['seo_canonical'] ?? '');
    if ($error === '' && $canonical !== '' &&
        (!filter_var($canonical, FILTER_VALIDATE_URL) ||
         !in_array(parse_url($canonical, PHP_URL_SCHEME), ['http', 'https'], true))) {
        $error = 'Enter a valid website base URL.';
    }

    $imagePath = get_setting('seo_image', '');

    if ($error === '' && !empty($_FILES['seo_image']['name'])) {
        $file = $_FILES['seo_image'];

        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
            $error = 'Image upload failed. Maximum size is 3 MB.';
        } else {
            $info = @getimagesize($file['tmp_name']);
            $mime = $info['mime'] ?? '';
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!$info || !isset($allowed[$mime])) {
                $error = 'Only JPG, PNG and WEBP images are allowed.';
            } else {
                $filename = 'seo-' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
                $destination = __DIR__ . '/../uploads/images/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $imagePath = 'uploads/images/' . $filename;
                } else {
                    $error = 'Could not save image.';
                }
            }
        }
    }

    if ($error === '') {
        foreach ($fields as $key => $limit) {
            $value = substr(trim($_POST[$key] ?? ''), 0, $limit);
            update_setting($key, $value);
        }

        update_setting('seo_robots', $robots);
        update_setting('seo_image', $imagePath);
        $success = 'SEO settings saved successfully.';
    }
}

function seo_input($key, $default = '') {
    return e(get_setting($key, $default));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SEO Manager</title>
<style>
body{font-family:Arial;background:#f3f6fb;padding:18px;color:#172033}
.wrap{max-width:750px;margin:auto;background:white;padding:22px;border-radius:14px}
input,textarea,select{width:100%;box-sizing:border-box;padding:12px;margin:8px 0 18px;border:1px solid #ccd4e0;border-radius:8px}
textarea{min-height:85px}
button,.back{background:#0756c9;color:white;padding:12px 18px;border:0;border-radius:8px;text-decoration:none;display:inline-block}
.msg{padding:12px;background:#e5f8e9;color:#176b2c}
.err{padding:12px;background:#ffe9e9;color:#a00}
img{max-width:100%;width:300px;border-radius:8px}
</style>
</head>
<body>
<div class="wrap">
<h2>SEO Manager</h2>
<?php if ($success): ?><p class="msg"><?= e($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>

<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= e($_SESSION['seo_csrf']) ?>">

<label>Google Site Title</label>
<input name="seo_title" maxlength="160" value="<?= seo_input('seo_title', 'Imtiyaz Sir Notes') ?>">

<label>Meta Description</label>
<textarea name="seo_description" maxlength="500"><?= seo_input('seo_description', 'Notes, study materials and PDFs for students.') ?></textarea>

<label>SEO Keywords</label>
<textarea name="seo_keywords" maxlength="500"><?= seo_input('seo_keywords') ?></textarea>

<label>Website Author</label>
<input name="seo_author" value="<?= seo_input('seo_author', 'Imtiyaz Sir') ?>">

<label>Website Base URL</label>
<input type="url" name="seo_canonical" value="<?= seo_input('seo_canonical') ?>" placeholder="https://yourdomain.com">
<small>Use your actual domain after hosting. Leave blank during localhost testing.</small>

<label>Social Sharing Image (JPG/PNG/WEBP, max 3 MB)</label>
<input type="file" name="seo_image" accept="image/jpeg,image/png,image/webp">
<?php if (get_setting('seo_image')): ?>
<p>Current image:</p>
<img src="../<?= e(get_setting('seo_image')) ?>" alt="SEO sharing image">
<?php endif; ?>

<label>Search Engine Visibility</label>
<select name="seo_robots">
<?php foreach (['index, follow','noindex, follow','noindex, nofollow'] as $option): ?>
<option value="<?= e($option) ?>" <?= get_setting('seo_robots', 'index, follow') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
</select>

<button type="submit">Save SEO Settings</button>
</form>
<p><a class="back" href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>

<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['csrf_theme'])) {
    $_SESSION['csrf_theme'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_theme'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Refresh the page.';
    } else {
        $enabled = isset($_POST['effects_enabled']) ? '1' : '0';
        $effect = $_POST['effect'] ?? 'none';
        $allowed = ['none', 'snow', 'stars', 'bubbles', 'custom'];

        if (!in_array($effect, $allowed, true)) {
            $error = 'Invalid animation selected.';
        } else {
            $css = $_POST['custom_css'] ?? '';
            $js = $_POST['custom_js'] ?? '';

            if (strlen($css) > 50000 || strlen($js) > 50000) {
                $error = 'Custom code must be under 50 KB each.';
            } else {
                update_setting('effects_enabled', $enabled);
                update_setting('theme_effect', $effect);
                update_setting('custom_css', $css);
                update_setting('custom_js', $js);
                $success = 'Theme settings saved successfully.';
            }
        }
    }
}

$enabled = get_setting('effects_enabled', '0');
$effect = get_setting('theme_effect', 'none');
$customCss = get_setting('custom_css', '');
$customJs = get_setting('custom_js', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Theme & Effects Manager</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f2f5fa;font-family:Arial;color:#20304a}
header{background:#0756c9;color:white;padding:18px}
header a{color:white;text-decoration:none}
main{max-width:850px;margin:22px auto;padding:14px}
.card{background:white;padding:20px;border-radius:12px;margin-bottom:16px;box-shadow:0 3px 14px #0001}
label{display:block;font-weight:bold;margin:14px 0 7px}
select,textarea{width:100%;padding:12px;border:1px solid #ccd5e2;border-radius:7px;font-size:15px}
textarea{min-height:160px;font-family:monospace}
button{background:#0756c9;color:white;border:0;padding:13px 18px;border-radius:7px;font-size:15px;cursor:pointer}
.preview{height:180px;border:1px solid #ccd5e2;border-radius:9px;overflow:hidden}
iframe{width:100%;height:100%;border:0}
.success{color:green}.error{color:#c22}
.note{background:#fff5d9;padding:12px;border-radius:8px;font-size:13px}
</style>
</head>
<body>
<header>
<h2>🎨 Theme & Effects Manager</h2>
<a href="dashboard.php">← Back to Dashboard</a>
</header>
<main>
<?php if ($success): ?><p class="success"><?= e($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>

<form method="post">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_theme']) ?>">

<div class="card">
<h3>Animation Controls</h3>
<label><input type="checkbox" name="effects_enabled" value="1" <?= $enabled === '1' ? 'checked' : '' ?>> Enable Theme Effects</label>

<label>Select Animation</label>
<select name="effect" id="effect">
<option value="none" <?= $effect === 'none' ? 'selected' : '' ?>>Normal Website</option>
<option value="snow" <?= $effect === 'snow' ? 'selected' : '' ?>>❄️ Snowfall</option>
<option value="stars" <?= $effect === 'stars' ? 'selected' : '' ?>>⭐ Falling Stars</option>
<option value="bubbles" <?= $effect === 'bubbles' ? 'selected' : '' ?>>🫧 Floating Bubbles</option>
<option value="custom" <?= $effect === 'custom' ? 'selected' : '' ?>>Custom Code</option>
</select>
</div>

<div class="card">
<h3>Custom CSS</h3>
<label>Write your CSS code</label>
<textarea name="custom_css" id="custom_css" placeholder="body { background: #f0f0f0; }"><?= e($customCss) ?></textarea>

<h3>Custom JavaScript</h3>
<label>Write your JavaScript code</label>
<textarea name="custom_js" id="custom_js" placeholder="console.log('My theme');"><?= e($customJs) ?></textarea>
<p class="note">Warning: Custom JavaScript website ke visitors ke browser mein run hoga. Sirf trusted code save karein. Preview iframe mein isolated rahega.</p>
<button type="button" onclick="previewCode()">Preview Custom Code</button>
</div>

<div class="card">
<h3>Live Preview</h3>
<div class="preview">
<iframe id="preview" sandbox="allow-scripts"></iframe>
</div>
</div>

<div class="card">
<button type="submit">Save Theme Settings</button>
</div>
</form>
</main>
<script>
function previewCode(){
 const css=document.getElementById('custom_css').value;
 const js=document.getElementById('custom_js').value;
 const safeCss=css.replace(/<\/style/gi,'<\\/style');
 const safeJs=js.replace(/<\/script/gi,'<\\/script');
 const html='<!doctype html><html><head><style>body{font-family:Arial;background:#f4f7fc;padding:20px}'+safeCss+'</style></head><body><h2>Theme Preview</h2><p>Your custom design preview appears here.</p><script>'+safeJs+'<\/script></body></html>';
 document.getElementById('preview').srcdoc=html;
}
previewCode();
</script>
</body>
</html>

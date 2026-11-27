<?php
require_once __DIR__ . '/../backend/functions.php';

$seoSiteName = get_setting('site_name', 'Imtiyaz Sir Notes');
$seoTitle = get_setting('seo_title', $seoSiteName);
$seoDescription = get_setting('seo_description', 'Notes, study materials and PDFs for students.');
$seoRobots = get_setting('seo_robots', 'index, follow');
$seoAuthor = get_setting('seo_author', 'Imtiyaz Sir');

if (!in_array($seoRobots, ['index, follow', 'noindex, follow', 'noindex, nofollow'], true)) {
    $seoRobots = 'index, follow';
}

$seoHost = $_SERVER['HTTP_HOST'] ?? '';
$seoPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$seoProtocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';

$seoCanonical = get_setting('seo_canonical', '');
if ($seoCanonical && filter_var($seoCanonical, FILTER_VALIDATE_URL)) {
    $seoCanonical = rtrim($seoCanonical, '/') . '/';
} else {
    $seoCanonical = $seoHost ? $seoProtocol . $seoHost . $seoPath : '';
}

$seoImage = get_setting('seo_image', '');
if ($seoImage && !preg_match('~^https?://~i', $seoImage)) {
    $seoImage = ($seoHost ? $seoProtocol . $seoHost : '') . '/' . ltrim($seoImage, '/');
}
?>
<title><?= e($seoTitle) ?></title>
<meta name="description" content="<?= e($seoDescription) ?>">
<meta name="robots" content="<?= e($seoRobots) ?>">
<meta name="author" content="<?= e($seoAuthor) ?>">
<?php if ($seoCanonical): ?>
<link rel="canonical" href="<?= e($seoCanonical) ?>">
<?php endif; ?>

<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($seoSiteName) ?>">
<meta property="og:title" content="<?= e($seoTitle) ?>">
<meta property="og:description" content="<?= e($seoDescription) ?>">
<?php if ($seoCanonical): ?>
<meta property="og:url" content="<?= e($seoCanonical) ?>">
<?php endif; ?>
<?php if ($seoImage): ?>
<meta property="og:image" content="<?= e($seoImage) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="<?= e($seoImage) ?>">
<?php else: ?>
<meta name="twitter:card" content="summary">
<?php endif; ?>
<meta name="twitter:title" content="<?= e($seoTitle) ?>">
<meta name="twitter:description" content="<?= e($seoDescription) ?>">

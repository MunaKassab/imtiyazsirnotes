
<?php
require_once __DIR__ . "/backend/visitor-tracker.php";
require_once __DIR__ . "/backend/functions.php";

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT chapters.*, subjects.name AS subject_name,
           subjects.id AS sid
    FROM chapters
    JOIN subjects ON subjects.id = chapters.subject_id
    WHERE chapters.id = ?
");
$stmt->execute([$id]);
$chapter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$chapter) {
    http_response_code(404);
    exit('Chapter not found.');
}

$stmt = $pdo->prepare("
    SELECT * FROM posts
    WHERE chapter_id = ? AND status = 'published'
    ORDER BY id DESC
");
$stmt->execute([$id]);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$siteName = get_setting('site_name', 'Imtiyaz Sir Notes');
$primary = get_setting('primary_color', '#0756c9');
$secondary = get_setting('secondary_color', '#1689ed');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once __DIR__ . "/includes/seo-meta.php"; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($chapter['name']) ?> - <?= e($siteName) ?></title>

    <link rel="stylesheet" href="includes/theme.css">

    <style>
        :root {
            --site-primary: <?= htmlspecialchars($primary, ENT_QUOTES, 'UTF-8') ?>;
            --site-secondary: <?= htmlspecialchars($secondary, ENT_QUOTES, 'UTF-8') ?>;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f4f7fc;
            font-family: Arial, sans-serif;
            color: #20304a;
        }

        .chapter-header {
            background: var(--primary);
            color: white;
            padding: 18px 5%;
        }

        .chapter-header a {
            color: white;
            text-decoration: none;
        }

        .chapter-main {
            max-width: 950px;
            margin: 30px auto;
            padding: 0 16px;
        }

        .chapter-card {
            background: white;
            padding: 22px;
            margin: 16px 0;
            border-radius: 12px;
            box-shadow: 0 3px 15px #00000010;
        }

        h1, h2, h3 {
            color: var(--primary);
        }

        .pdf-button {
            display: inline-block;
            background: var(--primary);
            color: white;
            padding: 12px 18px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 10px;
        }

        .pdf-button:hover {
            opacity: .85;
        }
    </style>
</head>

<body>

<header class="chapter-header">
    <strong>📚 <?= e($siteName) ?></strong>
    &nbsp; | &nbsp;
    <a href="subject.php?id=<?= (int)$chapter['sid'] ?>">
        Back to Subject
    </a>
</header>

<main class="chapter-main">

    <h1><?= e($chapter['name']) ?></h1>

    <p><?= e($chapter['description'] ?? '') ?></p>

    <h2>Published Notes</h2>

    <?php if (!$posts): ?>
        <div class="chapter-card">
            No published notes in this chapter yet.
        </div>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
        <div class="chapter-card">

            <h3><?= e($post['title']) ?></h3>

            <?php if (!empty($post['content'])): ?>
                <p><?= nl2br(e($post['content'])) ?></p>
            <?php endif; ?>

            <?php if (!empty($post['pdf_file'])): ?>
                <a class="pdf-button"
                   href="pdf-viewer.php?id=<?= (int)$post['id'] ?>">
                    📄 View PDF
                </a>
                <a class="pdf-button"
                   href="pdf-file.php?id=<?= (int)$post['id'] ?>&mode=download">
                    Download PDF
                </a>
            <?php endif; ?>

            <?php if (!empty($post['pdf_url'])): ?>
                <a class="pdf-button" href="<?= e($post['pdf_url']) ?>" target="_blank" rel="noopener noreferrer">
                    🔗 Open External Link
                </a>
            <?php endif; ?>

        </div>
    <?php endforeach; ?>

</main>
<script src="/button-sound.js" defer></script>
</body>
</html>


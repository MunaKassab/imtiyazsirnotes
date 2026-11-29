<?php
require_once __DIR__ . "/backend/visitor-tracker.php";
require_once __DIR__ . "/backend/functions.php";

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT subjects.*, categories.name AS category_name
    FROM subjects
    LEFT JOIN categories ON categories.id = subjects.category_id
    WHERE subjects.id = ?
");
$stmt->execute([$id]);
$subject = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subject) {
    http_response_code(404);
    exit('Subject not found.');
}

$stmt = $pdo->prepare("
    SELECT * FROM chapters
    WHERE subject_id = ?
    ORDER BY id ASC
");
$stmt->execute([$id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT * FROM posts
    WHERE subject_id = ?
    AND status = 'published'
    AND (chapter_id IS NULL OR chapter_id = 0)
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

    <title><?= e($subject['name']) ?> - <?= e($siteName) ?></title>

    <link rel="stylesheet" href="includes/theme.css">

    <style>
        :root {
            --site-primary: <?= htmlspecialchars($primary, ENT_QUOTES, 'UTF-8') ?>;
            --site-secondary: <?= htmlspecialchars($secondary, ENT_QUOTES, 'UTF-8') ?>;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f4f7fc;
            font-family: Arial, sans-serif;
            color: #20304a;
        }

        .subject-header {
            background: var(--primary, #0756c9);
            color: #fff;
            padding: 18px 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .subject-header a {
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }

        main {
            max-width: 950px;
            margin: 30px auto;
            padding: 0 16px;
        }

        .item {
            background: #fff;
            padding: 22px;
            margin: 14px 0;
            border-radius: 12px;
            box-shadow: 0 3px 12px #0001;
        }

        .item h3 {
            color: #20304a;
            margin-top: 0;
        }

        .btn {
            display: inline-block;
            background: var(--primary, #0756c9);
            color: #fff !important;
            padding: 12px 18px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 10px;
            font-weight: 600;
        }

        .btn:hover {
            opacity: .85;
        }

        h1, h2 {
            color: var(--primary, #0756c9);
        }

        @media(max-width:600px) {
            main {
                margin: 20px auto;
            }

            .item {
                padding: 18px;
            }

            .subject-header {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<header class="subject-header">
    <strong>📚 <?= e($siteName) ?></strong>
    <a href="notes.php">All Subjects</a>
</header>

<main>

    <h1><?= e($subject['name']) ?></h1>

    <p><?= e($subject['description'] ?? '') ?></p>

    <h2>Chapters</h2>

    <?php foreach ($chapters as $chapter): ?>
        <div class="item">
            <h3><?= e($chapter['name']) ?></h3>

            <p><?= e($chapter['description'] ?? '') ?></p>

            <a class="btn"
               href="chapter.php?id=<?= (int)$chapter['id'] ?>">
                Open Chapter
            </a>
        </div>
    <?php endforeach; ?>

    <?php if (!$chapters): ?>
        <div class="item">No chapters added yet.</div>
    <?php endif; ?>

    <?php if ($posts): ?>
        <h2>Other Notes</h2>

        <?php foreach ($posts as $post): ?>
            <div class="item">
                <h3><?= e($post['title']) ?></h3>

                <?php if (!empty($post['content'])): ?>
                    <p><?= nl2br(e($post['content'])) ?></p>
                <?php endif; ?>

                <?php if (!empty($post['pdf_file'])): ?>
                    <a class="btn"
                       href="pdf-file.php?id=<?= (int)$post['id'] ?>&mode=preview"
                       target="_blank">
                        View PDF
                    </a>
                    <a class="btn"
                       href="pdf-file.php?id=<?= (int)$post['id'] ?>&mode=download">
                        Download PDF
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</main>
</body>
</html>

<?php
require_once __DIR__ . '/../backend/auth.php';
require_admin();
require_once __DIR__ . '/../backend/database.php';

$backupDir = dirname(__DIR__) . '/../imtiyazsirnotes_private/backups';

if (!is_dir($backupDir) && !mkdir($backupDir, 0700, true)) {
    die('Private backup storage unavailable.');
}
@chmod($backupDir, 0700);

if (empty($_SESSION['backup_token'])) {
    $_SESSION['backup_token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['backup_token'];
$message = '';
$error = '';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function dbClientFile($dir, $host, $username, $password) {
    $file = $dir . '/.db_' . bin2hex(random_bytes(12)) . '.cnf';
    $quote = fn($v) => '"' . str_replace(
        ["\\", '"', "\n", "\r"],
        ["\\\\", '\\"', '\\n', '\\r'],
        (string)$v
    ) . '"';

    $content = "[client]\nhost=" . $quote($host) .
               "\nuser=" . $quote($username) .
               "\npassword=" . $quote($password) . "\n";

    if (file_put_contents($file, $content, LOCK_EX) === false) {
        throw new Exception('Could not create secure database configuration.');
    }
    chmod($file, 0600);
    return $file;
}

function runBackup($dir, $host, $username, $password, $dbname) {
    $config = dbClientFile($dir, $host, $username, $password);
    $file = 'backup_' . date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(4)) . '.sql';
    $path = $dir . '/' . $file;

    try {
        $cmd = 'mariadb-dump --defaults-extra-file=' . escapeshellarg($config) .
               ' --single-transaction --routines --triggers --events ' .
               escapeshellarg($dbname) . ' > ' . escapeshellarg($path) . ' 2>/dev/null';

        exec($cmd, $output, $status);

        $content = is_file($path) ? file_get_contents($path, false, null, 0, 4096) : '';
        if ($status !== 0 || filesize($path) < 100 ||
            (stripos($content, 'MariaDB dump') === false &&
             stripos($content, 'MySQL dump') === false)) {
            @unlink($path);
            throw new Exception('Backup could not be verified. No backup was saved.');
        }

        chmod($path, 0600);
        return $file;
    } finally {
        @unlink($config);
    }
}

function cleanupBackups($dir, $keep = 20) {
    $files = glob($dir . '/backup_*.sql') ?: [];
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));

    foreach (array_slice($files, $keep) as $old) {
        @unlink($old);
    }
}

function validBackup($dir, $file) {
    return preg_match('/^backup_[a-zA-Z0-9_-]+\.sql$/', $file)
        && is_file($dir . '/' . $file)
        && filesize($dir . '/' . $file) >= 100;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, $_POST['token'] ?? '')) {
        http_response_code(403);
        die('Security token invalid. Refresh the page and try again.');
    }

    try {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $file = runBackup($backupDir, $host, $username, $password, $dbname);
            cleanupBackups($backupDir, 20);
            $message = 'Backup created and verified: ' . $file;
        }

        elseif ($action === 'delete') {
            $file = basename($_POST['file'] ?? '');
            if (!validBackup($backupDir, $file)) {
                throw new Exception('Backup file not found or invalid.');
            }
            if (!unlink($backupDir . '/' . $file)) {
                throw new Exception('Could not delete backup.');
            }
            $message = 'Backup deleted successfully.';
        }

        elseif ($action === 'restore') {
            $file = basename($_POST['file'] ?? '');
            if (!validBackup($backupDir, $file)) {
                throw new Exception('Backup file not found or invalid.');
            }

            $path = $backupDir . '/' . $file;
            $sample = file_get_contents($path, false, null, 0, 4096);
            if (stripos($sample, 'MariaDB dump') === false &&
                stripos($sample, 'MySQL dump') === false) {
                throw new Exception('This does not look like a valid database dump.');
            }

            // Create safety backup before any restore operation.
            $safety = runBackup($backupDir, $host, $username, $password, $dbname);

            $config = dbClientFile($backupDir, $host, $username, $password);
            try {
                $cmd = 'mariadb --defaults-extra-file=' . escapeshellarg($config) .
                       ' ' . escapeshellarg($dbname) .
                       ' < ' . escapeshellarg($path) . ' 2>/dev/null';
                exec($cmd, $output, $status);
            } finally {
                @unlink($config);
            }

            if ($status !== 0) {
                throw new Exception('Restore failed. Your pre-restore safety backup is: ' . $safety);
            }

            $message = 'Restore completed. Safety backup: ' . $safety;
            cleanupBackups($backupDir, 20);
        }

        else {
            throw new Exception('Unknown action.');
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
        error_log('Backup module: ' . $error);
    }
}

if (isset($_GET['download'])) {
    $file = basename($_GET['download']);

    if (!validBackup($backupDir, $file)) {
        http_response_code(404);
        exit('Backup not found.');
    }

    header('Content-Type: application/sql');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    header('Content-Length: ' . filesize($backupDir . '/' . $file));
    readfile($backupDir . '/' . $file);
    exit;
}

$files = glob($backupDir . '/backup_*.sql') ?: [];
usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Secure Database Backup</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f3f6fb;color:#1e293b;font-family:Arial,sans-serif}
main{max-width:850px;margin:25px auto;padding:14px}
.card{background:white;padding:20px;border-radius:14px;margin-bottom:18px;box-shadow:0 3px 15px #0000000d}
h2{color:#0756c9}
button,.btn{border:0;background:#0756c9;color:white;padding:11px 15px;border-radius:8px;text-decoration:none;display:inline-block;cursor:pointer;font-size:14px}
.delete{background:#b42318}
.restore{background:#b66a08}
.notice{padding:13px;border-radius:9px;background:#e8f7ed;color:#176b35;overflow-wrap:anywhere}
.error{padding:13px;border-radius:9px;background:#fff0f0;color:#a11}
.file{border-bottom:1px solid #e8edf4;padding:15px 0}
small{color:#64748b}
.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
</style>
</head>
<body>
<main>
<div class="card">
<h2>Database Backup & Restore</h2>
<p>Securely create, download, restore and manage your database backups.</p>
<a class="btn" href="dashboard.php">Admin Dashboard</a>
</div>

<?php if ($message): ?><div class="card notice"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="card error"><?= h($error) ?></div><?php endif; ?>

<div class="card">
<h3>Create New Backup</h3>
<p>Creates and verifies a private SQL backup. Only the latest 20 backups are retained.</p>
<form method="post">
<input type="hidden" name="token" value="<?= h($token) ?>">
<input type="hidden" name="action" value="create">
<button type="submit">Create Database Backup</button>
</form>
</div>

<div class="card">
<h3>Available Backups (<?= count($files) ?>)</h3>
<?php if (!$files): ?>
<p>No backups available yet.</p>
<?php else: foreach ($files as $path): $name = basename($path); ?>
<div class="file">
<strong><?= h($name) ?></strong><br>
<small><?= round(filesize($path)/1024, 1) ?> KB · <?= date('d M Y, h:i A', filemtime($path)) ?></small>
<div class="actions">
<a class="btn" href="?download=<?= rawurlencode($name) ?>">Download</a>

<form method="post" onsubmit="return confirm('Restore this backup? Current database will be changed. A safety backup will be created first.');">
<input type="hidden" name="token" value="<?= h($token) ?>">
<input type="hidden" name="action" value="restore">
<input type="hidden" name="file" value="<?= h($name) ?>">
<button class="restore" type="submit">Restore</button>
</form>

<form method="post" onsubmit="return confirm('Permanently delete this backup file?');">
<input type="hidden" name="token" value="<?= h($token) ?>">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="file" value="<?= h($name) ?>">
<button class="delete" type="submit">Delete</button>
</form>
</div>
</div>
<?php endforeach; endif; ?>
</div>
</main>
</body>
</html>

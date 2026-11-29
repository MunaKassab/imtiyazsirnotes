<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

function require_admin() {
    global $pdo;

    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT id, username, status FROM admins WHERE id = ? LIMIT 1"
    );
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin || ($admin['status'] ?? 'active') !== 'active') {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        header('Location: login.php?error=account_unavailable');
        exit;
    }

    $_SESSION['admin_username'] = $admin['username'];
}

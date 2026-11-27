<?php
require_once __DIR__ . '/../backend/database.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
$stmt->execute(['admin']);

if (!$stmt->fetch()) {
    $password = password_hash('Imtiyaz@123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
    $stmt->execute(['admin', $password]);
    echo "Admin account created successfully.\n";
    echo "Username: admin\nPassword: Imtiyaz@123\n";
} else {
    echo "Admin account already exists. Existing password is unchanged.\n";
}

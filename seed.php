<?php
declare(strict_types=1);

require __DIR__ . '/config/db.php';

echo "Database driver: " . DATABASE_DRIVER . "\n";

// Clear all mockup / demo data and reset auto-increment sequences
$pdo->exec('DELETE FROM mou_records');
$pdo->exec('DELETE FROM pk_records');
$pdo->exec('DELETE FROM users');

if (DATABASE_DRIVER === 'sqlite') {
    $pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ('users', 'mou_records', 'pk_records')");
} else {
    $pdo->exec('ALTER TABLE mou_records AUTO_INCREMENT = 1');
    $pdo->exec('ALTER TABLE pk_records AUTO_INCREMENT = 1');
    $pdo->exec('ALTER TABLE users AUTO_INCREMENT = 1');
}

// Create clean initial admin account (no dummy signature)
$pdo->prepare('INSERT INTO users (username, password_hash, fullname, position, role, signature_data) VALUES (?,?,?,?,?,NULL)')
    ->execute([
        'admin',
        password_hash('admin1234', PASSWORD_DEFAULT),
        'ผู้ดูแลระบบ',
        'ผู้ดูแลระบบงานปกครอง',
        'admin',
    ]);

echo "Cleaned all mockup records and created default admin account (username: admin / password: admin1234).\n";

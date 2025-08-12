<?php
if (!file_exists(__DIR__ . '/.config_created')) {
    die('Configuration non initialisée. Lance setup.php.');
}
$config = require __DIR__ . '/.config.php';

try {
    $dsn = "mysql:host={$config['dbhost']};dbname={$config['dbname']};charset=utf8mb4";
    $pdo = new PDO($dsn, $config['dbuser'], $config['dbpass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('DB Error: ' . htmlspecialchars($e->getMessage()));
}

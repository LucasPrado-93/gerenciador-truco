<?php
// Conexão com o banco. Os dados vêm de variáveis de ambiente (veja o README).
function conectar(): PDO
{
    $dsn = getenv('TRUCO_DSN') ?: 'mysql:host=localhost;dbname=truco;charset=utf8mb4';
    $pdo = new PDO($dsn, getenv('TRUCO_USER') ?: 'root', getenv('TRUCO_PASS') ?: '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    if (str_starts_with($dsn, 'sqlite:')) {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

function criarTabelas(PDO $pdo): void
{
    $sql = file_get_contents(__DIR__ . '/../schema.sql');
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $sql = str_replace('INT AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
    }
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $comando) {
        $pdo->exec($comando);
    }
}

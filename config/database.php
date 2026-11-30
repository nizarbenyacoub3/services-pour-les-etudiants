<?php
declare(strict_types=1);

/**
 * Connexion à la base de données (PDO).
 *
 * Usage : $pdo = db();
 */

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host     = config('db.host', '127.0.0.1');
    $port     = config('db.port', 3306);
    $database = config('db.database', 'services_etudiants');

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);

    $pdo = new PDO($dsn, (string) config('db.username'), (string) config('db.password'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

<?php
declare(strict_types=1);

function database(): PDO
{
    // Local XAMPP defaults. Set credentials in the server environment for other installations.
    $host = getenv('AGROLINK_DB_HOST') ?: '127.0.0.1';
    $port = getenv('AGROLINK_DB_PORT') ?: '3306';
    $user = getenv('AGROLINK_DB_USER') ?: 'root';
    $password = getenv('AGROLINK_DB_PASSWORD');

    return new PDO(
        "mysql:host=$host;port=$port;dbname=agrolink;charset=utf8mb4",
        $user,
        $password === false ? '' : $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

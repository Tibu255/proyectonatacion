<?php

declare(strict_types=1);

/**
 * Conexión PDO a MySQL (XAMPP).
 * Puerto en sync con mysql\bin\my.ini → port=
 * Ajusta usuario/contraseña si tu MySQL no usa root sin clave.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = '127.0.0.1';
    $port = 3308;
    $dbname = 'swimranks_federators';
    $username = 'root';
    $password = '';
    $charset = 'utf8mb4';

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

    try {
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        $hint = 'Abre XAMPP → Start en MySQL. Ayuda: pages/diagnostico.php en el navegador.';
        if (str_contains($e->getMessage(), '2002') || str_contains($e->getMessage(), 'refused')) {
            throw new RuntimeException(
                'No hay conexión con MySQL. ' . $hint,
                (int) $e->getCode(),
                $e
            );
        }
        if (str_contains($e->getMessage(), '1049') || str_contains($e->getMessage(), 'Unknown database')) {
            throw new RuntimeException(
                'La base «swimranks_federators» no existe: importa database/swimranks_natacion.sql en phpMyAdmin. ' . $hint,
                (int) $e->getCode(),
                $e
            );
        }
        throw $e;
    }

    return $pdo;
}

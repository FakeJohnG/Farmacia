<?php
/**
 * Punto ÚNICO de integración del Panel Admin con la base del proyecto.
 * Toda página dentro de /admin empieza con:
 *     require_once __DIR__ . '/_bootstrap.php';
 *
 * - Usa la sesión que crea Funciones/login.php
 * - Toma las credenciales de Funciones/conexion.php (no se repiten aquí)
 * - Verifica en el SERVIDOR que el usuario sea Admin (RNF-03)
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('BASE_URL')) {
    define('BASE_URL', '/Projecto_final_web/Farmacia');
}

require_once __DIR__ . '/../include/admin_helpers.php';

/* ---------- Autorización en el servidor ---------- */
if (empty($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: ../index.php');
    exit;
}
if (($_SESSION['rol'] ?? '') !== 'Admin') {
    http_response_code(403);
    exit('<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>403</title>'
        . '<body style="font-family:Arial,sans-serif;padding:2rem">'
        . '<h1>403 - Acceso denegado</h1><p>Esta sección es solo para el administrador.</p>'
        . '<p><a href="../catalogo.php">Volver al catálogo</a></p></body></html>');
}

/* ---------- Conexión PDO (RNF-02) con las mismas credenciales del proyecto ---------- */
require_once __DIR__ . '/../Funciones/conexion.php';   // define $servidor, $usuario, $contrasena, $baseDatos

$pdo = new PDO(
    "mysql:host={$servidor};dbname={$baseDatos};charset=utf8mb4",
    $usuario,
    $contrasena,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

<?php
/**
 * /admin/categorias.php — Gestión de categorías farmacéuticas.
 *   GET  ?             -> lista + formulario de alta
 *   GET  ?editar=N     -> lista + formulario de edición
 *   POST accion=guardar | eliminar
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '../controllers/CategoriaController.php';

(new CategoriaController($pdo))->manejar();

<?php
/**
 * /admin/medicamentos.php — Gestión de inventario (RF-09, CU-09).
 *   GET  ?                      -> lista con filtros
 *   GET  ?accion=nuevo          -> formulario de alta
 *   GET  ?accion=editar&id=N    -> formulario de edición
 *   POST accion=guardar | desactivar | reactivar
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '../controllers/InventarioController.php';

(new InventarioController($pdo))->manejar();

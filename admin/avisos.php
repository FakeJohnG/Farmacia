<?php
/**
 * /admin/avisos.php — Gestión de avisos sanitarios y promociones (RF-11).
 *   GET  ?filtro=vigente|programado|vencido|inactivo   -> lista
 *   GET  ?accion=nuevo | ?accion=editar&id=N           -> formulario
 *   POST accion=guardar | ocultar | publicar | eliminar
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/controllers/AvisoController.php';

(new AvisoController($pdo))->manejar();

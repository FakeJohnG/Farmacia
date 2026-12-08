<?php
/**
 * /admin/panel.php — Dashboard general del Panel de Administración (Módulo C).
 * Página principal del Módulo C. Se puede enlazar desde admin/home.php.
 * El Módulo E puede agregar aquí tarjetas de pedidos pendientes y avisos activos.
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/models/Medicamento.php';
require_once __DIR__ . '/models/Categoria.php';

$medicamentos = new Medicamento($pdo);
$categorias   = new Categoria($pdo);

render_admin('dashboard', [
    'resumen'         => $medicamentos->resumen(),
    'reposicion'      => $medicamentos->paraReposicion(10),
    'totalCategorias' => count($categorias->listarParaSelect()),
    'umbral'          => Medicamento::STOCK_BAJO,
], 'Dashboard general', 'dashboard');

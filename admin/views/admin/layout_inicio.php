<?php
/**
 * Layout común del Panel Admin. Reutiliza el header y footer del proyecto
 * (include/header.php trae el selector de tema RF-04 y "Cerrar sesión").
 * El Módulo E puede usarlo con render_admin() para pedidos y avisos.
 */
$menu = [
    'dashboard'  => ['panel.php',         'Dashboard general'],
    'inventario' => ['medicamentos.php', 'Inventario medicamentos'],
    'categorias' => ['categorias.php',   'Categorías'],
    'pedidos'    => ['pedidos.php',      'Órdenes y despacho'],   // Módulo E
    'avisos'     => ['avisos.php',       'Avisos sanitarios'],    // Módulo E
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediPTY Admin - <?= e($titulo) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assests/css/admin.css">
</head>
<body class="admin">

<?php include __DIR__ . '/../../../include/header.php'; ?>

<div class="admin-contenedor">
    <nav id="admin-sidebar" class="admin-sidebar" aria-label="Módulos del sistema">
        <button type="button" class="menu-toggle" aria-controls="admin-menu" aria-expanded="false">
            &#9776; Panel de administración
        </button>
        <div id="admin-menu" class="admin-menu">
            <p class="sidebar-usuario">Farmacéutico: <strong><?= e($_SESSION['nombre'] ?? '') ?></strong></p>
            <p class="sidebar-titulo">Módulos del sistema</p>
            <ul>
                <?php foreach ($menu as $clave => [$url, $texto]): ?>
                    <li>
                        <a href="<?= e($url) ?>" class="<?= $clave === $seccion ? 'activo' : '' ?>"
                           <?= $clave === $seccion ? 'aria-current="page"' : '' ?>><?= e($texto) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>

    <main class="admin-main">
        <?php foreach ($mensajesFlash as $f): ?>
            <div class="alerta alerta-<?= e($f['tipo']) ?>" role="status"><?= e($f['mensaje']) ?></div>
        <?php endforeach; ?>

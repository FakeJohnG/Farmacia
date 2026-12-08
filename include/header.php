<?php
// Ruta base del sitio en el navegador (si cambia el nombre de la carpeta, se cambia solo aquí)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/Projecto_final_web/Farmacia');
}

$autenticado     = !empty($_SESSION['autenticado']);
$rol             = $_SESSION['rol'] ?? '';
$nombreUsuario   = htmlspecialchars($_SESSION['nombre'] ?? '', ENT_QUOTES, 'UTF-8');
$cantidadCarrito = (isset($_SESSION['carrito']) && is_array($_SESSION['carrito']))
    ? count($_SESSION['carrito'])
    : 0;

// Tema elegido. Viene de una cookie, que el usuario puede modificar,
// así que solo se acepta 'oscuro'; cualquier otro valor es 'claro'.
$tema = (($_COOKIE['tema'] ?? '') === 'oscuro') ? 'oscuro' : 'claro';

// Página actual, para volver a ella después de cambiar el tema
$paginaActual = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assests/css/header.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assests/css/tema.css">
<script>document.documentElement.setAttribute('data-tema', '<?= $tema ?>');</script>

<header class="header-principal">
    <div class="header-contenido">

        <a class="logo" href="<?= BASE_URL ?>/lading_page.php">MediPTY Farmacia</a>
        <?php if ($autenticado && ($rol ?? '') !== 'Admin'): ?>
            <a class="logo" href="<?= BASE_URL ?>/catalogo.php">Catálogo</a>
        <!-- Buscador: todavía sin funcionalidad. Cuando el catálogo exista,
             quitar el onsubmit y agregar action="catalogo.php" method="get" -->
        <form class="buscador" role="search" onsubmit="return false;">
            <input type="search" name="q"
                   placeholder="Buscar medicamento..."
                   aria-label="Buscar medicamento">
        </form>
        <?php endif; ?>

        <nav class="nav-header" aria-label="Navegación principal">

            <!-- Selector de tema (RF04): guarda la elección en una cookie -->
            <details class="cuenta tema">
                <summary>Tema</summary>
                <form class="cuenta-menu" method="post" action="<?= BASE_URL ?>/Funciones/tema.php">
                    <input type="hidden" name="volver" value="<?= $paginaActual ?>">
                    <button type="submit" name="tema" value="claro"<?= $tema === 'claro' ? ' aria-current="true"' : '' ?>>Modo claro</button>
                    <button type="submit" name="tema" value="oscuro"<?= $tema === 'oscuro' ? ' aria-current="true"' : '' ?>>Modo oscuro</button>
                </form>
            </details>

            <?php if ($autenticado && ($rol ?? '') !== 'Admin'): ?>
                <a href="<?= BASE_URL ?>/carrito.php">Carrito (<?= $cantidadCarrito ?>)</a>
            <?php endif; ?>

            <?php if ($autenticado): ?>
                <details class="cuenta">
                    <summary>Mi Cuenta</summary>
                    <div class="cuenta-menu">
                        <span class="saludo">Hola, <?= $nombreUsuario ?></span>

                        <?php if ($rol === 'Admin'): ?>
                            <a href="<?= BASE_URL ?>/admin/home.php">Panel Admin</a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/perfil.php">Mi perfil</a>
                            <a href="<?= BASE_URL ?>/pedidos_usuario.php">Mis pedidos</a>
                        <?php endif; ?>

                        <a href="<?= BASE_URL ?>/Funciones/logout.php">Cerrar sesión</a>
                    </div>
                </details>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/index.php">Iniciar sesión</a>
                <a href="<?= BASE_URL ?>/registro.php">Registrarse</a>
            <?php endif; ?>

        </nav>
    </div>
</header>
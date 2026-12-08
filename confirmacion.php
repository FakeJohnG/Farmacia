<?php
session_start();

if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header("Location: index.php");
    exit();
}

require_once __DIR__ . "/Funciones/conexion.php";
require_once __DIR__ . "/Funciones/carrito_lib.php";

// Solo se muestra un pedido que pertenezca al usuario con sesión iniciada.
$idPedido  = (int) ($_GET['pedido'] ?? 0);
$idUsuario = (int) $_SESSION['id_usuario'];


// Obtenemos los datos del pedido desde la BD
$stmt = mysqli_prepare(
    $conexion,
    "SELECT id_pedido, fecha_pedido, total
     FROM pedidos
     WHERE id_pedido = ? AND id_usuario = ?"
);
mysqli_stmt_bind_param($stmt, "ii", $idPedido, $idUsuario);
mysqli_stmt_execute($stmt);
$pedido = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$pedido) {
    header("Location: home.php");
    exit();
}

// Número de orden con el formato del prototipo: MP-año-número (ej. MP-2026-0084)
$numeroOrden = sprintf('MP-%s-%04d', date('Y', strtotime($pedido['fecha_pedido'])), $pedido['id_pedido']);
$totalPagado = formato_balboas(a_centavos($pedido['total']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediPTY - Compra Confirmada</title>
    <link rel="stylesheet" href="/Projecto_final_web/Farmacia/assests/css/confirmacion.css">
</head>
<body>

    <?php include __DIR__ . "/include/header.php"; ?>

    <main class="confirmacion-wrapper">
        <section class="confirmacion-card">
            <div class="icono-check">✓</div>

            <h1 class="titulo-confirmacion">¡Gracias por su compra!</h1>

            <p class="mensaje-confirmacion">
                Su pedido ha sido procesado correctamente. En breve recibirá el detalle de su orden y la información de entrega.
            </p>

            <div class="orden-info">
                <span>Número de Orden:</span>
                <strong>#<?= h($numeroOrden) ?></strong>
            </div>

            <div class="orden-info">
                <span>Total pagado:</span>
                <strong><?= h($totalPagado) ?></strong>
            </div>

            <a href="catalogo.php" class="btn-volver">Volver al Catálogo</a>
        </section>
    </main>

    <?php include __DIR__ . "/include/footer.php"; ?>

</body>
</html>
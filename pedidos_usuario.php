<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header("Location: index.php");
    exit();
}

require_once "Funciones/conexion.php";

$idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
$pedidos = [];

if ($idUsuario > 0) {
    // Si usas $conexion (mysqli):
    if (isset($conexion) && $conexion instanceof mysqli) {
        $stmt = $conexion->prepare(
            "SELECT id_pedido, fecha_pedido, total, metodo_pago, tipo_entrega, direccion_entrega, estado
             FROM pedidos
             WHERE id_usuario = ?
             ORDER BY fecha_pedido DESC"
        );
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $resultado = $stmt->get_result();
        while ($fila = $resultado->fetch_assoc()) {
            $pedidos[] = $fila;
        }
        $stmt->close();
    }
    // Si usas $pdo (PDO):
    elseif (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->prepare(
            "SELECT id_pedido, fecha_pedido, total, metodo_pago, tipo_entrega, direccion_entrega, estado
             FROM pedidos
             WHERE id_usuario = :id_usuario
             ORDER BY fecha_pedido DESC"
        );
        $stmt->execute(['id_usuario' => $idUsuario]);
        $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

function e(string $valor): string {
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>MediPTY - Mis pedidos</title>
    <link rel="stylesheet" href="/Projecto_final_web/Farmacia/assests/css/pedidos_usuario.css">
</head>
<body>
    <?php include "include/header.php"; ?>



    <main class="contenedor">
        <h2>Mis pedidos</h2>

        <div class="contenido-pedidos">
            <section id="pedidos" class="pedidos">
                <?php if (empty($pedidos)): ?>
                    <p>No tienes pedidos registrados todavía.</p>
                <?php else: ?>
                    <table class="tabla-pedidos">
                        <thead>
                            <tr>
                                <th># Pedido</th>
                                <th>Fecha</th>
                                <th>Entrega</th>
                                <th>Dirección</th>
                                <th>Método de pago</th>
                                <th>Estado</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidos as $pedido): ?>
                                <tr>
                                    <td><?= (int) $pedido['id_pedido'] ?></td>
                                    <td><?= e((string) $pedido['fecha_pedido']) ?></td>
                                    <td><?= e((string) $pedido['tipo_entrega']) ?></td>
                                    <td><?= e((string) ($pedido['direccion_entrega'] ?? 'Retiro en sucursal')) ?></td>
                                    <td><?= e((string) $pedido['metodo_pago']) ?></td>
                                    <td><?= e((string) $pedido['estado']) ?></td>
                                    <td>B/. <?= number_format((float) $pedido['total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <a class="btn-volver" href="catalogo.php">Volver al catálogo</a>

    <?php include "include/footer.php"; ?>
</body>
</html>
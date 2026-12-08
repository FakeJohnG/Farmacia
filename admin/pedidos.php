<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$estadosValidos = ['Pendiente', 'Preparando', 'Despachado', 'Entregado'];

if (!function_exists('flash_poner')) {
    function flash_poner(string $tipo, string $mensaje): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['flash'] = [
            'tipo' => $tipo,
            'mensaje' => $mensaje,
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $idPedido = (int) ($_POST['id_pedido'] ?? 0);
    $nuevoEstado = (string) ($_POST['estado'] ?? '');

    if ($idPedido > 0 && in_array($nuevoEstado, $estadosValidos, true)) {
        $stmt = $pdo->prepare('UPDATE pedidos SET estado = :estado WHERE id_pedido = :id');
        $stmt->execute([
            ':estado' => $nuevoEstado,
            ':id'     => $idPedido,
        ]);
        flash_poner('ok', "Pedido #{$idPedido} actualizado a \"{$nuevoEstado}\".");
    } else {
        flash_poner('error', 'Datos de estado no válidos.');
    }

    header('Location: pedidos.php');
    exit;
}

// Filtrado de pedidos
$filtroEstado = (string) ($_GET['estado'] ?? '');
$sql = 'SELECT p.*, u.nombre, u.apellido, u.telefono
        FROM pedidos p
        INNER JOIN usuarios u ON u.id_usuario = p.id_usuario';
$params = [];

if ($filtroEstado !== '' && in_array($filtroEstado, $estadosValidos, true)) {
    $sql .= ' WHERE p.estado = :estado';
    $params[':estado'] = $filtroEstado;
}
$sql .= ' ORDER BY p.fecha_pedido DESC, p.id_pedido DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pedidos = $stmt->fetchAll();

//Llamamos a la vista de administración de pedidos (El html)
render_admin('pedidos', [
    'pedidos'        => $pedidos,
    'estadosValidos' => $estadosValidos,
    'filtroEstado'   => $filtroEstado,
], 'Órdenes y despacho', 'pedidos');

?>
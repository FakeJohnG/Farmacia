<?php
// Confirmar la compra (checkout): convierte el carrito de la sesión en un pedido.
// Todo ocurre dentro de UNA transacción: o se guarda todo (pedido + detalle + stock)
// o no se guarda nada.
session_start();
require_once __DIR__ . "/conexion.php";
require_once __DIR__ . "/carrito_lib.php";

// A partir de aquí, un error de MySQL lanza una excepción y así se puede deshacer todo (rollback)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../carrito.php');
    exit();
}
if (empty($_SESSION['autenticado'])) {
    header('Location: ../index.php');
    exit();
}
if (($_SESSION['rol'] ?? '') === 'Admin') {
    header('Location: ../admin/home.php');
    exit();
}

// Error "esperado" de la compra (sin stock, producto retirado...). Su mensaje sí se muestra al usuario.
// Los errores de MySQL NO usan esta clase, para no mostrarle detalles técnicos.
class ErrorDeCompra extends Exception
{
}

function volver_al_carrito(string $tipo, string $texto): void
{
    avisar($tipo, $texto);
    header('Location: ../carrito.php');
    exit();
}

// --- 1. Validar lo que llega del formulario (solo valores de listas permitidas) ---
$tipoEntrega = $_POST['tipo_entrega'] ?? '';
if ($tipoEntrega !== 'Delivery' && $tipoEntrega !== 'Retiro') {
    volver_al_carrito('error', 'Selecciona un método de entrega válido.');
}

$formasPago = [
    'tarjeta'  => 'Tarjeta',
    'yappy'    => 'Yappy',
    'efectivo' => 'Efectivo contra entrega',
];
$claveCliente = $_POST['forma_pago'] ?? '';
if (!isset($formasPago[$claveCliente])) {
    volver_al_carrito('error', 'Selecciona una forma de pago válida.');
}
$metodoPago = $formasPago[$claveCliente];

$direccion = null;
if ($tipoEntrega === 'Delivery') {
    $direccion = trim($_POST['direccion_entrega'] ?? '');
    if ($direccion === '' || mb_strlen($direccion) > 200) {
        volver_al_carrito('error', 'Indica una dirección de entrega (máximo 200 caracteres).');
    }
}

$carrito = carrito_limpio($_SESSION['carrito'] ?? []);
if (empty($carrito)) {
    volver_al_carrito('error', 'Tu carrito está vacío.');
}

// --- 2. Transacción ---
try {
    mysqli_begin_transaction($conexion);

    // Precios y stock REALES de la base de datos, con las filas bloqueadas
    $items = carrito_cargar_items($conexion, $carrito, true);

    if (count($items) !== count($carrito)) {
        throw new ErrorDeCompra('Algún producto de tu carrito ya no existe. Revisa el carrito.');
    }
    foreach ($items as $item) {
        $problema = item_con_problema($item);
        if ($problema !== null) {
            throw new ErrorDeCompra($item['nombre'] . ': ' . $problema);
        }
    }

    $calculo = carrito_calcular($items, $tipoEntrega);

    // Cabecera del pedido
    $stmt = mysqli_prepare(
        $conexion,
        "INSERT INTO pedidos (id_usuario, total, metodo_pago, tipo_entrega, direccion_entrega)
         VALUES (?, ?, ?, ?, ?)"
    );
    $idUsuario = (int) $_SESSION['id_usuario'];
    $total     = centavos_a_decimal($calculo['total']);
    mysqli_stmt_bind_param($stmt, "issss", $idUsuario, $total, $metodoPago, $tipoEntrega, $direccion);
    mysqli_stmt_execute($stmt);
    $idPedido = mysqli_insert_id($conexion);
    mysqli_stmt_close($stmt);

    // Una fila de detalle por producto, y descontar el stock
    $stmtDetalle = mysqli_prepare(
        $conexion,
        "INSERT INTO detalle_pedidos (id_pedido, id_medicamento, cantidad, precio_unitario, subtotal)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmtStock = mysqli_prepare(
        $conexion,
        "UPDATE medicamentos SET stock = stock - ? WHERE id_medicamento = ? AND stock >= ?"
    );

    foreach ($items as $item) {
        $idMed    = $item['id'];
        $cantidad = $item['cantidad'];
        $precio   = centavos_a_decimal($item['precio_cent']);
        $subtotal = centavos_a_decimal($item['subtotal_cent']);

        mysqli_stmt_bind_param($stmtDetalle, "iiiss", $idPedido, $idMed, $cantidad, $precio, $subtotal);
        mysqli_stmt_execute($stmtDetalle);

        mysqli_stmt_bind_param($stmtStock, "iii", $cantidad, $idMed, $cantidad);
        mysqli_stmt_execute($stmtStock);
        if (mysqli_stmt_affected_rows($stmtStock) !== 1) {
            throw new ErrorDeCompra('No hay stock suficiente de ' . $item['nombre'] . '.');
        }
    }
    mysqli_stmt_close($stmtDetalle);
    mysqli_stmt_close($stmtStock);

    mysqli_commit($conexion);

} catch (ErrorDeCompra $e) {
    // Error "esperado" (sin stock, etc.): se deshace todo y se muestra el motivo
    mysqli_rollback($conexion);
    volver_al_carrito('error', $e->getMessage());

} catch (Throwable $e) {
    // Error inesperado (por ejemplo de MySQL): se deshace todo y se registra en el log
    mysqli_rollback($conexion);
    error_log('pedido.php: ' . $e->getMessage());
    volver_al_carrito('error', 'No se pudo procesar la compra. Intenta de nuevo.');
}

// --- 3. Éxito ---
unset($_SESSION['carrito']);
header('Location: ../confirmacion.php?pedido=' . $idPedido);
exit();
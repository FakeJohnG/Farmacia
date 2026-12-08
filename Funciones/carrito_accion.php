<?php
// Modifica el carrito de la sesión. Acciones (POST):
//   agregar  -> id_medicamento, cantidad (opcional, por defecto 1)
//   sumar    -> id_medicamento      (+1)
//   restar   -> id_medicamento      (-1; al llegar a 0 se elimina)
//   eliminar -> id_medicamento

session_start();
require_once __DIR__ . "/conexion.php";
require_once __DIR__ . "/carrito_lib.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../carrito.php');
    exit();
}
if (empty($_SESSION['autenticado'])) {
    header('Location: ../index.php');          // para comprar hay que iniciar sesión
    exit();
}
if (($_SESSION['rol'] ?? '') === 'Admin') {
    header('Location: ../admin/home.php');     // admin no puede comprar
    exit();
}

$accion = $_POST['accion'] ?? '';
$id     = (int) ($_POST['id_medicamento'] ?? 0);
$volver = destino_seguro($_POST['volver'] ?? '', '../carrito.php');

if (!in_array($accion, ['agregar', 'sumar', 'restar', 'eliminar'], true) || $id <= 0) {
    avisar('error', 'La acción solicitada no es válida.');
    header('Location: ' . $volver);
    exit();
}

$carrito = carrito_limpio($_SESSION['carrito'] ?? []);

if ($accion === 'eliminar') {
    unset($carrito[$id]);

} elseif ($accion === 'restar') {
    if (isset($carrito[$id])) {
        $carrito[$id]--;
        if ($carrito[$id] <= 0) {
            unset($carrito[$id]);
        }
    }

} else { // Se revisa el stock antes de agregar o sumar en la bd.
    $pedida = ($accion === 'agregar') ? min(max(1, (int) ($_POST['cantidad'] ?? 1)), 1000) : 1;

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT nombre_comercial, stock, estado_activo FROM medicamentos WHERE id_medicamento = ?"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $med = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$med || (int) $med['estado_activo'] !== 1) {
        unset($carrito[$id]);
        avisar('error', 'Ese medicamento ya no está disponible.');

    } elseif ((int) $med['stock'] <= 0) {
        avisar('error', $med['nombre_comercial'] . ' no tiene existencias.');

    } else {
        $stock = (int) $med['stock'];
        $nueva = ($carrito[$id] ?? 0) + $pedida;

        if ($nueva > $stock) {
            $carrito[$id] = $stock;
            avisar('error', 'Solo hay ' . $stock . ' unidades disponibles de ' . $med['nombre_comercial'] . '.');
        } else {
            $carrito[$id] = $nueva;
        }
    }
}

$_SESSION['carrito'] = $carrito;
header('Location: ' . $volver);
exit();

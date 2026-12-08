<?php
// Funciones compartidas por carrito.php, carrito_accion.php y pedido.php.
//  $_SESSION['carrito'] = [ id_medicamento => cantidad ]

const ITBMS_PORCENTAJE  = 7;     // impuesto, en %
const DESPACHO_CENTAVOS = 250;   // B/. 2.50, tarifa plana de entrega a domicilio

// Todo el dinero se calcula en CENTAVOS (enteros) para evitar errores de decimales.
function a_centavos(string $monto): int
{
    return (int) round(((float) $monto) * 100);
}

function centavos_a_decimal(int $centavos): string
{
    return number_format($centavos / 100, 2, '.', '');
}

function formato_balboas(int $centavos): string
{
    return 'B/. ' . centavos_a_decimal($centavos);
}

// Escapa texto para imprimirlo en HTML
function h($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Deja en el carrito solo ids y cantidades enteras positivas
function carrito_limpio($carrito): array
{
    $limpio = [];
    if (!is_array($carrito)) {
        return $limpio;
    }
    foreach ($carrito as $id => $cantidad) {
        $id       = (int) $id;
        $cantidad = (int) $cantidad;
        if ($id > 0 && $cantidad > 0) {
            $limpio[$id] = $cantidad;
        }
    }
    return $limpio;
}

// Lee de la base de datos los medicamentos del carrito, con su precio y stock reales.
// Con $bloquear = true usa FOR UPDATE (solo dentro de una transacción) para que nadie
// más pueda cambiar ese stock mientras se procesa la compra.
function carrito_cargar_items(mysqli $conexion, array $carrito, bool $bloquear = false): array
{
    if (empty($carrito)) {
        return [];
    }

    $ids        = array_keys($carrito);
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT id_medicamento, nombre_comercial, concentracion, presentacion,
                   precio, stock, estado_activo
            FROM medicamentos
            WHERE id_medicamento IN ($marcadores)";
    if ($bloquear) {
        $sql .= " FOR UPDATE";
    }

    $stmt = mysqli_prepare($conexion, $sql);
    if ($stmt === false) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, str_repeat('i', count($ids)), ...$ids);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    $encontrados = [];
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $id       = (int) $fila['id_medicamento'];
        $cantidad = $carrito[$id];
        $precio   = a_centavos($fila['precio']);

        $encontrados[$id] = [
            'id'            => $id,
            'nombre'        => $fila['nombre_comercial'] . ' ' . $fila['concentracion'],
            'presentacion'  => $fila['presentacion'],
            'cantidad'      => $cantidad,
            'precio_cent'   => $precio,
            'subtotal_cent' => $precio * $cantidad,
            'stock'         => (int) $fila['stock'],
            'activo'        => ((int) $fila['estado_activo']) === 1,
        ];
    }
    mysqli_stmt_close($stmt);

    // Mantener el orden en que se agregaron al carrito
    $items = [];
    foreach ($ids as $id) {
        if (isset($encontrados[$id])) {
            $items[$id] = $encontrados[$id];
        }
    }
    return $items;
}

// Devuelve un texto si el producto no se puede comprar tal como está en el carrito
function item_con_problema(array $item): ?string
{
    if (!$item['activo']) {
        return 'Este producto ya no está disponible.';
    }
    if ($item['stock'] <= 0) {
        return 'Sin existencias.';
    }
    if ($item['cantidad'] > $item['stock']) {
        return 'Solo quedan ' . $item['stock'] . ' unidades.';
    }
    return null;
}

// Subtotal, ITBMS, despacho y total (en centavos)
function carrito_calcular(array $items, string $tipoEntrega): array
{
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += $item['subtotal_cent'];
    }

    // 7 % redondeado al centavo más cercano
    $itbms    = intdiv($subtotal * ITBMS_PORCENTAJE + 50, 100);
    $despacho = ($tipoEntrega === 'Delivery' && $subtotal > 0) ? DESPACHO_CENTAVOS : 0;

    return [
        'subtotal' => $subtotal,
        'itbms'    => $itbms,
        'despacho' => $despacho,
        'total'    => $subtotal + $itbms + $despacho,
    ];
}

// Solo acepta rutas locales (que empiecen con una sola "/") para volver a una página
function destino_seguro(string $ruta, string $porDefecto): string
{
    return preg_match('#^/[^/\\\\]#', $ruta) ? $ruta : $porDefecto;
}

// Mensaje que se muestra una sola vez en carrito.php ('ok' o 'error')
function avisar(string $tipo, string $texto): void
{
    $_SESSION['carrito_aviso'] = ['tipo' => $tipo, 'texto' => $texto];
}

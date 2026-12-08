<?php
session_start();

// Solo clientes con sesión iniciada
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header("Location: index.php");
    exit();
}
if (($_SESSION['rol'] ?? '') === 'Admin') {
    header("Location: admin/panel.php");
    exit();
}

require_once __DIR__ . "/Funciones/conexion.php";
require_once __DIR__ . "/Funciones/carrito_lib.php";

// Mensaje de una sola vez (lo dejan carrito_accion.php y pedido.php)
$aviso = $_SESSION['carrito_aviso'] ?? null;
unset($_SESSION['carrito_aviso']);

// Productos del carrito con precios y stock reales de la base de datos
$carrito = carrito_limpio($_SESSION['carrito'] ?? []);
$items   = carrito_cargar_items($conexion, $carrito);

// Quitar de la sesión lo que ya no existe en la base de datos
$_SESSION['carrito'] = array_intersect_key($carrito, $items);

// Totales de entrada (con entrega a domicilio marcada). El navegador los actualiza
$totales = carrito_calcular($items, 'Delivery');

$hayProblemas = false;
foreach ($items as $item) {
    if (item_con_problema($item) !== null) {
        $hayProblemas = true;
    }
}

// Dirección guardada en el perfil, para sugerirla en la entrega
$direccionPerfil = '';
$stmt = mysqli_prepare($conexion, "SELECT direccion FROM usuarios WHERE id_usuario = ?");
$idUsuario = (int) $_SESSION['id_usuario'];
mysqli_stmt_bind_param($stmt, "i", $idUsuario);
mysqli_stmt_execute($stmt);
$fila = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if ($fila && $fila['direccion'] !== null) {
    $direccionPerfil = $fila['direccion'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediPTY - Carrito</title>
    <link rel="stylesheet" href="/Projecto_final_web/Farmacia/assests/css/carrito.css">
</head>
<body>

    <?php include __DIR__ . "/include/header.php"; ?>

    <main class="carrito-wrapper">

        <?php if ($aviso): ?>
            <p class="aviso aviso-<?= $aviso['tipo'] === 'ok' ? 'ok' : 'error' ?>"
               role="<?= $aviso['tipo'] === 'ok' ? 'status' : 'alert' ?>"><?= h($aviso['texto']) ?></p>
        <?php endif; ?>

        <?php if (empty($items)): ?>

            <!-- Carrito vacío -->
            <section class="carrito-vacio">
                <h2 class="titulo-seccion">TU CARRITO ESTÁ VACÍO</h2>
                <p>Agrega medicamentos desde el catálogo para comenzar tu compra.</p>
                <a class="btn-ir-catalogo" href="catalogo.php">Ir al catálogo</a>
            </section>

        <?php else: ?>

        <div class="carrito-grid">

            <!-- Columna izquierda: tabla de productos -->
            <section class="productos-seccion">
                <h2 class="titulo-seccion">PRODUCTOS EN EL CARRITO</h2>

                <table class="tabla-carrito">
                    <thead>
                        <tr>
                            <th>Medicamento</th>
                            <th class="texto-centro">Cantidad</th>
                            <th>Precio</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php $problema = item_con_problema($item); ?>
                            <tr>
                                <td>
                                    <?= h($item['nombre']) ?> - <?= h($item['presentacion']) ?>
                                    <?php if ($problema): ?>
                                        <small class="texto-problema"><?= h($problema) ?></small>
                                    <?php endif; ?>
                                </td>

                                <td class="texto-centro control-cantidad">
                                    <form action="<?= BASE_URL ?>/Funciones/carrito_accion.php" method="post" class="form-inline">
                                        <input type="hidden" name="id_medicamento" value="<?= $item['id'] ?>">
                                        <button type="submit" name="accion" value="restar" class="btn-qty"
                                                aria-label="Disminuir cantidad de <?= h($item['nombre']) ?>">[ - ]</button>
                                        <span class="qty-valor"><?= $item['cantidad'] ?></span>
                                        <button type="submit" name="accion" value="sumar" class="btn-qty"
                                                aria-label="Aumentar cantidad de <?= h($item['nombre']) ?>"
                                                <?= $item['cantidad'] >= $item['stock'] ? 'disabled' : '' ?>>[ + ]</button>
                                    </form>
                                </td>

                                <td><?= formato_balboas($item['precio_cent']) ?></td>
                                <td class="texto-negrita"><?= formato_balboas($item['subtotal_cent']) ?></td>

                                <td class="texto-derecha">
                                    <form action="<?= BASE_URL ?>/Funciones/carrito_accion.php" method="post" class="form-inline">
                                        <input type="hidden" name="id_medicamento" value="<?= $item['id'] ?>">
                                        <button type="submit" name="accion" value="eliminar" class="btn-eliminar"
                                                aria-label="Eliminar <?= h($item['nombre']) ?> del carrito">[Eliminar]</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <!-- Columna derecha: resumen de compra -->
            <aside class="resumen-card"
                   data-subtotal="<?= $totales['subtotal'] ?>"
                   data-itbms="<?= $totales['itbms'] ?>"
                   data-despacho="<?= DESPACHO_CENTAVOS ?>">
                <h2 class="titulo-seccion">RESUMEN DE COMPRA</h2>

                <div class="resumen-detalles">
                    <div class="fila-detalle">
                        <span>Subtotal:</span>
                        <span><?= formato_balboas($totales['subtotal']) ?></span>
                    </div>
                    <div class="fila-detalle">
                        <span>ITBMS (<?= ITBMS_PORCENTAJE ?>%):</span>
                        <span><?= formato_balboas($totales['itbms']) ?></span>
                    </div>
                    <div class="fila-detalle" id="fila-despacho">
                        <span>Despacho a Domicilio:</span>
                        <span><?= formato_balboas($totales['despacho']) ?></span>
                    </div>
                </div>

                <hr class="divisor">

                <div class="fila-total">
                    <span>TOTAL A PAGAR:</span>
                    <span id="valor-total"><?= formato_balboas($totales['total']) ?></span>
                </div>

                <hr class="divisor">

                <form action="<?= BASE_URL ?>/Funciones/pedido.php" method="POST" class="checkout-opciones">
                    <div class="grupo-opcion">
                        <label class="label-opcion">Método de Entrega:</label>
                        <div class="radios-inline">
                            <label>
                                <input type="radio" name="tipo_entrega" value="Delivery" checked>
                                Entrega a Domicilio
                            </label>
                            <label>
                                <input type="radio" name="tipo_entrega" value="Retiro">
                                Retiro Sucursal
                            </label>
                        </div>
                    </div>

                    <div class="grupo-opcion" id="grupo-direccion">
                        <label for="direccion_entrega" class="label-opcion">Dirección de entrega:</label>
                        <input type="text" id="direccion_entrega" name="direccion_entrega"
                               class="input-direccion" maxlength="200"
                               value="<?= h($direccionPerfil) ?>" required>
                    </div>

                    <div class="grupo-opcion">
                        <label for="forma-pago" class="label-opcion">Forma de Pago:</label>
                        <select id="forma-pago" name="forma_pago" class="select-pago">
                            <option value="tarjeta">Tarjeta Débito / Crédito Visa/MC</option>
                            <option value="yappy">Yappy</option>
                            <option value="efectivo">Efectivo contra entrega</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-confirmar" <?= $hayProblemas ? 'disabled' : '' ?>>CONFIRMAR Y PAGAR &gt;&gt;</button>
                    <?php if ($hayProblemas): ?>
                        <small class="texto-problema">Corrige los productos marcados para poder confirmar.</small>
                    <?php endif; ?>
                </form>
            </aside>

        </div>

        <?php endif; ?>
    </main>

    <?php include __DIR__ . "/include/footer.php"; ?>

    <script>
    // Solo cambia lo que se VE al elegir entrega o retiro; el servidor recalcula todo al confirmar.
    (function () {
        var resumen = document.querySelector('.resumen-card');
        if (!resumen) { return; }

        var subtotal  = Number(resumen.dataset.subtotal);   // en centavos
        var itbms     = Number(resumen.dataset.itbms);
        var despacho  = Number(resumen.dataset.despacho);
        var filaDesp  = document.getElementById('fila-despacho');
        var total     = document.getElementById('valor-total');
        var grupoDir  = document.getElementById('grupo-direccion');
        var inputDir  = document.getElementById('direccion_entrega');

        function formato(centavos) { return 'B/. ' + (centavos / 100).toFixed(2); }

        function actualizar() {
            var domicilio = resumen.querySelector('input[name="tipo_entrega"]:checked').value === 'Delivery';
            filaDesp.hidden = !domicilio;
            grupoDir.hidden = !domicilio;
            inputDir.required = domicilio;
            total.textContent = formato(subtotal + itbms + (domicilio ? despacho : 0));
        }

        resumen.querySelectorAll('input[name="tipo_entrega"]').forEach(function (radio) {
            radio.addEventListener('change', actualizar);
        });
        actualizar();
    })();
    </script>

</body>
</html>
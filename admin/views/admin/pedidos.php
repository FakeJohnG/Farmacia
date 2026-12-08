<?php
declare(strict_types=1);

/** @var array $pedidos */
/** @var array $estadosValidos */
/** @var string $filtroEstado */
/** @var array $mensajesFlash */
?>

<div class="encabezado">
    <div>
        <h1>Órdenes y despacho</h1>
        <p class="sub">Consulta pedidos de clientes y actualiza su estado de despacho.</p>
    </div>
</div>

<?php if (!empty($mensajesFlash)): ?>
    <?php foreach ($mensajesFlash as $msg): ?>
        <?php $tipo = ($msg['tipo'] ?? '') === 'ok' ? 'exito' : 'error'; ?>
        <div class="alerta alerta-<?= e($tipo) ?>">
            <?= e((string) ($msg['texto'] ?? '')) ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<form method="get" action="pedidos.php" class="filtros">
    <div class="campo">
        <label for="filtro-estado">Estado del pedido</label>
        <select id="filtro-estado" name="estado">
            <option value="">Todos los estados</option>
            <?php foreach ($estadosValidos as $estado): ?>
                <option value="<?= e($estado) ?>" <?= $filtroEstado === $estado ? 'selected' : '' ?>>
                    <?= e($estado) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filtros-acciones">
        <button type="submit" class="btn btn-primario">Filtrar</button>
        <?php if ($filtroEstado !== ''): ?>
            <a href="pedidos.php" class="btn btn-secundario">Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($pedidos)): ?>
    <p class="vacio">No hay pedidos registrados para el filtro seleccionado.</p>
<?php else: ?>
    <div class="tabla-scroll">
        <table class="tabla">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Entrega</th>
                    <th>Pago</th>
                    <th class="num">Total</th>
                    <th>Estado</th>
                    <th>Actualizar</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pedidos as $pedido): ?>
                    <?php
                    $idPedido = (int) $pedido['id_pedido'];
                    $estadoActual = (string) $pedido['estado'];
                    $claseEstado = in_array($estadoActual, ['Entregado', 'Despachado'], true)
                        ? 'insignia-activo'
                        : 'insignia-inactivo';
                    ?>
                    <tr>
                        <td>#<?= $idPedido ?></td>
                        <td><?= e((string) $pedido['fecha_pedido']) ?></td>
                        <td>
                            <strong><?= e((string) $pedido['nombre'] . ' ' . (string) $pedido['apellido']) ?></strong>
                            <?php if (!empty($pedido['telefono'])): ?>
                                <span class="sub"><?= e((string) $pedido['telefono']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= e((string) $pedido['tipo_entrega']) ?>
                            <?php if ($pedido['tipo_entrega'] === 'Delivery' && !empty($pedido['direccion_entrega'])): ?>
                                <span class="sub"><?= e((string) $pedido['direccion_entrega']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e((string) $pedido['metodo_pago']) ?></td>
                        <td class="num"><strong>$<?= number_format((float) $pedido['total'], 2) ?></strong></td>
                        <td>
                            <span class="insignia <?= $claseEstado ?>">
                                <?= e($estadoActual) ?>
                            </span>
                        </td>
                        <td class="acciones">
                            <form method="post" action="pedidos.php" class="form-inline">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="id_pedido" value="<?= $idPedido ?>">
                                <select name="estado" aria-label="Estado del pedido #<?= $idPedido ?>">
                                    <?php foreach ($estadosValidos as $estado): ?>
                                        <option value="<?= e($estado) ?>" <?= $estadoActual === $estado ? 'selected' : '' ?>>
                                            <?= e($estado) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primario">Guardar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
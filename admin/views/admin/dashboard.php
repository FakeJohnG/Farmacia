<div class="encabezado">
    <h1>Dashboard general</h1>
    <a class="btn btn-primario" href="medicamentos.php?accion=nuevo">+ Nuevo medicamento</a>
</div>

<section class="tarjetas" aria-label="Indicadores de inventario">
    <a class="tarjeta" href="medicamentos.php">
        <span class="tarjeta-valor"><?= (int) $resumen['activos'] ?></span>
        <span class="tarjeta-etiqueta">Medicamentos activos</span>
    </a>
    <a class="tarjeta tarjeta-aviso" href="medicamentos.php?stock_bajo=1">
        <span class="tarjeta-valor"><?= (int) $resumen['stock_bajo'] ?></span>
        <span class="tarjeta-etiqueta">Con stock bajo (1–<?= (int) $umbral ?> uds)</span>
    </a>
    <a class="tarjeta tarjeta-peligro" href="medicamentos.php?stock_bajo=1">
        <span class="tarjeta-valor"><?= (int) $resumen['agotados'] ?></span>
        <span class="tarjeta-etiqueta">Agotados</span>
    </a>
    <a class="tarjeta" href="medicamentos.php?estado=inactivos">
        <span class="tarjeta-valor"><?= (int) $resumen['inactivos'] ?></span>
        <span class="tarjeta-etiqueta">Dados de baja</span>
    </a>
    <a class="tarjeta" href="categorias.php">
        <span class="tarjeta-valor"><?= (int) $totalCategorias ?></span>
        <span class="tarjeta-etiqueta">Categorías</span>
    </a>
    <div class="tarjeta">
        <span class="tarjeta-valor"><?= e(dinero($resumen['valor_inventario'])) ?></span>
        <span class="tarjeta-etiqueta">Valor del inventario (<?= (int) $resumen['unidades'] ?> uds a precio de venta)</span>
    </div>
</section>

<section class="panel">
    <h2>Medicamentos que requieren reposición</h2>
    <?php if (!$reposicion): ?>
        <p class="vacio">Todo el inventario activo tiene más de <?= (int) $umbral ?> unidades. 👍</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table class="tabla">
                <thead>
                <tr><th>ID</th><th>Medicamento</th><th>Categoría</th><th>Stock</th><th>Acción</th></tr>
                </thead>
                <tbody>
                <?php foreach ($reposicion as $r): ?>
                    <tr>
                        <td>#<?= str_pad((string) $r['id_medicamento'], 2, '0', STR_PAD_LEFT) ?></td>
                        <td><?= e($r['nombre_comercial'] . ' ' . $r['concentracion']) ?>
                            <small class="sub"><?= e($r['presentacion']) ?></small></td>
                        <td><?= e($r['categoria']) ?></td>
                        <td>
                            <?php if ((int) $r['stock'] === 0): ?>
                                <span class="stock stock-agotado">Agotado</span>
                            <?php else: ?>
                                <span class="stock stock-bajo"><?= (int) $r['stock'] ?> uds (Bajo)</span>
                            <?php endif; ?>
                        </td>
                        <td><a href="medicamentos.php?accion=editar&amp;id=<?= (int) $r['id_medicamento'] ?>">Ajustar stock</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

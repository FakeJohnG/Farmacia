<div class="encabezado">
    <h1>Gestión de inventario y stock</h1>
    <a class="btn btn-primario" href="medicamentos.php?accion=nuevo">+ Nuevo medicamento</a>
</div>

<form class="filtros" method="get" action="medicamentos.php" role="search">
    <div class="campo">
        <label for="f-q">Buscar</label>
        <input type="search" id="f-q" name="q" value="<?= e($filtros['q']) ?>"
               placeholder="Nombre comercial o principio activo" maxlength="100">
    </div>
    <div class="campo">
        <label for="f-cat">Categoría</label>
        <select id="f-cat" name="id_categoria">
            <option value="">Todas</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id_categoria'] ?>"
                    <?= (int) $filtros['id_categoria'] === (int) $c['id_categoria'] ? 'selected' : '' ?>>
                    <?= e($c['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="f-estado">Estado</label>
        <select id="f-estado" name="estado">
            <?php foreach (['activos' => 'Activos', 'inactivos' => 'Dados de baja', 'todos' => 'Todos'] as $v => $t): ?>
                <option value="<?= $v ?>" <?= $filtros['estado'] === $v ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <label class="check">
        <input type="checkbox" name="stock_bajo" value="1" <?= $filtros['stock_bajo'] ? 'checked' : '' ?>>
        Solo stock bajo (≤ <?= (int) $umbral ?>)
    </label>
    <div class="filtros-acciones">
        <button type="submit" class="btn">Filtrar</button>
        <a class="btn btn-secundario" href="medicamentos.php">Limpiar</a>
    </div>
</form>

<p class="conteo"><?= count($medicamentos) ?> medicamento(s) encontrado(s)</p>

<?php if (!$medicamentos): ?>
    <p class="vacio">No hay medicamentos que coincidan con los filtros.</p>
<?php else: ?>
    <div class="tabla-scroll">
        <table class="tabla">
            <thead>
            <tr>
                <th>ID</th>
                <th>Medicamento</th>
                <th>Categoría</th>
                <th>Presentación</th>
                <th class="num">Precio</th>
                <th>Stock</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($medicamentos as $m):
                $stock = (int) $m['stock'];
                $activo = (int) $m['estado_activo'] === 1;
                $img = ruta_imagen($m['imagen_url']);
                ?>
                <tr class="<?= $activo ? '' : 'fila-inactiva' ?>">
                    <td>#<?= str_pad((string) $m['id_medicamento'], 2, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <div class="med-celda">
                            <?php if ($img): ?>
                                <img class="miniatura" src="<?= e($img) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="miniatura miniatura-vacia" aria-hidden="true"><?= e(mb_substr($m['nombre_comercial'], 0, 1)) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e($m['nombre_comercial']) ?> <?= e($m['concentracion']) ?></strong>
                                <small class="sub"><?= e($m['principio_activo']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?= e($m['categoria']) ?></td>
                    <td><?= e($m['presentacion']) ?></td>
                    <td class="num"><?= e(dinero($m['precio'])) ?></td>
                    <td>
                        <?php if ($stock === 0): ?>
                            <span class="stock stock-agotado">Agotado</span>
                        <?php elseif ($stock <= $umbral): ?>
                            <span class="stock stock-bajo"><?= $stock ?> uds (Bajo)</span>
                        <?php else: ?>
                            <span class="stock stock-ok"><?= $stock ?> uds</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="insignia <?= $activo ? 'insignia-activo' : 'insignia-inactivo' ?>">
                            <?= $activo ? 'Activo' : 'Baja lógica' ?>
                        </span>
                    </td>
                    <td class="acciones">
                        <a href="medicamentos.php?accion=editar&amp;id=<?= (int) $m['id_medicamento'] ?>">Editar</a>
                        <form method="post" action="medicamentos.php" class="form-inline"
                              data-confirmar="<?= $activo
                                  ? e('¿Desactivar "' . $m['nombre_comercial'] . '"? Dejará de mostrarse en el catálogo, pero se conservará en el historial de pedidos.')
                                  : e('¿Reactivar "' . $m['nombre_comercial'] . '"? Volverá a mostrarse en el catálogo.') ?>">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="<?= $activo ? 'desactivar' : 'reactivar' ?>">
                            <input type="hidden" name="id_medicamento" value="<?= (int) $m['id_medicamento'] ?>">
                            <button type="submit" class="link <?= $activo ? 'link-peligro' : '' ?>">
                                <?= $activo ? 'Desactivar' : 'Reactivar' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

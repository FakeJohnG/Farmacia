<?php
$val = static fn(string $c): string => e($valores[$c] ?? '');
$err = static fn(string $c): string => isset($errores[$c])
    ? '<p class="campo-error" id="err-' . $c . '">' . e($errores[$c]) . '</p>' : '';
?>
<div class="encabezado">
    <h1>Categorías farmacéuticas</h1>
</div>

<div class="dos-columnas">
    <form class="panel formulario" method="post" action="categorias.php">
        <h2><?= $idEditando ? 'Editar categoría' : 'Nueva categoría' ?></h2>
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="guardar">
        <?php if ($idEditando): ?>
            <input type="hidden" name="id_categoria" value="<?= (int) $idEditando ?>">
        <?php endif; ?>

        <div class="campo">
            <label for="nombre">Nombre *</label>
            <input type="text" id="nombre" name="nombre" maxlength="80" required value="<?= $val('nombre') ?>"
                   placeholder="Ej. Analgésicos" <?= isset($errores['nombre']) ? 'aria-invalid="true" aria-describedby="err-nombre"' : '' ?>>
            <?= $err('nombre') ?>
        </div>
        <div class="campo">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" maxlength="255" rows="3"
                      placeholder="Breve descripción (opcional)"><?= $val('descripcion') ?></textarea>
            <?= $err('descripcion') ?>
        </div>
        <div class="form-acciones">
            <?php if ($idEditando): ?>
                <a class="btn btn-secundario" href="categorias.php">Cancelar</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primario"><?= $idEditando ? 'Guardar cambios' : 'Crear categoría' ?></button>
        </div>
    </form>

    <section class="panel">
        <h2>Listado (<?= count($categorias) ?>)</h2>
        <?php if (!$categorias): ?>
            <p class="vacio">Aún no hay categorías. Crea la primera con el formulario.</p>
        <?php else: ?>
            <div class="tabla-scroll">
                <table class="tabla">
                    <thead>
                    <tr><th>Nombre</th><th>Descripción</th><th class="num">Medicamentos</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categorias as $c): $total = (int) $c['total_medicamentos']; ?>
                        <tr class="<?= (int) $idEditando === (int) $c['id_categoria'] ? 'fila-editando' : '' ?>">
                            <td><strong><?= e($c['nombre']) ?></strong></td>
                            <td><?= e($c['descripcion'] ?? '—') ?></td>
                            <td class="num">
                                <a href="medicamentos.php?estado=todos&amp;id_categoria=<?= (int) $c['id_categoria'] ?>">
                                    <?= (int) $c['medicamentos_activos'] ?> activos / <?= $total ?>
                                </a>
                            </td>
                            <td class="acciones">
                                <a href="categorias.php?editar=<?= (int) $c['id_categoria'] ?>">Editar</a>
                                <?php if ($total === 0): ?>
                                    <form method="post" action="categorias.php" class="form-inline"
                                          data-confirmar="<?= e('¿Eliminar la categoría "' . $c['nombre'] . '"?') ?>">
                                        <?= csrf_campo() ?>
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id_categoria" value="<?= (int) $c['id_categoria'] ?>">
                                        <button type="submit" class="link link-peligro">Eliminar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="deshabilitado" title="Tiene medicamentos asociados">Eliminar</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

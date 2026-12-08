<?php
$val = static fn(string $c): string => e($valores[$c] ?? '');
$err = static fn(string $c): string => isset($errores[$c])
    ? '<p class="campo-error" id="err-' . $c . '">' . e($errores[$c]) . '</p>' : '';
$inv = static fn(string $c): string => isset($errores[$c])
    ? 'aria-invalid="true" aria-describedby="err-' . $c . '"' : '';
$imgActual = ruta_imagen($valores['imagen_url'] ?? null);
?>
<div class="encabezado">
    <h1><?= $id ? 'Editar medicamento #' . str_pad((string) $id, 2, '0', STR_PAD_LEFT) : 'Nuevo medicamento' ?></h1>
    <a class="btn btn-secundario" href="medicamentos.php">← Volver al inventario</a>
</div>

<?php if ($errores): ?>
    <div class="alerta alerta-error" role="alert">
        No se pudo guardar. Revisa los <?= count($errores) ?> campo(s) marcados.
    </div>
<?php endif; ?>

<form class="panel formulario" method="post" action="medicamentos.php" enctype="multipart/form-data">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="guardar">
    <?php if ($id): ?>
        <input type="hidden" name="id_medicamento" value="<?= (int) $id ?>">
    <?php endif; ?>

    <div class="grid-form">
        <div class="campo">
            <label for="nombre_comercial">Nombre comercial *</label>
            <input type="text" id="nombre_comercial" name="nombre_comercial" maxlength="100" required
                   value="<?= $val('nombre_comercial') ?>" placeholder="Ej. Paracetamol" <?= $inv('nombre_comercial') ?>>
            <?= $err('nombre_comercial') ?>
        </div>

        <div class="campo">
            <label for="principio_activo">Principio activo *</label>
            <input type="text" id="principio_activo" name="principio_activo" maxlength="100" required
                   value="<?= $val('principio_activo') ?>" placeholder="Ej. Acetaminofén" <?= $inv('principio_activo') ?>>
            <?= $err('principio_activo') ?>
        </div>

        <div class="campo">
            <label for="concentracion">Concentración *</label>
            <input type="text" id="concentracion" name="concentracion" maxlength="50" required
                   value="<?= $val('concentracion') ?>" placeholder="Ej. 500mg, 10mg/ml" <?= $inv('concentracion') ?>>
            <?= $err('concentracion') ?>
        </div>

        <div class="campo">
            <label for="presentacion">Presentación *</label>
            <input type="text" id="presentacion" name="presentacion" maxlength="50" required
                   value="<?= $val('presentacion') ?>" placeholder="Ej. Caja 20 Tab, Frasco 120ml" <?= $inv('presentacion') ?>>
            <?= $err('presentacion') ?>
        </div>

        <div class="campo">
            <label for="id_categoria">Categoría *</label>
            <select id="id_categoria" name="id_categoria" required <?= $inv('id_categoria') ?>>
                <option value="">Selecciona…</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= (int) $c['id_categoria'] ?>"
                        <?= (string) ($valores['id_categoria'] ?? '') === (string) $c['id_categoria'] ? 'selected' : '' ?>>
                        <?= e($c['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $err('id_categoria') ?>
            <small class="ayuda">¿Falta una? <a href="categorias.php">Gestionar categorías</a></small>
        </div>

        <div class="campo campo-dos">
            <div>
                <label for="precio">Precio (B/.) *</label>
                <input type="number" id="precio" name="precio" min="0.01" max="999999.99" step="0.01" required
                       inputmode="decimal" value="<?= $val('precio') ?>" <?= $inv('precio') ?>>
                <?= $err('precio') ?>
            </div>
            <div>
                <label for="stock">Stock (uds) *</label>
                <input type="number" id="stock" name="stock" min="0" step="1" required
                       inputmode="numeric" value="<?= $val('stock') ?>" <?= $inv('stock') ?>>
                <?= $err('stock') ?>
            </div>
        </div>

        <div class="campo campo-ancho">
            <label for="imagen">Imagen del producto</label>
            <div class="imagen-zona">
                <img id="imagen-preview" class="imagen-preview" src="<?= e($imgActual ?? '') ?>" alt="Vista previa"
                     <?= $imgActual ? '' : 'hidden' ?>>
                <div>
                    <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp" <?= $inv('imagen') ?>>
                    <?= $err('imagen') ?>
                    <small class="ayuda">JPG, PNG o WEBP, máximo 2 MB. Si subes un archivo, reemplaza la URL.</small>
                    <label for="imagen_url" class="sub-label">…o pega una URL de imagen</label>
                    <input type="text" id="imagen_url" name="imagen_url" maxlength="255"
                           value="<?= $val('imagen_url') ?>" placeholder="https://…" <?= $inv('imagen_url') ?>>
                    <?= $err('imagen_url') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="form-acciones">
        <a class="btn btn-secundario" href="medicamentos.php">Cancelar</a>
        <button type="submit" class="btn btn-primario"><?= $id ? 'Guardar cambios' : 'Registrar medicamento' ?></button>
    </div>
</form>

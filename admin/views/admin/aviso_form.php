<?php
$val = static fn(string $c): string => e($valores[$c] ?? '');
$err = static fn(string $c): string => isset($errores[$c])
    ? '<p class="campo-error" id="err-' . $c . '">' . e($errores[$c]) . '</p>' : '';
$inv = static fn(string $c): string => isset($errores[$c])
    ? 'aria-invalid="true" aria-describedby="err-' . $c . '"' : '';
$imgActual = ruta_imagen($valores['imagen_url'] ?? null);
?>
<div class="encabezado">
    <h1><?= $id ? 'Editar aviso' : 'Nuevo aviso' ?></h1>
    <a class="btn btn-secundario" href="avisos.php">← Volver a avisos</a>
</div>

<?php if ($errores): ?>
    <div class="alerta alerta-error" role="alert">
        No se pudo guardar. Revisa los <?= count($errores) ?> campo(s) marcados.
    </div>
<?php endif; ?>

<form class="panel formulario" method="post" action="avisos.php" enctype="multipart/form-data">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="guardar">
    <?php if ($id): ?>
        <input type="hidden" name="id_aviso" value="<?= (int) $id ?>">
    <?php endif; ?>

    <div class="grid-form">
        <div class="campo campo-ancho">
            <label for="titulo">Título *</label>
            <input type="text" id="titulo" name="titulo" maxlength="120" required
                   value="<?= $val('titulo') ?>" placeholder="Ej. Campaña de vacunación contra la influenza" <?= $inv('titulo') ?>>
            <?= $err('titulo') ?>
        </div>

        <div class="campo campo-ancho">
            <label for="contenido">Contenido *</label>
            <textarea id="contenido" name="contenido" rows="5" maxlength="1000" required
                      placeholder="Texto que verán los clientes en la página de inicio" <?= $inv('contenido') ?>><?= $val('contenido') ?></textarea>
            <?= $err('contenido') ?>
            <small class="ayuda">Máximo 1000 caracteres.</small>
        </div>

        <div class="campo">
            <label for="fecha_inicio">Se muestra desde *</label>
            <input type="date" id="fecha_inicio" name="fecha_inicio" required
                   value="<?= $val('fecha_inicio') ?>" <?= $inv('fecha_inicio') ?>>
            <?= $err('fecha_inicio') ?>
        </div>

        <div class="campo">
            <label for="fecha_fin">Hasta *</label>
            <input type="date" id="fecha_fin" name="fecha_fin" required
                   value="<?= $val('fecha_fin') ?>" <?= $inv('fecha_fin') ?>>
            <?= $err('fecha_fin') ?>
        </div>

        <div class="campo campo-ancho">
            <label for="imagen">Imagen (opcional)</label>
            <div class="imagen-zona">
                <img id="imagen-preview" class="imagen-preview" src="<?= e($imgActual ?? '') ?>" alt="Vista previa"
                     <?= $imgActual ? '' : 'hidden' ?>>
                <div>
                    <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp" <?= $inv('imagen') ?>>
                    <?= $err('imagen') ?>
                    <small class="ayuda">JPG, PNG o WEBP, máximo 2 MB.</small>
                    <label for="imagen_url" class="sub-label">…o pega una URL de imagen</label>
                    <input type="text" id="imagen_url" name="imagen_url" maxlength="255"
                           value="<?= $val('imagen_url') ?>" placeholder="https://…" <?= $inv('imagen_url') ?>>
                    <?= $err('imagen_url') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="form-acciones">
        <a class="btn btn-secundario" href="avisos.php">Cancelar</a>
        <button type="submit" class="btn btn-primario"><?= $id ? 'Guardar cambios' : 'Publicar aviso' ?></button>
    </div>
</form>

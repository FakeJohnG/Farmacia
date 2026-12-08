<?php
$etiquetas = [
    'vigente'    => ['Vigente',    'insignia-activo'],
    'programado' => ['Programado', 'insignia-programado'],
    'vencido'    => ['Vencido',    'insignia-vencido'],
    'inactivo'   => ['Oculto',     'insignia-inactivo'],
];
$filtros = ['todos' => 'Todos', 'vigente' => 'Vigentes', 'programado' => 'Programados',
            'vencido' => 'Vencidos', 'inactivo' => 'Ocultos'];
?>
<div class="encabezado">
    <h1>Avisos sanitarios y promociones</h1>
    <a class="btn btn-primario" href="avisos.php?accion=nuevo">+ Nuevo aviso</a>
</div>

<p class="ayuda-pagina">Los avisos <strong>vigentes</strong> (publicados y dentro de sus fechas) se muestran en la página de inicio.</p>

<nav class="pestanas" aria-label="Filtrar avisos">
    <?php foreach ($filtros as $clave => $texto): ?>
        <a href="avisos.php?filtro=<?= $clave ?>" class="<?= $filtro === $clave ? 'activo' : '' ?>"
           <?= $filtro === $clave ? 'aria-current="page"' : '' ?>><?= $texto ?></a>
    <?php endforeach; ?>
</nav>

<?php if (!$avisos): ?>
    <p class="vacio">No hay avisos en esta vista.</p>
<?php else: ?>
    <div class="tabla-scroll">
        <table class="tabla">
            <thead>
            <tr>
                <th>Aviso</th>
                <th>Vigencia</th>
                <th>Estado</th>
                <th>Creado por</th>
                <th>Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($avisos as $a):
                $sit = Aviso::situacion($a, $hoy);
                [$texto, $clase] = $etiquetas[$sit];
                $activo = (int) $a['estado_activo'] === 1;
                $img = ruta_imagen($a['imagen_url']);
                ?>
                <tr class="<?= $activo ? '' : 'fila-inactiva' ?>">
                    <td>
                        <div class="med-celda">
                            <?php if ($img): ?>
                                <img class="miniatura" src="<?= e($img) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="miniatura miniatura-vacia" aria-hidden="true">!</span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e($a['titulo']) ?></strong>
                                <small class="sub"><?= e(mb_strimwidth($a['contenido'], 0, 90, '…')) ?></small>
                            </div>
                        </div>
                    </td>
                    <td class="sin-salto">
                        <?= e(date('d/m/Y', strtotime($a['fecha_inicio']))) ?> –
                        <?= e(date('d/m/Y', strtotime($a['fecha_fin']))) ?>
                    </td>
                    <td><span class="insignia <?= $clase ?>"><?= $texto ?></span></td>
                    <td><?= e($a['creador']) ?></td>
                    <td class="acciones">
                        <a href="avisos.php?accion=editar&amp;id=<?= (int) $a['id_aviso'] ?>">Editar</a>
                        <form method="post" action="avisos.php" class="form-inline">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="<?= $activo ? 'ocultar' : 'publicar' ?>">
                            <input type="hidden" name="id_aviso" value="<?= (int) $a['id_aviso'] ?>">
                            <button type="submit" class="link"><?= $activo ? 'Ocultar' : 'Publicar' ?></button>
                        </form>
                        <form method="post" action="avisos.php" class="form-inline"
                              data-confirmar="<?= e('¿Eliminar definitivamente el aviso "' . $a['titulo'] . '"?') ?>">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_aviso" value="<?= (int) $a['id_aviso'] ?>">
                            <button type="submit" class="link link-peligro">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

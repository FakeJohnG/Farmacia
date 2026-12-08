<?php
/**
 * Bloque de avisos vigentes para la página de inicio (RF-11).
 * Uso: <?php include __DIR__ . '/include/avisos_publicos.php'; ?>
 * Muestra solo avisos activos cuya fecha de hoy esté entre inicio y fin.
 * Si no hay avisos vigentes, no imprime nada.
 */
declare(strict_types=1);

require_once __DIR__ . '/../admin/models/Aviso.php';

(static function (): void {
    try {
        require __DIR__ . '/../Funciones/conexion.php';   // define $servidor, $usuario, $contrasena, $baseDatos
        $pdo = new PDO(
            "mysql:host={$servidor};dbname={$baseDatos};charset=utf8mb4",
            $usuario,
            $contrasena,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $avisos = (new Aviso($pdo))->vigentes(3);
    } catch (Throwable $e) {
        // Si falla la consulta, la página de inicio se sigue mostrando sin avisos.
        error_log('Avisos públicos: ' . $e->getMessage());
        return;
    }

    if (!$avisos) {
        return;
    }

    $esc = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $base = defined('BASE_URL') ? BASE_URL : '';
    ?>
    <link rel="stylesheet" href="<?= $esc($base) ?>/assests/css/avisos.css">
    <section class="avisos" aria-labelledby="avisos-titulo">
        <h2 id="avisos-titulo" class="avisos-encabezado">Avisos y promociones</h2>
        <div class="avisos-lista">
            <?php foreach ($avisos as $a):
                $img = $a['imagen_url'];
                if ($img && !preg_match('#^https?://#i', $img)) {
                    $img = $base . '/' . ltrim($img, '/');
                }
                ?>
                <article class="aviso">
                    <?php if ($img): ?>
                        <img class="aviso-imagen" src="<?= $esc($img) ?>" alt="" loading="lazy">
                    <?php endif; ?>
                    <div class="aviso-cuerpo">
                        <h3><?= $esc($a['titulo']) ?></h3>
                        <p><?= nl2br($esc($a['contenido'])) ?></p>
                        <p class="aviso-vigencia">Válido hasta el <?= $esc(date('d/m/Y', strtotime($a['fecha_fin']))) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
})();

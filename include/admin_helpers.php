<?php
/**
 * Utilidades del panel de administración (Módulo C).
 * Las usa también el Módulo E (pedidos y avisos) para que todo el
 * panel tenga el mismo layout, mensajes y protección CSRF.
 */
declare(strict_types=1);

/** Escapa texto para imprimirlo en HTML (evita XSS). */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/* ---------- Protección CSRF para formularios POST ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verificar(): void
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!is_string($enviado) || !hash_equals($_SESSION['csrf_token'] ?? '', $enviado)) {
        http_response_code(400);
        exit('Solicitud inválida (token de seguridad). Recarga la página e intenta de nuevo.');
    }
}

/* ---------- Mensajes flash (se muestran una vez tras redirigir) ---------- */

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flash_obtener(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- Formato ---------- */

function dinero($valor): string
{
    return 'B/. ' . number_format((float) $valor, 2, '.', ',');
}

/** Convierte imagen_url guardada en BD a una ruta usable desde /admin. */
function ruta_imagen(?string $url): ?string
{
    if ($url === null || $url === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    return '../' . ltrim($url, '/');
}

/* ---------- Render con el layout del panel ---------- */

/**
 * @param string $vista   nombre del archivo en views/admin (sin .php)
 * @param array  $datos   variables disponibles en la vista
 * @param string $titulo  título de la página
 * @param string $seccion ítem del menú lateral a resaltar
 */
function render_admin(string $vista, array $datos, string $titulo, string $seccion): void
{
    $dirVistas = __DIR__ . '/../admin/views/admin/';
    extract($datos, EXTR_SKIP);
    $mensajesFlash = flash_obtener();
    require $dirVistas . 'layout_inicio.php';
    require $dirVistas . $vista . '.php';
    require $dirVistas . 'layout_fin.php';
}

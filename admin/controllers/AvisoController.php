<?php
/**
 * Controlador de avisos sanitarios y promociones (RF-11).
 * Listar con filtro, crear, editar, ocultar/publicar y eliminar.
 * La autorización (rol Admin) ya fue verificada en admin/_bootstrap.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/../models/Aviso.php';

class AvisoController
{
    private const MAX_BYTES_IMAGEN = 2 * 1024 * 1024; // 2 MB
    private const TIPOS_IMAGEN = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    private const FILTROS = ['todos', 'vigente', 'programado', 'vencido', 'inactivo'];

    private Aviso $avisos;

    public function __construct(PDO $db)
    {
        $this->avisos = new Aviso($db);
    }

    public function manejar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verificar();
            switch ($_POST['accion'] ?? '') {
                case 'guardar':   $this->guardar(); return;
                case 'ocultar':   $this->cambiarEstado(false); return;
                case 'publicar':  $this->cambiarEstado(true); return;
                case 'eliminar':  $this->eliminar(); return;
                default:
                    http_response_code(400);
                    exit('Acción no válida.');
            }
        }

        switch ($_GET['accion'] ?? 'listar') {
            case 'nuevo':
                $hoy = date('Y-m-d');
                $this->formulario([
                    'fecha_inicio' => $hoy,
                    'fecha_fin'    => date('Y-m-d', strtotime('+30 days')),
                ], [], null);
                return;
            case 'editar':
                $aviso = $this->buscarOAbortar($_GET['id'] ?? null);
                $this->formulario($aviso, [], (int) $aviso['id_aviso']);
                return;
            default:
                $this->listar();
        }
    }

    private function listar(): void
    {
        $filtro = $_GET['filtro'] ?? 'todos';
        if (!in_array($filtro, self::FILTROS, true)) {
            $filtro = 'todos';
        }
        render_admin('avisos_lista', [
            'avisos' => $this->avisos->listar($filtro),
            'filtro' => $filtro,
            'hoy'    => date('Y-m-d'),
        ], 'Avisos sanitarios', 'avisos');
    }

    private function formulario(array $valores, array $errores, ?int $id): void
    {
        render_admin('aviso_form', [
            'valores' => $valores,
            'errores' => $errores,
            'id'      => $id,
        ], $id ? 'Editar aviso' : 'Nuevo aviso', 'avisos');
    }

    private function guardar(): void
    {
        $id = null;
        if (!empty($_POST['id_aviso'])) {
            $id = (int) $this->buscarOAbortar($_POST['id_aviso'])['id_aviso'];
        }

        $entrada = $_POST;
        $errorImagen = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            [$ruta, $errorImagen] = $this->procesarImagen($_FILES['imagen']);
            if ($ruta !== null) {
                $entrada['imagen_url'] = $ruta;
            }
        }

        [$datos, $errores] = $this->avisos->validar($entrada);
        if ($errorImagen) {
            $errores['imagen'] = $errorImagen;
        }

        if ($errores) {
            http_response_code(422);
            $this->formulario($entrada, $errores, $id);
            return;
        }

        if ($id === null) {
            $this->avisos->crear($datos, (int) $_SESSION['id_usuario']);
            flash('exito', "Aviso \"{$datos['titulo']}\" publicado.");
        } else {
            $this->avisos->actualizar($id, $datos);
            flash('exito', "Aviso \"{$datos['titulo']}\" actualizado.");
        }
        redirigir('avisos.php');
    }

    private function cambiarEstado(bool $activo): void
    {
        $aviso = $this->buscarOAbortar($_POST['id_aviso'] ?? null);
        $this->avisos->cambiarEstado((int) $aviso['id_aviso'], $activo);
        flash('exito', $activo
            ? "\"{$aviso['titulo']}\" vuelve a estar publicado."
            : "\"{$aviso['titulo']}\" se ocultó de la página de inicio.");
        redirigir('avisos.php');
    }

    private function eliminar(): void
    {
        $aviso = $this->buscarOAbortar($_POST['id_aviso'] ?? null);
        $this->avisos->eliminar((int) $aviso['id_aviso']);
        flash('exito', "Aviso \"{$aviso['titulo']}\" eliminado.");
        redirigir('avisos.php');
    }

    private function buscarOAbortar($idCrudo): array
    {
        $id = filter_var($idCrudo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $aviso = $id ? $this->avisos->obtenerPorId($id) : null;
        if (!$aviso) {
            flash('error', 'El aviso solicitado no existe.');
            redirigir('avisos.php');
        }
        return $aviso;
    }

    /** @return array [rutaRelativa|null, mensajeError|null] */
    private function procesarImagen(array $archivo): array
    {
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return [null, 'No se pudo subir la imagen (código ' . (int) $archivo['error'] . ').'];
        }
        if ($archivo['size'] > self::MAX_BYTES_IMAGEN) {
            return [null, 'La imagen no puede pesar más de 2 MB.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!isset(self::TIPOS_IMAGEN[$mime])) {
            return [null, 'Formato no permitido. Usa JPG, PNG o WEBP.'];
        }

        $carpeta = __DIR__ . '/../../uploads/avisos/';
        if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) {
            return [null, 'No se pudo crear la carpeta de imágenes.'];
        }
        $nombre = 'aviso_' . bin2hex(random_bytes(8)) . '.' . self::TIPOS_IMAGEN[$mime];
        if (!move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre)) {
            return [null, 'No se pudo guardar la imagen en el servidor.'];
        }
        return ['uploads/avisos/' . $nombre, null];
    }
}

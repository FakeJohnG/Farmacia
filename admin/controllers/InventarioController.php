<?php
/**
 * Controlador del inventario de medicamentos (RF-09 / CU-09).
 * Maneja: listar con filtros, nuevo, editar, guardar, desactivar (baja lógica)
 * y reactivar. La autorización ya fue verificada en admin/_bootstrap.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/../models/Medicamento.php';
require_once __DIR__ . '/../models/Categoria.php';

class InventarioController
{
    private const MAX_BYTES_IMAGEN = 2 * 1024 * 1024; // 2 MB
    private const TIPOS_IMAGEN = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private Medicamento $medicamentos;
    private Categoria $categorias;

    public function __construct(PDO $db)
    {
        $this->medicamentos = new Medicamento($db);
        $this->categorias   = new Categoria($db);
    }

    /** Despacha la petición según método HTTP y acción. */
    public function manejar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verificar();
            $accion = $_POST['accion'] ?? '';
            switch ($accion) {
                case 'guardar':    $this->guardar(); return;
                case 'desactivar': $this->cambiarEstado(false); return;
                case 'reactivar':  $this->cambiarEstado(true); return;
                default:
                    http_response_code(400);
                    exit('Acción no válida.');
            }
        }

        $accion = $_GET['accion'] ?? 'listar';
        switch ($accion) {
            case 'nuevo':
                $this->formulario([], [], null);
                return;
            case 'editar':
                $med = $this->buscarOAbortar($_GET['id'] ?? null);
                $this->formulario($med, [], (int) $med['id_medicamento']);
                return;
            default:
                $this->listar();
        }
    }

    /* ---------------------- Acciones ---------------------- */

    private function listar(): void
    {
        $estado = $_GET['estado'] ?? 'activos';
        $filtros = [
            'q'            => trim((string) ($_GET['q'] ?? '')),
            'id_categoria' => filter_var($_GET['id_categoria'] ?? null, FILTER_VALIDATE_INT) ?: null,
            'estado'       => in_array($estado, ['activos', 'inactivos', 'todos'], true) ? $estado : 'activos',
            'stock_bajo'   => !empty($_GET['stock_bajo']),
        ];

        render_admin('medicamentos_lista', [
            'medicamentos' => $this->medicamentos->listar($filtros),
            'categorias'   => $this->categorias->listarParaSelect(),
            'filtros'      => $filtros,
            'umbral'       => Medicamento::STOCK_BAJO,
        ], 'Inventario de medicamentos', 'inventario');
    }

    private function formulario(array $valores, array $errores, ?int $id): void
    {
        $categorias = $this->categorias->listarParaSelect();
        if (!$categorias) {
            flash('error', 'Primero debes crear al menos una categoría.');
            redirigir('categorias.php');
        }

        render_admin('medicamento_form', [
            'valores'    => $valores,
            'errores'    => $errores,
            'id'         => $id,
            'categorias' => $categorias,
        ], $id ? 'Editar medicamento' : 'Nuevo medicamento', 'inventario');
    }

    private function guardar(): void
    {
        $id = null;
        $actual = null;
        if (!empty($_POST['id_medicamento'])) {
            $actual = $this->buscarOAbortar($_POST['id_medicamento']);
            $id = (int) $actual['id_medicamento'];
        }

        $entrada = $_POST;

        // Si se subió un archivo, reemplaza la URL escrita a mano.
        $errorImagen = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            [$ruta, $errorImagen] = $this->procesarImagen($_FILES['imagen']);
            if ($ruta !== null) {
                $entrada['imagen_url'] = $ruta;
            }
        }

        [$datos, $errores] = $this->medicamentos->validar($entrada, $id);
        if ($errorImagen) {
            $errores['imagen'] = $errorImagen;
        }

        if ($errores) {
            // Se vuelve a mostrar el formulario con lo escrito y los errores.
            http_response_code(422);
            $this->formulario(array_merge($entrada, ['id_medicamento' => $id]), $errores, $id);
            return;
        }

        if ($id === null) {
            $nuevoId = $this->medicamentos->crear($datos);
            flash('exito', "Medicamento \"{$datos['nombre_comercial']}\" registrado con el ID #{$nuevoId}.");
        } else {
            $this->medicamentos->actualizar($id, $datos);
            flash('exito', "Medicamento \"{$datos['nombre_comercial']}\" actualizado.");
        }
        redirigir('medicamentos.php');
    }

    private function cambiarEstado(bool $activo): void
    {
        $med = $this->buscarOAbortar($_POST['id_medicamento'] ?? null);
        $this->medicamentos->cambiarEstado((int) $med['id_medicamento'], $activo);

        flash('exito', $activo
            ? "\"{$med['nombre_comercial']}\" fue reactivado y vuelve a mostrarse en el catálogo."
            : "\"{$med['nombre_comercial']}\" fue desactivado (baja lógica). Ya no aparece en el catálogo, pero se conserva en el historial de pedidos.");

        $volver = $activo ? 'medicamentos.php?estado=inactivos' : 'medicamentos.php';
        redirigir($volver);
    }

    /* ---------------------- Apoyo ---------------------- */

    private function buscarOAbortar($idCrudo): array
    {
        $id = filter_var($idCrudo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $med = $id ? $this->medicamentos->obtenerPorId($id) : null;
        if (!$med) {
            flash('error', 'El medicamento solicitado no existe.');
            redirigir('medicamentos.php');
        }
        return $med;
    }

    /**
     * Valida y guarda la imagen subida.
     * @return array [rutaRelativa|null, mensajeError|null]
     */
    private function procesarImagen(array $archivo): array
    {
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return [null, 'No se pudo subir la imagen (código ' . (int) $archivo['error'] . ').'];
        }
        if ($archivo['size'] > self::MAX_BYTES_IMAGEN) {
            return [null, 'La imagen no puede pesar más de 2 MB.'];
        }

        // Se valida el contenido real del archivo, no la extensión que manda el navegador.
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!isset(self::TIPOS_IMAGEN[$mime])) {
            return [null, 'Formato no permitido. Usa JPG, PNG o WEBP.'];
        }

        $nombre  = 'med_' . bin2hex(random_bytes(8)) . '.' . self::TIPOS_IMAGEN[$mime];
        $destino = __DIR__ . '/../../uploads/medicamentos/' . $nombre;
        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            return [null, 'No se pudo guardar la imagen en el servidor.'];
        }
        return ['uploads/medicamentos/' . $nombre, null];
    }
}

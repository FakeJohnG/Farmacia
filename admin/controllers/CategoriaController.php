<?php
/**
 * Controlador de categorías farmacéuticas (apoyo de RF-09).
 * Crear, editar y eliminar (solo si no tiene medicamentos asociados).
 */
declare(strict_types=1);

require_once __DIR__ . '/../models/Categoria.php';

class CategoriaController
{
    private Categoria $categorias;

    public function __construct(PDO $db)
    {
        $this->categorias = new Categoria($db);
    }

    public function manejar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verificar();
            $accion = $_POST['accion'] ?? '';
            if ($accion === 'guardar') {
                $this->guardar();
                return;
            }
            if ($accion === 'eliminar') {
                $this->eliminar();
                return;
            }
            http_response_code(400);
            exit('Acción no válida.');
        }

        $editando = null;
        if (isset($_GET['editar'])) {
            $editando = $this->buscarOAbortar($_GET['editar']);
        }
        $this->mostrar($editando ?? [], [], $editando ? (int) $editando['id_categoria'] : null);
    }

    private function mostrar(array $valores, array $errores, ?int $idEditando): void
    {
        render_admin('categorias', [
            'categorias' => $this->categorias->listar(),
            'valores'    => $valores,
            'errores'    => $errores,
            'idEditando' => $idEditando,
        ], 'Categorías', 'categorias');
    }

    private function guardar(): void
    {
        $id = null;
        if (!empty($_POST['id_categoria'])) {
            $id = (int) $this->buscarOAbortar($_POST['id_categoria'])['id_categoria'];
        }

        [$datos, $errores] = $this->categorias->validar($_POST, $id);
        if ($errores) {
            http_response_code(422);
            $this->mostrar($_POST, $errores, $id);
            return;
        }

        if ($id === null) {
            $this->categorias->crear($datos);
            flash('exito', "Categoría \"{$datos['nombre']}\" creada.");
        } else {
            $this->categorias->actualizar($id, $datos);
            flash('exito', "Categoría \"{$datos['nombre']}\" actualizada.");
        }
        redirigir('categorias.php');
    }

    private function eliminar(): void
    {
        $cat = $this->buscarOAbortar($_POST['id_categoria'] ?? null);
        $id  = (int) $cat['id_categoria'];
        $total = $this->categorias->contarMedicamentos($id);

        if ($total > 0) {
            flash('error', "No se puede eliminar \"{$cat['nombre']}\": tiene {$total} medicamento(s) asociado(s). Reasígnalos a otra categoría primero.");
        } elseif ($this->categorias->eliminar($id)) {
            flash('exito', "Categoría \"{$cat['nombre']}\" eliminada.");
        }
        redirigir('categorias.php');
    }

    private function buscarOAbortar($idCrudo): array
    {
        $id  = filter_var($idCrudo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $cat = $id ? $this->categorias->obtenerPorId($id) : null;
        if (!$cat) {
            flash('error', 'La categoría solicitada no existe.');
            redirigir('categorias.php');
        }
        return $cat;
    }
}

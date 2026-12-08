<?php
/**
 * Modelo Categoria — acceso a datos de la tabla `categorias`.
 * Módulo C (Inventario). Todas las consultas usan sentencias preparadas (RNF-02).
 */
declare(strict_types=1);

class Categoria
{
    public const MAX_NOMBRE      = 80;
    public const MAX_DESCRIPCION = 255;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Categorías con el conteo de medicamentos (total y activos). */
    public function listar(): array
    {
        $sql = "SELECT c.id_categoria, c.nombre, c.descripcion,
                       COUNT(m.id_medicamento)                 AS total_medicamentos,
                       COALESCE(SUM(m.estado_activo = 1), 0)   AS medicamentos_activos
                  FROM categorias c
             LEFT JOIN medicamentos m ON m.id_categoria = c.id_categoria
              GROUP BY c.id_categoria, c.nombre, c.descripcion
              ORDER BY c.nombre";
        return $this->db->query($sql)->fetchAll();
    }

    /** Lista corta para los <select> de formularios y filtros. */
    public function listarParaSelect(): array
    {
        return $this->db->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre")->fetchAll();
    }

    public function obtenerPorId(int $id): ?array
    {
        $st = $this->db->prepare("SELECT id_categoria, nombre, descripcion FROM categorias WHERE id_categoria = :id");
        $st->execute([':id' => $id]);
        $fila = $st->fetch();
        return $fila ?: null;
    }

    public function existe(int $id): bool
    {
        $st = $this->db->prepare("SELECT 1 FROM categorias WHERE id_categoria = :id");
        $st->execute([':id' => $id]);
        return (bool) $st->fetchColumn();
    }

    public function contarMedicamentos(int $id): int
    {
        $st = $this->db->prepare("SELECT COUNT(*) FROM medicamentos WHERE id_categoria = :id");
        $st->execute([':id' => $id]);
        return (int) $st->fetchColumn();
    }

    /**
     * Valida y limpia los datos de entrada.
     * @return array [datosLimpios, errores]  (errores vacío = válido)
     */
    public function validar(array $entrada, ?int $idExcluir = null): array
    {
        $errores = [];
        $nombre = is_scalar($entrada['nombre'] ?? null) ? trim(preg_replace('/\s+/u', ' ', (string) $entrada['nombre'])) : '';
        $descripcion = is_scalar($entrada['descripcion'] ?? null) ? trim((string) $entrada['descripcion']) : '';

        if ($nombre === '') {
            $errores['nombre'] = 'El nombre de la categoría es obligatorio.';
        } elseif (mb_strlen($nombre) > self::MAX_NOMBRE) {
            $errores['nombre'] = 'El nombre admite máximo ' . self::MAX_NOMBRE . ' caracteres.';
        } elseif ($this->nombreEnUso($nombre, $idExcluir)) {
            $errores['nombre'] = 'Ya existe una categoría con ese nombre.';
        }

        if (mb_strlen($descripcion) > self::MAX_DESCRIPCION) {
            $errores['descripcion'] = 'La descripción admite máximo ' . self::MAX_DESCRIPCION . ' caracteres.';
        }

        $datos = [
            'nombre'      => $nombre,
            'descripcion' => $descripcion === '' ? null : $descripcion,
        ];
        return [$datos, $errores];
    }

    private function nombreEnUso(string $nombre, ?int $idExcluir): bool
    {
        $st = $this->db->prepare(
            "SELECT 1 FROM categorias WHERE LOWER(nombre) = LOWER(:nombre) AND id_categoria <> :excluir"
        );
        $st->execute([':nombre' => $nombre, ':excluir' => $idExcluir ?? 0]);
        return (bool) $st->fetchColumn();
    }

    public function crear(array $d): int
    {
        $st = $this->db->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (:nombre, :descripcion)");
        $st->execute([':nombre' => $d['nombre'], ':descripcion' => $d['descripcion']]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $st = $this->db->prepare(
            "UPDATE categorias SET nombre = :nombre, descripcion = :descripcion WHERE id_categoria = :id"
        );
        $st->execute([':nombre' => $d['nombre'], ':descripcion' => $d['descripcion'], ':id' => $id]);
    }

    /**
     * Eliminación física SOLO si la categoría no tiene medicamentos
     * (ni activos ni dados de baja), para no romper la llave foránea
     * ni el historial de pedidos.
     */
    public function eliminar(int $id): bool
    {
        if ($this->contarMedicamentos($id) > 0) {
            return false;
        }
        $st = $this->db->prepare("DELETE FROM categorias WHERE id_categoria = :id");
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }
}

<?php
/**
 * Modelo Medicamento — acceso a datos de la tabla `medicamentos`.
 * Módulo C (Inventario).
 *
 * Este modelo también lo puede usar el Módulo B en api/medicamentos.php
 * (POST/PUT/DELETE) para que la API y el panel validen EXACTAMENTE igual:
 *     $m = new Medicamento($pdo);
 *     [$datos, $errores] = $m->validar($json);
 *     if ($errores) { http_response_code(400); ... }
 */
declare(strict_types=1);

require_once __DIR__ . '/Categoria.php';

class Medicamento
{
    /** Unidades a partir de las cuales el stock se considera bajo. */
    public const STOCK_BAJO   = 5;
    public const PRECIO_MAX   = 999999.99;   // DECIMAL(8,2)
    public const STOCK_MAX    = 1000000;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /* ======================= CONSULTAS ======================= */

    /**
     * @param array $f  Filtros opcionales:
     *   q            texto en nombre comercial o principio activo
     *   id_categoria int
     *   estado       'activos' (defecto) | 'inactivos' | 'todos'
     *   stock_bajo   bool (solo stock <= STOCK_BAJO)
     */
    public function listar(array $f = []): array
    {
        $sql = "SELECT m.id_medicamento, m.id_categoria, m.nombre_comercial, m.principio_activo,
                       m.concentracion, m.presentacion, m.precio, m.stock, m.imagen_url,
                       m.estado_activo, c.nombre AS categoria
                  FROM medicamentos m
            INNER JOIN categorias c ON c.id_categoria = m.id_categoria
                 WHERE 1 = 1";
        $p = [];

        if (!empty($f['q'])) {
            $texto = '%' . addcslashes((string) $f['q'], '%_\\') . '%';
            $sql .= " AND (m.nombre_comercial LIKE :q1 OR m.principio_activo LIKE :q2)";
            $p[':q1'] = $texto;
            $p[':q2'] = $texto;
        }
        if (!empty($f['id_categoria'])) {
            $sql .= " AND m.id_categoria = :cat";
            $p[':cat'] = (int) $f['id_categoria'];
        }

        $estado = $f['estado'] ?? 'activos';
        if ($estado === 'activos') {
            $sql .= " AND m.estado_activo = 1";
        } elseif ($estado === 'inactivos') {
            $sql .= " AND m.estado_activo = 0";
        }

        if (!empty($f['stock_bajo'])) {
            $sql .= " AND m.stock <= :umbral";
            $p[':umbral'] = self::STOCK_BAJO;
        }

        $sql .= " ORDER BY m.nombre_comercial, m.concentracion";

        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function obtenerPorId(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT m.*, c.nombre AS categoria
               FROM medicamentos m
         INNER JOIN categorias c ON c.id_categoria = m.id_categoria
              WHERE m.id_medicamento = :id"
        );
        $st->execute([':id' => $id]);
        $fila = $st->fetch();
        return $fila ?: null;
    }

    /** Indicadores para el Dashboard general del panel. */
    public function resumen(): array
    {
        $st = $this->db->prepare(
            "SELECT COALESCE(SUM(estado_activo = 1), 0)                                   AS activos,
                    COALESCE(SUM(estado_activo = 0), 0)                                   AS inactivos,
                    COALESCE(SUM(estado_activo = 1 AND stock = 0), 0)                     AS agotados,
                    COALESCE(SUM(estado_activo = 1 AND stock > 0 AND stock <= :u), 0)     AS stock_bajo,
                    COALESCE(SUM(CASE WHEN estado_activo = 1 THEN precio * stock END), 0) AS valor_inventario,
                    COALESCE(SUM(CASE WHEN estado_activo = 1 THEN stock END), 0)          AS unidades
               FROM medicamentos"
        );
        $st->execute([':u' => self::STOCK_BAJO]);
        return $st->fetch();
    }

    /** Medicamentos activos que necesitan reposición (stock bajo o agotado). */
    public function paraReposicion(int $limite = 10): array
    {
        $st = $this->db->prepare(
            "SELECT m.id_medicamento, m.nombre_comercial, m.concentracion, m.presentacion,
                    m.stock, c.nombre AS categoria
               FROM medicamentos m
         INNER JOIN categorias c ON c.id_categoria = m.id_categoria
              WHERE m.estado_activo = 1 AND m.stock <= :u
           ORDER BY m.stock, m.nombre_comercial
              LIMIT :lim"
        );
        $st->bindValue(':u', self::STOCK_BAJO, PDO::PARAM_INT);
        $st->bindValue(':lim', $limite, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    /* ======================= VALIDACIÓN ======================= */

    /**
     * Valida y normaliza los datos de un medicamento en el SERVIDOR.
     * @param array    $entrada   $_POST o JSON decodificado
     * @param int|null $idExcluir id propio al editar (para el control de duplicados)
     * @return array [datosLimpios, errores]  (errores vacío = válido)
     */
    public function validar(array $entrada, ?int $idExcluir = null): array
    {
        $errores = [];
        $datos   = [];
        $txt = static function (string $k) use ($entrada): string {
            $v = $entrada[$k] ?? '';
            return is_scalar($v) ? trim(preg_replace('/\s+/u', ' ', (string) $v)) : '';
        };

        // --- Textos obligatorios ---
        $textos = [  // campo => [máx. caracteres, etiqueta, terminación de género]
            'nombre_comercial' => [100, 'El nombre comercial', 'o'],
            'principio_activo' => [100, 'El principio activo', 'o'],
            'concentracion'    => [50,  'La concentración',    'a'],
            'presentacion'     => [50,  'La presentación',     'a'],
        ];
        foreach ($textos as $campo => [$max, $etiqueta, $g]) {
            $v = $txt($campo);
            if ($v === '') {
                $errores[$campo] = "$etiqueta es obligatori{$g}.";
            } elseif (mb_strlen($v) > $max) {
                $errores[$campo] = "$etiqueta admite máximo $max caracteres.";
            }
            $datos[$campo] = $v;
        }

        // --- Categoría (debe existir) ---
        $idCat = filter_var($txt('id_categoria'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idCat === false) {
            $errores['id_categoria'] = 'Selecciona una categoría.';
        } elseif (!(new Categoria($this->db))->existe($idCat)) {
            $errores['id_categoria'] = 'La categoría seleccionada no existe.';
        }
        $datos['id_categoria'] = $idCat === false ? null : $idCat;

        // --- Precio: positivo, máximo 2 decimales ---
        $precio = str_replace(',', '.', $txt('precio'));
        if ($precio === '') {
            $errores['precio'] = 'El precio es obligatorio.';
        } elseif (is_numeric($precio) && (float) $precio < 0) {
            $errores['precio'] = 'El precio no puede ser negativo.';
        } elseif (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $precio)) {
            $errores['precio'] = 'El precio debe ser un número con máximo 2 decimales (ej. 3.50).';
        } elseif ((float) $precio <= 0) {
            $errores['precio'] = 'El precio debe ser mayor que 0.';
        }
        $datos['precio'] = $precio;

        // --- Stock: entero >= 0 ---
        $stock = $txt('stock');
        if ($stock === '') {
            $errores['stock'] = 'El stock es obligatorio.';
        } elseif (is_numeric($stock) && (float) $stock < 0) {
            $errores['stock'] = 'El stock no puede ser negativo.';
        } elseif (!ctype_digit($stock)) {
            $errores['stock'] = 'El stock debe ser un número entero.';
        } elseif ((int) $stock > self::STOCK_MAX) {
            $errores['stock'] = 'El stock excede el máximo permitido.';
        }
        $datos['stock'] = $stock;

        // --- Imagen (opcional): URL http(s) o ruta subida al servidor ---
        $img = $txt('imagen_url');
        if ($img !== '') {
            $esUrl  = preg_match('#^https?://#i', $img) && filter_var($img, FILTER_VALIDATE_URL);
            $esLocal = preg_match('#^uploads/medicamentos/[A-Za-z0-9._-]+$#', $img);
            if (mb_strlen($img) > 255) {
                $errores['imagen_url'] = 'La ruta de la imagen es demasiado larga.';
            } elseif (!$esUrl && !$esLocal) {
                $errores['imagen_url'] = 'La imagen debe ser una URL válida (http/https) o un archivo subido.';
            }
        }
        $datos['imagen_url'] = $img === '' ? null : $img;

        // --- Duplicado: mismo nombre + concentración + presentación ---
        if (!$errores && $this->existeDuplicado($datos, $idExcluir)) {
            $errores['nombre_comercial'] = 'Ya existe un medicamento con el mismo nombre, concentración y presentación.';
        }

        return [$datos, $errores];
    }

    private function existeDuplicado(array $d, ?int $idExcluir): bool
    {
        $st = $this->db->prepare(
            "SELECT 1 FROM medicamentos
              WHERE LOWER(nombre_comercial) = LOWER(:n)
                AND LOWER(concentracion)    = LOWER(:c)
                AND LOWER(presentacion)     = LOWER(:p)
                AND id_medicamento <> :id"
        );
        $st->execute([
            ':n'  => $d['nombre_comercial'],
            ':c'  => $d['concentracion'],
            ':p'  => $d['presentacion'],
            ':id' => $idExcluir ?? 0,
        ]);
        return (bool) $st->fetchColumn();
    }

    /* ======================= ESCRITURA ======================= */

    /** Crea un medicamento (queda activo). Devuelve el id generado. */
    public function crear(array $d): int
    {
        $st = $this->db->prepare(
            "INSERT INTO medicamentos
                 (id_categoria, nombre_comercial, principio_activo, concentracion,
                  presentacion, precio, stock, imagen_url, estado_activo)
             VALUES (:cat, :nom, :pa, :conc, :pres, :precio, :stock, :img, 1)"
        );
        $st->execute($this->parametros($d));
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $st = $this->db->prepare(
            "UPDATE medicamentos
                SET id_categoria = :cat, nombre_comercial = :nom, principio_activo = :pa,
                    concentracion = :conc, presentacion = :pres, precio = :precio,
                    stock = :stock, imagen_url = :img
              WHERE id_medicamento = :id"
        );
        $st->execute($this->parametros($d) + [':id' => $id]);
    }

    /**
     * Baja lógica / reactivación. No se borra la fila porque
     * detalle_pedidos la referencia (historial de compras).
     */
    public function cambiarEstado(int $id, bool $activo): void
    {
        $st = $this->db->prepare("UPDATE medicamentos SET estado_activo = :e WHERE id_medicamento = :id");
        $st->execute([':e' => $activo ? 1 : 0, ':id' => $id]);
    }

    private function parametros(array $d): array
    {
        return [
            ':cat'    => $d['id_categoria'],
            ':nom'    => $d['nombre_comercial'],
            ':pa'     => $d['principio_activo'],
            ':conc'   => $d['concentracion'],
            ':pres'   => $d['presentacion'],
            ':precio' => $d['precio'],
            ':stock'  => (int) $d['stock'],
            ':img'    => $d['imagen_url'],
        ];
    }
}

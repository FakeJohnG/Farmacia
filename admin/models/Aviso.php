<?php
/**
 * Modelo Aviso — acceso a datos de la tabla `avisos` (RF-11).
 * Avisos sanitarios y promociones que el administrador publica en la página de inicio.
 * Todas las consultas usan sentencias preparadas (RNF-02).
 */
declare(strict_types=1);

class Aviso
{
    public const MAX_TITULO    = 120;
    public const MAX_CONTENIDO = 1000;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Situación de un aviso según su estado y fechas:
     * 'vigente' | 'programado' | 'vencido' | 'inactivo'
     */
    public static function situacion(array $a, ?string $hoy = null): string
    {
        $hoy = $hoy ?? date('Y-m-d');
        if ((int) $a['estado_activo'] !== 1) {
            return 'inactivo';
        }
        if ($a['fecha_inicio'] > $hoy) {
            return 'programado';
        }
        if ($a['fecha_fin'] < $hoy) {
            return 'vencido';
        }
        return 'vigente';
    }

    /** Lista para el panel admin, con filtro opcional por situación. */
    public function listar(string $filtro = 'todos'): array
    {
        $sql = "SELECT a.*, CONCAT(u.nombre, ' ', u.apellido) AS creador
                  FROM avisos a
            INNER JOIN usuarios u ON u.id_usuario = a.id_creador
                 WHERE 1 = 1";

        switch ($filtro) {
            case 'vigente':
                $sql .= " AND a.estado_activo = 1 AND CURDATE() BETWEEN a.fecha_inicio AND a.fecha_fin";
                break;
            case 'programado':
                $sql .= " AND a.estado_activo = 1 AND a.fecha_inicio > CURDATE()";
                break;
            case 'vencido':
                $sql .= " AND a.estado_activo = 1 AND a.fecha_fin < CURDATE()";
                break;
            case 'inactivo':
                $sql .= " AND a.estado_activo = 0";
                break;
        }
        $sql .= " ORDER BY a.fecha_inicio DESC, a.id_aviso DESC";

        return $this->db->query($sql)->fetchAll();
    }

    /** Avisos que se muestran al público hoy (activos y dentro de su vigencia). */
    public function vigentes(int $limite = 3): array
    {
        $st = $this->db->prepare(
            "SELECT id_aviso, titulo, contenido, imagen_url, fecha_inicio, fecha_fin
               FROM avisos
              WHERE estado_activo = 1 AND CURDATE() BETWEEN fecha_inicio AND fecha_fin
           ORDER BY fecha_inicio DESC, id_aviso DESC
              LIMIT :lim"
        );
        $st->bindValue(':lim', $limite, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public function contarVigentes(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM avisos
              WHERE estado_activo = 1 AND CURDATE() BETWEEN fecha_inicio AND fecha_fin"
        )->fetchColumn();
    }

    public function obtenerPorId(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM avisos WHERE id_aviso = :id");
        $st->execute([':id' => $id]);
        $fila = $st->fetch();
        return $fila ?: null;
    }

    /**
     * Valida y limpia los datos en el SERVIDOR.
     * @return array [datosLimpios, errores]  (errores vacío = válido)
     */
    public function validar(array $entrada): array
    {
        $txt = static function (string $k) use ($entrada): string {
            $v = $entrada[$k] ?? '';
            return is_scalar($v) ? trim((string) $v) : '';
        };
        $errores = [];

        $titulo = preg_replace('/\s+/u', ' ', $txt('titulo'));
        if ($titulo === '') {
            $errores['titulo'] = 'El título es obligatorio.';
        } elseif (mb_strlen($titulo) > self::MAX_TITULO) {
            $errores['titulo'] = 'El título admite máximo ' . self::MAX_TITULO . ' caracteres.';
        }

        $contenido = $txt('contenido');
        if ($contenido === '') {
            $errores['contenido'] = 'El contenido es obligatorio.';
        } elseif (mb_strlen($contenido) > self::MAX_CONTENIDO) {
            $errores['contenido'] = 'El contenido admite máximo ' . self::MAX_CONTENIDO . ' caracteres.';
        }

        $inicio = $txt('fecha_inicio');
        $fin    = $txt('fecha_fin');
        if (!self::fechaValida($inicio)) {
            $errores['fecha_inicio'] = 'Indica una fecha de inicio válida.';
        }
        if (!self::fechaValida($fin)) {
            $errores['fecha_fin'] = 'Indica una fecha de fin válida.';
        } elseif (self::fechaValida($inicio) && $fin < $inicio) {
            $errores['fecha_fin'] = 'La fecha de fin no puede ser anterior a la de inicio.';
        }

        $img = $txt('imagen_url');
        if ($img !== '') {
            $esUrl   = preg_match('#^https?://#i', $img) && filter_var($img, FILTER_VALIDATE_URL);
            $esLocal = preg_match('#^uploads/avisos/[A-Za-z0-9._-]+$#', $img);
            if (mb_strlen($img) > 255 || (!$esUrl && !$esLocal)) {
                $errores['imagen_url'] = 'La imagen debe ser una URL válida (http/https) o un archivo subido.';
            }
        }

        $datos = [
            'titulo'       => $titulo,
            'contenido'    => $contenido,
            'fecha_inicio' => $inicio,
            'fecha_fin'    => $fin,
            'imagen_url'   => $img === '' ? null : $img,
        ];
        return [$datos, $errores];
    }

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d !== false && $d->format('Y-m-d') === $f;
    }

    public function crear(array $d, int $idCreador): int
    {
        $st = $this->db->prepare(
            "INSERT INTO avisos (id_creador, titulo, contenido, imagen_url, fecha_inicio, fecha_fin, estado_activo)
             VALUES (:creador, :titulo, :contenido, :img, :inicio, :fin, 1)"
        );
        $st->execute([
            ':creador'   => $idCreador,
            ':titulo'    => $d['titulo'],
            ':contenido' => $d['contenido'],
            ':img'       => $d['imagen_url'],
            ':inicio'    => $d['fecha_inicio'],
            ':fin'       => $d['fecha_fin'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $st = $this->db->prepare(
            "UPDATE avisos
                SET titulo = :titulo, contenido = :contenido, imagen_url = :img,
                    fecha_inicio = :inicio, fecha_fin = :fin
              WHERE id_aviso = :id"
        );
        $st->execute([
            ':titulo'    => $d['titulo'],
            ':contenido' => $d['contenido'],
            ':img'       => $d['imagen_url'],
            ':inicio'    => $d['fecha_inicio'],
            ':fin'       => $d['fecha_fin'],
            ':id'        => $id,
        ]);
    }

    /** Ocultar / volver a publicar sin borrar el aviso. */
    public function cambiarEstado(int $id, bool $activo): void
    {
        $st = $this->db->prepare("UPDATE avisos SET estado_activo = :e WHERE id_aviso = :id");
        $st->execute([':e' => $activo ? 1 : 0, ':id' => $id]);
    }

    /** Los avisos no tienen registros que dependan de ellos, así que se pueden borrar. */
    public function eliminar(int $id): void
    {
        $st = $this->db->prepare("DELETE FROM avisos WHERE id_aviso = :id");
        $st->execute([':id' => $id]);
    }
}

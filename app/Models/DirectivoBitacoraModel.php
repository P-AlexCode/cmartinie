<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class DirectivoBitacoraModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerResumenAuditoria(): array
    {
        $totalEventos = (int)$this->db->query("SELECT COUNT(*) FROM bitacora_actividad")->fetchColumn();

        $eventosHoy = (int)$this->db->query(
            "SELECT COUNT(*) FROM bitacora_actividad WHERE DATE(creado_en) = CURDATE()"
        )->fetchColumn();

        $accesosSemana = (int)$this->db->query(
            "SELECT COUNT(*) FROM bitacora_actividad
             WHERE evento = 'login_exitoso' AND creado_en >= (NOW() - INTERVAL 7 DAY)"
        )->fetchColumn();

        $fallosSemana = (int)$this->db->query(
            "SELECT COUNT(*) FROM intentos_login
             WHERE exitoso = 0 AND creado_en >= (NOW() - INTERVAL 7 DAY)"
        )->fetchColumn();

        return [
            'total_eventos'  => $totalEventos,
            'eventos_hoy'    => $eventosHoy,
            'accesos_semana' => $accesosSemana,
            'fallos_semana'  => $fallosSemana,
        ];
    }

    public function obtenerCatalogoFiltros(): array
    {
        $eventos = $this->db->query(
            "SELECT DISTINCT evento FROM bitacora_actividad ORDER BY evento ASC"
        )->fetchAll(PDO::FETCH_COLUMN);

        $entidades = $this->db->query(
            "SELECT DISTINCT entidad FROM bitacora_actividad WHERE entidad IS NOT NULL AND entidad <> '' ORDER BY entidad ASC"
        )->fetchAll(PDO::FETCH_COLUMN);

        return [
            'eventos'   => $eventos,
            'entidades' => $entidades,
        ];
    }

    public function obtenerRegistros(array $filtros = [], int $limite = 400): array
    {
        $sql = "SELECT b.id, b.usuario_id, b.evento, b.entidad, b.entidad_id,
                       b.ip_address, b.creado_en,
                       TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS usuario_nombre,
                       u.correo AS usuario_correo,
                       r.clave AS rol_clave, r.nombre AS rol_nombre
                FROM bitacora_actividad b
                INNER JOIN usuarios u ON u.id = b.usuario_id
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE 1 = 1";
        $params = [];

        if (!empty($filtros['rol']) && $filtros['rol'] !== 'todos') {
            $sql .= " AND r.clave = :rol";
            $params[':rol'] = (string)$filtros['rol'];
        }

        if (!empty($filtros['evento']) && $filtros['evento'] !== 'todos') {
            $sql .= " AND b.evento = :ev";
            $params[':ev'] = (string)$filtros['evento'];
        }

        if (!empty($filtros['entidad']) && $filtros['entidad'] !== 'todos') {
            $sql .= " AND b.entidad = :ent";
            $params[':ent'] = (string)$filtros['entidad'];
        }

        if (!empty($filtros['fecha_inicio']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filtros['fecha_inicio'])) {
            $sql .= " AND DATE(b.creado_en) >= :fini";
            $params[':fini'] = (string)$filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filtros['fecha_fin'])) {
            $sql .= " AND DATE(b.creado_en) <= :ffin";
            $params[':ffin'] = (string)$filtros['fecha_fin'];
        }

        if (!empty($filtros['q'])) {
            $like = '%' . trim((string)$filtros['q']) . '%';
            $sql .= " AND (
                        CONCAT(u.nombre, ' ', u.apellidos) LIKE :q1
                        OR u.correo LIKE :q2
                        OR b.evento LIKE :q3
                        OR b.ip_address LIKE :q4
                      )";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= " ORDER BY b.creado_en DESC, b.id DESC LIMIT " . max(1, min(2000, $limite));

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerIntentosFallidosRecientes(int $limite = 100): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, rol_intentado, identificador, ip_address, creado_en
             FROM intentos_login
             WHERE exitoso = 0
             ORDER BY creado_en DESC, id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', max(1, min(500, $limite)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
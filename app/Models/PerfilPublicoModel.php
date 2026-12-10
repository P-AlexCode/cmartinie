<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\AguilaAvatar;
use App\Core\Database;
use App\Core\Security;
use PDO;
use Throwable;

class PerfilPublicoModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function puedeVerPerfil(int $visitanteId, string $rolClave, int $alumnoObjetivoId): bool
    {
        if ($alumnoObjetivoId <= 0) {
            return false;
        }

        if (in_array($rolClave, ['directivo', 'coordinacion_academica', 'docente', 'alumno'], true)) {
            return true;
        }

        if ($rolClave === 'tutor') {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM tutor_alumno
                 WHERE tutor_id = :tid AND alumno_id = :aid AND activo = 1"
            );
            $stmt->execute([':tid' => $visitanteId, ':aid' => $alumnoObjetivoId]);
            return (int)$stmt->fetchColumn() > 0;
        }

        return false;
    }

    public function obtenerPerfilPublicoAlumno(int $alumnoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nombre, u.apellidos, u.foto_url,
                    pa.matricula, pa.semestre, pa.grado, pa.grupo_codigo,
                    pa.xp_total, pa.plumas_doradas, pa.racha_entregas_tiempo,
                    pa.escudos_racha, pa.avatar_clave, pa.titulo_perfil,
                    pa.mostrar_insignias,
                    c.nombre AS carrera_nombre,
                    ng.numero_nivel, ng.titulo AS nivel_titulo, ng.xp_minimo AS nivel_xp_min
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id AND r.clave = 'alumno'
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             INNER JOIN carreras c ON c.id = pa.carrera_id
             INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
             WHERE u.id = :aid
               AND u.activo = 1
               AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':aid' => $alumnoId]);
        $perfil = $stmt->fetch();

        if (!$perfil) {
            return null;
        }

        $xp = (int)$perfil['xp_total'];

        $stmtSig = $this->db->prepare(
            "SELECT numero_nivel, titulo, xp_minimo
             FROM niveles_gamificacion
             WHERE activo = 1 AND xp_minimo > :xp
             ORDER BY xp_minimo ASC
             LIMIT 1"
        );
        $stmtSig->execute([':xp' => $xp]);
        $sig = $stmtSig->fetch() ?: null;

        $xpBase = (int)$perfil['nivel_xp_min'];
        if ($sig !== null) {
            $rango  = max(1, (int)$sig['xp_minimo'] - $xpBase);
            $pctNiv = min(100, (int)round((max(0, $xp - $xpBase) / $rango) * 100));
        } else {
            $pctNiv = 100;
        }

        $stmtEq = $this->db->prepare(
            "SELECT cabeza_traje_id, atuendo_traje_id, accesorio_traje_id,
                    escenario_traje_id, animacion_traje_id
             FROM alumno_aguila_equipo
             WHERE alumno_id = :aid
             LIMIT 1"
        );
        $stmtEq->execute([':aid' => $alumnoId]);
        $eqRow = $stmtEq->fetch() ?: [];

        $equipo = [
            'cabeza'    => null,
            'atuendo'   => null,
            'accesorio' => null,
            'escenario' => null,
            'animacion' => null,
        ];

        $idsEq = array_values(array_filter([
            !empty($eqRow['cabeza_traje_id'])    ? (int)$eqRow['cabeza_traje_id']    : null,
            !empty($eqRow['atuendo_traje_id'])   ? (int)$eqRow['atuendo_traje_id']   : null,
            !empty($eqRow['accesorio_traje_id']) ? (int)$eqRow['accesorio_traje_id'] : null,
            !empty($eqRow['escenario_traje_id']) ? (int)$eqRow['escenario_traje_id'] : null,
            !empty($eqRow['animacion_traje_id']) ? (int)$eqRow['animacion_traje_id'] : null,
        ]));

        if (!empty($idsEq)) {
            $ph    = implode(',', array_fill(0, count($idsEq), '?'));
            $stmtT = $this->db->prepare("SELECT * FROM trajes_aguila WHERE id IN ({$ph})");
            $stmtT->execute($idsEq);
            foreach ($stmtT->fetchAll() as $traje) {
                if (array_key_exists($traje['ranura'], $equipo)) {
                    $equipo[$traje['ranura']] = $traje;
                }
            }
        }

        $stmtTotIns = $this->db->prepare("SELECT COUNT(*) FROM alumno_insignias WHERE alumno_id = :aid");
        $stmtTotIns->execute([':aid' => $alumnoId]);
        $totalInsigniasObtenidas = (int)$stmtTotIns->fetchColumn();

        $insigniasVisibles = [];
        if ((int)$perfil['mostrar_insignias'] === 1) {
            $stmtIns = $this->db->prepare(
                "SELECT i.id, i.nombre, i.descripcion, i.emblema_css, i.xp_extra, ai.obtenida_en
                 FROM alumno_insignias ai
                 INNER JOIN insignias i ON i.id = ai.insignia_id AND i.activo = 1
                 WHERE ai.alumno_id = :aid
                   AND ai.visible_en_perfil = 1
                 ORDER BY ai.obtenida_en DESC, i.id ASC"
            );
            $stmtIns->execute([':aid' => $alumnoId]);
            $insigniasVisibles = $stmtIns->fetchAll();
        }

        $cuaderno = [
            'titulo'        => 'Mi Cuaderno ABP',
            'tema_pasta'    => 'azul_marino',
            'stickers_json' => '[]',
            'stickers'      => [],
        ];
        try {
            $stmtCuad = $this->db->prepare(
                "SELECT titulo, tema_pasta, stickers_json, actualizado_en
                 FROM alumno_cuaderno
                 WHERE alumno_id = :aid
                 LIMIT 1"
            );
            $stmtCuad->execute([':aid' => $alumnoId]);
            $cuadRow = $stmtCuad->fetch();
            if ($cuadRow) {
                $stickers              = json_decode((string)($cuadRow['stickers_json'] ?? '[]'), true);
                $cuadRow['stickers']   = is_array($stickers) ? $stickers : [];
                $cuaderno              = $cuadRow;
            }
        } catch (Throwable $e) {
            Security::logError(__METHOD__ . ':cuaderno', $e);
        }

        $recordsJuegos = [];
        try {
            $stmtRec = $this->db->prepare(
                "SELECT juego_clave, MAX(puntaje) AS mejor_puntaje, COUNT(*) AS partidas
                 FROM minijuegos_puntajes
                 WHERE alumno_id = :aid
                 GROUP BY juego_clave"
            );
            $stmtRec->execute([':aid' => $alumnoId]);
            $recordsJuegos = $stmtRec->fetchAll();
        } catch (Throwable $e) {
            Security::logError(__METHOD__ . ':minijuegos', $e);
        }

        $nombreCompleto = trim($perfil['nombre'] . ' ' . $perfil['apellidos']);
        $iniciales      = mb_strtoupper(
            mb_substr($perfil['nombre'] ?: 'A', 0, 1) .
            mb_substr($perfil['apellidos'] ?: ($perfil['nombre'] ?: 'L'), 0, 1)
        );

        return [
            'id'                        => (int)$perfil['id'],
            'nombre_completo'           => $nombreCompleto,
            'iniciales'                 => $iniciales,
            'foto_url'                  => $perfil['foto_url'],
            'matricula'                 => $perfil['matricula'],
            'semestre'                  => (int)$perfil['semestre'],
            'grado'                     => (int)$perfil['grado'],
            'grupo_codigo'              => $perfil['grupo_codigo'],
            'carrera_nombre'            => $perfil['carrera_nombre'],
            'xp_total'                  => $xp,
            'plumas_doradas'            => (int)$perfil['plumas_doradas'],
            'racha_entregas_tiempo'     => (int)$perfil['racha_entregas_tiempo'],
            'escudos_racha'             => (int)$perfil['escudos_racha'],
            'numero_nivel'              => (int)$perfil['numero_nivel'],
            'nivel_titulo'              => $perfil['nivel_titulo'],
            'titulo_perfil'             => $perfil['titulo_perfil'],
            'siguiente_nivel'           => $sig,
            'pct_nivel'                 => $pctNiv,
            'mostrar_insignias'         => (int)$perfil['mostrar_insignias'] === 1,
            'total_insignias_obtenidas' => $totalInsigniasObtenidas,
            'insignias_visibles'        => $insigniasVisibles,
            'especie'                   => AguilaAvatar::normalizarEspecie($perfil['avatar_clave']),
            'etapa'                     => AguilaAvatar::obtenerEtapa($xp),
            'equipo'                    => $equipo,
            'cuaderno'                  => $cuaderno,
            'records_juegos'            => $recordsJuegos,
        ];
    }

    public function obtenerSalonFama(int $alumnoActualId, string $alcance = 'grupo'): array
    {
        $stmtYo = $this->db->prepare(
            "SELECT semestre, grupo_codigo, carrera_id
             FROM perfiles_alumno
             WHERE usuario_id = :aid
             LIMIT 1"
        );
        $stmtYo->execute([':aid' => $alumnoActualId]);
        $yo = $stmtYo->fetch() ?: ['semestre' => 1, 'grupo_codigo' => '101', 'carrera_id' => 1];

        $filtroGrupo = '';
        $params      = [];
        if ($alcance === 'grupo') {
            $filtroGrupo = ' AND pa.semestre = :sem AND pa.grupo_codigo = :gpo ';
            $params      = [
                ':sem' => (int)$yo['semestre'],
                ':gpo' => (string)$yo['grupo_codigo'],
            ];
        }

        // Top XP
        $stmtXp = $this->db->prepare(
            "SELECT u.id, TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                    u.foto_url, pa.semestre, pa.grupo_codigo, pa.xp_total,
                    pa.racha_entregas_tiempo, pa.avatar_clave, pa.titulo_perfil,
                    ng.numero_nivel, ng.titulo AS nivel_titulo,
                    (SELECT COUNT(*) FROM alumno_insignias ai WHERE ai.alumno_id = u.id) AS total_insignias
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id AND r.clave = 'alumno'
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
             WHERE u.activo = 1 AND u.eliminado_en IS NULL
               {$filtroGrupo}
             ORDER BY pa.xp_total DESC, u.nombre ASC
             LIMIT 15"
        );
        $stmtXp->execute($params);
        $topXp = $stmtXp->fetchAll();

        // Top Racha
        $stmtRacha = $this->db->prepare(
            "SELECT u.id, TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                    pa.semestre, pa.grupo_codigo, pa.racha_entregas_tiempo, pa.xp_total,
                    ng.numero_nivel, ng.titulo AS nivel_titulo
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id AND r.clave = 'alumno'
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
             WHERE u.activo = 1 AND u.eliminado_en IS NULL
               AND pa.racha_entregas_tiempo > 0
               {$filtroGrupo}
             ORDER BY pa.racha_entregas_tiempo DESC, pa.xp_total DESC
             LIMIT 10"
        );
        $stmtRacha->execute($params);
        $topRacha = $stmtRacha->fetchAll();

        // Top Minijuegos (protegido contra tabla ausente o vacia)
        $topJuegos = [];
        try {
            $stmtJuegos = $this->db->prepare(
                "SELECT u.id, TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                        pa.semestre, pa.grupo_codigo,
                        MAX(mp.puntaje) AS mejor_puntaje
                 FROM minijuegos_puntajes mp
                 INNER JOIN usuarios u ON u.id = mp.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
                 INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
                 WHERE 1 = 1
                   {$filtroGrupo}
                 GROUP BY u.id, u.nombre, u.apellidos, pa.semestre, pa.grupo_codigo
                 ORDER BY MAX(mp.puntaje) DESC
                 LIMIT 10"
            );
            $stmtJuegos->execute($params);
            $topJuegos = $stmtJuegos->fetchAll();
        } catch (Throwable $e) {
            Security::logError(__METHOD__ . ':minijuegos', $e);
        }

        return [
            'mi_semestre' => (int)$yo['semestre'],
            'mi_grupo'    => (string)$yo['grupo_codigo'],
            'top_xp'      => $topXp,
            'top_racha'   => $topRacha,
            'top_juegos'  => $topJuegos,
        ];
    }
}
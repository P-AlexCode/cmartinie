<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\AguilaAvatar;
use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class AlumnoPersonajeModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerEstadoPersonaje(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT pa.avatar_clave, pa.xp_total, pa.mostrar_insignias,
                    ng.numero_nivel, ng.titulo AS nivel_titulo
             FROM perfiles_alumno pa
             INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
             WHERE pa.usuario_id = :al
             LIMIT 1"
        );
        $stmt->execute([':al' => $alumnoId]);
        $perfil = $stmt->fetch() ?: [
            'avatar_clave'      => 'aguila_real',
            'xp_total'          => 0,
            'mostrar_insignias' => 1,
            'numero_nivel'      => 1,
            'nivel_titulo'      => 'Iniciado',
        ];

        $especie = AguilaAvatar::normalizarEspecie($perfil['avatar_clave']);
        $xp      = (int)$perfil['xp_total'];
        $etapa   = AguilaAvatar::obtenerEtapa($xp);

        $stmtEq = $this->db->prepare(
            "SELECT cabeza_traje_id, atuendo_traje_id, accesorio_traje_id
             FROM alumno_aguila_equipo
             WHERE alumno_id = :al
             LIMIT 1"
        );
        $stmtEq->execute([':al' => $alumnoId]);
        $eqRow = $stmtEq->fetch() ?: [
            'cabeza_traje_id'    => null,
            'atuendo_traje_id'   => null,
            'accesorio_traje_id' => null,
        ];

        $equipo = ['cabeza' => null, 'atuendo' => null, 'accesorio' => null];
        $idsEquipados = array_values(array_filter([
            $eqRow['cabeza_traje_id'] ? (int)$eqRow['cabeza_traje_id'] : null,
            $eqRow['atuendo_traje_id'] ? (int)$eqRow['atuendo_traje_id'] : null,
            $eqRow['accesorio_traje_id'] ? (int)$eqRow['accesorio_traje_id'] : null,
        ]));

        if (!empty($idsEquipados)) {
            $ph = implode(',', array_fill(0, count($idsEquipados), '?'));
            $stmtT = $this->db->prepare("SELECT * FROM trajes_aguila WHERE id IN ({$ph})");
            $stmtT->execute($idsEquipados);
            foreach ($stmtT->fetchAll() as $traje) {
                $ranura = $traje['ranura'];
                if (array_key_exists($ranura, $equipo)) {
                    $equipo[$ranura] = $traje;
                }
            }
        }

        return [
            'especie'           => $especie,
            'xp_total'          => $xp,
            'etapa'             => $etapa,
            'equipo'            => $equipo,
            'mostrar_insignias' => (int)$perfil['mostrar_insignias'] === 1,
            'numero_nivel'      => (int)$perfil['numero_nivel'],
            'nivel_titulo'      => $perfil['nivel_titulo'],
        ];
    }

    public function cambiarEspecie(int $alumnoId, string $especieClave, string $ip): void
    {
        if (!isset(AguilaAvatar::ESPECIES[$especieClave])) {
            throw new RuntimeException('Especie de águila no válida.');
        }

        $this->db->prepare(
            "UPDATE perfiles_alumno SET avatar_clave = :av WHERE usuario_id = :al"
        )->execute([
            ':av' => $especieClave,
            ':al' => $alumnoId,
        ]);

        $this->registrarBitacora($alumnoId, 'cambiar_especie_aguila', 'perfiles_alumno', $alumnoId, $ip);
    }

    public function obtenerInsigniasConOpcionesDeTraje(int $alumnoId): array
    {
        // Insignias desbloqueadas del alumno + eleccion ya tomada (si existe)
        $stmt = $this->db->prepare(
            "SELECT i.id AS insignia_id, i.clave, i.nombre, i.descripcion, i.beneficio_texto,
                    i.tipo_criterio, ai.obtenida_en,
                    aie.traje_id AS traje_elegido_id, aie.elegido_en
             FROM alumno_insignias ai
             INNER JOIN insignias i ON i.id = ai.insignia_id AND i.activo = 1
             LEFT JOIN alumno_insignia_eleccion aie
                    ON aie.alumno_id = ai.alumno_id AND aie.insignia_id = ai.insignia_id
             WHERE ai.alumno_id = :al
             ORDER BY (aie.traje_id IS NULL) DESC, ai.obtenida_en DESC"
        );
        $stmt->execute([':al' => $alumnoId]);
        $insignias = $stmt->fetchAll();

        if (empty($insignias)) {
            return [];
        }

        $claves = array_map(fn($r) => $r['clave'], $insignias);
        $ph     = implode(',', array_fill(0, count($claves), '?'));
        $stmtOp = $this->db->prepare(
            "SELECT * FROM trajes_aguila WHERE insignia_clave IN ({$ph}) AND activo = 1 ORDER BY id ASC"
        );
        $stmtOp->execute($claves);

        $opcionesPorClave = [];
        foreach ($stmtOp->fetchAll() as $t) {
            $opcionesPorClave[$t['insignia_clave']][] = $t;
        }

        $resultado = [];
        foreach ($insignias as $ins) {
            $ops = $opcionesPorClave[$ins['clave']] ?? [];
            if (empty($ops)) {
                continue;
            }
            $ins['opciones'] = $ops;
            $resultado[] = $ins;
        }

        return $resultado;
    }

    public function obtenerGuardarropa(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, i.nombre AS insignia_nombre, aie.elegido_en
             FROM alumno_insignia_eleccion aie
             INNER JOIN trajes_aguila t ON t.id = aie.traje_id AND t.activo = 1
             INNER JOIN insignias i ON i.id = aie.insignia_id
             WHERE aie.alumno_id = :al
             ORDER BY aie.elegido_en DESC, t.id DESC"
        );
        $stmt->execute([':al' => $alumnoId]);
        return $stmt->fetchAll();
    }

    public function elegirTrajeDeInsignia(int $alumnoId, int $insigniaId, int $trajeId, string $ip): array
    {
        $stmtIns = $this->db->prepare(
            "SELECT i.id, i.clave, i.nombre
             FROM alumno_insignias ai
             INNER JOIN insignias i ON i.id = ai.insignia_id
             WHERE ai.alumno_id = :al AND ai.insignia_id = :iid
             LIMIT 1"
        );
        $stmtIns->execute([':al' => $alumnoId, ':iid' => $insigniaId]);
        $ins = $stmtIns->fetch();

        if (!$ins) {
            throw new RuntimeException('Aún no has desbloqueado esta insignia.');
        }

        $stmtYa = $this->db->prepare(
            "SELECT COUNT(*) FROM alumno_insignia_eleccion WHERE alumno_id = :al AND insignia_id = :iid"
        );
        $stmtYa->execute([':al' => $alumnoId, ':iid' => $insigniaId]);
        if ((int)$stmtYa->fetchColumn() > 0) {
            throw new RuntimeException('Ya elegiste tu recompensa para esta insignia. Solo puedes quedarte con una opción.');
        }

        $stmtTr = $this->db->prepare(
            "SELECT id, nombre, ranura FROM trajes_aguila
             WHERE id = :tid AND insignia_clave = :cl AND activo = 1
             LIMIT 1"
        );
        $stmtTr->execute([':tid' => $trajeId, ':cl' => $ins['clave']]);
        $traje = $stmtTr->fetch();

        if (!$traje) {
            throw new RuntimeException('El traje seleccionado no pertenece a esta insignia.');
        }

        $estado       = $this->obtenerEstadoPersonaje($alumnoId);
        $eclosionado  = (bool)$estado['etapa']['eclosionado'];

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "INSERT INTO alumno_insignia_eleccion (alumno_id, insignia_id, traje_id)
                 VALUES (:al, :iid, :tid)"
            )->execute([
                ':al'  => $alumnoId,
                ':iid' => $insigniaId,
                ':tid' => $trajeId,
            ]);

            if ($eclosionado) {
                $this->equiparRanuraInterno($alumnoId, (string)$traje['ranura'], $trajeId);
            }

            $this->registrarBitacora($alumnoId, 'elegir_traje_insignia', 'alumno_insignia_eleccion', $trajeId, $ip);
            $this->db->commit();

            return [
                'nombre'   => (string)$traje['nombre'],
                'equipado' => $eclosionado,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function equiparTraje(int $alumnoId, string $ranura, int $trajeId): void
    {
        if (!in_array($ranura, ['cabeza', 'atuendo', 'accesorio'], true)) {
            throw new RuntimeException('Ranura de vestimenta no válida.');
        }

        if ($trajeId > 0) {
            $estado = $this->obtenerEstadoPersonaje($alumnoId);
            if (!$estado['etapa']['eclosionado']) {
                throw new RuntimeException('Tu huevo aún no ha eclosionado. Alcanza 300 XP para poder vestir a tu águila.');
            }

            $stmtOwn = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM alumno_insignia_eleccion aie
                 INNER JOIN trajes_aguila t ON t.id = aie.traje_id
                 WHERE aie.alumno_id = :al AND aie.traje_id = :tid AND t.ranura = :ran"
            );
            $stmtOwn->execute([':al' => $alumnoId, ':tid' => $trajeId, ':ran' => $ranura]);
            if ((int)$stmtOwn->fetchColumn() === 0) {
                throw new RuntimeException('Ese traje no está en tu guardarropa.');
            }
        }

        $this->equiparRanuraInterno($alumnoId, $ranura, $trajeId > 0 ? $trajeId : null);
    }

    public function contarPendientesElegir(int $alumnoId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM alumno_insignias ai
             INNER JOIN insignias i ON i.id = ai.insignia_id AND i.activo = 1
             LEFT JOIN alumno_insignia_eleccion aie
                    ON aie.alumno_id = ai.alumno_id AND aie.insignia_id = ai.insignia_id
             WHERE ai.alumno_id = :al
               AND aie.id IS NULL
               AND EXISTS (SELECT 1 FROM trajes_aguila t WHERE t.insignia_clave = i.clave AND t.activo = 1)"
        );
        $stmt->execute([':al' => $alumnoId]);
        return (int)$stmt->fetchColumn();
    }

    public function obtenerEventosTemporadaAlumno(int $alumnoId): array
    {
        $rows = $this->db->query(
            "SELECT e.*, i.id AS insignia_id, i.nombre AS insignia_nombre,
                    i.regla_texto, i.xp_extra
             FROM eventos_temporada e
             INNER JOIN insignias i ON i.clave = e.insignia_clave AND i.activo = 1
             WHERE e.activo = 1
             ORDER BY e.mes_inicio ASC, e.dia_inicio ASC"
        )->fetchAll();

        $hoyMd = (int)date('n') * 100 + (int)date('j');
        $anio  = (int)date('Y');
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        $eventos = [];
        foreach ($rows as $e) {
            $iniMd  = (int)$e['mes_inicio'] * 100 + (int)$e['dia_inicio'];
            $finMd  = (int)$e['mes_fin'] * 100 + (int)$e['dia_fin'];
            $activo = ($iniMd <= $finMd)
                ? ($hoyMd >= $iniMd && $hoyMd <= $finMd)
                : ($hoyMd >= $iniMd || $hoyMd <= $finMd);

            $fechaIni = sprintf('%04d-%02d-%02d', $anio, (int)$e['mes_inicio'], (int)$e['dia_inicio']);
            $fechaFin = sprintf('%04d-%02d-%02d', $anio, (int)$e['mes_fin'], (int)$e['dia_fin']);
            if ($iniMd > $finMd && $hoyMd <= $finMd) {
                $fechaIni = sprintf('%04d-%02d-%02d', $anio - 1, (int)$e['mes_inicio'], (int)$e['dia_inicio']);
            } elseif ($iniMd > $finMd) {
                $fechaFin = sprintf('%04d-%02d-%02d', $anio + 1, (int)$e['mes_fin'], (int)$e['dia_fin']);
            }

            $stmtObt = $this->db->prepare(
                "SELECT obtenida_en FROM alumno_insignias WHERE alumno_id = :al AND insignia_id = :iid LIMIT 1"
            );
            $stmtObt->execute([':al' => $alumnoId, ':iid' => (int)$e['insignia_id']]);
            $obtenidaEn = $stmtObt->fetchColumn();

            $progreso = $this->evaluarProgresoEvento($alumnoId, $fechaIni, $fechaFin, (int)$e['criterio_meta']);

            $stmtTr = $this->db->prepare(
                "SELECT * FROM trajes_aguila WHERE insignia_clave = :cl AND activo = 1 ORDER BY id ASC"
            );
            $stmtTr->execute([':cl' => $e['insignia_clave']]);

            $diasRestantes = $activo ? max(0, (int)ceil((strtotime($fechaFin . ' 23:59:59') - time()) / 86400)) : 0;

            $e['esta_activo']     = $activo;
            $e['dias_restantes']  = $diasRestantes;
            $e['rango_legible']   = sprintf('%d %s – %d %s', (int)$e['dia_inicio'], $meses[(int)$e['mes_inicio']], (int)$e['dia_fin'], $meses[(int)$e['mes_fin']]);
            $e['obtenida']        = $obtenidaEn !== false;
            $e['obtenida_en']     = $obtenidaEn !== false ? (string)$obtenidaEn : null;
            $e['cumple_criterio'] = $progreso['cumple'];
            $e['progreso_texto']  = $progreso['texto'];
            $e['trajes_preview']  = $stmtTr->fetchAll();

            $eventos[] = $e;
        }

        return $eventos;
    }

    public function reclamarInsigniaEvento(int $alumnoId, int $eventoId, string $ip): string
    {
        $eventos = $this->obtenerEventosTemporadaAlumno($alumnoId);
        $evento  = null;
        foreach ($eventos as $e) {
            if ((int)$e['id'] === $eventoId) {
                $evento = $e;
                break;
            }
        }

        if (!$evento || !$evento['esta_activo']) {
            throw new RuntimeException('Este evento de temporada no se encuentra activo en la fecha actual.');
        }

        if ($evento['obtenida']) {
            throw new RuntimeException('Ya desbloqueaste la insignia de esta temporada.');
        }

        if (!$evento['cumple_criterio']) {
            throw new RuntimeException('Aún no cumples el reto de esta temporada (' . $evento['progreso_texto'] . ').');
        }

        try {
            $this->db->beginTransaction();

            $insId   = (int)$evento['insignia_id'];
            $xpExtra = (int)$evento['xp_extra'];

            $this->db->prepare(
                "INSERT INTO alumno_insignias (alumno_id, insignia_id, visible_en_perfil)
                 VALUES (:al, :iid, 1)"
            )->execute([':al' => $alumnoId, ':iid' => $insId]);

            if ($xpExtra > 0) {
                $this->db->prepare(
                    "UPDATE perfiles_alumno SET xp_total = xp_total + :xp WHERE usuario_id = :al"
                )->execute([':xp' => $xpExtra, ':al' => $alumnoId]);

                $this->db->prepare(
                    "INSERT INTO historial_xp (alumno_id, xp, motivo, origen, referencia_id)
                     VALUES (:al, :xp, :mot, 'insignia', :ref)"
                )->execute([
                    ':al'  => $alumnoId,
                    ':xp'  => $xpExtra,
                    ':mot' => mb_substr('Evento: ' . $evento['insignia_nombre'], 0, 180),
                    ':ref' => $insId,
                ]);

                $stmtXp = $this->db->prepare("SELECT xp_total FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1");
                $stmtXp->execute([':al' => $alumnoId]);
                $xpTotal = (int)$stmtXp->fetchColumn();

                $stmtNiv = $this->db->prepare(
                    "SELECT id FROM niveles_gamificacion WHERE activo = 1 AND xp_minimo <= :xp ORDER BY xp_minimo DESC LIMIT 1"
                );
                $stmtNiv->execute([':xp' => $xpTotal]);
                $nuevoNiv = $stmtNiv->fetchColumn();
                if ($nuevoNiv !== false) {
                    $this->db->prepare("UPDATE perfiles_alumno SET nivel_id = :nid WHERE usuario_id = :al")
                             ->execute([':nid' => (int)$nuevoNiv, ':al' => $alumnoId]);
                }
            }

            $this->db->prepare(
                "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                 VALUES (:al, 'evaluaciones', 'insignia', 'Insignia de Temporada Desbloqueada', :msg, '/alumno/personaje', 0)"
            )->execute([
                ':al'  => $alumnoId,
                ':msg' => mb_substr("Desbloqueaste {$evento['insignia_nombre']} en {$evento['nombre']}. ¡Ve a Mi Águila para elegir 1 de 3 trajes especiales!", 0, 255),
            ]);

            $this->registrarBitacora($alumnoId, 'reclamar_insignia_evento', 'eventos_temporada', $eventoId, $ip);
            $this->db->commit();

            return (string)$evento['insignia_nombre'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function evaluarProgresoEvento(int $alumnoId, string $fechaIni, string $fechaFin, int $metaDias): array
    {
        $stmtEv = $this->db->prepare(
            "SELECT COUNT(*) FROM evaluaciones_hito
             WHERE alumno_id = :al
               AND estado = 'aprobada'
               AND DATE(evaluado_en) BETWEEN :ini AND :fin"
        );
        $stmtEv->execute([':al' => $alumnoId, ':ini' => $fechaIni, ':fin' => $fechaFin]);
        $evalsPeriodo = (int)$stmtEv->fetchColumn();

        if ($evalsPeriodo >= 1) {
            return ['cumple' => true, 'texto' => "{$evalsPeriodo} hito(s) acreditado(s) en la temporada"];
        }

        $stmtDias = $this->db->prepare(
            "SELECT COUNT(DISTINCT DATE(creado_en)) FROM bitacora_actividad
             WHERE usuario_id = :al AND DATE(creado_en) BETWEEN :ini AND :fin"
        );
        $stmtDias->execute([':al' => $alumnoId, ':ini' => $fechaIni, ':fin' => $fechaFin]);
        $diasActivos = max(1, (int)$stmtDias->fetchColumn()); // la sesion actual cuenta como dia activo

        $meta = max(1, $metaDias);
        return [
            'cumple' => $diasActivos >= $meta,
            'texto'  => "{$diasActivos} / {$meta} día(s) activo(s) o 1 hito acreditado",
        ];
    }

    private function equiparRanuraInterno(int $alumnoId, string $ranura, ?int $trajeId): void
    {
        $col = match ($ranura) {
            'cabeza'    => 'cabeza_traje_id',
            'atuendo'   => 'atuendo_traje_id',
            'accesorio' => 'accesorio_traje_id',
            default     => throw new RuntimeException('Ranura inválida.'),
        };

        $this->db->prepare(
            "INSERT INTO alumno_aguila_equipo (alumno_id, {$col})
             VALUES (:al, :tid)
             ON DUPLICATE KEY UPDATE {$col} = VALUES({$col})"
        )->execute([
            ':al'  => $alumnoId,
            ':tid' => $trajeId,
        ]);
    }

    private function registrarBitacora(int $actorId, string $evento, string $entidad, int $entidadId, string $ip): void
    {
        $this->db->prepare(
            "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
             VALUES (:uid, :ev, :ent, :eid, :ip)"
        )->execute([
            ':uid' => $actorId,
            ':ev'  => $evento,
            ':ent' => $entidad,
            ':eid' => $entidadId,
            ':ip'  => $ip,
        ]);
    }
}
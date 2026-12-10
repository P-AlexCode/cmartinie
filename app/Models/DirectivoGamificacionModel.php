<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoGamificacionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerCanjes(): array
    {
        return $this->db->query(
            "SELECT cb.id, cb.estado, cb.actualizado_en,
                    cb.alumno_id, pa.matricula, pa.grupo_codigo,
                    TRIM(CONCAT(ua.nombre, ' ', ua.apellidos)) AS alumno_nombre,
                    i.nombre AS insignia_nombre, i.beneficio_texto,
                    mg.nombre AS materia_nombre, mg.grupo_codigo AS materia_grupo,
                    TRIM(CONCAT(COALESCE(pd.titulo_academico, ''), ' ', COALESCE(ud.nombre, ''), ' ', COALESCE(ud.apellidos, ''))) AS docente_materia_nombre,
                    TRIM(CONCAT(COALESCE(uap.nombre, ''), ' ', COALESCE(uap.apellidos, ''))) AS aprobado_por_nombre
             FROM canjes_beneficios cb
             INNER JOIN usuarios ua ON ua.id = cb.alumno_id
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = cb.alumno_id
             INNER JOIN insignias i ON i.id = cb.insignia_id
             LEFT JOIN materias_grupos mg ON mg.id = cb.materia_grupo_id
             LEFT JOIN usuarios ud ON ud.id = mg.docente_id
             LEFT JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
             LEFT JOIN usuarios uap ON uap.id = cb.aprobado_por
             ORDER BY FIELD(cb.estado, 'solicitado', 'disponible', 'aplicado', 'rechazado'), cb.actualizado_en DESC"
        )->fetchAll();
    }

    public function resolverCanje(int $canjeId, string $nuevoEstado, int $actorId, string $ip): void
    {
        if (!in_array($nuevoEstado, ['aplicado', 'rechazado'], true)) {
            throw new RuntimeException('Estado de resolución no válido.');
        }

        $stmt = $this->db->prepare(
            "SELECT cb.id, cb.alumno_id, cb.estado, i.nombre AS insignia_nombre, i.beneficio_texto
             FROM canjes_beneficios cb
             INNER JOIN insignias i ON i.id = cb.insignia_id
             WHERE cb.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $canjeId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('La solicitud de canje no existe.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE canjes_beneficios
                 SET estado = :est, aprobado_por = :actor
                 WHERE id = :id"
            )->execute([
                ':est'   => $nuevoEstado,
                ':actor' => $actorId,
                ':id'    => $canjeId,
            ]);

            $titulo = $nuevoEstado === 'aplicado'
                ? 'Beneficio de Insignia Aprobado'
                : 'Solicitud de Canje No Aprobada';
            $msg = $nuevoEstado === 'aplicado'
                ? "Se aprobó y aplicó tu beneficio \"{$row['beneficio_texto']}\" de la insignia {$row['insignia_nombre']}."
                : "Tu solicitud de canje para \"{$row['beneficio_texto']}\" ({$row['insignia_nombre']}) fue rechazada.";

            $this->db->prepare(
                "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                 VALUES (:al, 'evaluaciones', 'insignia', :tit, :msg, '/alumno/insignias', 0)"
            )->execute([
                ':al'  => (int)$row['alumno_id'],
                ':tit' => $titulo,
                ':msg' => mb_substr($msg, 0, 255),
            ]);

            $this->registrarBitacora($actorId, 'canje_' . $nuevoEstado, 'canjes_beneficios', $canjeId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function obtenerCatalogoTrajesMaestro(): array
    {
        return $this->db->query(
            "SELECT id, clave, nombre, descripcion, ranura, rareza, precio_plumas, es_tienda, forma_svg, color_a, color_b, es_temporada
             FROM trajes_aguila
             WHERE activo = 1
             ORDER BY FIELD(ranura, 'cabeza', 'atuendo', 'accesorio', 'escenario', 'animacion'),
                      FIELD(rareza, 'legendario', 'epico', 'raro', 'comun'),
                      nombre ASC"
        )->fetchAll();
    }

    public function obtenerInsignias(): array
    {
        $rows = $this->db->query(
            "SELECT i.*,
                    (SELECT COUNT(*) FROM alumno_insignias ai WHERE ai.insignia_id = i.id) AS total_otorgadas
             FROM insignias i
             ORDER BY i.activo DESC, i.id DESC"
        )->fetchAll();

        if (empty($rows)) {
            return [];
        }

        $mapaTrajes = $this->obtenerMapaTrajesPorInsignia();
        foreach ($rows as &$r) {
            $iid = (int)$r['id'];
            $tList = $mapaTrajes[$iid] ?? [];
            $r['trajes_ids']     = array_map(fn($t) => (int)$t['id'], $tList);
            $r['trajes_nombres'] = array_map(fn($t) => $t['nombre'] . ' (' . $t['ranura'] . ')', $tList);
        }
        unset($r);

        return $rows;
    }

    public function crearInsignia(array $d, int $actorId, string $ip): int
    {
        $clave = $this->generarClaveUnica('insignias', $d['nombre'], 'ins_');

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "INSERT INTO insignias
                    (clave, nombre, descripcion, beneficio_texto, regla_texto, tipo_criterio, valor_meta, xp_extra, emblema_css, activo)
                 VALUES
                    (:cl, :nom, :desc, :ben, :reg, :crit, :meta, :xp, :css, 1)"
            )->execute([
                ':cl'   => $clave,
                ':nom'  => mb_substr($d['nombre'], 0, 100),
                ':desc' => mb_substr($d['descripcion'], 0, 255),
                ':ben'  => mb_substr($d['beneficio_texto'], 0, 120),
                ':reg'  => mb_substr($d['regla_texto'], 0, 255),
                ':crit' => $d['tipo_criterio'],
                ':meta' => max(1, (int)$d['valor_meta']),
                ':xp'   => max(0, min(5000, (int)$d['xp_extra'])),
                ':css'  => $d['emblema_css'],
            ]);

            $insigniaId = (int)$this->db->lastInsertId();
            $this->sincronizarTrajesInsignia($insigniaId, $d['trajes_ids'] ?? []);
            $this->registrarBitacora($actorId, 'crear_insignia', 'insignias', $insigniaId, $ip);

            $this->db->commit();
            return $insigniaId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function actualizarInsignia(int $id, array $d, int $actorId, string $ip): void
    {
        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE insignias
                 SET nombre = :nom,
                     descripcion = :desc,
                     beneficio_texto = :ben,
                     regla_texto = :reg,
                     tipo_criterio = :crit,
                     valor_meta = :meta,
                     xp_extra = :xp,
                     emblema_css = :css
                 WHERE id = :id"
            )->execute([
                ':nom'  => mb_substr($d['nombre'], 0, 100),
                ':desc' => mb_substr($d['descripcion'], 0, 255),
                ':ben'  => mb_substr($d['beneficio_texto'], 0, 120),
                ':reg'  => mb_substr($d['regla_texto'], 0, 255),
                ':crit' => $d['tipo_criterio'],
                ':meta' => max(1, (int)$d['valor_meta']),
                ':xp'   => max(0, min(5000, (int)$d['xp_extra'])),
                ':css'  => $d['emblema_css'],
                ':id'   => $id,
            ]);

            if (array_key_exists('trajes_ids', $d)) {
                $this->sincronizarTrajesInsignia($id, $d['trajes_ids']);
            }

            $this->registrarBitacora($actorId, 'editar_insignia', 'insignias', $id, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function alternarEstadoInsignia(int $id, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare("SELECT activo FROM insignias WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $actual = $stmt->fetchColumn();
        if ($actual === false) {
            throw new RuntimeException('Insignia no encontrada.');
        }

        $nuevo = (int)$actual === 1 ? 0 : 1;
        $this->db->prepare("UPDATE insignias SET activo = :act WHERE id = :id")
                 ->execute([':act' => $nuevo, ':id' => $id]);

        $this->registrarBitacora($actorId, $nuevo === 1 ? 'activar_insignia' : 'desactivar_insignia', 'insignias', $id, $ip);
        return $nuevo;
    }

    public function obtenerEventosTemporada(): array
    {
        $rows = $this->db->query(
            "SELECT e.*,
                    i.id AS insignia_id,
                    i.nombre AS insignia_nombre,
                    i.xp_extra AS insignia_xp,
                    i.beneficio_texto AS insignia_beneficio
             FROM eventos_temporada e
             LEFT JOIN insignias i ON i.clave = e.insignia_clave
             ORDER BY e.activo DESC, e.mes_inicio ASC, e.dia_inicio ASC, e.id DESC"
        )->fetchAll();

        if (empty($rows)) {
            return [];
        }

        $mapaTrajes = $this->obtenerMapaTrajesPorInsignia();
        foreach ($rows as &$r) {
            $iid   = (int)($r['insignia_id'] ?? 0);
            $tList = $iid > 0 ? ($mapaTrajes[$iid] ?? []) : [];
            $r['trajes_ids']     = array_map(fn($t) => (int)$t['id'], $tList);
            $r['trajes_nombres'] = array_map(fn($t) => $t['nombre'] . ' (' . $t['ranura'] . ')', $tList);
        }
        unset($r);

        return $rows;
    }

    public function crearEventoTemporada(array $d, int $actorId, string $ip): int
    {
        $claveEvento   = $this->generarClaveUnica('eventos_temporada', $d['nombre'], 'ev_');
        $claveInsignia = $this->generarClaveUnica('insignias', $d['insignia_nombre'] !== '' ? $d['insignia_nombre'] : $d['nombre'], 'evento_');
        $colorHex      = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$d['color_hex']) ? strtoupper((string)$d['color_hex']) : '#0284C7';
        $meta          = max(1, min(30, (int)$d['criterio_meta']));
        $xpExtra       = max(0, min(3000, (int)$d['xp_extra']));

        $nombreIns = $d['insignia_nombre'] !== '' ? $d['insignia_nombre'] : ('Insignia: ' . $d['nombre']);
        $benIns    = $d['beneficio_texto'] !== '' ? $d['beneficio_texto'] : ('Recompensa Especial (+' . $xpExtra . ' XP)');
        $reglaIns  = sprintf(
            'Registrar actividad o acreditar 1 hito (%d día(s) meta) durante %s.',
            $meta,
            $d['nombre']
        );

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "INSERT INTO insignias
                    (clave, nombre, descripcion, beneficio_texto, regla_texto, tipo_criterio, valor_meta, xp_extra, emblema_css, activo)
                 VALUES
                    (:cl, :nom, :desc, :ben, :reg, 'evento_temporada', :meta, :xp, :css, 1)"
            )->execute([
                ':cl'   => $claveInsignia,
                ':nom'  => mb_substr($nombreIns, 0, 100),
                ':desc' => mb_substr($d['descripcion'] !== '' ? $d['descripcion'] : $d['nombre'], 0, 255),
                ':ben'  => mb_substr($benIns, 0, 120),
                ':reg'  => mb_substr($reglaIns, 0, 255),
                ':meta' => $meta,
                ':xp'   => $xpExtra,
                ':css'  => $d['emblema_css'] ?? 'emblem-crown',
            ]);
            $insigniaId = (int)$this->db->lastInsertId();

            $this->sincronizarTrajesInsignia($insigniaId, $d['trajes_ids'] ?? []);

            $this->db->prepare(
                "INSERT INTO eventos_temporada
                    (clave, nombre, descripcion, mes_inicio, dia_inicio, mes_fin, dia_fin, criterio_tipo, criterio_meta, insignia_clave, color_hex, activo)
                 VALUES
                    (:cl, :nom, :desc, :mi, :di, :mf, :df, :ctipo, :meta, :icl, :col, 1)"
            )->execute([
                ':cl'    => $claveEvento,
                ':nom'   => mb_substr($d['nombre'], 0, 120),
                ':desc'  => mb_substr($d['descripcion'], 0, 255),
                ':mi'    => max(1, min(12, (int)$d['mes_inicio'])),
                ':di'    => max(1, min(31, (int)$d['dia_inicio'])),
                ':mf'    => max(1, min(12, (int)$d['mes_fin'])),
                ':df'    => max(1, min(31, (int)$d['dia_fin'])),
                ':ctipo' => $d['criterio_tipo'] ?? 'evaluacion_o_actividad',
                ':meta'  => $meta,
                ':icl'   => $claveInsignia,
                ':col'   => $colorHex,
            ]);
            $eventoId = (int)$this->db->lastInsertId();

            $this->registrarBitacora($actorId, 'crear_evento_temporada', 'eventos_temporada', $eventoId, $ip);
            $this->db->commit();
            return $eventoId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function actualizarEventoTemporada(int $id, array $d, int $actorId, string $ip): void
    {
        $stmtEv = $this->db->prepare(
            "SELECT e.id, e.insignia_clave, i.id AS insignia_id
             FROM eventos_temporada e
             LEFT JOIN insignias i ON i.clave = e.insignia_clave
             WHERE e.id = :id LIMIT 1"
        );
        $stmtEv->execute([':id' => $id]);
        $evRow = $stmtEv->fetch();
        if (!$evRow) {
            throw new RuntimeException('Evento no encontrado.');
        }

        $colorHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$d['color_hex']) ? strtoupper((string)$d['color_hex']) : '#0284C7';
        $activo   = !empty($d['activo']) ? 1 : 0;
        $meta     = max(1, min(30, (int)$d['criterio_meta']));

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE eventos_temporada
                 SET nombre = :nom,
                     descripcion = :desc,
                     mes_inicio = :mi,
                     dia_inicio = :di,
                     mes_fin = :mf,
                     dia_fin = :df,
                     criterio_tipo = :ctipo,
                     criterio_meta = :meta,
                     color_hex = :col,
                     activo = :act
                 WHERE id = :id"
            )->execute([
                ':nom'   => mb_substr($d['nombre'], 0, 120),
                ':desc'  => mb_substr($d['descripcion'], 0, 255),
                ':mi'    => max(1, min(12, (int)$d['mes_inicio'])),
                ':di'    => max(1, min(31, (int)$d['dia_inicio'])),
                ':mf'    => max(1, min(12, (int)$d['mes_fin'])),
                ':df'    => max(1, min(31, (int)$d['dia_fin'])),
                ':ctipo' => $d['criterio_tipo'] ?? 'evaluacion_o_actividad',
                ':meta'  => $meta,
                ':col'   => $colorHex,
                ':act'   => $activo,
                ':id'    => $id,
            ]);

            $insId = (int)($evRow['insignia_id'] ?? 0);
            if ($insId > 0) {
                $xpExtra = max(0, min(3000, (int)($d['xp_extra'] ?? 100)));
                $this->db->prepare(
                    "UPDATE insignias
                     SET valor_meta = :meta,
                         xp_extra = :xp,
                         activo = :act
                     WHERE id = :iid"
                )->execute([
                    ':meta' => $meta,
                    ':xp'   => $xpExtra,
                    ':act'  => $activo,
                    ':iid'  => $insId,
                ]);

                if (array_key_exists('trajes_ids', $d)) {
                    $this->sincronizarTrajesInsignia($insId, $d['trajes_ids']);
                }
            }

            $this->registrarBitacora($actorId, 'editar_evento_temporada', 'eventos_temporada', $id, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function alternarEstadoEvento(int $id, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare("SELECT activo, insignia_clave FROM eventos_temporada WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Evento no encontrado.');
        }

        $nuevo = (int)$row['activo'] === 1 ? 0 : 1;
        $this->db->prepare("UPDATE eventos_temporada SET activo = :act WHERE id = :id")
                 ->execute([':act' => $nuevo, ':id' => $id]);

        if (!empty($row['insignia_clave'])) {
            $this->db->prepare("UPDATE insignias SET activo = :act WHERE clave = :cl")
                     ->execute([':act' => $nuevo, ':cl' => $row['insignia_clave']]);
        }

        $this->registrarBitacora($actorId, $nuevo === 1 ? 'activar_evento_temporada' : 'desactivar_evento_temporada', 'eventos_temporada', $id, $ip);
        return $nuevo;
    }

    public function obtenerNiveles(): array
    {
        return $this->db->query(
            "SELECT ng.id, ng.numero_nivel, ng.titulo, ng.xp_minimo, ng.activo,
                    (SELECT COUNT(*) FROM perfiles_alumno pa WHERE pa.nivel_id = ng.id) AS total_alumnos
             FROM niveles_gamificacion ng
             ORDER BY ng.numero_nivel ASC"
        )->fetchAll();
    }

    public function crearNivel(int $numeroNivel, string $titulo, int $xpMinimo, int $actorId, string $ip): int
    {
        if ($numeroNivel < 1 || $numeroNivel > 50) {
            throw new RuntimeException('El número de nivel debe estar entre 1 y 50.');
        }

        $stmtChk = $this->db->prepare("SELECT COUNT(*) FROM niveles_gamificacion WHERE numero_nivel = :num");
        $stmtChk->execute([':num' => $numeroNivel]);
        if ((int)$stmtChk->fetchColumn() > 0) {
            throw new RuntimeException("Ya existe el Nivel {$numeroNivel}. Edítalo o elige otro número.");
        }

        $this->db->prepare(
            "INSERT INTO niveles_gamificacion (numero_nivel, titulo, xp_minimo, activo)
             VALUES (:num, :tit, :xp, 1)"
        )->execute([
            ':num' => $numeroNivel,
            ':tit' => mb_substr(trim($titulo), 0, 80),
            ':xp'  => max(0, $xpMinimo),
        ]);
        $nivelId = (int)$this->db->lastInsertId();

        $this->recalcularNivelesAlumnos();
        $this->registrarBitacora($actorId, 'crear_nivel_gamificacion', 'niveles_gamificacion', $nivelId, $ip);
        return $nivelId;
    }

    public function actualizarNivel(int $id, string $titulo, int $xpMinimo, int $actorId, string $ip): void
    {
        $this->db->prepare(
            "UPDATE niveles_gamificacion SET titulo = :tit, xp_minimo = :xp WHERE id = :id"
        )->execute([
            ':tit' => mb_substr(trim($titulo), 0, 80),
            ':xp'  => max(0, $xpMinimo),
            ':id'  => $id,
        ]);

        $this->recalcularNivelesAlumnos();
        $this->registrarBitacora($actorId, 'editar_nivel_gamificacion', 'niveles_gamificacion', $id, $ip);
    }

    public function alternarEstadoNivel(int $id, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare("SELECT numero_nivel, activo FROM niveles_gamificacion WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Nivel no encontrado.');
        }
        if ((int)$row['numero_nivel'] === 1) {
            throw new RuntimeException('El Nivel 1 es el rango base y no puede desactivarse.');
        }

        $nuevo = (int)$row['activo'] === 1 ? 0 : 1;
        $this->db->prepare("UPDATE niveles_gamificacion SET activo = :act WHERE id = :id")
                 ->execute([':act' => $nuevo, ':id' => $id]);

        $this->recalcularNivelesAlumnos();
        $this->registrarBitacora($actorId, $nuevo === 1 ? 'activar_nivel' : 'desactivar_nivel', 'niveles_gamificacion', $id, $ip);
        return $nuevo;
    }

    private function recalcularNivelesAlumnos(): void
    {
        $this->db->exec(
            "UPDATE perfiles_alumno pa
             SET pa.nivel_id = COALESCE((
                 SELECT ng.id
                 FROM niveles_gamificacion ng
                 WHERE ng.activo = 1 AND ng.xp_minimo <= pa.xp_total
                 ORDER BY ng.xp_minimo DESC
                 LIMIT 1
             ), pa.nivel_id)"
        );
    }

    private function obtenerMapaTrajesPorInsignia(): array
    {
        $rows = $this->db->query(
            "SELECT it.insignia_id, t.id, t.nombre, t.ranura, t.rareza
             FROM insignia_trajes it
             INNER JOIN trajes_aguila t ON t.id = it.traje_id AND t.activo = 1
             ORDER BY FIELD(t.ranura, 'cabeza', 'atuendo', 'accesorio', 'escenario', 'animacion'), t.nombre ASC"
        )->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['insignia_id']][] = $r;
        }
        return $map;
    }

    private function sincronizarTrajesInsignia(int $insigniaId, array $trajesIds): void
    {
        $this->db->prepare("DELETE FROM insignia_trajes WHERE insignia_id = :iid")
                 ->execute([':iid' => $insigniaId]);

        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $trajesIds), fn($v) => $v > 0)));
        if (empty($idsLimpios)) {
            return;
        }

        $ph      = implode(',', array_fill(0, count($idsLimpios), '?'));
        $stmtVal = $this->db->prepare("SELECT id FROM trajes_aguila WHERE id IN ({$ph}) AND activo = 1");
        $stmtVal->execute($idsLimpios);
        $validos = array_map('intval', $stmtVal->fetchAll(PDO::FETCH_COLUMN));

        $stmtIns = $this->db->prepare("INSERT IGNORE INTO insignia_trajes (insignia_id, traje_id) VALUES (:iid, :tid)");
        foreach ($validos as $tid) {
            $stmtIns->execute([':iid' => $insigniaId, ':tid' => $tid]);
        }
    }

    private function generarClaveUnica(string $tabla, string $texto, string $prefijo): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', mb_strtolower(trim($texto))) ?: strtolower($texto);
        $slug  = preg_replace('/[^a-z0-9]+/', '_', $ascii) ?? '';
        $slug  = trim($slug, '_');
        if ($slug === '') {
            $slug = 'item';
        }
        $base = substr($prefijo . $slug, 0, 42);
        $cand = $base;
        $i    = 2;

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$tabla} WHERE clave = :cl");
        while (true) {
            $stmt->execute([':cl' => $cand]);
            if ((int)$stmt->fetchColumn() === 0) {
                return $cand;
            }
            $cand = substr($base, 0, 42) . '_' . $i;
            $i++;
        }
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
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
    public const PRECIO_ESCUDO_RACHA = 60;
    public const MAX_ESCUDOS_RACHA   = 3;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerEstadoPersonaje(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT pa.avatar_clave, pa.xp_total, pa.plumas_doradas,
                    pa.racha_entregas_tiempo, pa.escudos_racha, pa.energia_juegos,
                    pa.titulo_perfil, pa.mostrar_insignias,
                    ng.numero_nivel, ng.titulo AS nivel_titulo, ng.xp_minimo AS nivel_xp_min
             FROM perfiles_alumno pa
             INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
             WHERE pa.usuario_id = :al
             LIMIT 1"
        );
        $stmt->execute([':al' => $alumnoId]);
        $perfil = $stmt->fetch() ?: [
            'avatar_clave'          => 'aguila_real',
            'xp_total'              => 0,
            'plumas_doradas'        => 0,
            'racha_entregas_tiempo' => 0,
            'escudos_racha'         => 0,
            'energia_juegos'        => 3,
            'titulo_perfil'         => null,
            'mostrar_insignias'     => 1,
            'numero_nivel'          => 1,
            'nivel_titulo'          => 'Iniciado',
            'nivel_xp_min'          => 0,
        ];

        $especie = AguilaAvatar::normalizarEspecie($perfil['avatar_clave']);
        $xp      = (int)$perfil['xp_total'];
        $etapa   = AguilaAvatar::obtenerEtapa($xp);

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
            $rango      = max(1, (int)$sig['xp_minimo'] - $xpBase);
            $pctNivel   = min(100, (int)round((max(0, $xp - $xpBase) / $rango) * 100));
            $xpFaltante = max(0, (int)$sig['xp_minimo'] - $xp);
        } else {
            $pctNivel   = 100;
            $xpFaltante = 0;
        }

        $stmtEq = $this->db->prepare(
            "SELECT cabeza_traje_id, atuendo_traje_id, accesorio_traje_id,
                    escenario_traje_id, animacion_traje_id
             FROM alumno_aguila_equipo
             WHERE alumno_id = :al
             LIMIT 1"
        );
        $stmtEq->execute([':al' => $alumnoId]);
        $eqRow = $stmtEq->fetch() ?: [];

        $equipo = [
            'cabeza'    => null,
            'atuendo'   => null,
            'accesorio' => null,
            'escenario' => null,
            'animacion' => null,
        ];

        $idsEquipados = array_values(array_filter([
            !empty($eqRow['cabeza_traje_id'])    ? (int)$eqRow['cabeza_traje_id']    : null,
            !empty($eqRow['atuendo_traje_id'])   ? (int)$eqRow['atuendo_traje_id']   : null,
            !empty($eqRow['accesorio_traje_id']) ? (int)$eqRow['accesorio_traje_id'] : null,
            !empty($eqRow['escenario_traje_id']) ? (int)$eqRow['escenario_traje_id'] : null,
            !empty($eqRow['animacion_traje_id']) ? (int)$eqRow['animacion_traje_id'] : null,
        ]));

        if (!empty($idsEquipados)) {
            $ph    = implode(',', array_fill(0, count($idsEquipados), '?'));
            $stmtT = $this->db->prepare("SELECT * FROM trajes_aguila WHERE id IN ({$ph})");
            $stmtT->execute($idsEquipados);
            foreach ($stmtT->fetchAll() as $traje) {
                $ranura = (string)$traje['ranura'];
                if (array_key_exists($ranura, $equipo)) {
                    $equipo[$ranura] = $traje;
                }
            }
        }

        return [
            'especie'               => $especie,
            'xp_total'              => $xp,
            'plumas_doradas'        => (int)$perfil['plumas_doradas'],
            'racha_entregas_tiempo' => (int)$perfil['racha_entregas_tiempo'],
            'escudos_racha'         => (int)$perfil['escudos_racha'],
            'energia_juegos'        => (int)$perfil['energia_juegos'],
            'titulo_perfil'         => $perfil['titulo_perfil'],
            'etapa'                 => $etapa,
            'equipo'                => $equipo,
            'mostrar_insignias'     => (int)$perfil['mostrar_insignias'] === 1,
            'numero_nivel'          => (int)$perfil['numero_nivel'],
            'nivel_titulo'          => (string)$perfil['nivel_titulo'],
            'siguiente_nivel'       => $sig,
            'pct_nivel'             => $pctNivel,
            'xp_faltante'           => $xpFaltante,
        ];
    }

    public function cambiarEspecie(int $alumnoId, string $especieClave, string $ip): void
    {
        if (!isset(AguilaAvatar::ESPECIES[$especieClave])) {
            throw new RuntimeException('Especie de águila no válida.');
        }

        $estado = $this->obtenerEstadoPersonaje($alumnoId);
        if (!AguilaAvatar::especieDesbloqueada($especieClave, (int)$estado['numero_nivel'])) {
            $req = (int)(AguilaAvatar::ESPECIES[$especieClave]['nivel_req'] ?? 1);
            throw new RuntimeException("Necesitas alcanzar el Nivel {$req} para desbloquear esta especie.");
        }

        $this->db->prepare(
            "UPDATE perfiles_alumno SET avatar_clave = :av WHERE usuario_id = :al"
        )->execute([
            ':av' => $especieClave,
            ':al' => $alumnoId,
        ]);

        $this->registrarBitacora($alumnoId, 'cambiar_especie_aguila', 'perfiles_alumno', $alumnoId, $ip);
    }

    public function obtenerTitulosDisponibles(int $alumnoId, array $estado): array
    {
        $nivel = (int)($estado['numero_nivel'] ?? 1);
        $racha = (int)($estado['racha_entregas_tiempo'] ?? 0);

        $stmtIns = $this->db->prepare(
            "SELECT i.clave
             FROM alumno_insignias ai
             INNER JOIN insignias i ON i.id = ai.insignia_id
             WHERE ai.alumno_id = :al"
        );
        $stmtIns->execute([':al' => $alumnoId]);
        $clavesIns = array_flip($stmtIns->fetchAll(PDO::FETCH_COLUMN));

        $catalogo = [
            ['titulo' => 'Estudiante Martinie',  'requisito' => 'Disponible desde Nivel 1',            'desbloqueado' => true],
            ['titulo' => 'Novato en Vuelo',      'requisito' => 'Alcanzar Nivel 2 (400 XP)',           'desbloqueado' => $nivel >= 2],
            ['titulo' => 'Aprendiz Constante',   'requisito' => 'Alcanzar Nivel 3 (1,000 XP)',         'desbloqueado' => $nivel >= 3],
            ['titulo' => 'Explorador ABP',       'requisito' => 'Alcanzar Nivel 4 (1,800 XP)',         'desbloqueado' => $nivel >= 4],
            ['titulo' => 'Estratega del Aula',   'requisito' => 'Alcanzar Nivel 5 (2,800 XP)',         'desbloqueado' => $nivel >= 5],
            ['titulo' => 'Innovador Martinie',   'requisito' => 'Alcanzar Nivel 6 (4,200 XP)',         'desbloqueado' => $nivel >= 6],
            ['titulo' => 'Mentor Estudiantil',   'requisito' => 'Alcanzar Nivel 7 (6,000 XP)',         'desbloqueado' => $nivel >= 7],
            ['titulo' => 'Maestro ABP',          'requisito' => 'Alcanzar Nivel 8 (8,200 XP)',         'desbloqueado' => $nivel >= 8],
            ['titulo' => 'Gran Águila',          'requisito' => 'Alcanzar Nivel 9 (11,000 XP)',        'desbloqueado' => $nivel >= 9],
            ['titulo' => 'Leyenda Martinie',     'requisito' => 'Alcanzar Nivel 10 (15,000 XP)',       'desbloqueado' => $nivel >= 10],
            ['titulo' => 'Guardián de la Racha', 'requisito' => 'Mantener racha de 3+ entregas',       'desbloqueado' => $racha >= 3 || isset($clavesIns['racha_fuego'])],
            ['titulo' => 'Líder de Equipo',      'requisito' => 'Desbloquear insignia Líder de Equipo','desbloqueado' => isset($clavesIns['lider_equipo'])],
            ['titulo' => 'Mente Analítica',      'requisito' => 'Desbloquear insignia Mente Analítica','desbloqueado' => isset($clavesIns['mente_analitica'])],
            ['titulo' => 'Pionero Transversal',  'requisito' => 'Desbloquear insignia Pionero ABP',    'desbloqueado' => isset($clavesIns['pionero_abp'])],
        ];

        return $catalogo;
    }

    public function cambiarTituloPerfil(int $alumnoId, string $titulo, string $ip): void
    {
        $limpio = trim($titulo);
        if ($limpio === '') {
            $this->db->prepare("UPDATE perfiles_alumno SET titulo_perfil = NULL WHERE usuario_id = :al")
                     ->execute([':al' => $alumnoId]);
            $this->registrarBitacora($alumnoId, 'quitar_titulo_perfil', 'perfiles_alumno', $alumnoId, $ip);
            return;
        }

        $estado  = $this->obtenerEstadoPersonaje($alumnoId);
        $titulos = $this->obtenerTitulosDisponibles($alumnoId, $estado);
        $valido  = false;
        foreach ($titulos as $t) {
            if ($t['titulo'] === $limpio && $t['desbloqueado']) {
                $valido = true;
                break;
            }
        }

        if (!$valido) {
            throw new RuntimeException('Aún no has desbloqueado ese título de perfil.');
        }

        $this->db->prepare("UPDATE perfiles_alumno SET titulo_perfil = :tit WHERE usuario_id = :al")
                 ->execute([':tit' => mb_substr($limpio, 0, 80), ':al' => $alumnoId]);

        $this->registrarBitacora($alumnoId, 'cambiar_titulo_perfil', 'perfiles_alumno', $alumnoId, $ip);
    }

    public function obtenerInsigniasConOpcionesDeTraje(int $alumnoId): array
    {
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

        $ids = array_map(fn($r) => (int)$r['insignia_id'], $insignias);
        $ph  = implode(',', array_fill(0, count($ids), '?'));

        $stmtOp = $this->db->prepare(
            "SELECT DISTINCT it.insignia_id, t.*
             FROM insignia_trajes it
             INNER JOIN trajes_aguila t ON t.id = it.traje_id AND t.activo = 1
             WHERE it.insignia_id IN ({$ph})
             ORDER BY FIELD(t.ranura, 'cabeza', 'atuendo', 'accesorio', 'escenario', 'animacion'), t.id ASC"
        );
        $stmtOp->execute($ids);

        $opcionesPorId = [];
        foreach ($stmtOp->fetchAll() as $t) {
            $opcionesPorId[(int)$t['insignia_id']][] = $t;
        }

        // Respaldo para insignias que aun usen trajes_aguila.insignia_clave directamente
        $stmtFallback = $this->db->prepare(
            "SELECT * FROM trajes_aguila WHERE insignia_clave = :cl AND activo = 1 ORDER BY id ASC"
        );

        $resultado = [];
        foreach ($insignias as $ins) {
            $iid = (int)$ins['insignia_id'];
            $ops = $opcionesPorId[$iid] ?? [];
            if (empty($ops)) {
                $stmtFallback->execute([':cl' => $ins['clave']]);
                $ops = $stmtFallback->fetchAll();
            }
            if (empty($ops)) {
                continue;
            }
            $ins['opciones'] = $ops;
            $resultado[]     = $ins;
        }

        return $resultado;
    }

    public function obtenerGuardarropa(int $alumnoId): array
    {
        $stmtIns = $this->db->prepare(
            "SELECT t.*, i.nombre AS origen_nombre, 'insignia' AS origen_tipo, aie.elegido_en AS obtenido_en
             FROM alumno_insignia_eleccion aie
             INNER JOIN trajes_aguila t ON t.id = aie.traje_id AND t.activo = 1
             INNER JOIN insignias i ON i.id = aie.insignia_id
             WHERE aie.alumno_id = :al"
        );
        $stmtIns->execute([':al' => $alumnoId]);

        $stmtTienda = $this->db->prepare(
            "SELECT t.*, 'Tienda de Plumas' AS origen_nombre, 'tienda' AS origen_tipo, att.comprado_en AS obtenido_en
             FROM alumno_trajes_tienda att
             INNER JOIN trajes_aguila t ON t.id = att.traje_id AND t.activo = 1
             WHERE att.alumno_id = :al"
        );
        $stmtTienda->execute([':al' => $alumnoId]);

        $mapa = [];
        foreach (array_merge($stmtIns->fetchAll(), $stmtTienda->fetchAll()) as $item) {
            $tid = (int)$item['id'];
            if (!isset($mapa[$tid])) {
                $mapa[$tid] = $item;
            }
        }

        $lista = array_values($mapa);
        usort($lista, static fn(array $a, array $b): int => strcmp((string)$b['obtenido_en'], (string)$a['obtenido_en']));
        return $lista;
    }

    public function obtenerCatalogoTienda(int $alumnoId): array
    {
        $propios    = $this->obtenerGuardarropa($alumnoId);
        $propiosSet = [];
        foreach ($propios as $p) {
            $propiosSet[(int)$p['id']] = true;
        }

        $rows = $this->db->query(
            "SELECT *
             FROM trajes_aguila
             WHERE activo = 1
               AND es_tienda = 1
               AND precio_plumas > 0
             ORDER BY FIELD(ranura, 'escenario', 'animacion', 'cabeza', 'atuendo', 'accesorio'),
                      FIELD(rareza, 'comun', 'raro', 'epico', 'legendario'),
                      precio_plumas ASC,
                      nombre ASC"
        )->fetchAll();

        foreach ($rows as &$r) {
            $r['ya_lo_tiene'] = isset($propiosSet[(int)$r['id']]);
        }
        unset($r);

        return $rows;
    }

    public function comprarItemTienda(int $alumnoId, int $trajeId, string $ip): array
    {
        $stmtItem = $this->db->prepare(
            "SELECT id, nombre, ranura, precio_plumas
             FROM trajes_aguila
             WHERE id = :tid AND activo = 1 AND es_tienda = 1 AND precio_plumas > 0
             LIMIT 1"
        );
        $stmtItem->execute([':tid' => $trajeId]);
        $item = $stmtItem->fetch();

        if (!$item) {
            throw new RuntimeException('Este artículo no está disponible en la Tienda de Plumas.');
        }

        if ($this->alumnoPoseeTraje($alumnoId, $trajeId)) {
            throw new RuntimeException('Ya tienes este artículo en tu guardarropa.');
        }

        $precio = (int)$item['precio_plumas'];

        try {
            $this->db->beginTransaction();

            $stmtSaldo = $this->db->prepare(
                "SELECT plumas_doradas FROM perfiles_alumno WHERE usuario_id = :al FOR UPDATE"
            );
            $stmtSaldo->execute([':al' => $alumnoId]);
            $saldo = (int)$stmtSaldo->fetchColumn();

            if ($saldo < $precio) {
                throw new RuntimeException("Te faltan " . ($precio - $saldo) . " Plumas Doradas para adquirir \"{$item['nombre']}\".");
            }

            $this->db->prepare(
                "UPDATE perfiles_alumno SET plumas_doradas = plumas_doradas - :pr WHERE usuario_id = :al"
            )->execute([':pr' => $precio, ':al' => $alumnoId]);

            $this->db->prepare(
                "INSERT INTO alumno_trajes_tienda (alumno_id, traje_id, plumas_gastadas)
                 VALUES (:al, :tid, :pr)"
            )->execute([':al' => $alumnoId, ':tid' => $trajeId, ':pr' => $precio]);

            $this->equiparRanuraInterno($alumnoId, (string)$item['ranura'], $trajeId);
            $this->registrarBitacora($alumnoId, 'comprar_item_tienda', 'trajes_aguila', $trajeId, $ip);

            $this->db->commit();
            return ['nombre' => (string)$item['nombre'], 'precio' => $precio];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function comprarEscudoRacha(int $alumnoId, string $ip): int
    {
        $precio = self::PRECIO_ESCUDO_RACHA;

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT plumas_doradas, escudos_racha FROM perfiles_alumno WHERE usuario_id = :al FOR UPDATE"
            );
            $stmt->execute([':al' => $alumnoId]);
            $row = $stmt->fetch();

            if (!$row) {
                throw new RuntimeException('Perfil estudiantil no encontrado.');
            }

            $escudos = (int)$row['escudos_racha'];
            $saldo   = (int)$row['plumas_doradas'];

            if ($escudos >= self::MAX_ESCUDOS_RACHA) {
                throw new RuntimeException('Ya tienes el máximo de ' . self::MAX_ESCUDOS_RACHA . ' Escudos de Racha en tu inventario.');
            }
            if ($saldo < $precio) {
                throw new RuntimeException("Necesitas {$precio} Plumas Doradas para comprar un Escudo de Racha (tienes {$saldo}).");
            }

            $this->db->prepare(
                "UPDATE perfiles_alumno
                 SET plumas_doradas = plumas_doradas - :pr,
                     escudos_racha = escudos_racha + 1
                 WHERE usuario_id = :al"
            )->execute([':pr' => $precio, ':al' => $alumnoId]);

            $this->registrarBitacora($alumnoId, 'comprar_escudo_racha', 'perfiles_alumno', $alumnoId, $ip);
            $this->db->commit();

            return $escudos + 1;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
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
            "SELECT t.id, t.nombre, t.ranura
             FROM trajes_aguila t
             WHERE t.id = :tid
               AND t.activo = 1
               AND (
                   t.insignia_clave = :cl
                   OR EXISTS (
                       SELECT 1 FROM insignia_trajes it
                       WHERE it.insignia_id = :iid AND it.traje_id = t.id
                   )
               )
             LIMIT 1"
        );
        $stmtTr->execute([':tid' => $trajeId, ':cl' => $ins['clave'], ':iid' => $insigniaId]);
        $traje = $stmtTr->fetch();

        if (!$traje) {
            throw new RuntimeException('La recompensa seleccionada no corresponde a esta insignia.');
        }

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

            $this->equiparRanuraInterno($alumnoId, (string)$traje['ranura'], $trajeId);
            $this->registrarBitacora($alumnoId, 'elegir_traje_insignia', 'alumno_insignia_eleccion', $trajeId, $ip);
            $this->db->commit();

            return [
                'nombre'   => (string)$traje['nombre'],
                'equipado' => true,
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
        if (!in_array($ranura, ['cabeza', 'atuendo', 'accesorio', 'escenario', 'animacion'], true)) {
            throw new RuntimeException('Ranura de personalización no válida.');
        }

        if ($trajeId > 0) {
            $stmtTr = $this->db->prepare(
                "SELECT ranura FROM trajes_aguila WHERE id = :tid AND activo = 1 LIMIT 1"
            );
            $stmtTr->execute([':tid' => $trajeId]);
            $ranuraReal = $stmtTr->fetchColumn();

            if ($ranuraReal !== $ranura || !$this->alumnoPoseeTraje($alumnoId, $trajeId)) {
                throw new RuntimeException('Ese artículo no se encuentra en tu guardarropa.');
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
               AND (
                   EXISTS (SELECT 1 FROM insignia_trajes it INNER JOIN trajes_aguila t1 ON t1.id = it.traje_id AND t1.activo = 1 WHERE it.insignia_id = i.id)
                   OR EXISTS (SELECT 1 FROM trajes_aguila t2 WHERE t2.insignia_clave = i.clave AND t2.activo = 1)
               )"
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

        $stmtObt = $this->db->prepare(
            "SELECT obtenida_en FROM alumno_insignias WHERE alumno_id = :al AND insignia_id = :iid LIMIT 1"
        );
        $stmtTr = $this->db->prepare(
            "SELECT DISTINCT t.*
             FROM trajes_aguila t
             LEFT JOIN insignia_trajes it ON it.traje_id = t.id AND it.insignia_id = :iid
             WHERE t.activo = 1
               AND (it.insignia_id IS NOT NULL OR t.insignia_clave = :cl)
             ORDER BY t.id ASC"
        );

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

            $iid = (int)$e['insignia_id'];
            $stmtObt->execute([':al' => $alumnoId, ':iid' => $iid]);
            $obtenidaEn = $stmtObt->fetchColumn();

            $progreso = $this->evaluarProgresoEvento(
                $alumnoId,
                $fechaIni,
                $fechaFin,
                (int)$e['criterio_meta'],
                (string)($e['criterio_tipo'] ?? 'evaluacion_o_actividad')
            );

            $stmtTr->execute([':iid' => $iid, ':cl' => $e['insignia_clave']]);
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
            throw new RuntimeException('Este evento especial no se encuentra activo en la fecha actual.');
        }

        if ($evento['obtenida']) {
            throw new RuntimeException('Ya desbloqueaste la insignia de este evento.');
        }

        if (!$evento['cumple_criterio']) {
            throw new RuntimeException('Aún no cumples el reto de este evento (' . $evento['progreso_texto'] . ').');
        }

        try {
            $this->db->beginTransaction();

            $insId   = (int)$evento['insignia_id'];
            $xpExtra = (int)$evento['xp_extra'];

            $this->db->prepare(
                "INSERT INTO alumno_insignias (alumno_id, insignia_id, visible_en_perfil)
                 VALUES (:al, :iid, 1)"
            )->execute([':al' => $alumnoId, ':iid' => $insId]);

            $this->db->prepare(
                "UPDATE perfiles_alumno
                 SET xp_total = xp_total + :xp,
                     plumas_doradas = plumas_doradas + 30
                 WHERE usuario_id = :al"
            )->execute([':xp' => $xpExtra, ':al' => $alumnoId]);

            if ($xpExtra > 0) {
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
                 VALUES (:al, 'evaluaciones', 'insignia', 'Insignia Especial Desbloqueada', :msg, '/alumno/personaje?tab=recompensas', 0)"
            )->execute([
                ':al'  => $alumnoId,
                ':msg' => mb_substr("Desbloqueaste {$evento['insignia_nombre']} en {$evento['nombre']} (+30 Plumas). ¡Elige tu recompensa en Mi Águila!", 0, 255),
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

    private function alumnoPoseeTraje(int $alumnoId, int $trajeId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT (
                EXISTS (SELECT 1 FROM alumno_insignia_eleccion WHERE alumno_id = :al1 AND traje_id = :tid1)
                OR EXISTS (SELECT 1 FROM alumno_trajes_tienda WHERE alumno_id = :al2 AND traje_id = :tid2)
            ) AS lo_tiene"
        );
        $stmt->execute([
            ':al1'  => $alumnoId,
            ':tid1' => $trajeId,
            ':al2'  => $alumnoId,
            ':tid2' => $trajeId,
        ]);
        return (int)$stmt->fetchColumn() === 1;
    }

    private function evaluarProgresoEvento(int $alumnoId, string $fechaIni, string $fechaFin, int $metaDias, string $criterioTipo): array
    {
        $stmtEv = $this->db->prepare(
            "SELECT COUNT(*) FROM evaluaciones_hito
             WHERE alumno_id = :al
               AND estado = 'aprobada'
               AND DATE(evaluado_en) BETWEEN :ini AND :fin"
        );
        $stmtEv->execute([':al' => $alumnoId, ':ini' => $fechaIni, ':fin' => $fechaFin]);
        $evalsPeriodo = (int)$stmtEv->fetchColumn();

        if ($criterioTipo === 'evaluacion_en_periodo') {
            return [
                'cumple' => $evalsPeriodo >= 1,
                'texto'  => $evalsPeriodo >= 1 ? "{$evalsPeriodo} hito(s) acreditado(s) en el evento" : 'Acredita al menos 1 hito durante el evento',
            ];
        }

        if ($criterioTipo === 'evaluacion_o_actividad' && $evalsPeriodo >= 1) {
            return ['cumple' => true, 'texto' => "{$evalsPeriodo} hito(s) acreditado(s) en el evento"];
        }

        $stmtDias = $this->db->prepare(
            "SELECT COUNT(DISTINCT DATE(creado_en)) FROM bitacora_actividad
             WHERE usuario_id = :al AND DATE(creado_en) BETWEEN :ini AND :fin"
        );
        $stmtDias->execute([':al' => $alumnoId, ':ini' => $fechaIni, ':fin' => $fechaFin]);
        $diasActivos = max(1, (int)$stmtDias->fetchColumn());

        $meta = max(1, $metaDias);
        return [
            'cumple' => $diasActivos >= $meta,
            'texto'  => $criterioTipo === 'actividad_en_periodo'
                ? "{$diasActivos} / {$meta} día(s) activo(s)"
                : "{$diasActivos} / {$meta} día(s) activo(s) o 1 hito acreditado",
        ];
    }

    private function equiparRanuraInterno(int $alumnoId, string $ranura, ?int $trajeId): void
    {
        $col = match ($ranura) {
            'cabeza'    => 'cabeza_traje_id',
            'atuendo'   => 'atuendo_traje_id',
            'accesorio' => 'accesorio_traje_id',
            'escenario' => 'escenario_traje_id',
            'animacion' => 'animacion_traje_id',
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
<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class AlumnoZonaInteractivaModel
{
    public const TEMAS_PASTA = [
        'azul_marino' => [
            'nombre' => 'Azul Marino Institucional',
            'css'    => 'linear-gradient(135deg, #0F172A, #1E3A8A)',
        ],
        'esmeralda' => [
            'nombre' => 'Verde Esmeralda',
            'css'    => 'linear-gradient(135deg, #064E3B, #059669)',
        ],
        'carmesi' => [
            'nombre' => 'Rojo Carmesí',
            'css'    => 'linear-gradient(135deg, #7F1D1D, #DC2626)',
        ],
        'amatista' => [
            'nombre' => 'Violeta Amatista',
            'css'    => 'linear-gradient(135deg, #4C1D95, #7C3AED)',
        ],
        'dorado' => [
            'nombre' => 'Ámbar Dorado',
            'css'    => 'linear-gradient(135deg, #78350F, #D97706)',
        ],
        'grafito' => [
            'nombre' => 'Grafito Minimal',
            'css'    => 'linear-gradient(135deg, #111827, #374151)',
        ],
    ];

    public const ENERGIA_BASE_DIARIA = 3;
    public const ENERGIA_MAXIMA      = 5;
    public const TOPE_PLUMAS_DIARIO  = 120;
    public const MAX_STICKERS_PORTADA = 18;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // =========================================================================
    // SECCION 1: CUADERNO DE STICKERS ABP
    // =========================================================================

    public function obtenerCuaderno(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT titulo, tema_pasta, stickers_json, actualizado_en
             FROM alumno_cuaderno
             WHERE alumno_id = :al
             LIMIT 1"
        );
        $stmt->execute([':al' => $alumnoId]);
        $row = $stmt->fetch();

        if (!$row) {
            return [
                'titulo'         => 'Mi Cuaderno ABP',
                'tema_pasta'     => 'azul_marino',
                'stickers'       => [],
                'actualizado_en' => null,
            ];
        }

        $stickers = json_decode((string)($row['stickers_json'] ?? '[]'), true);
        return [
            'titulo'         => (string)$row['titulo'],
            'tema_pasta'     => isset(self::TEMAS_PASTA[$row['tema_pasta']]) ? (string)$row['tema_pasta'] : 'azul_marino',
            'stickers'       => is_array($stickers) ? $stickers : [],
            'actualizado_en' => $row['actualizado_en'],
        ];
    }

    public function obtenerCatalogoStickers(int $alumnoId): array
    {
        $stmtPerf = $this->db->prepare(
            "SELECT pa.xp_total, pa.racha_entregas_tiempo, ng.numero_nivel
             FROM perfiles_alumno pa
             INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
             WHERE pa.usuario_id = :al
             LIMIT 1"
        );
        $stmtPerf->execute([':al' => $alumnoId]);
        $perf = $stmtPerf->fetch() ?: ['xp_total' => 0, 'racha_entregas_tiempo' => 0, 'numero_nivel' => 1];

        $nivel = (int)$perf['numero_nivel'];
        $racha = (int)$perf['racha_entregas_tiempo'];

        $stmtIns = $this->db->prepare(
            "SELECT i.clave, i.nombre
             FROM alumno_insignias ai
             INNER JOIN insignias i ON i.id = ai.insignia_id AND i.activo = 1
             WHERE ai.alumno_id = :al"
        );
        $stmtIns->execute([':al' => $alumnoId]);
        $insRows   = $stmtIns->fetchAll();
        $clavesIns = [];
        foreach ($insRows as $r) {
            $clavesIns[(string)$r['clave']] = (string)$r['nombre'];
        }
        $totalIns = count($clavesIns);

        $stmtPartidas = $this->db->prepare(
            "SELECT COUNT(*) FROM minijuegos_puntajes WHERE alumno_id = :al"
        );
        $stmtPartidas->execute([':al' => $alumnoId]);
        $partidas = (int)$stmtPartidas->fetchColumn();

        $stickers = [
            // Base disponibles desde el inicio
            ['clave' => 'martinie',     'label' => 'MARTINIE ABP',   'color' => '#38BDF8', 'categoria' => 'Base',      'requisito' => 'Disponible desde Nivel 1',          'desbloqueado' => true],
            ['clave' => 'aguila_pro',   'label' => 'TEAM AGUILA',    'color' => '#FACC15', 'categoria' => 'Base',      'requisito' => 'Disponible desde Nivel 1',          'desbloqueado' => true],
            ['clave' => 'en_curso',     'label' => 'MODO ENFOQUE',   'color' => '#34D399', 'categoria' => 'Base',      'requisito' => 'Disponible desde Nivel 1',          'desbloqueado' => true],
            ['clave' => 'creativo',     'label' => 'IDEAS ABP',      'color' => '#F472B6', 'categoria' => 'Base',      'requisito' => 'Disponible desde Nivel 1',          'desbloqueado' => true],
            ['clave' => 'proyecto_ok',  'label' => 'META CLARA',     'color' => '#A78BFA', 'categoria' => 'Base',      'requisito' => 'Disponible desde Nivel 1',          'desbloqueado' => true],

            // Por nivel de experiencia
            ['clave' => 'nivel_2',      'label' => 'NV.2 NOVATO',    'color' => '#60A5FA', 'categoria' => 'Nivel',     'requisito' => 'Alcanzar Nivel 2 (400 XP)',         'desbloqueado' => $nivel >= 2],
            ['clave' => 'nivel_3',      'label' => 'APRENDIZ PRO',   'color' => '#2DD4BF', 'categoria' => 'Nivel',     'requisito' => 'Alcanzar Nivel 3 (1,000 XP)',       'desbloqueado' => $nivel >= 3],
            ['clave' => 'nivel_4',      'label' => 'EXPLORADOR',     'color' => '#FB923C', 'categoria' => 'Nivel',     'requisito' => 'Alcanzar Nivel 4 (1,800 XP)',       'desbloqueado' => $nivel >= 4],
            ['clave' => 'nivel_5',      'label' => 'ESTRATEGA',      'color' => '#C084FC', 'categoria' => 'Nivel',     'requisito' => 'Alcanzar Nivel 5 (2,800 XP)',       'desbloqueado' => $nivel >= 5],
            ['clave' => 'nivel_6',      'label' => 'INNOVADOR',      'color' => '#22D3EE', 'categoria' => 'Nivel',     'requisito' => 'Alcanzar Nivel 6 (4,200 XP)',       'desbloqueado' => $nivel >= 6],
            ['clave' => 'nivel_8',      'label' => 'MAESTRO ABP',    'color' => '#FBBF24', 'categoria' => 'Nivel',     'requisito' => 'Alcanzar Nivel 8 (8,200 XP)',       'desbloqueado' => $nivel >= 8],
            ['clave' => 'nivel_10',     'label' => 'LEYENDA 10',     'color' => '#FDE047', 'categoria' => 'Nivel',     'requisito' => 'Alcanzar Nivel 10 (15,000 XP)',     'desbloqueado' => $nivel >= 10],

            // Por logros, racha y minijuegos
            ['clave' => 'racha_3',      'label' => 'RACHA ACTIVA',   'color' => '#F87171', 'categoria' => 'Logros',    'requisito' => 'Racha de 3+ entregas o Racha de Fuego', 'desbloqueado' => $racha >= 3 || isset($clavesIns['racha_fuego'])],
            ['clave' => 'lider_eq',     'label' => 'LIDER EQUIPO',   'color' => '#818CF8', 'categoria' => 'Logros',    'requisito' => 'Insignia Líder de Equipo',          'desbloqueado' => isset($clavesIns['lider_equipo'])],
            ['clave' => 'sinergia',     'label' => 'SINERGIA',       'color' => '#A3E635', 'categoria' => 'Logros',    'requisito' => 'Insignia Sinergia Transversal',     'desbloqueado' => isset($clavesIns['sinergia_transversal'])],
            ['clave' => 'coleccion_3',  'label' => '3+ MEDALLAS',    'color' => '#FDBA74', 'categoria' => 'Logros',    'requisito' => 'Obtener al menos 3 insignias',      'desbloqueado' => $totalIns >= 3],
            ['clave' => 'coleccion_6',  'label' => 'COLECCIONISTA',  'color' => '#FDE68A', 'categoria' => 'Logros',    'requisito' => 'Obtener al menos 6 insignias',      'desbloqueado' => $totalIns >= 6],
            ['clave' => 'arcade_1',     'label' => 'PILOTO AGUILA',  'color' => '#67E8F9', 'categoria' => 'Arcade',    'requisito' => 'Jugar 1 partida en Arcade',         'desbloqueado' => $partidas >= 1],
            ['clave' => 'arcade_5',     'label' => 'AS DEL VUELO',   'color' => '#F9A8D4', 'categoria' => 'Arcade',    'requisito' => 'Jugar 5 partidas en Arcade',        'desbloqueado' => $partidas >= 5],
        ];

        return $stickers;
    }

    public function guardarCuaderno(int $alumnoId, string $titulo, string $temaPasta, array $stickersRaw, string $ip): void
    {
        $tituloLimpio = trim($titulo);
        if ($tituloLimpio === '') {
            $tituloLimpio = 'Mi Cuaderno ABP';
        }
        $tituloLimpio = mb_substr($tituloLimpio, 0, 80);

        if (!isset(self::TEMAS_PASTA[$temaPasta])) {
            $temaPasta = 'azul_marino';
        }

        $catalogo     = $this->obtenerCatalogoStickers($alumnoId);
        $desbloqueados = [];
        foreach ($catalogo as $st) {
            if ($st['desbloqueado']) {
                $desbloqueados[$st['clave']] = $st;
            }
        }

        $stickersLimpios = [];
        foreach ($stickersRaw as $item) {
            if (count($stickersLimpios) >= self::MAX_STICKERS_PORTADA) {
                break;
            }
            if (!is_array($item)) {
                continue;
            }
            $clave = (string)($item['clave'] ?? '');
            if (!isset($desbloqueados[$clave])) {
                continue;
            }

            $meta = $desbloqueados[$clave];
            $x    = round(max(8.0, min(92.0, (float)($item['x'] ?? 50))), 1);
            $y    = round(max(26.0, min(88.0, (float)($item['y'] ?? 55))), 1);
            $rot  = max(-35, min(35, (int)($item['rot'] ?? 0)));

            $stickersLimpios[] = [
                'clave' => $clave,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'x'     => $x,
                'y'     => $y,
                'rot'   => $rot,
            ];
        }

        $json = json_encode($stickersLimpios, JSON_UNESCAPED_UNICODE);

        $this->db->prepare(
            "INSERT INTO alumno_cuaderno (alumno_id, titulo, tema_pasta, stickers_json)
             VALUES (:al, :tit, :tema, :json)
             ON DUPLICATE KEY UPDATE
                 titulo = VALUES(titulo),
                 tema_pasta = VALUES(tema_pasta),
                 stickers_json = VALUES(stickers_json)"
        )->execute([
            ':al'   => $alumnoId,
            ':tit'  => $tituloLimpio,
            ':tema' => $temaPasta,
            ':json' => $json,
        ]);

        $this->registrarBitacora($alumnoId, 'guardar_cuaderno_stickers', 'alumno_cuaderno', $alumnoId, $ip);
    }

    // =========================================================================
    // SECCION 2: ARCADE DEL AGUILA (ENERGIA + PUNTAJES + PLUMAS)
    // =========================================================================

    public function asegurarRecargaEnergiaDiaria(int $alumnoId): array
    {
        $hoy = date('Y-m-d');

        $stmt = $this->db->prepare(
            "SELECT pa.plumas_doradas, pa.energia_juegos, pa.energia_recarga_fecha,
                    pa.avatar_clave, pa.xp_total, pa.semestre, pa.grupo_codigo
             FROM perfiles_alumno pa
             WHERE pa.usuario_id = :al
             LIMIT 1"
        );
        $stmt->execute([':al' => $alumnoId]);
        $row = $stmt->fetch();

        if (!$row) {
            return [
                'plumas_doradas'      => 0,
                'energia_juegos'      => self::ENERGIA_BASE_DIARIA,
                'plumas_ganadas_hoy'  => 0,
                'tope_plumas_diario'  => self::TOPE_PLUMAS_DIARIO,
                'avatar_clave'        => 'aguila_real',
                'xp_total'            => 0,
                'semestre'            => 1,
                'grupo_codigo'        => '101',
            ];
        }

        $energia = (int)$row['energia_juegos'];
        if ((string)($row['energia_recarga_fecha'] ?? '') !== $hoy) {
            $nuevaEnergia = max($energia, self::ENERGIA_BASE_DIARIA);
            $this->db->prepare(
                "UPDATE perfiles_alumno
                 SET energia_juegos = :en, energia_recarga_fecha = :hoy
                 WHERE usuario_id = :al"
            )->execute([
                ':en'  => $nuevaEnergia,
                ':hoy' => $hoy,
                ':al'  => $alumnoId,
            ]);
            $energia = $nuevaEnergia;
        }

        $stmtHoy = $this->db->prepare(
            "SELECT COALESCE(SUM(plumas_ganadas), 0)
             FROM minijuegos_puntajes
             WHERE alumno_id = :al AND DATE(jugado_en) = :hoy"
        );
        $stmtHoy->execute([':al' => $alumnoId, ':hoy' => $hoy]);
        $plumasHoy = (int)$stmtHoy->fetchColumn();

        return [
            'plumas_doradas'     => (int)$row['plumas_doradas'],
            'energia_juegos'     => $energia,
            'plumas_ganadas_hoy' => $plumasHoy,
            'tope_plumas_diario' => self::TOPE_PLUMAS_DIARIO,
            'avatar_clave'       => (string)($row['avatar_clave'] ?? 'aguila_real'),
            'xp_total'           => (int)$row['xp_total'],
            'semestre'           => (int)$row['semestre'],
            'grupo_codigo'       => (string)$row['grupo_codigo'],
        ];
    }

    public function consumirEnergiaParaPartida(int $alumnoId, string $juegoClave): int
    {
        if (!in_array($juegoClave, ['vuelo_aguila', 'memoria_rapida'], true)) {
            throw new RuntimeException('Minijuego no válido.');
        }

        $this->asegurarRecargaEnergiaDiaria($alumnoId);

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT energia_juegos FROM perfiles_alumno WHERE usuario_id = :al FOR UPDATE"
            );
            $stmt->execute([':al' => $alumnoId]);
            $actual = (int)$stmt->fetchColumn();

            if ($actual <= 0) {
                throw new RuntimeException('Te quedaste sin Energía de Vuelo hoy. Recibirás 3 cargas mañana o +1 extra al acreditar un hito o participar en clase.');
            }

            $restante = $actual - 1;
            $this->db->prepare(
                "UPDATE perfiles_alumno SET energia_juegos = :en WHERE usuario_id = :al"
            )->execute([':en' => $restante, ':al' => $alumnoId]);

            $this->db->commit();
            return $restante;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function registrarResultadoPartida(int $alumnoId, string $juegoClave, int $puntajeRaw, string $ip): array
    {
        if (!in_array($juegoClave, ['vuelo_aguila', 'memoria_rapida'], true)) {
            throw new RuntimeException('Minijuego no válido.');
        }

        $puntaje = max(0, min(5000, $puntajeRaw));
        $hoy     = date('Y-m-d');

        // Calculo balanceado de Plumas por partida (3 a 28 Plumas segun desempeno)
        if ($juegoClave === 'vuelo_aguila') {
            $plumasBase = $puntaje > 0 ? min(28, 3 + (int)floor($puntaje / 12)) : 2;
        } else {
            $plumasBase = $puntaje > 0 ? min(28, 4 + (int)floor($puntaje / 45)) : 2;
        }

        try {
            $this->db->beginTransaction();

            $stmtBest = $this->db->prepare(
                "SELECT COALESCE(MAX(puntaje), 0)
                 FROM minijuegos_puntajes
                 WHERE alumno_id = :al AND juego_clave = :jk"
            );
            $stmtBest->execute([':al' => $alumnoId, ':jk' => $juegoClave]);
            $recordAnterior = (int)$stmtBest->fetchColumn();

            $stmtHoy = $this->db->prepare(
                "SELECT COALESCE(SUM(plumas_ganadas), 0)
                 FROM minijuegos_puntajes
                 WHERE alumno_id = :al AND DATE(jugado_en) = :hoy"
            );
            $stmtHoy->execute([':al' => $alumnoId, ':hoy' => $hoy]);
            $plumasHoy = (int)$stmtHoy->fetchColumn();

            $disponibleTope = max(0, self::TOPE_PLUMAS_DIARIO - $plumasHoy);
            $plumasGanadas  = min($plumasBase, $disponibleTope);

            $this->db->prepare(
                "INSERT INTO minijuegos_puntajes (alumno_id, juego_clave, puntaje, plumas_ganadas)
                 VALUES (:al, :jk, :pts, :plu)"
            )->execute([
                ':al'  => $alumnoId,
                ':jk'  => $juegoClave,
                ':pts' => $puntaje,
                ':plu' => $plumasGanadas,
            ]);
            $partidaId = (int)$this->db->lastInsertId();

            if ($plumasGanadas > 0) {
                $this->db->prepare(
                    "UPDATE perfiles_alumno
                     SET plumas_doradas = plumas_doradas + :plu
                     WHERE usuario_id = :al"
                )->execute([':plu' => $plumasGanadas, ':al' => $alumnoId]);
            }

            $stmtEstado = $this->db->prepare(
                "SELECT plumas_doradas, energia_juegos FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1"
            );
            $stmtEstado->execute([':al' => $alumnoId]);
            $est = $stmtEstado->fetch() ?: ['plumas_doradas' => 0, 'energia_juegos' => 0];

            $this->registrarBitacora($alumnoId, 'jugar_' . $juegoClave, 'minijuegos_puntajes', $partidaId, $ip);
            $this->db->commit();

            return [
                'puntaje'            => $puntaje,
                'plumas_ganadas'     => $plumasGanadas,
                'tope_alcanzado'     => $disponibleTope === 0,
                'plumas_totales'     => (int)$est['plumas_doradas'],
                'plumas_hoy'         => $plumasHoy + $plumasGanadas,
                'energia_restante'   => (int)$est['energia_juegos'],
                'es_nuevo_record'    => $puntaje > $recordAnterior && $puntaje > 0,
                'mejor_puntaje'      => max($recordAnterior, $puntaje),
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function obtenerEstadisticasArcade(int $alumnoId): array
    {
        $stmtMis = $this->db->prepare(
            "SELECT juego_clave, MAX(puntaje) AS mejor_puntaje, COUNT(*) AS partidas, COALESCE(SUM(plumas_ganadas), 0) AS plumas_totales
             FROM minijuegos_puntajes
             WHERE alumno_id = :al
             GROUP BY juego_clave"
        );
        $stmtMis->execute([':al' => $alumnoId]);
        $misRecords = [];
        foreach ($stmtMis->fetchAll() as $r) {
            $misRecords[(string)$r['juego_clave']] = $r;
        }

        $topPorJuego = [
            'vuelo_aguila'   => [],
            'memoria_rapida' => [],
        ];

        $stmtTop = $this->db->prepare(
            "SELECT u.id, TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                    pa.grupo_codigo, MAX(mp.puntaje) AS mejor_puntaje
             FROM minijuegos_puntajes mp
             INNER JOIN usuarios u ON u.id = mp.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             WHERE mp.juego_clave = :jk
             GROUP BY u.id, u.nombre, u.apellidos, pa.grupo_codigo
             ORDER BY MAX(mp.puntaje) DESC
             LIMIT 8"
        );

        foreach (array_keys($topPorJuego) as $jk) {
            $stmtTop->execute([':jk' => $jk]);
            $topPorJuego[$jk] = $stmtTop->fetchAll();
        }

        return [
            'mis_records'   => $misRecords,
            'top_por_juego' => $topPorJuego,
        ];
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
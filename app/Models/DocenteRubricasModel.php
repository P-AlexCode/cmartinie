<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DocenteRubricasModel
{
    private PDO $db;

    public const PUNTAJES_NIVEL = [
        'Preformal'   => 50.00,
        'Receptivo'   => 70.00,
        'Resolutivo'  => 80.00,
        'Autonomo'    => 90.00,
        'Estrategico' => 100.00,
    ];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerRubricasActivas(): array
    {
        $rubricas = $this->db->query(
            "SELECT r.id, r.titulo, r.descripcion, r.creado_por, r.creado_en,
                    TRIM(CONCAT(COALESCE(pd.titulo_academico, ''), ' ', u.nombre, ' ', u.apellidos)) AS autor_nombre
             FROM rubricas r
             INNER JOIN usuarios u ON u.id = r.creado_por
             LEFT JOIN perfiles_docente pd ON pd.usuario_id = u.id
             WHERE r.activo = 1 AND r.eliminado_en IS NULL
             ORDER BY r.id DESC"
        )->fetchAll();

        if (empty($rubricas)) {
            return [];
        }

        $rubIds = array_map(fn($r) => (int)$r['id'], $rubricas);
        $phRub  = implode(',', array_fill(0, count($rubIds), '?'));

        $stmtCrit = $this->db->prepare(
            "SELECT id, rubrica_id, nombre, peso_porcentual, orden
             FROM rubrica_criterios
             WHERE rubrica_id IN ({$phRub}) AND activo = 1
             ORDER BY orden ASC, id ASC"
        );
        $stmtCrit->execute($rubIds);
        $criterios = $stmtCrit->fetchAll();

        $nivelesPorCrit = [];
        if (!empty($criterios)) {
            $critIds = array_map(fn($c) => (int)$c['id'], $criterios);
            $phCrit  = implode(',', array_fill(0, count($critIds), '?'));

            $stmtNiv = $this->db->prepare(
                "SELECT id, criterio_id, nivel_dominio, descriptor, puntaje_base
                 FROM rubrica_niveles
                 WHERE criterio_id IN ({$phCrit})
                 ORDER BY FIELD(nivel_dominio, 'Estrategico', 'Autonomo', 'Resolutivo', 'Receptivo', 'Preformal')"
            );
            $stmtNiv->execute($critIds);

            foreach ($stmtNiv->fetchAll() as $n) {
                $nivelesPorCrit[(int)$n['criterio_id']][] = [
                    'id'            => (int)$n['id'],
                    'nivel_dominio' => $n['nivel_dominio'],
                    'descriptor'    => $n['descriptor'],
                    'puntaje_base'  => (float)$n['puntaje_base'],
                ];
            }
        }

        $critPorRub = [];
        foreach ($criterios as $c) {
            $cid = (int)$c['id'];
            $critPorRub[(int)$c['rubrica_id']][] = [
                'id'              => $cid,
                'nombre'          => $c['nombre'],
                'peso_porcentual' => (float)$c['peso_porcentual'],
                'orden'           => (int)$c['orden'],
                'niveles'         => $nivelesPorCrit[$cid] ?? [],
            ];
        }

        foreach ($rubricas as &$r) {
            $r['criterios'] = $critPorRub[(int)$r['id']] ?? [];
        }
        unset($r);

        return $rubricas;
    }

    public function crearRubrica(string $titulo, string $descripcion, array $criterios, int $docenteId, string $ip): int
    {
        $tituloLimpio = trim($titulo);
        if ($tituloLimpio === '') {
            throw new RuntimeException('El título de la rúbrica es obligatorio.');
        }

        if (empty($criterios)) {
            throw new RuntimeException('Agrega al menos un criterio de evaluación.');
        }

        $sumaPesos = 0.0;
        foreach ($criterios as $c) {
            if (trim((string)$c['nombre']) === '' || (float)$c['peso'] <= 0) {
                throw new RuntimeException('Cada criterio debe tener un nombre válido y un peso mayor a 0%.');
            }
            $sumaPesos += (float)$c['peso'];
        }

        if (abs($sumaPesos - 100.0) > 0.01) {
            throw new RuntimeException(sprintf('La suma de pesos debe ser exactamente 100%% (actual: %.1f%%).', $sumaPesos));
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "INSERT INTO rubricas (titulo, descripcion, creado_por, activo)
                 VALUES (:tit, :desc, :uid, 1)"
            )->execute([
                ':tit'  => mb_substr($tituloLimpio, 0, 150),
                ':desc' => trim($descripcion) !== '' ? trim($descripcion) : null,
                ':uid'  => $docenteId,
            ]);
            $rubricaId = (int)$this->db->lastInsertId();

            $stmtCrit = $this->db->prepare(
                "INSERT INTO rubrica_criterios (rubrica_id, nombre, peso_porcentual, orden, activo)
                 VALUES (:rid, :nom, :peso, :ord, 1)"
            );
            $stmtNiv = $this->db->prepare(
                "INSERT INTO rubrica_niveles (criterio_id, nivel_dominio, descriptor, puntaje_base)
                 VALUES (:cid, :niv, :desc, :pts)"
            );

            $descriptoresDefault = [
                'Preformal'   => 'No cumple los requisitos mínimos del criterio.',
                'Receptivo'   => 'Cumple de manera básica con apoyo docente.',
                'Resolutivo'  => 'Resuelve adecuadamente lo solicitado en el criterio.',
                'Autonomo'    => 'Demuestra dominio independiente y argumentado.',
                'Estrategico' => 'Sobresale con propuestas innovadoras y rigor integral.',
            ];

            foreach ($criterios as $idx => $c) {
                $stmtCrit->execute([
                    ':rid'  => $rubricaId,
                    ':nom'  => mb_substr(trim((string)$c['nombre']), 0, 150),
                    ':peso' => round((float)$c['peso'], 2),
                    ':ord'  => $idx + 1,
                ]);
                $critId = (int)$this->db->lastInsertId();

                foreach (self::PUNTAJES_NIVEL as $nivelClave => $puntajeBase) {
                    $descNivel = trim((string)($c['descriptores'][$nivelClave] ?? ''));
                    if ($descNivel === '') {
                        $descNivel = $descriptoresDefault[$nivelClave];
                    }
                    $stmtNiv->execute([
                        ':cid'  => $critId,
                        ':niv'  => $nivelClave,
                        ':desc' => $descNivel,
                        ':pts'  => $puntajeBase,
                    ]);
                }
            }

            $this->registrarBitacora($docenteId, 'crear_rubrica', 'rubricas', $rubricaId, $ip);
            $this->db->commit();

            return $rubricaId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function desactivarRubrica(int $rubricaId, int $docenteId, string $ip): void
    {
        $stmt = $this->db->prepare(
            "UPDATE rubricas
             SET activo = 0, eliminado_en = NOW()
             WHERE id = :rid AND creado_por = :uid AND eliminado_en IS NULL"
        );
        $stmt->execute([':rid' => $rubricaId, ':uid' => $docenteId]);

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('Solo puedes desactivar las rúbricas creadas por tu cuenta.');
        }

        $this->registrarBitacora($docenteId, 'baja_rubrica', 'rubricas', $rubricaId, $ip);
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
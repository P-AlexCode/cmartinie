<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoConfiguracionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerCiclosSeleccionables(): array
    {
        return $this->db->query(
            "SELECT id, nombre, nombre_corto, es_actual, cerrado
             FROM ciclos_escolares
             WHERE eliminado_en IS NULL AND (cerrado = 0 OR es_actual = 1)
             ORDER BY es_actual DESC, anio DESC, fecha_inicio DESC"
        )->fetchAll();
    }

    public function obtenerHistorialRespaldos(): array
    {
        return $this->db->query(
            "SELECT rs.id, rs.nombre_archivo, rs.tamano_bytes, rs.tipo, rs.creado_en,
                    TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS usuario_nombre
             FROM respaldos_sistema rs
             INNER JOIN usuarios u ON u.id = rs.generado_por
             ORDER BY rs.creado_en DESC, rs.id DESC
             LIMIT 25"
        )->fetchAll();
    }

    public function obtenerRespaldoPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, nombre_archivo, tipo FROM respaldos_sistema WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function verificarPasswordUsuario(int $usuarioId, string $password): bool
    {
        $stmt = $this->db->prepare(
            "SELECT password_hash FROM usuarios WHERE id = :id AND activo = 1 AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':id' => $usuarioId]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) && password_verify($password, $hash);
    }

    public function guardarConfiguracion(array $d, int $actorId, string $ip): void
    {
        try {
            $this->db->beginTransaction();

            $existe = (int)$this->db->query("SELECT COUNT(*) FROM configuracion_colegio WHERE id = 1")->fetchColumn() > 0;

            if ($existe) {
                $sql = "UPDATE configuracion_colegio
                        SET nombre_institucion = :nombre,
                            cct = :cct,
                            color_primario = :cprim,
                            color_secundario = :csec,
                            ciclo_actual_id = :ciclo,
                            umbral_inactividad_dias = :umbral";
                $params = [
                    ':nombre' => $d['nombre_institucion'],
                    ':cct'    => $d['cct'],
                    ':cprim'  => $d['color_primario'],
                    ':csec'   => $d['color_secundario'],
                    ':ciclo'  => $d['ciclo_actual_id'],
                    ':umbral' => $d['umbral_inactividad_dias'],
                ];

                if ($d['actualizar_logo']) {
                    $sql .= ", logo_url = :logo";
                    $params[':logo'] = $d['logo_url'];
                }

                if ($d['actualizar_login_bg']) {
                    $sql .= ", login_bg_url = :lbg";
                    $params[':lbg'] = $d['login_bg_url'];
                }

                $sql .= " WHERE id = 1";
                $this->db->prepare($sql)->execute($params);
            } else {
                $this->db->prepare(
                    "INSERT INTO configuracion_colegio
                        (id, nombre_institucion, cct, logo_url, login_bg_url, color_primario, color_secundario, ciclo_actual_id, umbral_inactividad_dias)
                     VALUES
                        (1, :nombre, :cct, :logo, :lbg, :cprim, :csec, :ciclo, :umbral)"
                )->execute([
                    ':nombre' => $d['nombre_institucion'],
                    ':cct'    => $d['cct'],
                    ':logo'   => $d['logo_url'],
                    ':lbg'    => $d['login_bg_url'],
                    ':cprim'  => $d['color_primario'],
                    ':csec'   => $d['color_secundario'],
                    ':ciclo'  => $d['ciclo_actual_id'],
                    ':umbral' => $d['umbral_inactividad_dias'],
                ]);
            }

            if ($d['ciclo_actual_id'] !== null) {
                $this->db->exec("UPDATE ciclos_escolares SET es_actual = 0 WHERE es_actual = 1");
                $this->db->prepare(
                    "UPDATE ciclos_escolares SET es_actual = 1, habilitado_busquedas = 1 WHERE id = :cid AND eliminado_en IS NULL"
                )->execute([':cid' => $d['ciclo_actual_id']]);
            }

            $this->registrarBitacora($actorId, 'actualizar_configuracion_colegio', 'configuracion_colegio', 1, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function generarRespaldoSql(int $actorId, string $ip): array
    {
        $backupDir = dirname(__DIR__, 2) . '/storage/backups';
        if (!is_dir($backupDir) && !mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
            throw new RuntimeException('No se pudo crear la carpeta storage/backups en el servidor.');
        }

        $nombreArchivo = 'respaldo_martinie_' . date('Ymd_His') . '.sql';
        $rutaCompleta  = $backupDir . DIRECTORY_SEPARATOR . $nombreArchivo;

        $handle = fopen($rutaCompleta, 'w');
        if ($handle === false) {
            throw new RuntimeException('No fue posible abrir el archivo de respaldo para escritura.');
        }

        try {
            fwrite($handle, "-- Respaldo SQL Sistema Integral ABP Colegio Martinie\n");
            fwrite($handle, "-- Generado: " . date('Y-m-d H:i:s') . "\n\n");
            fwrite($handle, "SET NAMES utf8mb4;\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tablas = $this->db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

            foreach ($tablas as $tabla) {
                $tablaSegura = str_replace('`', '``', (string)$tabla);
                $createRow   = $this->db->query("SHOW CREATE TABLE `{$tablaSegura}`")->fetch(PDO::FETCH_NUM);
                if (!$createRow || empty($createRow[1])) {
                    continue;
                }

                fwrite($handle, "-- Estructura de `{$tablaSegura}`\n");
                fwrite($handle, "DROP TABLE IF EXISTS `{$tablaSegura}`;\n");
                fwrite($handle, $createRow[1] . ";\n\n");

                $stmtDatos = $this->db->query("SELECT * FROM `{$tablaSegura}`");
                while ($fila = $stmtDatos->fetch(PDO::FETCH_ASSOC)) {
                    $cols = array_map(fn($c) => '`' . str_replace('`', '``', (string)$c) . '`', array_keys($fila));
                    $vals = [];
                    foreach ($fila as $val) {
                        $vals[] = $val === null ? 'NULL' : $this->db->quote((string)$val);
                    }
                    fwrite(
                        $handle,
                        "INSERT INTO `{$tablaSegura}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n"
                    );
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
            fclose($handle);
        } catch (Throwable $e) {
            fclose($handle);
            @unlink($rutaCompleta);
            throw $e;
        }

        $tamano = (int)filesize($rutaCompleta);

        $stmtReg = $this->db->prepare(
            "INSERT INTO respaldos_sistema (generado_por, nombre_archivo, tamano_bytes, tipo)
             VALUES (:uid, :nom, :tam, 'respaldo')"
        );
        $stmtReg->execute([
            ':uid' => $actorId,
            ':nom' => $nombreArchivo,
            ':tam' => $tamano,
        ]);
        $respaldoId = (int)$this->db->lastInsertId();

        $this->registrarBitacora($actorId, 'generar_respaldo_bd', 'respaldos_sistema', $respaldoId, $ip);

        return [
            'id'     => $respaldoId,
            'nombre' => $nombreArchivo,
            'tamano' => $tamano,
        ];
    }

    public function restaurarDesdeSql(string $sqlContent, string $nombreOriginal, int $tamanoBytes, int $actorId, string $ip): int
    {
        $sentencias = $this->dividirSentenciasSql($sqlContent);
        if (empty($sentencias)) {
            throw new RuntimeException('El archivo SQL no contiene instrucciones ejecutables.');
        }

        $this->validarSentenciasSqlPermitidas($sentencias);

        $ejecutadas = 0;
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($sentencias as $sql) {
                $this->db->exec($sql);
                $ejecutadas++;
            }
        } finally {
            $this->db->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        try {
            $stmtReg = $this->db->prepare(
                "INSERT INTO respaldos_sistema (generado_por, nombre_archivo, tamano_bytes, tipo)
                 VALUES (:uid, :nom, :tam, 'restauracion')"
            );
            $stmtReg->execute([
                ':uid' => $actorId,
                ':nom' => mb_substr(basename($nombreOriginal), 0, 180),
                ':tam' => $tamanoBytes,
            ]);
            $regId = (int)$this->db->lastInsertId();
            $this->registrarBitacora($actorId, 'restaurar_bd', 'respaldos_sistema', $regId, $ip);
        } catch (Throwable) {
        }

        return $ejecutadas;
    }

    private function validarSentenciasSqlPermitidas(array $sentencias): void
    {
        $prefijosPermitidos = '/^(SET\s+|DROP\s+TABLE\s+IF\s+EXISTS\s+|CREATE\s+TABLE\s+|INSERT\s+(?:IGNORE\s+)?INTO\s+|ALTER\s+TABLE\s+|LOCK\s+TABLES\s+|UNLOCK\s+TABLES|START\s+TRANSACTION|COMMIT)/i';
        $patronesBloqueados = '/\b(INTO\s+OUTFILE|INTO\s+DUMPFILE|LOAD_FILE\s*\(|LOAD\s+DATA|GRANT\s+|REVOKE\s+|CREATE\s+USER|ALTER\s+USER|DROP\s+USER|DROP\s+DATABASE|CREATE\s+DATABASE|CREATE\s+TRIGGER|CREATE\s+EVENT|CREATE\s+PROCEDURE|CREATE\s+FUNCTION|SHUTDOWN|INSTALL\s+PLUGIN)\b/i';

        foreach ($sentencias as $idx => $sql) {
            $limpia = ltrim($sql);
            if ($limpia === '') {
                continue;
            }
            if (!preg_match($prefijosPermitidos, $limpia)) {
                throw new RuntimeException('Restauración bloqueada: el archivo contiene una instrucción SQL no permitida en la sentencia #' . ($idx + 1) . '.');
            }
            if (preg_match($patronesBloqueados, $limpia)) {
                throw new RuntimeException('Restauración bloqueada por seguridad: se detectó un comando privilegiado prohibido en la sentencia #' . ($idx + 1) . '.');
            }
        }
    }

    private function dividirSentenciasSql(string $sql): array
    {
        $sentencias = [];
        $actual     = '';
        $len        = strlen($sql);
        $enComilla  = null;
        $enBloque   = false;
        $enLinea    = false;

        for ($i = 0; $i < $len; $i++) {
            $ch   = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            if ($enLinea) {
                if ($ch === "\n") {
                    $enLinea = false;
                }
                continue;
            }

            if ($enBloque) {
                if ($ch === '*' && $next === '/') {
                    $enBloque = false;
                    $i++;
                }
                continue;
            }

            if ($enComilla !== null) {
                $actual .= $ch;
                if ($ch === '\\' && $next !== '') {
                    $actual .= $next;
                    $i++;
                } elseif ($ch === $enComilla) {
                    if ($next === $enComilla) {
                        $actual .= $next;
                        $i++;
                    } else {
                        $enComilla = null;
                    }
                }
                continue;
            }

            if ($ch === '-' && $next === '-') {
                $enLinea = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $enLinea = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $enBloque = true;
                $i++;
                continue;
            }

            if ($ch === "'" || $ch === '"') {
                $enComilla = $ch;
                $actual .= $ch;
                continue;
            }

            if ($ch === ';') {
                $limpia = trim($actual);
                if ($limpia !== '') {
                    $sentencias[] = $limpia;
                }
                $actual = '';
                continue;
            }

            $actual .= $ch;
        }

        $resto = trim($actual);
        if ($resto !== '') {
            $sentencias[] = $resto;
        }

        return $sentencias;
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
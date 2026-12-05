<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\AlumnoGestionModel;
use App\Models\AlumnoModel;
use PDOException;
use RuntimeException;
use Throwable;

class AlumnoGestionPresenter
{
    private AlumnoModel $alumnoModel;
    private AlumnoGestionModel $gestionModel;

    public function __construct()
    {
        $this->alumnoModel  = new AlumnoModel();
        $this->gestionModel = new AlumnoGestionModel();
    }

    public function historial(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'historial', 'Historial de Evaluación - Colegio Martinie', 'HISTORIAL DE EVALUACIÓN');

        $evalsRaw  = $this->gestionModel->obtenerHistorialEvaluaciones($alumnoId);
        $evals     = [];
        $materias  = [];
        $proyectos = [];

        foreach ($evalsRaw as $ev) {
            $dom = $this->formatearDominio($ev['nivel_dominio']);
            $ev['dominio_label'] = $dom['label'];
            $ev['dominio_class'] = $dom['class'];
            $ev['level_key']     = $ev['estado'] === 'con_correcciones'
                ? 'correcciones'
                : strtolower((string)$ev['nivel_dominio']);
            $ev['fecha_legible'] = $this->formatearFechaCorta($ev['evaluado_en']);
            $ev['fecha_iso']     = substr((string)$ev['evaluado_en'], 0, 10);

            foreach ($ev['revisiones'] as &$rev) {
                $domRev = $this->formatearDominio($rev['nivel_dominio']);
                $rev['dominio_label'] = $domRev['label'];
                $rev['dominio_class'] = $domRev['class'];
                $rev['fecha_legible'] = $this->formatearFechaHora($rev['creado_en']);
            }
            unset($rev);

            $materias[$ev['materia_nombre']]   = $ev['materia_nombre'] . ' (Gpo ' . $ev['grupo_codigo'] . ')';
            $proyectos[$ev['proyecto_nombre']] = $ev['proyecto_nombre'] . ($ev['proyecto_estado'] === 'concluido' ? ' (Concluido)' : ' (En curso)');

            $evals[] = $ev;
        }

        $xpRaw = $this->gestionModel->obtenerHistorialXp($alumnoId);
        $historialXp = [];
        foreach ($xpRaw as $x) {
            $x['fecha_legible'] = $this->formatearFechaHora($x['creado_en']);
            $historialXp[] = $x;
        }

        View::render('alumno/historial', array_merge($base, [
            'evaluaciones' => $evals,
            'historialXp'  => $historialXp,
            'materias'     => $materias,
            'proyectos'    => $proyectos,
        ]), 'alumno');
    }

    public function insignias(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'insignias', 'Insignias y Recompensas - Colegio Martinie', 'VITRINA DE RECOMPENSAS');
        $cicloId  = $this->cicloActualId($base['configColegio']);

        $perfil      = $this->alumnoModel->obtenerPerfilGamificado($alumnoId);
        $perfilCfg   = $this->gestionModel->obtenerPerfilConfig($alumnoId);
        $catalogo    = $this->gestionModel->obtenerCatalogoInsigniasAlumno($alumnoId);
        $metricas    = $this->gestionModel->obtenerMetricasProgresoInsignias($alumnoId, $cicloId);

        $desbloqueadas = [];
        $bloqueadas    = [];

        foreach ($catalogo as $ins) {
            if (!empty($ins['obtenida_en'])) {
                $ins['fecha_obtenida'] = $this->formatearFechaCorta($ins['obtenida_en']);
                $desbloqueadas[]       = $ins;
            } else {
                $prog = $this->calcularProgresoInsignia($ins, $perfil, $metricas);
                $ins['progreso_label'] = $prog['label'];
                $ins['progreso_texto'] = $prog['texto'];
                $ins['progreso_pct']   = $prog['pct'];
                $bloqueadas[]          = $ins;
            }
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('alumno/insignias', array_merge($base, [
            'perfil'           => $perfil,
            'mostrarInsignias' => (int)($perfilCfg['mostrar_insignias'] ?? 1) === 1,
            'desbloqueadas'    => $desbloqueadas,
            'bloqueadas'       => $bloqueadas,
            'totalCatalogo'    => count($catalogo),
            'flashExito'       => $flashExito,
            'flashError'       => $flashError,
        ]), 'alumno');
    }

    public function alternarVisibilidadInsignia(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'La sesión del formulario expiró.';
            header('Location: /alumno/insignias');
            exit;
        }

        $alumnoId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $insigniaId = (int)($_POST['insignia_id'] ?? 0);

        try {
            $nuevo = $this->gestionModel->alternarVisibilidadInsignia($alumnoId, $insigniaId, Security::clientIp());
            $_SESSION['flash_exito'] = $nuevo === 1
                ? 'Insignia marcada como visible en tu perfil.'
                : 'Insignia ocultada de tu perfil público.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /alumno/insignias');
        exit;
    }

    public function solicitarCanje(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'La sesión del formulario expiró.';
            header('Location: /alumno/insignias');
            exit;
        }

        $alumnoId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $insigniaId = (int)($_POST['insignia_id'] ?? 0);
        $materiaRaw = (int)($_POST['materia_grupo_id'] ?? 0);
        $materiaId  = $materiaRaw > 0 ? $materiaRaw : null;

        try {
            $beneficio = $this->gestionModel->solicitarCanjeBeneficio($alumnoId, $insigniaId, $materiaId, Security::clientIp());
            $_SESSION['flash_exito'] = "Solicitud enviada para canjear \"{$beneficio}\". Coordinación Académica revisará tu solicitud.";
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /alumno/insignias');
        exit;
    }

    public function guardarPerfil(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConfig('perfil', null, 'La sesión del formulario expiró.');
        }

        $alumnoId  = (int)($_SESSION['usuario']['id'] ?? 0);
        $nombre    = trim((string)($_POST['nombre'] ?? ''));
        $apellidos = trim((string)($_POST['apellidos'] ?? ''));
        $correo    = mb_strtolower(trim((string)($_POST['correo'] ?? '')));

        if ($nombre === '' || $apellidos === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->redirigirConfig('perfil', null, 'Completa tu nombre, apellidos y un correo electrónico válido.');
        }

        try {
            $actualizarFoto = false;
            $fotoUrl        = null;

            if (!empty($_FILES['foto_perfil']['name'])) {
                $fotoUrl        = $this->procesarFotoPerfil($_FILES['foto_perfil'], $alumnoId);
                $actualizarFoto = true;
            }

            $this->gestionModel->actualizarPerfil($alumnoId, [
                'nombre'            => $nombre,
                'apellidos'         => $apellidos,
                'correo'            => $correo,
                'actualizar_foto'   => $actualizarFoto,
                'foto_url'          => $fotoUrl,
                'mostrar_insignias' => isset($_POST['mostrar_insignias']) ? 1 : 0,
            ], Security::clientIp());

            $_SESSION['usuario']['nombre_completo'] = trim($nombre . ' ' . $apellidos);
            $_SESSION['usuario']['correo']          = $correo;
            if ($actualizarFoto) {
                $_SESSION['usuario']['foto_url'] = $fotoUrl;
            }

            $this->redirigirConfig('perfil', 'Datos de perfil y preferencias actualizados correctamente.');
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigirConfig('perfil', null, 'El correo electrónico ingresado ya está en uso por otra cuenta.');
            }
            $this->redirigirConfig('perfil', null, 'No se pudo actualizar tu perfil.');
        } catch (Throwable $e) {
            $this->redirigirConfig('perfil', null, $e->getMessage());
        }
    }

    public function notificaciones(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'notificaciones', 'Centro de Notificaciones - Colegio Martinie', 'CENTRO DE NOTIFICACIONES');

        $notifsRaw = $this->gestionModel->obtenerNotificaciones($alumnoId);
        $notifs    = [];
        $noLeidas  = 0;

        foreach ($notifsRaw as $n) {
            if ((int)$n['leida'] === 0) {
                $noLeidas++;
            }
            $n['fecha_legible'] = $this->formatearFechaHora($n['creada_en']);
            $notifs[] = $n;
        }

        View::render('alumno/notificaciones', array_merge($base, [
            'notificaciones' => $notifs,
            'noLeidas'       => $noLeidas,
        ]), 'alumno');
    }

    public function marcarNotificacionLeida(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $notifId  = (int)($_POST['notificacion_id'] ?? 0);
            $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
            if ($notifId > 0 && $alumnoId > 0) {
                $this->gestionModel->marcarNotificacionLeida($notifId, $alumnoId);
            }
        }
        header('Location: /alumno/notificaciones');
        exit;
    }

    public function configuracion(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'configuracion', 'Configuración de Cuenta - Colegio Martinie', 'CONFIGURACIÓN DE CUENTA');
        $perfil   = $this->gestionModel->obtenerPerfilConfig($alumnoId);

        $tab = (string)($_GET['tab'] ?? 'perfil');
        if (!in_array($tab, ['perfil', 'seguridad'], true)) {
            $tab = 'perfil';
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('alumno/configuracion', array_merge($base, [
            'perfil'     => $perfil,
            'tabActivo'  => $tab,
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'alumno');
    }

    public function guardarPassword(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConfig('seguridad', null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $actual   = (string)($_POST['password_actual'] ?? '');
        $nueva    = (string)($_POST['password_nueva'] ?? '');
        $confirma = (string)($_POST['password_confirma'] ?? '');

        if ($actual === '' || strlen($nueva) < 6) {
            $this->redirigirConfig('seguridad', null, 'Ingresa tu contraseña actual y una nueva de al menos 6 caracteres.');
        }
        if ($nueva !== $confirma) {
            $this->redirigirConfig('seguridad', null, 'La nueva contraseña y su confirmación no coinciden.');
        }

        try {
            $this->gestionModel->actualizarPassword($alumnoId, $actual, $nueva, Security::clientIp());
            $this->redirigirConfig('seguridad', 'Contraseña actualizada exitosamente.');
        } catch (Throwable $e) {
            $this->redirigirConfig('seguridad', null, $e->getMessage());
        }
    }

    private function calcularProgresoInsignia(array $ins, array $perfil, array $m): array
    {
        $meta = max(1, (int)$ins['valor_meta']);

        switch ($ins['tipo_criterio']) {
            case 'racha_entregas':
                $val = (int)($perfil['racha_entregas_tiempo'] ?? 0);
                return [
                    'label' => 'Tu racha',
                    'texto' => "{$val} / {$meta} Entregas a tiempo",
                    'pct'   => min(100, (int)round(($val / $meta) * 100)),
                ];
            case 'racha_estrategico':
                $val = (int)$m['racha_estrategico'];
                return [
                    'label' => 'Tu avance',
                    'texto' => "{$val} / {$meta} Estratégicos",
                    'pct'   => min(100, (int)round(($val / $meta) * 100)),
                ];
            case 'fases_destacadas_acumuladas':
                $val = (int)$m['fases_destacadas'];
                return [
                    'label' => 'Tu avance',
                    'texto' => "{$val} / {$meta} Fases Destacadas",
                    'pct'   => min(100, (int)round(($val / $meta) * 100)),
                ];
            case 'fases_intermedias_sin_error':
                $val = (int)$m['fases_intermedias'];
                return [
                    'label' => 'Tu avance',
                    'texto' => "{$val} / {$meta} Fases Intermedias",
                    'pct'   => min(100, (int)round(($val / $meta) * 100)),
                ];
            case 'cierres_estrategicos':
                $val = (int)$m['cierres_estrategicos'];
                return [
                    'label' => 'Tu avance',
                    'texto' => "{$val} / {$meta} Presentaciones Finales",
                    'pct'   => min(100, (int)round(($val / $meta) * 100)),
                ];
            case 'sinergia_transversal':
                $val = (int)$m['fases_iniciales'];
                return [
                    'label' => 'Tu avance',
                    'texto' => "{$val} / {$meta} Fases Iniciales",
                    'pct'   => min(100, (int)round(($val / $meta) * 100)),
                ];
            case 'resiliencia_correccion':
                $corr = (int)$m['correcciones_activas'];
                return [
                    'label' => 'Tu avance',
                    'texto' => $corr > 0 ? "{$corr} corrección(es) en curso" : 'Sin correcciones pendientes',
                    'pct'   => $corr > 0 ? 50 : 0,
                ];
            case 'defensa_final_todos':
                $tot = (int)$m['total_hitos'];
                $apr = (int)$m['hitos_aprobados'];
                $pct = $tot > 0 ? min(100, (int)round(($apr / $tot) * 100)) : 0;
                return [
                    'label' => 'Avance General',
                    'texto' => "{$pct}% ({$apr}/{$tot} Hitos)",
                    'pct'   => $pct,
                ];
            case 'leyenda_nivel_y_avance':
                $xp  = (int)($perfil['xp_total'] ?? 0);
                $pct = min(100, (int)round(($xp / $meta) * 100));
                return [
                    'label' => 'Progreso de Rango',
                    'texto' => "{$pct}% (" . number_format($xp) . ' / ' . number_format($meta) . ' XP)',
                    'pct'   => $pct,
                ];
            default:
                $apr = (int)$m['hitos_aprobados'];
                $pct = min(100, (int)round(($apr / $meta) * 100));
                return [
                    'label' => 'Tu avance',
                    'texto' => "{$apr} / {$meta} completado",
                    'pct'   => $pct,
                ];
        }
    }

    private function procesarFotoPerfil(array $file, int $usuarioId): string
    {
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al subir la fotografía de perfil.');
        }
        if ((int)($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new RuntimeException('La imagen no debe exceder 2 MB.');
        }

        $extPermitidas = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!isset($extPermitidas[$ext])) {
            throw new RuntimeException('Formato no permitido. Usa PNG, JPG o WEBP.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($file['tmp_name']);
        if (!in_array($mime, array_values($extPermitidas), true)) {
            throw new RuntimeException('El archivo cargado no es una imagen válida.');
        }

        $dir = dirname(__DIR__, 2) . '/public/assets/uploads';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo preparar la carpeta public/assets/uploads.');
        }

        $nombreFinal = 'avatar_' . $usuarioId . '_' . date('YmdHis') . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $nombreFinal)) {
            throw new RuntimeException('No se pudo guardar la fotografía en el servidor.');
        }

        return '/assets/uploads/' . $nombreFinal;
    }

    private function redirigirConfig(string $tab, ?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /alumno/configuracion?tab=' . urlencode($tab));
        exit;
    }

    private function cicloActualId(array $config): ?int
    {
        return isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;
    }

    private function datosBaseLayout(int $alumnoId, string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $config       = $this->alumnoModel->obtenerConfiguracionColegio();
        $cicloId      = $this->cicloActualId($config);
        $clasesMenu   = $this->alumnoModel->obtenerClasesAlumno($alumnoId, $cicloId);
        $notifsRaw    = $this->alumnoModel->obtenerNotificacionesTopbar($alumnoId, 5);
        $notifsTopbar = [];

        foreach ($notifsRaw as $n) {
            $n['fecha_legible'] = $this->formatearFechaHora($n['creada_en']);
            $notifsTopbar[] = $n;
        }

        return [
            'paginaActiva'        => $paginaActiva,
            'claseActivaId'       => 0,
            'tituloPagina'        => $tituloPagina,
            'tituloTopbar'        => $tituloTopbar,
            'configColegio'       => $config,
            'clasesMenu'          => $clasesMenu,
            'notifsTopbar'        => $notifsTopbar,
            'totalNotifsNoLeidas' => $this->alumnoModel->contarNotificacionesNoLeidas($alumnoId),
            'csrf_token'          => Security::csrfToken(),
        ];
    }

    private function formatearDominio(?string $nivel): array
    {
        return match ($nivel) {
            'Estrategico' => ['label' => 'Estratégico', 'class' => 'estrategico'],
            'Autonomo'    => ['label' => 'Autónomo',    'class' => 'autonomo'],
            'Resolutivo'  => ['label' => 'Resolutivo',  'class' => 'resolutivo'],
            'Receptivo'   => ['label' => 'Receptivo',   'class' => 'receptivo'],
            'Preformal'   => ['label' => 'Preformal',   'class' => 'preformal'],
            default       => ['label' => 'Pendiente',   'class' => 'pending'],
        };
    }

    private function formatearFechaCorta(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        return sprintf('%02d %s %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('Y', $ts));
    }

    private function formatearFechaHora(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        return sprintf('%02d %s %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('Y', $ts), date('h:i A', $ts));
    }
}
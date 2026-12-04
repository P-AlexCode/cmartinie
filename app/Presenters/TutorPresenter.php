<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\TutorModel;
use Throwable;

class TutorPresenter
{
    private TutorModel $model;

    public function __construct()
    {
        $this->model = new TutorModel();
    }

    public function dashboard(): void
    {
        $tutorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base    = $this->datosBaseLayout($tutorId, 'dashboard', 'Rendimiento Académico Familiar - Colegio Martinie', 'RENDIMIENTO ACADÉMICO');
        $cicloId = $this->cicloActualId($base['configColegio']);

        $hijos      = $this->model->obtenerHijosVinculados($tutorId);
        $hijoActivo = $this->resolverHijoActivo($hijos);

        $resumen   = null;
        $recientes = [];
        $avisos    = [];
        $domProm   = ['label' => 'Sin evaluar', 'class' => ''];

        if ($hijoActivo !== null) {
            $alumnoId = (int)$hijoActivo['id'];
            $resumen  = $this->model->obtenerResumenAcademicoHijo($alumnoId, $cicloId);
            $domProm  = $this->mapearPromedioDominio($resumen['promedio']);

            foreach ($this->model->obtenerEvaluacionesRecientesHijo($alumnoId, 5) as $ev) {
                $dom = $this->formatearDominio($ev['nivel_dominio']);
                $ev['dominio_label'] = $dom['label'];
                $ev['dominio_class'] = $dom['class'];
                $ev['fecha_legible'] = $this->formatearFechaHora($ev['evaluado_en']);
                $recientes[] = $ev;
            }

            $avisos = $this->model->obtenerComunicadosParaTutor(
                $tutorId,
                (int)$hijoActivo['semestre'],
                (string)$hijoActivo['grupo_codigo'],
                4
            );
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('tutor/dashboard', array_merge($base, [
            'hijos'      => $hijos,
            'hijoActivo' => $hijoActivo,
            'resumen'    => $resumen,
            'domProm'    => $domProm,
            'recientes'  => $recientes,
            'avisos'     => $avisos,
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'tutor');
    }

    public function proyectos(): void
    {
        $tutorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base    = $this->datosBaseLayout($tutorId, 'proyectos', 'Proyectos ABP Familiar - Colegio Martinie', 'PROYECTOS ABP DEL ESTUDIANTE');
        $cicloId = $this->cicloActualId($base['configColegio']);

        $hijos      = $this->model->obtenerHijosVinculados($tutorId);
        $hijoActivo = $this->resolverHijoActivo($hijos);

        $proyectos  = [];
        $enCurso    = 0;
        $concluidos = 0;

        if ($hijoActivo !== null) {
            foreach ($this->model->obtenerProyectosHijo((int)$hijoActivo['id'], $cicloId) as $p) {
                if ($p['estado'] === 'concluido') {
                    $concluidos++;
                } else {
                    $enCurso++;
                }
                $dom = $this->mapearPromedioDominio($p['promedio']);
                $p['dominio_label'] = $dom['label'];
                $p['dominio_class'] = $dom['class'];

                foreach ($p['hitos'] as &$h) {
                    $domH = $this->formatearDominio($h['nivel_dominio']);
                    $h['dominio_label'] = $domH['label'];
                    $h['dominio_class'] = $domH['class'];
                    $h['evaluado_fmt']  = !empty($h['evaluado_en']) ? $this->formatearFechaCorta($h['evaluado_en']) : null;
                }
                unset($h);
                $proyectos[] = $p;
            }
        }

        View::render('tutor/proyectos', array_merge($base, [
            'hijos'      => $hijos,
            'hijoActivo' => $hijoActivo,
            'proyectos'  => $proyectos,
            'enCurso'    => $enCurso,
            'concluidos' => $concluidos,
        ]), 'tutor');
    }

    public function confirmarEnterado(): void
    {
        $redirect = (string)($_POST['redirect'] ?? '/tutor/dashboard');
        if (!str_starts_with($redirect, '/tutor/')) {
            $redirect = '/tutor/dashboard';
        }

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'La sesión del formulario expiró. Intenta nuevamente.';
            header('Location: ' . $redirect);
            exit;
        }

        $evaluacionId = (int)($_POST['evaluacion_id'] ?? 0);
        $tutorId      = (int)($_SESSION['usuario']['id'] ?? 0);
        $tutorNombre  = (string)($_SESSION['usuario']['nombre_completo'] ?? 'Tutor Familiar');

        try {
            if ($evaluacionId <= 0) {
                throw new \RuntimeException('Evaluación no válida.');
            }
            $this->model->confirmarEnteradoEvaluacion($evaluacionId, $tutorId, $tutorNombre, Security::clientIp());
            $_SESSION['flash_exito'] = 'Confirmación de enterado enviada al docente titular.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $redirect);
        exit;
    }

    public function marcarNotificacionesLeidas(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $tutorId = (int)($_SESSION['usuario']['id'] ?? 0);
            if ($tutorId > 0) {
                $this->model->marcarTodasNotificacionesLeidas($tutorId);
            }
        }
        $redirect = (string)($_POST['redirect'] ?? '/tutor/notificaciones');
        if (!str_starts_with($redirect, '/tutor/')) {
            $redirect = '/tutor/dashboard';
        }
        header('Location: ' . $redirect);
        exit;
    }

    public function historial(): void      { $this->renderPendiente('historial', 'HISTORIAL DE EVALUACIÓN'); }
    public function notificaciones(): void { $this->renderPendiente('notificaciones', 'CENTRO DE NOTIFICACIONES'); }
    public function configuracion(): void  { $this->renderPendiente('configuracion', 'CONFIGURACIÓN DE CUENTA'); }

    private function renderPendiente(string $paginaActiva, string $tituloTopbar): void
    {
        $tutorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base    = $this->datosBaseLayout($tutorId, $paginaActiva, $tituloTopbar . ' - Colegio Martinie', $tituloTopbar);
        $contenido = '<div class="content-pad"><div class="card"><h3 style="margin-bottom:8px;">Módulo en integración</h3><p style="font-size:14px;color:var(--text-muted);">Esta vista se conectará en la Parte 2 del módulo Tutor.</p></div></div>';
        extract($base, EXTR_SKIP);
        require dirname(__DIR__) . '/Views/layouts/tutor.php';
    }

    private function resolverHijoActivo(array $hijos): ?array
    {
        if (empty($hijos)) {
            return null;
        }

        $solicitado = isset($_GET['hijo']) ? (int)$_GET['hijo'] : (int)($_SESSION['tutor_hijo_activo'] ?? 0);
        foreach ($hijos as $h) {
            if ((int)$h['id'] === $solicitado) {
                $_SESSION['tutor_hijo_activo'] = (int)$h['id'];
                return $h;
            }
        }

        $_SESSION['tutor_hijo_activo'] = (int)$hijos[0]['id'];
        return $hijos[0];
    }

    private function cicloActualId(array $config): ?int
    {
        return isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;
    }

    private function datosBaseLayout(int $tutorId, string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $config       = $this->model->obtenerConfiguracionColegio();
        $notifsRaw    = $this->model->obtenerNotificacionesTopbar($tutorId, 5);
        $notifsTopbar = [];

        foreach ($notifsRaw as $n) {
            $n['fecha_legible'] = $this->formatearFechaHora($n['creada_en']);
            $notifsTopbar[] = $n;
        }

        return [
            'paginaActiva'        => $paginaActiva,
            'tituloPagina'        => $tituloPagina,
            'tituloTopbar'        => $tituloTopbar,
            'configColegio'       => $config,
            'notifsTopbar'        => $notifsTopbar,
            'totalNotifsNoLeidas' => $this->model->contarNotificacionesNoLeidas($tutorId),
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
            default       => ['label' => 'Pendiente',   'class' => ''],
        };
    }

    private function mapearPromedioDominio(?float $prom): array
    {
        if ($prom === null) {
            return ['label' => 'Sin evaluar', 'class' => ''];
        }
        if ($prom >= 90) return ['label' => 'Estratégico', 'class' => 'estrategico'];
        if ($prom >= 80) return ['label' => 'Autónomo',    'class' => 'autonomo'];
        if ($prom >= 70) return ['label' => 'Resolutivo',  'class' => 'resolutivo'];
        if ($prom >= 60) return ['label' => 'Receptivo',   'class' => 'receptivo'];
        return ['label' => 'Preformal', 'class' => 'preformal'];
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
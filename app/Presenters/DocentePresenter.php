<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DocenteModel;
use App\Models\DocenteRubricasModel;
use Throwable;

class DocentePresenter
{
    private DocenteModel $model;

    public function __construct()
    {
        $this->model = new DocenteModel();
    }

    public function dashboard(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'dashboard', 'Página Principal Docente - Colegio Martinie', 'PANEL DOCENTE');
        $clases    = $base['clasesMenu'];

        $totalAlumnos    = 0;
        $totalPendientes = 0;
        $totalAprobadas  = 0;
        $totalCorrec     = 0;

        foreach ($clases as $cl) {
            $totalAlumnos    += (int)$cl['total_alumnos'];
            $totalPendientes += (int)$cl['pendientes_evaluar'];
            $totalAprobadas  += (int)$cl['evals_aprobadas'];
            $totalCorrec     += (int)$cl['evals_correcciones'];
        }

        $recientesRaw = $this->model->obtenerEvaluacionesRecientesDocente($docenteId, 6);
        $recientes    = [];
        foreach ($recientesRaw as $r) {
            $dom = $this->formatearDominio($r['nivel_dominio']);
            $r['dominio_label'] = $dom['label'];
            $r['dominio_class'] = $dom['class'];
            $r['fecha_legible'] = $this->formatearFechaCorta($r['evaluado_en']);
            $recientes[] = $r;
        }

        $avisos = $this->model->obtenerComunicadosParaDocente($docenteId, null, null, null, 3);

        View::render('docente/dashboard', array_merge($base, [
            'clases'          => $clases,
            'totalAlumnos'    => $totalAlumnos,
            'totalPendientes' => $totalPendientes,
            'totalAprobadas'  => $totalAprobadas,
            'totalCorrec'     => $totalCorrec,
            'recientes'       => $recientes,
            'avisos'          => $avisos,
        ]), 'docente');
    }

    public function clase(string $id): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $materiaId = (int)$id;

        $clase = $this->model->obtenerDetalleClase($docenteId, $materiaId);
        if (!$clase) {
            http_response_code(404);
            View::render('errors/404');
            return;
        }

        $base = $this->datosBaseLayout(
            $docenteId,
            'clase',
            $clase['nombre'] . ' (' . $clase['grupo_codigo'] . ') - Colegio Martinie',
            mb_strtoupper($clase['nombre']) . ' - GRUPO ' . $clase['grupo_codigo'],
            $materiaId
        );

        $proyectos = $this->model->obtenerProyectosDeClase(
            $materiaId,
            $clase['proyecto_actual_id'] !== null ? (int)$clase['proyecto_actual_id'] : null
        );

        $proyectoSelId = isset($_GET['proyecto']) ? (int)$_GET['proyecto'] : (int)($clase['proyecto_actual_id'] ?? 0);
        $proyectoActivo = null;
        foreach ($proyectos as $p) {
            if ((int)$p['id'] === $proyectoSelId) {
                $proyectoActivo = $p;
                break;
            }
        }
        if ($proyectoActivo === null && !empty($proyectos)) {
            $proyectoActivo = $proyectos[0];
        }

        $hitos = $proyectoActivo !== null
            ? $this->model->obtenerHitosDeProyecto((int)$proyectoActivo['id'])
            : [];

        $hitoSelId = isset($_GET['hito']) ? (int)$_GET['hito'] : 0;
        $hitoActivo = null;
        foreach ($hitos as $h) {
            if ((int)$h['id'] === $hitoSelId) {
                $hitoActivo = $h;
                break;
            }
        }
        if ($hitoActivo === null && !empty($hitos)) {
            $hitoActivo = $hitos[0];
        }

        $alumnosRaw = $this->model->obtenerAlumnosConEvaluacionEnHito(
            $materiaId,
            $hitoActivo !== null ? (int)$hitoActivo['id'] : null
        );

        $alumnos    = [];
        $aprobados  = 0;
        $pendientes = 0;

        foreach ($alumnosRaw as $al) {
            $dom = $this->formatearDominio($al['nivel_dominio']);
            $al['dominio_label'] = $dom['label'];
            $al['dominio_class'] = $dom['class'];
            $al['fecha_legible'] = !empty($al['evaluado_en']) ? $this->formatearFechaCorta($al['evaluado_en']) : 'Sin evaluar';

            if ($al['estado'] === 'aprobada') {
                $aprobados++;
            } else {
                $pendientes++;
            }
            $alumnos[] = $al;
        }

        $totalInscritos = count($alumnos);
        $avanceHito     = $totalInscritos > 0 ? (int)round(($aprobados / $totalInscritos) * 100) : 0;

        $avisosClase = $this->model->obtenerComunicadosParaDocente(
            $docenteId,
            $materiaId,
            (int)$clase['semestre'],
            (string)$clase['grupo_codigo'],
            1
        );

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        $rubricasActivas = (new DocenteRubricasModel())->obtenerRubricasActivas();

        View::render('docente/clase', array_merge($base, [
            'clase'          => $clase,
            'proyectos'      => $proyectos,
            'proyectoActivo' => $proyectoActivo,
            'hitos'          => $hitos,
            'hitoActivo'     => $hitoActivo,
            'alumnos'        => $alumnos,
            'totalInscritos' => $totalInscritos,
            'aprobados'      => $aprobados,
            'pendientes'     => $pendientes,
            'avanceHito'     => $avanceHito,
            'avisoClase'     => $avisosClase[0] ?? null,
            'flashExito'     => $flashExito,
            'flashError'     => $flashError,
            'rubricasActivas' => $rubricasActivas,
        ]), 'docente');
    }

    public function evaluarHito(): void
    {
        $docenteId     = (int)($_SESSION['usuario']['id'] ?? 0);
        $docenteNombre = (string)($_SESSION['usuario']['nombre_completo'] ?? 'Docente');
        $materiaId     = (int)($_POST['materia_grupo_id'] ?? 0);
        $proyectoId    = (int)($_POST['proyecto_id'] ?? 0);
        $hitoId        = (int)($_POST['hito_id'] ?? 0);
        $redirect      = (string)($_POST['redirect'] ?? '');

        $destino = str_starts_with($redirect, '/docente/')
            ? $redirect
            : "/docente/clase/{$materiaId}?proyecto={$proyectoId}&hito={$hitoId}";

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'La sesión del formulario expiró. Intenta nuevamente.';
            header('Location: ' . $destino);
            exit;
        }

        $alumnoId = (int)($_POST['alumno_id'] ?? 0);
        $nivel    = trim((string)($_POST['nivel_dominio'] ?? ''));
        $estado   = trim((string)($_POST['estado'] ?? 'aprobada'));
        $retro    = trim((string)($_POST['retroalimentacion'] ?? ''));
        $aTiempo  = isset($_POST['entregado_a_tiempo']) ? 1 : 0;

        if ($materiaId <= 0 || $hitoId <= 0 || $alumnoId <= 0 || $retro === '') {
            $_SESSION['flash_error'] = 'La retroalimentación docente es obligatoria para guardar la evaluación.';
            header('Location: ' . $destino);
            exit;
        }

        try {
            $res = $this->model->registrarEvaluacionHito([
                'materia_grupo_id'   => $materiaId,
                'hito_id'            => $hitoId,
                'alumno_id'          => $alumnoId,
                'nivel_dominio'      => $nivel,
                'estado'             => $estado,
                'retroalimentacion'  => $retro,
                'entregado_a_tiempo' => $aTiempo,
                'criterios_niveles' => is_array($_POST['criterios_niveles'] ?? null) ? $_POST['criterios_niveles'] : [],
            ], $docenteId, $docenteNombre, Security::clientIp());

            $msg = 'Evaluación registrada correctamente.';
            if ($res['xp_delta'] > 0) {
                $msg .= " Se otorgaron +{$res['xp_delta']} XP al estudiante.";
            }
            if (!empty($res['insignias_nuevas'])) {
                $msg .= ' Insignias desbloqueadas: ' . implode(', ', $res['insignias_nuevas']) . '.';
            }

            $_SESSION['flash_exito'] = $msg;
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $destino);
        exit;
    }

    public function marcarNotificacionesLeidas(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
            if ($docenteId > 0) {
                $this->model->marcarTodasNotificacionesLeidas($docenteId);
            }
        }
        $redirect = (string)($_POST['redirect'] ?? '/docente/notificaciones');
        if (!str_starts_with($redirect, '/docente/')) {
            $redirect = '/docente/dashboard';
        }
        header('Location: ' . $redirect);
        exit;
    }

    public function filaRevision(): void   { $this->renderPendiente('revision', 'FILA DE REVISIÓN'); }
    public function proyectos(): void      { $this->renderPendiente('proyectos', 'PROYECTOS ABP'); }
    public function historial(): void      { $this->renderPendiente('historial', 'HISTORIAL DE EVALUACIÓN'); }
    public function notificaciones(): void { $this->renderPendiente('notificaciones', 'CENTRO DE NOTIFICACIONES'); }
    public function configuracion(): void  { $this->renderPendiente('configuracion', 'CONFIGURACIÓN DE CUENTA'); }

    private function renderPendiente(string $paginaActiva, string $tituloTopbar): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base = $this->datosBaseLayout($docenteId, $tituloTopbar . ' - Colegio Martinie', $tituloTopbar);
        $contenido = '<div class="content-pad"><div class="card"><h3 style="margin-bottom:8px;">Módulo en integración</h3><p style="font-size:14px;color:var(--text-muted);">Esta vista se conectará en el siguiente bloque del módulo Docente.</p></div></div>';
        extract($base, EXTR_SKIP);
        require dirname(__DIR__) . '/Views/layouts/docente.php';
    }

    private function datosBaseLayout(int $docenteId, string $paginaActiva, string $tituloPagina, string $tituloTopbar, int $claseActivaId = 0): array
    {
        $config  = $this->model->obtenerConfiguracionColegio();
        $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;

        $clasesMenu    = $this->model->obtenerClasesDocente($docenteId, $cicloId);
        $notifsRaw     = $this->model->obtenerNotificacionesTopbar($docenteId, 5);
        $notifsTopbar  = [];
        foreach ($notifsRaw as $n) {
            $n['fecha_legible'] = $this->formatearFechaCorta($n['creada_en']);
            $notifsTopbar[] = $n;
        }

        return [
            'paginaActiva'        => $paginaActiva,
            'claseActivaId'       => $claseActivaId,
            'tituloPagina'        => $tituloPagina,
            'tituloTopbar'        => $tituloTopbar,
            'configColegio'       => $config,
            'clasesMenu'          => $clasesMenu,
            'notifsTopbar'        => $notifsTopbar,
            'totalNotifsNoLeidas' => $this->model->contarNotificacionesNoLeidas($docenteId),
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
            default       => ['label' => 'Pendiente',   'class' => 'pendiente'],
        };
    }

    private function formatearFechaCorta(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        return sprintf('%02d %s %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('Y', $ts), date('h:i A', $ts));
    }
}
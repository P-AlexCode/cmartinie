<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\AlumnoModel;
use App\Models\AlumnoPersonajeModel;

class AlumnoPresenter
{
    private AlumnoModel $model;

    public function __construct()
    {
        $this->model = new AlumnoModel();
    }

    public function dashboard(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'dashboard', 'Página Principal Alumno - Colegio Martinie', 'PÁGINA PRINCIPAL');
        $cicloId  = $this->cicloActualId($base['configColegio']);
        $perfil   = $this->model->obtenerPerfilGamificado($alumnoId);
        $clases   = $base['clasesMenu'];

        $totalHitos     = 0;
        $hitosAprobados = 0;
        $proyectosAct   = 0;

        foreach ($clases as &$cl) {
            if (!empty($cl['proyecto_actual_id']) && $cl['proyecto_estado'] !== 'concluido') {
                $proyectosAct++;
            }
            $totalHitos     += (int)$cl['total_hitos'];
            $hitosAprobados += (int)$cl['hitos_aprobados'];

            $dom = $this->formatearDominio($cl['ultimo_dominio']);
            $cl['dominio_label'] = $cl['ultimo_dominio'] ? $dom['label'] : 'Al Corriente';
            $cl['dominio_class'] = $dom['class'];
        }
        unset($cl);

        $progresoGeneral = $totalHitos > 0 ? min(100, (int)round(($hitosAprobados / $totalHitos) * 100)) : 0;
        $retroReciente   = $this->model->obtenerRetroalimentacionReciente($alumnoId);
        if ($retroReciente !== null) {
            $domR = $this->formatearDominio($retroReciente['nivel_dominio']);
            $retroReciente['dominio_label'] = $domR['label'];
            $retroReciente['dominio_class'] = $domR['class'];
        }

        $tareasUrgentes  = $this->model->obtenerTareasUrgentesAlumno($alumnoId, $cicloId, 5);
        $equiposAlumno = $this->model->obtenerEquiposAlumno($alumnoId, $cicloId);
        $personajeModel  = new AlumnoPersonajeModel();
        $estadoAguila    = $personajeModel->obtenerEstadoPersonaje($alumnoId);
        $pendientesTraje = $personajeModel->contarPendientesElegir($alumnoId);

        View::render('alumno/dashboard', array_merge($base, [
            'perfil'          => $perfil,
            'clases'          => $clases,
            'totalHitos'      => $totalHitos,
            'hitosAprobados'  => $hitosAprobados,
            'proyectosAct'    => $proyectosAct,
            'progresoGeneral' => $progresoGeneral,
            'retroReciente'   => $retroReciente,
            'tareasUrgentes'  => $tareasUrgentes,
            'estadoAguila'    => $estadoAguila,
            'pendientesTraje' => $pendientesTraje,
            'equiposAlumno' => $equiposAlumno,
        ]), 'alumno');
    }

    public function clase(string $id): void
    {
        $alumnoId  = (int)($_SESSION['usuario']['id'] ?? 0);
        $materiaId = (int)$id;

        $clase = $this->model->obtenerDetalleClaseAlumno($alumnoId, $materiaId);
        if (!$clase) {
            http_response_code(404);
            View::render('errors/404');
            return;
        }

        $base = $this->datosBaseLayout(
            $alumnoId,
            'clase',
            'Clase: ' . $clase['nombre'] . ' - Colegio Martinie',
            mb_strtoupper($clase['nombre']) . ' - GRUPO ' . $clase['grupo_codigo'],
            $materiaId
        );

        $proyectosRaw = $this->model->obtenerProyectosDeClaseAlumno(
            $alumnoId,
            $materiaId,
            $clase['proyecto_actual_id'] !== null ? (int)$clase['proyecto_actual_id'] : null
        );

        $proyectos = [];
        foreach ($proyectosRaw as $p) {
            $domU = $this->formatearDominio($p['ultimo_dominio']);
            $p['ultimo_dominio_label'] = $p['ultimo_dominio'] ? $domU['label'] : 'Pendiente';
            $p['promedio_dominio']     = $this->mapearPromedioDominio($p['promedio']);

            foreach ($p['hitos'] as &$h) {
                $domH = $this->formatearDominio($h['nivel_dominio']);
                $h['dominio_label'] = $domH['label'];
                $h['dominio_class'] = $domH['class'];
                $h['evaluado_fmt']  = !empty($h['evaluado_en']) ? $this->formatearFechaCorta($h['evaluado_en']) : null;
            }
            unset($h);
            $proyectos[] = $p;
        }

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

        $avisoClase = $this->model->obtenerAvisoActivoClase(
            $alumnoId,
            $materiaId,
            (int)$clase['semestre'],
            (string)$clase['grupo_codigo']
        );

        View::render('alumno/clase', array_merge($base, [
            'clase'          => $clase,
            'proyectos'      => $proyectos,
            'proyectoActivo' => $proyectoActivo,
            'avisoClase'     => $avisoClase,
        ]), 'alumno');
    }

    public function proyectos(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'proyectos', 'Mis Proyectos ABP - Colegio Martinie', 'MIS PROYECTOS ABP');
        $cicloId  = $this->cicloActualId($base['configColegio']);

        $proyectosRaw = $this->model->obtenerTodosProyectosAlumno($alumnoId, $cicloId);
        $proyectos    = [];
        $enCurso      = 0;
        $concluidos   = 0;

        foreach ($proyectosRaw as $p) {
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

        View::render('alumno/proyectos', array_merge($base, [
            'proyectos'  => $proyectos,
            'enCurso'    => $enCurso,
            'concluidos' => $concluidos,
        ]), 'alumno');
    }

    public function marcarNotificacionesLeidas(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
            if ($alumnoId > 0) {
                $this->model->marcarTodasNotificacionesLeidas($alumnoId);
            }
        }
        $redirect = (string)($_POST['redirect'] ?? '/alumno/notificaciones');
        if (!str_starts_with($redirect, '/alumno/')) {
            $redirect = '/alumno/dashboard';
        }
        header('Location: ' . $redirect);
        exit;
    }

    public function historial(): void      { $this->renderPendiente('historial', 'HISTORIAL DE EVALUACIÓN'); }
    public function insignias(): void      { $this->renderPendiente('insignias', 'VITRINA DE RECOMPENSAS'); }
    public function notificaciones(): void { $this->renderPendiente('notificaciones', 'CENTRO DE NOTIFICACIONES'); }
    public function configuracion(): void  { $this->renderPendiente('configuracion', 'CONFIGURACIÓN DE CUENTA'); }

    private function renderPendiente(string $paginaActiva, string $tituloTopbar): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, $paginaActiva, $tituloTopbar . ' - Colegio Martinie', $tituloTopbar);
        $contenido = '<div class="content-pad"><div class="card"><h3 style="margin-bottom:8px;">Módulo en integración</h3><p style="font-size:14px;color:var(--text-muted);">Esta vista se conectará en la Parte 2 del módulo Alumno.</p></div></div>';
        extract($base, EXTR_SKIP);
        require dirname(__DIR__) . '/Views/layouts/alumno.php';
    }

    private function cicloActualId(array $config): ?int
    {
        return isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;
    }

    private function datosBaseLayout(int $alumnoId, string $paginaActiva, string $tituloPagina, string $tituloTopbar, int $claseActivaId = 0): array
    {
        $config       = $this->model->obtenerConfiguracionColegio();
        $cicloId      = $this->cicloActualId($config);
        $clasesMenu   = $this->model->obtenerClasesAlumno($alumnoId, $cicloId);
        $notifsRaw    = $this->model->obtenerNotificacionesTopbar($alumnoId, 5);
        $notifsTopbar = [];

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
            'totalNotifsNoLeidas' => $this->model->contarNotificacionesNoLeidas($alumnoId),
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

    private function mapearPromedioDominio(?float $prom): array
    {
        if ($prom === null) {
            return ['label' => 'Sin evaluar', 'class' => 'pending'];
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
}
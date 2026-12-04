<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DirectivoModel;

class DirectivoPresenter
{
    private DirectivoModel $model;

    public function __construct()
    {
        $this->model = new DirectivoModel();
    }

    public function dashboard(): void
    {
        $base = $this->datosBaseLayout('dashboard', 'Dashboard Analítico - Colegio Martinie', 'PANEL DE COORDINACIÓN');
        $cicloId = isset($base['configColegio']['ciclo_actual_id']) && $base['configColegio']['ciclo_actual_id'] !== null
            ? (int)$base['configColegio']['ciclo_actual_id']
            : null;

        $resumen = $this->model->obtenerResumenDashboard($cicloId);

        $dominioMedio = $this->mapearDominio((float)$resumen['promedio_institucional'], $resumen['promedio_institucional'] > 0);

        $topMaterias = [];
        foreach ($resumen['top_materias'] as $mat) {
            $tieneDatos = $mat['promedio'] !== null;
            $dom = $this->mapearDominio((float)($mat['promedio'] ?? 0), $tieneDatos);
            $topMaterias[] = [
                'nombre'         => $mat['materia_nombre'],
                'carrera'        => $mat['carrera_nombre'],
                'es_tronco'      => (int)$mat['es_tronco_comun'] === 1,
                'dominio_label'  => $dom['label'],
                'dominio_class'  => $dom['class'],
            ];
        }

        View::render('directivo/dashboard', array_merge($base, [
            'resumen'      => $resumen,
            'dominioMedio' => $dominioMedio,
            'topMaterias'  => $topMaterias,
            'fechaHoy'     => $this->formatearFechaActual(),
        ]), 'directivo');
    }

    public function alertas(): void
    {
        $base = $this->datosBaseLayout('alertas', 'Historial de Alertas - Colegio Martinie', 'HISTORIAL DE ALERTAS');
        $alertasRaw = $this->model->obtenerTodasAlertas();

        $alertas = [];
        $noLeidas = 0;
        foreach ($alertasRaw as $a) {
            if ((int)$a['leida'] === 0) {
                $noLeidas++;
            }
            $a['fecha_legible'] = $this->formatearFechaAlerta($a['creada_en']);
            $alertas[] = $a;
        }

        View::render('directivo/historial_alertas', array_merge($base, [
            'alertas'  => $alertas,
            'noLeidas' => $noLeidas,
        ]), 'directivo');
    }

    public function marcarAlertaLeida(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $alertaId = (int)($_POST['alerta_id'] ?? 0);
            $usuarioId = (int)($_SESSION['usuario']['id'] ?? 0);
            if ($alertaId > 0 && $usuarioId > 0) {
                $this->model->marcarAlertaLeida($alertaId, $usuarioId);
            }
        }
        header('Location: /directivo/alertas');
        exit;
    }

    public function marcarTodasAlertasLeidas(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $usuarioId = (int)($_SESSION['usuario']['id'] ?? 0);
            if ($usuarioId > 0) {
                $this->model->marcarTodasAlertasLeidas($usuarioId);
            }
        }

        $redirect = (string)($_POST['redirect'] ?? '/directivo/alertas');
        if (!str_starts_with($redirect, '/directivo/')) {
            $redirect = '/directivo/alertas';
        }
        header('Location: ' . $redirect);
        exit;
    }

    public function usuarios(): void      { $this->renderPendiente('usuarios_alumno', 'GESTIÓN DE USUARIOS'); }
    public function ciclos(): void        { $this->renderPendiente('ciclos', 'CICLOS ESCOLARES'); }
    public function materiasGrupos(): void { $this->renderPendiente('materias', 'MATERIAS Y GRUPOS'); }
    public function proyectos(): void     { $this->renderPendiente('proyectos', 'PROYECTOS TRANSVERSALES'); }
    public function comunicados(): void   { $this->renderPendiente('comunicados', 'COMUNICADOS INSTITUCIONALES'); }
    public function reportes(): void      { $this->renderPendiente('reportes', 'REPORTES DE DESEMPEÑO'); }
    public function configuracion(): void { $this->renderPendiente('configuracion', 'ADMINISTRACIÓN DEL SISTEMA'); }

    private function renderPendiente(string $paginaActiva, string $tituloTopbar): void
    {
        $base = $this->datosBaseLayout($paginaActiva, $tituloTopbar . ' - Colegio Martinie', $tituloTopbar);
        $contenido = '<div class="content-pad"><div class="dash-card"><h4>Módulo en construcción</h4><p style="font-size:14px;color:var(--text-muted);">Esta vista se conectará en el siguiente bloque de migración MVP.</p></div></div>';
        extract($base, EXTR_SKIP);
        require dirname(__DIR__) . '/Views/layouts/directivo.php';
    }

    private function datosBaseLayout(string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $alertasTopbarRaw = $this->model->obtenerAlertasTopbar(5);
        $alertasTopbar = [];
        foreach ($alertasTopbarRaw as $a) {
            $a['fecha_legible'] = $this->formatearFechaAlerta($a['creada_en']);
            $alertasTopbar[] = $a;
        }

        return [
            'paginaActiva'         => $paginaActiva,
            'tituloPagina'         => $tituloPagina,
            'tituloTopbar'         => $tituloTopbar,
            'configColegio'        => $this->model->obtenerConfiguracionColegio(),
            'alertasTopbar'        => $alertasTopbar,
            'totalAlertasNoLeidas' => $this->model->contarAlertasNoLeidas(),
            'csrf_token'           => Security::csrfToken(),
        ];
    }

    private function mapearDominio(float $promedio, bool $tieneDatos): array
    {
        if (!$tieneDatos) {
            return ['label' => 'Sin evaluar', 'class' => 'pendiente'];
        }
        if ($promedio >= 90) {
            return ['label' => 'Estratégico', 'class' => 'estrategico'];
        }
        if ($promedio >= 80) {
            return ['label' => 'Autónomo', 'class' => 'autonomo'];
        }
        if ($promedio >= 70) {
            return ['label' => 'Resolutivo', 'class' => 'resolutivo'];
        }
        if ($promedio >= 60) {
            return ['label' => 'Receptivo', 'class' => 'receptivo'];
        }
        return ['label' => 'Preformal', 'class' => 'preformal'];
    }

    private function formatearFechaActual(): string
    {
        $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        return sprintf(
            '%s, %d de %s de %d',
            $dias[(int)date('w')],
            (int)date('j'),
            $meses[(int)date('n')],
            (int)date('Y')
        );
    }

    private function formatearFechaAlerta(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        return sprintf('%02d de %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('h:i A', $ts));
    }
}
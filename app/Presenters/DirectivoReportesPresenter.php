<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\ExcelReport;
use App\Core\PdfReport;
use App\Core\View;
use App\Models\DirectivoModel;
use App\Models\DirectivoReportesModel;

class DirectivoReportesPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoReportesModel $reportesModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->reportesModel  = new DirectivoReportesModel();
    }

    public function index(): void
    {
        $base = $this->datosBaseLayout(
            'reportes',
            'Reportes de Desempeño - Colegio Martinie',
            'REPORTES DE DESEMPEÑO ACADÉMICO'
        );

        $tab = (string)($_GET['tab'] ?? 'alumnos');
        if (!in_array($tab, ['alumnos', 'materias', 'proyectos'], true)) {
            $tab = 'alumnos';
        }

        $ciclos   = $this->reportesModel->obtenerCiclosDisponibles();
        $carreras = $this->reportesModel->obtenerCarrerasActivas();

        $cicloDefault = isset($base['configColegio']['ciclo_actual_id']) && $base['configColegio']['ciclo_actual_id'] !== null
            ? (int)$base['configColegio']['ciclo_actual_id']
            : (!empty($ciclos) ? (int)$ciclos[0]['id'] : null);

        $cicloParam = isset($_GET['ciclo']) ? (int)$_GET['ciclo'] : null;
        $cicloSeleccionado = ($cicloParam !== null && $cicloParam > 0) ? $cicloParam : $cicloDefault;

        $alumnosRaw   = $this->reportesModel->obtenerReporteAlumnos($cicloSeleccionado);
        $materiasRaw  = $this->reportesModel->obtenerReporteMaterias($cicloSeleccionado);
        $proyectosRaw = $this->reportesModel->obtenerReporteProyectos($cicloSeleccionado);

        $alumnos        = [];
        $sumaPromedios  = 0.0;
        $conEvaluacion  = 0;
        $alumnosRiesgo  = 0;
        $totalEvalCiclo = 0;

        foreach ($alumnosRaw as $a) {
            $tieneDatos = $a['promedio'] !== null;
            $prom       = $tieneDatos ? round((float)$a['promedio'], 1) : 0.0;
            $dom        = $this->mapearDominio($prom, $tieneDatos);

            if ($tieneDatos) {
                $sumaPromedios += $prom;
                $conEvaluacion++;
            }
            if ((int)$a['preformales'] > 0 || ($tieneDatos && $prom < 60)) {
                $alumnosRiesgo++;
            }
            $totalEvalCiclo += (int)$a['total_evals'];

            $a['promedio_fmt']  = $tieneDatos ? number_format($prom, 1) : 'N/A';
            $a['dominio_label'] = $dom['label'];
            $a['dominio_class'] = $dom['class'];
            $alumnos[] = $a;
        }

        $materias = [];
        foreach ($materiasRaw as $m) {
            $tieneDatos = $m['promedio'] !== null;
            $prom       = $tieneDatos ? round((float)$m['promedio'], 1) : 0.0;
            $dom        = $this->mapearDominio($prom, $tieneDatos);

            $m['promedio_fmt']  = $tieneDatos ? number_format($prom, 1) : 'N/A';
            $m['dominio_label'] = $dom['label'];
            $m['dominio_class'] = $dom['class'];
            $materias[] = $m;
        }

        $proyectos = [];
        foreach ($proyectosRaw as $p) {
            $tieneDatos = $p['promedio'] !== null;
            $prom       = $tieneDatos ? round((float)$p['promedio'], 1) : 0.0;
            $dom        = $this->mapearDominio($prom, $tieneDatos);
            $totEv      = (int)$p['total_evals'];
            $aprob      = (int)$p['aprobadas'];
            $pctAvance  = $totEv > 0 ? (int)round(($aprob / $totEv) * 100) : 0;

            $p['promedio_fmt']  = $tieneDatos ? number_format($prom, 1) : 'N/A';
            $p['dominio_label'] = $dom['label'];
            $p['dominio_class'] = $dom['class'];
            $p['avance_pct']    = $pctAvance;
            $proyectos[] = $p;
        }

        $promedioCiclo = $conEvaluacion > 0 ? round($sumaPromedios / $conEvaluacion, 1) : 0.0;
        $dominioCiclo  = $this->mapearDominio($promedioCiclo, $conEvaluacion > 0);

        View::render('directivo/reportes_desempeno', array_merge($base, [
            'tabActivo'         => $tab,
            'ciclos'            => $ciclos,
            'cicloSeleccionado' => $cicloSeleccionado,
            'carreras'          => $carreras,
            'alumnos'           => $alumnos,
            'materias'          => $materias,
            'proyectos'         => $proyectos,
            'kpis'              => [
                'promedio'       => $conEvaluacion > 0 ? number_format($promedioCiclo, 1) : '0.0',
                'dominio_label'  => $dominioCiclo['label'],
                'dominio_class'  => $dominioCiclo['class'],
                'alumnos_riesgo' => $alumnosRiesgo,
                'total_evals'    => $totalEvalCiclo,
                'total_alumnos'  => count($alumnos),
            ],
        ]), 'directivo');
    }

    public function exportar(): void
    {
        [$titulo, $hoja, $headers, $rows] = $this->prepararDatosExportacion();
        $tab = (string)($_GET['tab'] ?? 'alumnos');
        ExcelReport::descargar($titulo, $hoja, $headers, $rows, "reporte_{$tab}_" . date('Ymd') . '.xlsx');
    }

    public function exportarPdf(): void
    {
        [$titulo, $subtitulo, $headers, $rows, $weights] = $this->prepararDatosExportacion();
        $tab = (string)($_GET['tab'] ?? 'alumnos');
        PdfReport::generarTabla($titulo, $subtitulo, $headers, $rows, "reporte_{$tab}_" . date('Ymd') . '.pdf', $weights);
    }

    private function prepararDatosExportacion(): array
    {
        $tab = (string)($_GET['tab'] ?? 'alumnos');
        if (!in_array($tab, ['alumnos', 'materias', 'proyectos'], true)) {
            $tab = 'alumnos';
        }
        $cicloParam = isset($_GET['ciclo']) ? (int)$_GET['ciclo'] : 0;
        $cicloId    = $cicloParam > 0 ? $cicloParam : null;
        $rows       = [];

        if ($tab === 'alumnos') {
            $headers = ['Matrícula', 'Estudiante', 'Carrera', 'Sem/Gpo', 'Rango', 'XP', 'Aprob/Tot', 'Promedio', 'Dominio'];
            $weights = [10, 20, 14, 9, 13, 7, 9, 8, 10];
            foreach ($this->reportesModel->obtenerReporteAlumnos($cicloId) as $a) {
                $tiene = $a['promedio'] !== null;
                $prom  = $tiene ? round((float)$a['promedio'], 1) : 0.0;
                $dom   = $this->mapearDominio($prom, $tiene);
                $rows[] = [
                    $a['matricula'],
                    $a['nombre_completo'],
                    $a['carrera_nombre'],
                    $a['semestre'] . '° - ' . $a['grupo_codigo'],
                    'N' . (int)$a['numero_nivel'] . ' ' . $a['nivel_titulo'],
                    (int)$a['xp_total'],
                    (int)$a['aprobadas'] . '/' . (int)$a['total_evals'],
                    $tiene ? number_format($prom, 1) : 'N/A',
                    $dom['label'],
                ];
            }
            return ['Reporte de Desempeño por Alumno', 'Alumnos', $headers, $rows, $weights];
        }

        if ($tab === 'materias') {
            $headers = ['Clave', 'Materia', 'Carrera', 'Sem/Gpo', 'Docente Titular', 'Inscritos', 'Evals', 'Promedio', 'Dominio'];
            $weights = [9, 18, 13, 9, 20, 8, 7, 8, 8];
            foreach ($this->reportesModel->obtenerReporteMaterias($cicloId) as $m) {
                $tiene = $m['promedio'] !== null;
                $prom  = $tiene ? round((float)$m['promedio'], 1) : 0.0;
                $dom   = $this->mapearDominio($prom, $tiene);
                $rows[] = [
                    $m['clave'],
                    $m['materia_nombre'],
                    $m['carrera_nombre'],
                    $m['semestre'] . '° - ' . $m['grupo_codigo'],
                    $m['docente_nombre'],
                    (int)$m['total_alumnos'],
                    (int)$m['total_evals'],
                    $tiene ? number_format($prom, 1) : 'N/A',
                    $dom['label'],
                ];
            }
            return ['Reporte de Desempeño por Materia', 'Materias', $headers, $rows, $weights];
        }

        $headers = ['Proyecto ABP', 'Sem', 'Docente Líder', 'Carreras', 'Periodo', 'Hitos', 'Avance', 'Promedio', 'Dominio'];
        $weights = [19, 6, 17, 16, 13, 6, 7, 8, 8];
        foreach ($this->reportesModel->obtenerReporteProyectos($cicloId) as $p) {
            $tiene  = $p['promedio'] !== null;
            $prom   = $tiene ? round((float)$p['promedio'], 1) : 0.0;
            $dom    = $this->mapearDominio($prom, $tiene);
            $totEv  = (int)$p['total_evals'];
            $avance = $totEv > 0 ? (int)round(((int)$p['aprobadas'] / $totEv) * 100) : 0;
            $rows[] = [
                $p['proyecto_nombre'],
                $p['semestre'] . '°',
                $p['docente_nombre'],
                $p['carreras_txt'],
                $p['fecha_inicio'] . ' a ' . $p['fecha_fin'],
                (int)$p['total_hitos'],
                $avance . '%',
                $tiene ? number_format($prom, 1) : 'N/A',
                $dom['label'],
            ];
        }
        return ['Reporte de Avance de Proyectos ABP', 'Proyectos ABP', $headers, $rows, $weights];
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

    private function sanitizarCeldaCsv(string $valor): string
    {
        if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $valor;
        }
        return $valor;
    }

    private function datosBaseLayout(string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $alertasTopbarRaw = $this->directivoModel->obtenerAlertasTopbar(5);
        $alertasTopbar = [];
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        foreach ($alertasTopbarRaw as $a) {
            $ts = strtotime($a['creada_en']);
            $a['fecha_legible'] = $ts !== false
                ? sprintf('%02d de %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('h:i A', $ts))
                : $a['creada_en'];
            $alertasTopbar[] = $a;
        }

        return [
            'paginaActiva'         => $paginaActiva,
            'tituloPagina'         => $tituloPagina,
            'tituloTopbar'         => $tituloTopbar,
            'configColegio'        => $this->directivoModel->obtenerConfiguracionColegio(),
            'alertasTopbar'        => $alertasTopbar,
            'totalAlertasNoLeidas' => $this->directivoModel->contarAlertasNoLeidas(),
            'csrf_token'           => Security::csrfToken(),
        ];
    }
}
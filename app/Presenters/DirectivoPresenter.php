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
        $config  = $this->model->obtenerConfiguracionColegio();
        $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;

        $this->ejecutarEscaneoConThrottle($cicloId);

        $base         = $this->datosBaseLayout('dashboard', 'Dashboard Analítico - Colegio Martinie', 'PANEL DE COORDINACIÓN');
        $resumen      = $this->model->obtenerResumenDashboard($cicloId);
        $dominioMedio = $this->mapearDominio((float)$resumen['promedio_institucional'], $resumen['promedio_institucional'] > 0);

        $topMaterias = [];
        foreach ($resumen['top_materias'] as $mat) {
            $tieneDatos = $mat['promedio'] !== null;
            $dom = $this->mapearDominio((float)($mat['promedio'] ?? 0), $tieneDatos);
            $topMaterias[] = [
                'nombre'        => $mat['materia_nombre'],
                'carrera'       => $mat['carrera_nombre'],
                'es_tronco'     => (int)$mat['es_tronco_comun'] === 1,
                'dominio_label' => $dom['label'],
                'dominio_class' => $dom['class'],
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
        $config  = $this->model->obtenerConfiguracionColegio();
        $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;

        $this->ejecutarEscaneoConThrottle($cicloId);

        $base       = $this->datosBaseLayout('alertas', 'Historial de Alertas - Colegio Martinie', 'HISTORIAL DE ALERTAS');
        $alertasRaw = $this->model->obtenerTodasAlertas();

        $alertas     = [];
        $noLeidas    = 0;
        $seguimiento = 0;
        $resueltas   = 0;

        foreach ($alertasRaw as $a) {
            if ((int)$a['leida'] === 0 && $a['estado'] !== 'resuelta') {
                $noLeidas++;
            }
            if ($a['estado'] === 'en_seguimiento') {
                $seguimiento++;
            } elseif ($a['estado'] === 'resuelta') {
                $resueltas++;
            }
            $a['fecha_legible'] = $this->formatearFechaAlerta($a['creada_en']);
            $a['resuelta_fmt']  = !empty($a['resuelta_en']) ? $this->formatearFechaAlerta($a['resuelta_en']) : null;
            $alertas[] = $a;
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        unset($_SESSION['flash_exito']);

        View::render('directivo/historial_alertas', array_merge($base, [
            'alertas'     => $alertas,
            'noLeidas'    => $noLeidas,
            'seguimiento' => $seguimiento,
            'resueltas'   => $resueltas,
            'flashExito'  => $flashExito,
        ]), 'directivo');
    }

    public function escanearAlertas(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $config  = $this->model->obtenerConfiguracionColegio();
            $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
                ? (int)$config['ciclo_actual_id']
                : null;

            $res = $this->model->ejecutarMotorAlertasTempranas($cicloId);
            $_SESSION['alertas_ultimo_escaneo'] = time();
            $_SESSION['flash_exito'] = sprintf(
                'Escaneo completado: %d alerta(s) de inactividad, %d de hitos vencidos y %d resuelta(s) automáticamente.',
                $res['inactividad'],
                $res['hitos_vencidos'],
                $res['resueltas']
            );
        }
        header('Location: /directivo/alertas');
        exit;
    }

    public function cambiarEstadoAlerta(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $alertaId    = (int)($_POST['alerta_id'] ?? 0);
            $nuevoEstado = (string)($_POST['estado'] ?? '');
            $usuarioId   = (int)($_SESSION['usuario']['id'] ?? 0);

            if ($alertaId > 0 && $usuarioId > 0) {
                $this->model->actualizarEstadoAlerta($alertaId, $nuevoEstado, $usuarioId);
                $_SESSION['flash_exito'] = 'Estado de la alerta actualizado correctamente.';
            }
        }
        header('Location: /directivo/alertas');
        exit;
    }

    public function marcarAlertaLeida(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $alertaId  = (int)($_POST['alerta_id'] ?? 0);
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

    private function ejecutarEscaneoConThrottle(?int $cicloId): void
    {
        $ultimo = (int)($_SESSION['alertas_ultimo_escaneo'] ?? 0);
        if ((time() - $ultimo) >= 600) {
            try {
                $this->model->ejecutarMotorAlertasTempranas($cicloId);
                $_SESSION['alertas_ultimo_escaneo'] = time();
            } catch (\Throwable) {
                // Evitar interrumpir la carga del panel
            }
        }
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
        if ($promedio >= 90) return ['label' => 'Estratégico', 'class' => 'estrategico'];
        if ($promedio >= 80) return ['label' => 'Autónomo',    'class' => 'autonomo'];
        if ($promedio >= 70) return ['label' => 'Resolutivo',  'class' => 'resolutivo'];
        if ($promedio >= 60) return ['label' => 'Receptivo',   'class' => 'receptivo'];
        return ['label' => 'Preformal', 'class' => 'preformal'];
    }

    private function formatearFechaActual(): string
    {
        $dias  = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        return sprintf('%s, %d de %s de %d', $dias[(int)date('w')], (int)date('j'), $meses[(int)date('n')], (int)date('Y'));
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
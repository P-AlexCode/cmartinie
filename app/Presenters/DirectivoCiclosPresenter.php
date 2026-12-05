<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\ExcelReport;
use App\Core\PdfReport;
use App\Core\View;
use App\Models\DirectivoCiclosModel;
use App\Models\DirectivoModel;
use Throwable;

class DirectivoCiclosPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoCiclosModel $ciclosModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->ciclosModel    = new DirectivoCiclosModel();
    }

    public function index(): void
    {
        $base        = $this->datosBaseLayout('ciclos', 'Ciclos Escolares - Colegio Martinie', 'GESTIÓN ACADÉMICA: CICLOS ESCOLARES');
        $ciclos      = $this->ciclosModel->obtenerCiclos();
        $cicloActual = $this->ciclosModel->obtenerCicloActual();

        $avancePorcentaje = 0;
        if ($cicloActual !== null) {
            $avancePorcentaje = $this->calcularAvanceCiclo($cicloActual['fecha_inicio'], $cicloActual['fecha_fin']);
        }

        $resumenCierre = $this->ciclosModel->obtenerResumenCierre(
            $cicloActual !== null ? (int)$cicloActual['id'] : null
        );

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/ciclos_escolares', array_merge($base, [
            'ciclos'           => $ciclos,
            'cicloActual'      => $cicloActual,
            'avancePorcentaje' => $avancePorcentaje,
            'resumenCierre'    => $resumenCierre,
            'flashExito'       => $flashExito,
            'flashError'       => $flashError,
        ]), 'directivo');
    }

    public function crear(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró. Intenta nuevamente.');
        }

        $anio       = (int)($_POST['anio'] ?? 0);
        $tipo       = trim((string)($_POST['tipo_periodo'] ?? ''));
        $nombre     = trim((string)($_POST['nombre'] ?? ''));
        $corto      = trim((string)($_POST['nombre_corto'] ?? ''));
        $inicio     = trim((string)($_POST['fecha_inicio'] ?? ''));
        $fin        = trim((string)($_POST['fecha_fin'] ?? ''));
        $dias       = (int)($_POST['dias_efectivos'] ?? 0);
        $habilitado = ((string)($_POST['habilitado_busquedas'] ?? '1') === '1') ? 1 : 0;

        $tiposValidos = ['Enero - Junio', 'Agosto - Diciembre', 'Anual'];
        if ($anio < 2000 || $anio > 2100 || !in_array($tipo, $tiposValidos, true) || $nombre === '' || $corto === '' || $inicio === '' || $fin === '' || $dias < 1 || $dias > 365) {
            $this->redirigir(null, 'Completa correctamente todos los campos obligatorios (*) del nuevo periodo.');
        }

        if ($fin <= $inicio) {
            $this->redirigir(null, 'La fecha de término debe ser posterior a la fecha de inicio.');
        }

        if ($this->ciclosModel->existeTraslapeFechas($inicio, $fin)) {
            $this->redirigir(null, 'Las fechas ingresadas se cruzan con un periodo escolar ya registrado.');
        }

        try {
            $this->ciclosModel->crearCiclo([
                'anio'                 => $anio,
                'tipo_periodo'         => $tipo,
                'nombre'               => $nombre,
                'nombre_corto'         => $corto,
                'fecha_inicio'         => $inicio,
                'fecha_fin'            => $fin,
                'dias_efectivos'       => $dias,
                'habilitado_busquedas' => $habilitado,
            ], (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());

            $this->redirigir("Periodo escolar \"{$nombre}\" registrado correctamente.");
        } catch (Throwable $e) {
            $this->redirigir(null, 'No se pudo dar de alta el periodo escolar.');
        }
    }

    public function cambiarEstado(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $cicloId = (int)($_POST['ciclo_id'] ?? 0);
        try {
            $nuevo = $this->ciclosModel->alternarHabilitacion(
                $cicloId,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir($nuevo === 1 ? 'Periodo habilitado en búsquedas.' : 'Periodo deshabilitado en búsquedas.');
        } catch (Throwable $e) {
            $this->redirigir(null, $e->getMessage());
        }
    }

    public function deshabilitarMasivo(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $ids = $_POST['ciclo_ids'] ?? [];
        try {
            $total = $this->ciclosModel->deshabilitarMasivo(
                is_array($ids) ? $ids : [],
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir("Se deshabilitaron {$total} periodo(s) escolar(es). El ciclo en curso permanece protegido.");
        } catch (Throwable $e) {
            $this->redirigir(null, 'No se pudo procesar la deshabilitación masiva.');
        }
    }

    public function activarComoActual(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $cicloId = (int)($_POST['ciclo_id'] ?? 0);
        try {
            $this->ciclosModel->activarComoActual(
                $cicloId,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir('Ciclo escolar establecido como periodo activo en toda la plataforma.');
        } catch (Throwable $e) {
            $this->redirigir(null, $e->getMessage());
        }
    }

    public function cerrarSemestre(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $cicloId   = (int)($_POST['ciclo_id'] ?? 0);
        $confirmar = isset($_POST['confirmar_cierre']);

        if (!$confirmar || $cicloId <= 0) {
            $this->redirigir(null, 'Debes marcar la casilla de confirmación para cerrar el semestre.');
        }

        try {
            $siguiente = $this->ciclosModel->cerrarCicloActual(
                $cicloId,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );

            $msg = 'Semestre concluido y archivado correctamente.';
            if ($siguiente !== null) {
                $msg .= " El siguiente ciclo activo ahora es \"{$siguiente}\".";
            } else {
                $msg .= ' Da de alta o activa un nuevo periodo para continuar.';
            }

            $this->redirigir($msg);
        } catch (Throwable $e) {
            $this->redirigir(null, $e->getMessage());
        }
    }

   public function exportar(): void
    {
        [$headers, $rows] = $this->prepararDatosExportacion();
        ExcelReport::descargar('Listado de Ciclos Escolares', 'Ciclos', $headers, $rows, 'ciclos_escolares_' . date('Ymd') . '.xlsx');
    }

    public function exportarPdf(): void
    {
        [$headers, $rows] = $this->prepararDatosExportacion();
        PdfReport::generarTabla(
            'Listado de Ciclos Escolares',
            'Histórico de Periodos Institucionales',
            $headers,
            $rows,
            'ciclos_escolares_' . date('Ymd') . '.pdf',
            [7, 15, 22, 11, 11, 11, 6, 9, 8]
        );
    }

    private function prepararDatosExportacion(): array
    {
        $headers = ['Año', 'Tipo', 'Nombre', 'Corto', 'Inicio', 'Término', 'Días', 'Búsquedas', 'Estado'];
        $rows    = [];
        foreach ($this->ciclosModel->obtenerCiclos() as $c) {
            $estadoCiclo = (int)$c['cerrado'] === 1 ? 'Archivado' : ((int)$c['es_actual'] === 1 ? 'En Curso' : 'Programado');
            $rows[] = [
                $c['anio'],
                $c['tipo_periodo'],
                $c['nombre'],
                $c['nombre_corto'],
                $c['fecha_inicio'],
                $c['fecha_fin'],
                $c['dias_efectivos'],
                (int)$c['habilitado_busquedas'] === 1 ? 'Habilitado' : 'Deshabilitado',
                $estadoCiclo,
            ];
        }
        return [$headers, $rows];
    }
    private function calcularAvanceCiclo(string $inicio, string $fin): int
    {
        $tsIni = strtotime($inicio);
        $tsFin = strtotime($fin);
        $ahora = time();

        if ($tsIni === false || $tsFin === false || $tsFin <= $tsIni) {
            return 0;
        }
        if ($ahora <= $tsIni) {
            return 0;
        }
        if ($ahora >= $tsFin) {
            return 100;
        }

        return (int)round((($ahora - $tsIni) / ($tsFin - $tsIni)) * 100);
    }

    private function sanitizarCeldaCsv(string $valor): string
    {
        if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $valor;
        }
        return $valor;
    }

    private function redirigir(?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /directivo/ciclos');
        exit;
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
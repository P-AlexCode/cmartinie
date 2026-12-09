<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\ExcelReport;
use App\Core\PdfReport;
use App\Core\Security;
use App\Core\View;
use App\Models\DirectivoBitacoraModel;
use App\Models\DirectivoModel;

class DirectivoBitacoraPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoBitacoraModel $bitacoraModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->bitacoraModel  = new DirectivoBitacoraModel();
    }

    public function index(): void
    {
        $tab = (string)($_GET['tab'] ?? 'actividad');
        if (!in_array($tab, ['actividad', 'intentos'], true)) {
            $tab = 'actividad';
        }

        $filtros   = $this->leerFiltros();
        $base      = $this->datosBaseLayout('bitacora', 'Bitácora de Auditoría - Colegio Martinie', 'BITÁCORA DE AUDITORÍA');
        $resumen   = $this->bitacoraModel->obtenerResumenAuditoria();
        $catalogos = $this->bitacoraModel->obtenerCatalogoFiltros();
        $registros = $this->bitacoraModel->obtenerRegistros($filtros, 400);
        $intentos  = $this->bitacoraModel->obtenerIntentosFallidosRecientes(100);

        View::render('directivo/bitacora', array_merge($base, [
            'tabActivo' => $tab,
            'filtros'   => $filtros,
            'resumen'   => $resumen,
            'catalogos' => $catalogos,
            'registros' => $registros,
            'intentos'  => $intentos,
            'queryExp'  => http_build_query(array_filter($filtros, fn($v) => $v !== '' && $v !== 'todos')),
        ]), 'directivo');
    }

    public function exportar(): void
    {
        [$headers, $rows] = $this->prepararExportacion();
        ExcelReport::descargar('Bitácora de Auditoría del Sistema', 'Bitácora', $headers, $rows, 'bitacora_auditoria_' . date('Ymd') . '.xlsx');
    }

    public function exportarPdf(): void
    {
        [$headers, $rows] = $this->prepararExportacion();
        PdfReport::generarTabla(
            'Bitácora de Auditoría del Sistema',
            'Registro de Eventos de Seguridad y Operación',
            $headers,
            $rows,
            'bitacora_auditoria_' . date('Ymd') . '.pdf',
            [15, 22, 14, 19, 14, 16]
        );
    }

    private function leerFiltros(): array
    {
        return [
            'rol'          => trim((string)($_GET['rol'] ?? 'todos')),
            'evento'       => trim((string)($_GET['evento'] ?? 'todos')),
            'entidad'      => trim((string)($_GET['entidad'] ?? 'todos')),
            'fecha_inicio' => trim((string)($_GET['fecha_inicio'] ?? '')),
            'fecha_fin'    => trim((string)($_GET['fecha_fin'] ?? '')),
            'q'            => trim((string)($_GET['q'] ?? '')),
        ];
    }

    private function prepararExportacion(): array
    {
        $filtros = $this->leerFiltros();
        $headers = ['Fecha y Hora', 'Usuario', 'Rol', 'Evento', 'Entidad / ID', 'Dirección IP'];
        $rows    = [];

        foreach ($this->bitacoraModel->obtenerRegistros($filtros, 1000) as $r) {
            $entidadTxt = !empty($r['entidad'])
                ? $r['entidad'] . ($r['entidad_id'] !== null ? ' #' . (int)$r['entidad_id'] : '')
                : '—';
            $rows[] = [
                substr((string)$r['creado_en'], 0, 19),
                $r['usuario_nombre'],
                $r['rol_nombre'],
                $r['evento'],
                $entidadTxt,
                $r['ip_address'] ?: '—',
            ];
        }

        return [$headers, $rows];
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
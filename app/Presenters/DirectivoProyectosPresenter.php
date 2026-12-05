<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\ExcelReport;
use App\Core\PdfReport;
use App\Core\Security;
use App\Core\View;
use App\Models\DirectivoModel;
use App\Models\DirectivoProyectosModel;
use Throwable;

class DirectivoProyectosPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoProyectosModel $proyectosModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->proyectosModel = new DirectivoProyectosModel();
    }

    public function index(): void
    {
        $base = $this->datosBaseLayout(
            'proyectos',
            'Proyectos Transversales ABP - Colegio Martinie',
            'GESTIÓN ACADÉMICA: PROYECTOS ABP'
        );

        $cicloId = isset($base['configColegio']['ciclo_actual_id']) && $base['configColegio']['ciclo_actual_id'] !== null
            ? (int)$base['configColegio']['ciclo_actual_id']
            : null;

        $carreras  = $this->proyectosModel->obtenerCarrerasActivas();
        $docentes  = $this->proyectosModel->obtenerDocentesActivos();
        $proyectos = $this->proyectosModel->obtenerProyectos($cicloId);

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/proyectos_transversales', array_merge($base, [
            'carreras'   => $carreras,
            'docentes'   => $docentes,
            'proyectos'  => $proyectos,
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'directivo');
    }

    public function crear(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró. Intenta nuevamente.');
        }

        $config  = $this->directivoModel->obtenerConfiguracionColegio();
        $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;

        if ($cicloId === null) {
            $this->redirigir(null, 'Debes activar un ciclo escolar antes de crear proyectos transversales.');
        }

        $datos = $this->extraerPayloadProyecto(false);
        $datos['ciclo_id'] = $cicloId;

        if (count($datos['hitos']) < 3 || count($datos['hitos']) > 8) {
            $this->redirigir(null, 'Debes configurar entre 3 y 8 hitos con nombre y fecha límite válidos.');
        }

        try {
            $this->proyectosModel->crearProyecto(
                $datos,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );

            $this->redirigir("Proyecto transversal \"{$datos['nombre']}\" registrado con " . count($datos['hitos']) . " hitos.");
        } catch (Throwable) {
            $this->redirigir(null, 'No se pudo guardar el proyecto transversal.');
        }
    }

    public function editar(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $proyectoId = (int)($_POST['proyecto_id'] ?? 0);
        if ($proyectoId <= 0) {
            $this->redirigir(null, 'Proyecto no válido.');
        }

        $datos = $this->extraerPayloadProyecto(true);
        if (empty($datos['hitos'])) {
            $this->redirigir(null, 'Los nombres y fechas de los hitos no pueden quedar vacíos.');
        }

        try {
            $this->proyectosModel->editarProyecto(
                $proyectoId,
                $datos,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );

            $this->redirigir('Proyecto transversal actualizado correctamente.');
        } catch (Throwable) {
            $this->redirigir(null, 'No se pudieron guardar los cambios del proyecto.');
        }
    }

    public function cambiarEstado(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $proyectoId = (int)($_POST['proyecto_id'] ?? 0);
        try {
            $nuevo = $this->proyectosModel->alternarEstadoProyecto(
                $proyectoId,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir($nuevo === 0 ? 'Proyecto dado de baja lógicamente.' : 'Proyecto reactivado correctamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, $e->getMessage());
        }
    }

    public function bajaMasiva(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $ids = $_POST['proyecto_ids'] ?? [];
        try {
            $total = $this->proyectosModel->bajaMasivaProyectos(
                is_array($ids) ? $ids : [],
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir("Se desactivaron {$total} proyecto(s) transversal(es).");
        } catch (Throwable) {
            $this->redirigir(null, 'No se pudo completar la desactivación masiva.');
        }
    }

    public function exportar(): void
    {
        [$headers, $rows] = $this->prepararDatosExportacion();
        ExcelReport::descargar('Proyectos Transversales ABP', 'Proyectos ABP', $headers, $rows, 'proyectos_abp_' . date('Ymd') . '.xlsx');
    }

    public function exportarPdf(): void
    {
        [$headers, $rows] = $this->prepararDatosExportacion();
        PdfReport::generarTabla(
            'Proyectos Transversales ABP',
            'Estructura y Cronograma del Ciclo Actual',
            $headers,
            $rows,
            'proyectos_abp_' . date('Ymd') . '.pdf',
            [20, 6, 17, 15, 13, 10, 8, 5, 6]
        );
    }

    private function prepararDatosExportacion(): array
    {
        $config  = $this->directivoModel->obtenerConfiguracionColegio();
        $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null ? (int)$config['ciclo_actual_id'] : null;
        $headers = ['Proyecto', 'Sem', 'Docente Líder', 'Carreras', 'Aprobación', 'Inicio', 'Cierre', 'Hitos', 'Estado'];
        $rows    = [];
        foreach ($this->proyectosModel->obtenerProyectos($cicloId) as $p) {
            $carrerasTxt = implode(', ', array_map(fn($c) => $c['nombre'], $p['carreras']));
            $aprobLabel  = $p['tipo_aprobacion'] === 'individual_por_docente' ? 'Individual por docente' : 'Docente líder';
            $rows[] = [
                $p['nombre'],
                $p['semestre'] . '°',
                $p['docente_nombre'],
                $carrerasTxt,
                $aprobLabel,
                $p['fecha_inicio'],
                $p['fecha_fin'],
                count($p['hitos']),
                (int)$p['activo'] === 1 ? 'Activo' : 'Baja',
            ];
        }
        return [$headers, $rows];
    }

    private function extraerPayloadProyecto(bool $esEdicion): array
    {
        $nombre      = trim((string)($_POST['nombre'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $metas       = trim((string)($_POST['metas'] ?? ''));
        $productos   = trim((string)($_POST['productos_esperados'] ?? ''));
        $tipoAprob   = (string)($_POST['tipo_aprobacion'] ?? 'docente_lider');
        $semestre    = max(1, min(6, (int)($_POST['semestre'] ?? 4)));
        $grado       = (int)ceil($semestre / 2);
        $docenteRef  = trim((string)($_POST['docente_ref'] ?? ''));
        $liderResp   = trim((string)($_POST['lider_responsabilidad'] ?? ''));
        $fechaInicio = trim((string)($_POST['fecha_inicio'] ?? ''));
        $fechaFin    = trim((string)($_POST['fecha_fin'] ?? ''));
        $carrerasRaw = $_POST['carreras_ids'] ?? [];

        if (!in_array($tipoAprob, ['docente_lider', 'individual_por_docente'], true)) {
            $tipoAprob = 'docente_lider';
        }

        $carrerasIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($carrerasRaw) ? $carrerasRaw : []),
            fn($id) => $id > 0
        )));

        if ($nombre === '' || $fechaInicio === '' || $fechaFin === '' || empty($carrerasIds)) {
            $this->redirigir(null, 'Completa el nombre, fechas del proyecto y selecciona al menos una carrera.');
        }

        if ($fechaFin < $fechaInicio) {
            $this->redirigir(null, 'La fecha de cierre debe ser igual o posterior a la fecha de inicio.');
        }

        $docenteId = $this->proyectosModel->resolverDocentePorReferencia($docenteRef);
        if ($docenteId === null) {
            $this->redirigir(null, 'Selecciona un docente líder activo de la lista desplegable.');
        }

        $colabRefs  = is_array($_POST['colab_docentes'] ?? null) ? $_POST['colab_docentes'] : [];
        $colabResps = is_array($_POST['colab_responsabilidades'] ?? null) ? $_POST['colab_responsabilidades'] : [];
        $colaboradores = [];
        $vistos = [$docenteId => true];

        foreach ($colabRefs as $idx => $ref) {
            $refStr = trim((string)$ref);
            if ($refStr === '') {
                continue;
            }
            $colId = $this->proyectosModel->resolverDocentePorReferencia($refStr);
            if ($colId === null || isset($vistos[$colId])) {
                continue;
            }
            $vistos[$colId] = true;
            $colaboradores[] = [
                'docente_id'        => $colId,
                'responsabilidades' => trim((string)($colabResps[$idx] ?? '')),
            ];
        }

        $hitos = $this->armarHitos(
            $esEdicion && is_array($_POST['hito_ids'] ?? null) ? $_POST['hito_ids'] : [],
            is_array($_POST['hito_nombres'] ?? null) ? $_POST['hito_nombres'] : [],
            is_array($_POST['hito_fechas'] ?? null) ? $_POST['hito_fechas'] : [],
            is_array($_POST['hito_descripciones'] ?? null) ? $_POST['hito_descripciones'] : [],
            is_array($_POST['hito_xps'] ?? null) ? $_POST['hito_xps'] : []
        );

        return [
            'nombre'                => $nombre,
            'descripcion'           => $descripcion,
            'metas'                 => $metas,
            'productos_esperados'   => $productos,
            'tipo_aprobacion'       => $tipoAprob,
            'semestre'              => $semestre,
            'grado'                 => $grado,
            'docente_id'            => $docenteId,
            'lider_responsabilidad' => $liderResp,
            'colaboradores'         => $colaboradores,
            'fecha_inicio'          => $fechaInicio,
            'fecha_fin'             => $fechaFin,
            'carreras_ids'          => $carrerasIds,
            'hitos'                 => $hitos,
        ];
    }

    private function armarHitos(array $ids, array $nombres, array $fechas, array $descripciones, array $xps): array
    {
        $total = min(count($nombres), count($fechas));
        $lista = [];

        for ($i = 0; $i < $total; $i++) {
            $nom = trim((string)$nombres[$i]);
            $fec = trim((string)$fechas[$i]);
            if ($nom === '' || $fec === '') {
                return [];
            }
            $xp = isset($xps[$i]) ? (int)$xps[$i] : 200;
            $xp = max(50, min(1000, $xp > 0 ? $xp : 200));

            $lista[] = [
                'id'          => isset($ids[$i]) ? (int)$ids[$i] : 0,
                'nombre'      => $nom,
                'descripcion' => trim((string)($descripciones[$i] ?? '')),
                'fecha'       => $fec,
                'xp_base'     => $xp,
            ];
        }

        return $lista;
    }

    private function redirigir(?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /directivo/proyectos');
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
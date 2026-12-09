<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\ExcelReport;
use App\Core\PdfReport;
use App\Core\View;
use App\Models\DirectivoMateriasModel;
use App\Models\DirectivoModel;
use PDOException;
use Throwable;

class DirectivoMateriasPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoMateriasModel $materiasModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->materiasModel  = new DirectivoMateriasModel();
    }

    public function index(): void
    {
        $base = $this->datosBaseLayout(
            'materias',
            'Materias, Carreras y Grupos - Colegio Martinie',
            'GESTIÓN ACADÉMICA: MATERIAS, CARRERAS Y GRUPOS'
        );

        $cicloId = isset($base['configColegio']['ciclo_actual_id']) && $base['configColegio']['ciclo_actual_id'] !== null
            ? (int)$base['configColegio']['ciclo_actual_id']
            : null;

        $carrerasCatalogo = $this->materiasModel->obtenerTodasCarreras();
        $carrerasSelect   = $this->materiasModel->obtenerCarrerasParaSelect();
        $docentes         = $this->materiasModel->obtenerDocentesActivos();
        $proyectos        = $this->materiasModel->obtenerProyectosDisponibles($cicloId);
        $materias         = $this->materiasModel->obtenerMaterias($cicloId);

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/materias_grupos', array_merge($base, [
            'carrerasCatalogo' => $carrerasCatalogo,
            'carrerasSelect'   => $carrerasSelect,
            'docentes'         => $docentes,
            'proyectos'        => $proyectos,
            'materias'         => $materias,
            'flashExito'       => $flashExito,
            'flashError'       => $flashError,
        ]), 'directivo');
    }

    public function crearCarrera(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $clave  = strtoupper(trim((string)($_POST['clave_corta'] ?? '')));

        if ($nombre === '' || $clave === '' || mb_strlen($clave) > 15) {
            $this->redirigir(null, 'Ingresa el nombre y una clave corta válida (máximo 15 caracteres).');
        }

        try {
            $this->materiasModel->crearCarrera(
                $nombre,
                $clave,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir("Carrera \"{$nombre}\" ({$clave}) agregada al catálogo.");
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigir(null, 'Ya existe una carrera con ese nombre o clave corta.');
            }
            $this->redirigir(null, 'No se pudo registrar la carrera.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el catálogo de materias y carreras.'));
        }
    }

    public function cambiarEstadoCarrera(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $carreraId = (int)($_POST['carrera_id'] ?? 0);
        try {
            $nuevo = $this->materiasModel->alternarEstadoCarrera(
                $carreraId,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir($nuevo === 1 ? 'Carrera reactivada en el catálogo.' : 'Carrera desactivada lógicamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el catálogo de materias y carreras.'));
        }
    }

    public function crearMateria(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $config  = $this->directivoModel->obtenerConfiguracionColegio();
        $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;

        if ($cicloId === null) {
            $this->redirigir(null, 'Debes tener un ciclo escolar activo antes de dar de alta materias.');
        }

        $nombre     = trim((string)($_POST['nombre'] ?? ''));
        $clave      = strtoupper(trim((string)($_POST['clave'] ?? '')));
        $carreraId  = (int)($_POST['carrera_id'] ?? 0);
        $semestre   = max(1, min(6, (int)($_POST['semestre'] ?? 4)));
        $grado      = (int)ceil($semestre / 2);
        $grupo      = trim((string)($_POST['grupo_codigo'] ?? ''));
        $docenteRef = trim((string)($_POST['docente_ref'] ?? ''));
        $proyectoId = (int)($_POST['proyecto_actual_id'] ?? 0);

        if ($nombre === '' || $clave === '' || $carreraId <= 0 || !preg_match('/^\d{3}$/', $grupo)) {
            $this->redirigir(null, 'Completa nombre, clave, carrera y un grupo numérico de 3 dígitos (ej. 401).');
        }

        $docenteId = $this->materiasModel->resolverDocentePorReferencia($docenteRef);
        if ($docenteId === null) {
            $this->redirigir(null, 'Selecciona un docente titular registrado de la lista.');
        }

        try {
            $this->materiasModel->crearMateria([
                'ciclo_id'           => $cicloId,
                'clave'              => $clave,
                'nombre'             => $nombre,
                'carrera_id'         => $carreraId,
                'semestre'           => $semestre,
                'grado'              => $grado,
                'grupo_codigo'       => $grupo,
                'docente_id'         => $docenteId,
                'proyecto_actual_id' => $proyectoId > 0 ? $proyectoId : null,
            ], (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());

            $this->redirigir("Materia \"{$nombre}\" ({$clave}) registrada y asignada al Grupo {$grupo}.");
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigir(null, "Ya existe una materia con la clave {$clave} en el ciclo escolar actual.");
            }
            $this->redirigir(null, 'No se pudo registrar la materia en la base de datos.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el catálogo de materias y carreras.'));
        }
    }

    public function editarMateria(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $materiaId  = (int)($_POST['materia_id'] ?? 0);
        $nombre     = trim((string)($_POST['nombre'] ?? ''));
        $carreraId  = (int)($_POST['carrera_id'] ?? 0);
        $semestre   = max(1, min(6, (int)($_POST['semestre'] ?? 4)));
        $grado      = (int)ceil($semestre / 2);
        $grupo      = trim((string)($_POST['grupo_codigo'] ?? ''));
        $docenteRef = trim((string)($_POST['docente_ref'] ?? ''));
        $proyectoId = (int)($_POST['proyecto_actual_id'] ?? 0);

        if ($materiaId <= 0 || $nombre === '' || $carreraId <= 0 || !preg_match('/^\d{3}$/', $grupo)) {
            $this->redirigir(null, 'Verifica nombre, carrera y grupo de 3 dígitos antes de guardar.');
        }

        $docenteId = $this->materiasModel->resolverDocentePorReferencia($docenteRef);
        if ($docenteId === null) {
            $this->redirigir(null, 'El docente titular ingresado no corresponde a un docente activo.');
        }

        try {
            $this->materiasModel->editarMateria($materiaId, [
                'nombre'             => $nombre,
                'carrera_id'         => $carreraId,
                'semestre'           => $semestre,
                'grado'              => $grado,
                'grupo_codigo'       => $grupo,
                'docente_id'         => $docenteId,
                'proyecto_actual_id' => $proyectoId > 0 ? $proyectoId : null,
            ], (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());

            $this->redirigir('Asignación de materia actualizada correctamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, 'No se pudieron guardar los cambios de la materia.');
        }
    }

    public function cambiarEstadoMateria(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $materiaId = (int)($_POST['materia_id'] ?? 0);
        try {
            $nuevo = $this->materiasModel->alternarEstadoMateria(
                $materiaId,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir($nuevo === 0 ? 'Materia dada de baja lógicamente.' : 'Materia reactivada correctamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el catálogo de materias y carreras.'));
        }
    }

    public function bajaMasivaMaterias(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $ids = $_POST['materia_ids'] ?? [];
        try {
            $total = $this->materiasModel->bajaMasivaMaterias(
                is_array($ids) ? $ids : [],
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir("Se aplicó baja lógica a {$total} materia(s).");
        } catch (Throwable $e) {
            $this->redirigir(null, 'No se pudo completar la baja masiva.');
        }
    }

   public function exportar(): void
    {
        [$headers, $rows] = $this->prepararDatosExportacion();
        ExcelReport::descargar('Materias, Carreras y Grupos', 'Materias', $headers, $rows, 'materias_grupos_' . date('Ymd') . '.xlsx');
    }

    public function exportarPdf(): void
    {
        [$headers, $rows] = $this->prepararDatosExportacion();
        PdfReport::generarTabla(
            'Materias, Carreras y Grupos',
            'Asignación Académica del Ciclo Actual',
            $headers,
            $rows,
            'materias_grupos_' . date('Ymd') . '.pdf',
            [9, 17, 13, 8, 8, 18, 20, 7]
        );
    }

    private function prepararDatosExportacion(): array
    {
        $config  = $this->directivoModel->obtenerConfiguracionColegio();
        $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null ? (int)$config['ciclo_actual_id'] : null;
        $headers = ['Clave', 'Materia', 'Carrera', 'Semestre', 'Grupo', 'Docente Titular', 'Proyecto ABP', 'Estado'];
        $rows    = [];
        foreach ($this->materiasModel->obtenerMaterias($cicloId) as $m) {
            $proy = !empty($m['proyecto_nombre']) ? $m['proyecto_nombre'] . ' (' . (int)$m['proyecto_hitos'] . ' Hitos)' : 'Sin vincular';
            $rows[] = [
                $m['clave'],
                $m['nombre'],
                $m['carrera_nombre'],
                $m['semestre'] . '° Sem',
                'Gpo ' . $m['grupo_codigo'],
                $m['docente_nombre'],
                $proy,
                (int)$m['activo'] === 1 ? 'Activa' : 'Baja',
            ];
        }
        return [$headers, $rows];
    }

    private function redirigir(?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /directivo/materias-grupos');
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
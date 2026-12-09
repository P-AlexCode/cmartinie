<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DocenteEquiposModel;
use App\Models\DocenteModel;
use Throwable;

class DocenteEquiposPresenter
{
    private DocenteModel $docenteModel;
    private DocenteEquiposModel $equiposModel;

    public function __construct()
    {
        $this->docenteModel = new DocenteModel();
        $this->equiposModel = new DocenteEquiposModel();
    }

    public function index(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'equipos', 'Equipos de Trabajo - Colegio Martinie', 'EQUIPOS DE TRABAJO ABP');
        $clases    = $base['clasesMenu'];

        $claseSelId = isset($_GET['clase']) ? (int)$_GET['clase'] : (!empty($clases) ? (int)$clases[0]['id'] : 0);
        $claseActiva = null;
        if ($claseSelId > 0) {
            $claseActiva = $this->docenteModel->obtenerDetalleClase($docenteId, $claseSelId);
        }
        if ($claseActiva === null && !empty($clases)) {
            $claseActiva = $this->docenteModel->obtenerDetalleClase($docenteId, (int)$clases[0]['id']);
        }

        $proyectos      = [];
        $proyectoActivo = null;
        $equipos        = [];
        $sinEquipo      = [];

        if ($claseActiva !== null) {
            $proyectos = $this->docenteModel->obtenerProyectosDeClase(
                (int)$claseActiva['id'],
                $claseActiva['proyecto_actual_id'] !== null ? (int)$claseActiva['proyecto_actual_id'] : null
            );

            $proySelId = isset($_GET['proyecto']) ? (int)$_GET['proyecto'] : (int)($claseActiva['proyecto_actual_id'] ?? 0);
            foreach ($proyectos as $p) {
                if ((int)$p['id'] === $proySelId) {
                    $proyectoActivo = $p;
                    break;
                }
            }
            if ($proyectoActivo === null && !empty($proyectos)) {
                $proyectoActivo = $proyectos[0];
            }

            if ($proyectoActivo !== null) {
                $equipos   = $this->equiposModel->obtenerEquiposDeClaseProyecto((int)$claseActiva['id'], (int)$proyectoActivo['id']);
                $sinEquipo = $this->equiposModel->obtenerAlumnosSinEquipo((int)$claseActiva['id'], (int)$proyectoActivo['id']);
            }
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('docente/equipos', array_merge($base, [
            'clases'         => $clases,
            'claseActiva'    => $claseActiva,
            'proyectos'      => $proyectos,
            'proyectoActivo' => $proyectoActivo,
            'equipos'        => $equipos,
            'sinEquipo'      => $sinEquipo,
            'flashExito'     => $flashExito,
            'flashError'     => $flashError,
        ]), 'docente');
    }

    public function crear(): void
    {
        $materiaId  = (int)($_POST['materia_grupo_id'] ?? 0);
        $proyectoId = (int)($_POST['proyecto_id'] ?? 0);

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir($materiaId, $proyectoId, null, 'La sesión del formulario expiró.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        if (!$this->docenteModel->obtenerDetalleClase($docenteId, $materiaId)) {
            $this->redirigir($materiaId, $proyectoId, null, 'No tienes permisos sobre esta clase.');
        }

        $nombre   = trim((string)($_POST['nombre'] ?? ''));
        $miembros = is_array($_POST['miembros_ids'] ?? null) ? $_POST['miembros_ids'] : [];
        $liderId  = (int)($_POST['lider_id'] ?? 0);

        try {
            $this->equiposModel->crearEquipo($materiaId, $proyectoId, $nombre, $miembros, $liderId, $docenteId, Security::clientIp());
            $this->redirigir($materiaId, $proyectoId, "Equipo \"{$nombre}\" conformado correctamente.");
        } catch (Throwable $e) {
            Security::mensajeSeguro($e, __METHOD__, 'No se pudo crear el equipo.');
        }
    }

    public function agregarMiembro(): void
    {
        $materiaId  = (int)($_POST['materia_grupo_id'] ?? 0);
        $proyectoId = (int)($_POST['proyecto_id'] ?? 0);
        $equipoId   = (int)($_POST['equipo_id'] ?? 0);
        $alumnoId   = (int)($_POST['alumno_id'] ?? 0);

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir($materiaId, $proyectoId, null, 'Token inválido.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        if (!$this->docenteModel->obtenerDetalleClase($docenteId, $materiaId)) {
            $this->redirigir($materiaId, $proyectoId, null, 'Sin permisos sobre esta clase.');
        }

        try {
            $this->equiposModel->agregarMiembro($materiaId, $equipoId, $alumnoId, $docenteId, Security::clientIp());
            $this->redirigir($materiaId, $proyectoId, 'Integrante agregado al equipo.');
        } catch (\RuntimeException $e) {
            $this->redirigir($materiaId, $proyectoId, null, $e->getMessage());
        } catch (Throwable $e) {
            Security::logError('DocenteEquiposPresenter::agregarMiembro', $e);
            $this->redirigir($materiaId, $proyectoId, null, 'No se pudo agregar el integrante.');
        }
    }

    public function quitarMiembro(): void
    {
        $materiaId  = (int)($_POST['materia_grupo_id'] ?? 0);
        $proyectoId = (int)($_POST['proyecto_id'] ?? 0);
        $equipoId   = (int)($_POST['equipo_id'] ?? 0);
        $alumnoId   = (int)($_POST['alumno_id'] ?? 0);

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir($materiaId, $proyectoId, null, 'Token inválido.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        if (!$this->docenteModel->obtenerDetalleClase($docenteId, $materiaId)) {
            $this->redirigir($materiaId, $proyectoId, null, 'Sin permisos sobre esta clase.');
        }

        try {
            $this->equiposModel->quitarMiembro($materiaId, $equipoId, $alumnoId, $docenteId, Security::clientIp());
            $this->redirigir($materiaId, $proyectoId, 'Integrante retirado del equipo.');
        } catch (\RuntimeException $e) {
            $this->redirigir($materiaId, $proyectoId, null, $e->getMessage());
        } catch (Throwable $e) {
            Security::logError('DocenteEquiposPresenter::quitarMiembro', $e);
            $this->redirigir($materiaId, $proyectoId, null, 'No se pudo retirar al integrante.');
        }
    }

    public function designarLider(): void
    {
        $materiaId  = (int)($_POST['materia_grupo_id'] ?? 0);
        $proyectoId = (int)($_POST['proyecto_id'] ?? 0);
        $equipoId   = (int)($_POST['equipo_id'] ?? 0);
        $alumnoId   = (int)($_POST['alumno_id'] ?? 0);

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir($materiaId, $proyectoId, null, 'Token inválido.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        if (!$this->docenteModel->obtenerDetalleClase($docenteId, $materiaId)) {
            $this->redirigir($materiaId, $proyectoId, null, 'Sin permisos sobre esta clase.');
        }

        try {
            $this->equiposModel->designarLider($materiaId, $equipoId, $alumnoId, $docenteId, Security::clientIp());
            $this->redirigir($materiaId, $proyectoId, 'Líder de equipo actualizado correctamente.');
        } catch (\RuntimeException $e) {
            $this->redirigir($materiaId, $proyectoId, null, $e->getMessage());
        } catch (Throwable $e) {
            Security::logError('DocenteEquiposPresenter::designarLider', $e);
            $this->redirigir($materiaId, $proyectoId, null, 'No se pudo actualizar el líder del equipo.');
        }
    }

    public function desactivar(): void
    {
        $materiaId  = (int)($_POST['materia_grupo_id'] ?? 0);
        $proyectoId = (int)($_POST['proyecto_id'] ?? 0);
        $equipoId   = (int)($_POST['equipo_id'] ?? 0);

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir($materiaId, $proyectoId, null, 'Token inválido.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        if (!$this->docenteModel->obtenerDetalleClase($docenteId, $materiaId)) {
            $this->redirigir($materiaId, $proyectoId, null, 'Sin permisos sobre esta clase.');
        }

        try {
            $this->equiposModel->desactivarEquipo($materiaId, $equipoId, $docenteId, Security::clientIp());
            $this->redirigir($materiaId, $proyectoId, 'Equipo desactivado correctamente.');
        } catch (\RuntimeException $e) {
            $this->redirigir($materiaId, $proyectoId, null, $e->getMessage());
        } catch (Throwable $e) {
            Security::logError('DocenteEquiposPresenter::desactivar', $e);
            $this->redirigir($materiaId, $proyectoId, null, 'No se pudo desactivar el equipo.');
        }
    }

    private function redirigir(int $materiaId, int $proyectoId, ?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) $_SESSION['flash_exito'] = $exito;
        if ($error !== null) $_SESSION['flash_error'] = $error;
        header("Location: /docente/equipos?clase={$materiaId}&proyecto={$proyectoId}");
        exit;
    }

    private function datosBaseLayout(int $docenteId, string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $config       = $this->docenteModel->obtenerConfiguracionColegio();
        $cicloId      = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null ? (int)$config['ciclo_actual_id'] : null;
        $clasesMenu   = $this->docenteModel->obtenerClasesDocente($docenteId, $cicloId);
        $notifsRaw    = $this->docenteModel->obtenerNotificacionesTopbar($docenteId, 5);
        $notifsTopbar = [];
        $meses        = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        foreach ($notifsRaw as $n) {
            $ts = strtotime($n['creada_en']);
            $n['fecha_legible'] = $ts !== false
                ? sprintf('%02d %s %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('Y', $ts), date('h:i A', $ts))
                : $n['creada_en'];
            $notifsTopbar[] = $n;
        }

        return [
            'paginaActiva'        => $paginaActiva,
            'claseActivaId'       => 0,
            'tituloPagina'        => $tituloPagina,
            'tituloTopbar'        => $tituloTopbar,
            'configColegio'       => $config,
            'clasesMenu'          => $clasesMenu,
            'notifsTopbar'        => $notifsTopbar,
            'totalNotifsNoLeidas' => $this->docenteModel->contarNotificacionesNoLeidas($docenteId),
            'csrf_token'          => Security::csrfToken(),
        ];
    }
}
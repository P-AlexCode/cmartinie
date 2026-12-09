<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DocenteModel;
use App\Models\DocenteParticipacionModel;
use Throwable;

class DocenteParticipacionPresenter
{
    private DocenteModel $docenteModel;
    private DocenteParticipacionModel $partModel;

    public function __construct()
    {
        $this->docenteModel = new DocenteModel();
        $this->partModel    = new DocenteParticipacionModel();
    }

    public function index(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'participacion', 'Participación en Aula - Colegio Martinie', 'PARTICIPACIÓN Y COLABORACIÓN');
        $clases    = $base['clasesMenu'];

        $claseSelId  = isset($_GET['clase']) ? (int)$_GET['clase'] : (!empty($clases) ? (int)$clases[0]['id'] : 0);
        $fechaSel    = trim((string)($_GET['fecha'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSel)) {
            $fechaSel = date('Y-m-d');
        }

        $claseActiva = null;
        if ($claseSelId > 0) {
            $claseActiva = $this->docenteModel->obtenerDetalleClase($docenteId, $claseSelId);
        }
        if ($claseActiva === null && !empty($clases)) {
            $claseActiva = $this->docenteModel->obtenerDetalleClase($docenteId, (int)$clases[0]['id']);
        }

        $alumnos   = [];
        $recientes = [];
        if ($claseActiva !== null) {
            $alumnos   = $this->partModel->obtenerAlumnosDeClaseConParticipacion((int)$claseActiva['id'], $fechaSel);
            $recientes = $this->partModel->obtenerRegistrosRecientes((int)$claseActiva['id'], 40);
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('docente/participacion', array_merge($base, [
            'clases'      => $clases,
            'claseActiva' => $claseActiva,
            'fechaSel'    => $fechaSel,
            'alumnos'     => $alumnos,
            'recientes'   => $recientes,
            'flashExito'  => $flashExito,
            'flashError'  => $flashError,
        ]), 'docente');
    }

    public function registrar(): void
    {
        $materiaId = (int)($_POST['materia_grupo_id'] ?? 0);
        $fecha     = trim((string)($_POST['fecha'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = date('Y-m-d');
        }

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir($materiaId, $fecha, null, 'La sesión del formulario expiró.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        if (!$this->docenteModel->obtenerDetalleClase($docenteId, $materiaId)) {
            $this->redirigir($materiaId, $fecha, null, 'No tienes permisos sobre esta clase.');
        }

        $alumnoId  = (int)($_POST['alumno_id'] ?? 0);
        $nivel     = trim((string)($_POST['nivel_colaboracion'] ?? 'Resolutivo'));
        $califRaw  = trim((string)($_POST['calificacion'] ?? ''));
        $califNum  = $califRaw !== '' ? (float)$califRaw : null;
        $obs       = trim((string)($_POST['observaciones'] ?? ''));

        try {
            $res = $this->partModel->registrarParticipacion(
                $materiaId,
                $alumnoId,
                $docenteId,
                $fecha,
                $nivel,
                $califNum,
                $obs,
                Security::clientIp()
            );

            $msg = 'Participación registrada correctamente.';
            if ($res['xp'] > 0) {
                $msg .= " Se otorgaron +{$res['xp']} XP al estudiante.";
            }
            $this->redirigir($materiaId, $fecha, $msg);
        } catch (Throwable $e) {
            $this->redirigir($materiaId, $fecha, null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo registrar la participación en clase.'));
        }
    }

    private function redirigir(int $materiaId, string $fecha, ?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) $_SESSION['flash_exito'] = $exito;
        if ($error !== null) $_SESSION['flash_error'] = $error;
        header("Location: /docente/participacion?clase={$materiaId}&fecha=" . urlencode($fecha));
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
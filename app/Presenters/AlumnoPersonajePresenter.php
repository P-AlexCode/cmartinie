<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\AguilaAvatar;
use App\Core\Security;
use App\Core\View;
use App\Models\AlumnoModel;
use App\Models\AlumnoPersonajeModel;
use Throwable;

class AlumnoPersonajePresenter
{
    private AlumnoModel $alumnoModel;
    private AlumnoPersonajeModel $personajeModel;

    public function __construct()
    {
        $this->alumnoModel    = new AlumnoModel();
        $this->personajeModel = new AlumnoPersonajeModel();
    }

    public function index(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'personaje', 'Mi Águila - Colegio Martinie', 'MI ÁGUILA Y GUARDARROPA');

        $estado      = $this->personajeModel->obtenerEstadoPersonaje($alumnoId);
        $insigniasOp = $this->personajeModel->obtenerInsigniasConOpcionesDeTraje($alumnoId);
        $guardarropa = $this->personajeModel->obtenerGuardarropa($alumnoId);
        $eventos     = $this->personajeModel->obtenerEventosTemporadaAlumno($alumnoId);

        $pendientesElegir = array_values(array_filter($insigniasOp, fn($i) => $i['traje_elegido_id'] === null));
        $eventosActivos   = array_values(array_filter($eventos, fn($e) => $e['esta_activo']));
        $eventosProximos  = array_values(array_filter($eventos, fn($e) => !$e['esta_activo']));

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('alumno/personaje', array_merge($base, [
            'estado'           => $estado,
            'especies'         => AguilaAvatar::ESPECIES,
            'pendientesElegir' => $pendientesElegir,
            'insigniasOp'      => $insigniasOp,
            'guardarropa'      => $guardarropa,
            'eventosActivos'   => $eventosActivos,
            'eventosProximos'  => $eventosProximos,
            'flashExito'       => $flashExito,
            'flashError'       => $flashError,
        ]), 'alumno');
    }

    public function cambiarEspecie(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $especie  = trim((string)($_POST['especie'] ?? ''));

        try {
            $this->personajeModel->cambiarEspecie($alumnoId, $especie, Security::clientIp());
            $nombre = AguilaAvatar::ESPECIES[$especie]['nombre'] ?? 'Águila';
            $this->redirigir("Has seleccionado tu {$nombre} correctamente.");
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar tu personaje Águila.'));
        }
    }

    public function elegirTraje(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $alumnoId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $insigniaId = (int)($_POST['insignia_id'] ?? 0);
        $trajeId    = (int)($_POST['traje_id'] ?? 0);

        try {
            $nombreTraje = $this->personajeModel->elegirTrajeDeInsignia($alumnoId, $insigniaId, $trajeId, Security::clientIp());
            $this->redirigir("Elegiste \"{$nombreTraje}\". Se guardó en tu guardarropa y se equipó en tu águila.");
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar tu personaje Águila.'));
        }
    }

    public function equipar(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $ranura   = trim((string)($_POST['ranura'] ?? ''));
        $trajeId  = (int)($_POST['traje_id'] ?? 0);

        try {
            $this->personajeModel->equiparTraje($alumnoId, $ranura, $trajeId);
            $this->redirigir($trajeId > 0 ? 'Prenda equipada en tu águila.' : 'Prenda retirada de tu águila.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar tu personaje Águila.'));
        }
    }

    public function reclamarEvento(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $eventoId = (int)($_POST['evento_id'] ?? 0);

        try {
            $nombreIns = $this->personajeModel->reclamarInsigniaEvento($alumnoId, $eventoId, Security::clientIp());
            $this->redirigir("Desbloqueaste la insignia especial \"{$nombreIns}\". Ahora elige 1 de sus 3 trajes exclusivos.");
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar tu personaje Águila.'));
        }
    }

    private function redirigir(?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /alumno/personaje');
        exit;
    }

    private function datosBaseLayout(int $alumnoId, string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $config       = $this->alumnoModel->obtenerConfiguracionColegio();
        $cicloId      = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null ? (int)$config['ciclo_actual_id'] : null;
        $clasesMenu   = $this->alumnoModel->obtenerClasesAlumno($alumnoId, $cicloId);
        $notifsRaw    = $this->alumnoModel->obtenerNotificacionesTopbar($alumnoId, 5);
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
            'totalNotifsNoLeidas' => $this->alumnoModel->contarNotificacionesNoLeidas($alumnoId),
            'csrf_token'          => Security::csrfToken(),
        ];
    }
}
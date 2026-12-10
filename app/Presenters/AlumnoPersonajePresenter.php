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
        $base     = $this->datosBaseLayout($alumnoId, 'personaje', 'Santuario de Mi Águila - Colegio Martinie', 'SANTUARIO DE MI ÁGUILA');

        $tab = (string)($_GET['tab'] ?? 'vestidor');
        if (!in_array($tab, ['vestidor', 'tienda', 'especies', 'recompensas', 'eventos'], true)) {
            $tab = 'vestidor';
        }

        $estado      = $this->personajeModel->obtenerEstadoPersonaje($alumnoId);
        $insigniasOp = $this->personajeModel->obtenerInsigniasConOpcionesDeTraje($alumnoId);
        $guardarropa = $this->personajeModel->obtenerGuardarropa($alumnoId);
        $tienda      = $this->personajeModel->obtenerCatalogoTienda($alumnoId);
        $eventos     = $this->personajeModel->obtenerEventosTemporadaAlumno($alumnoId);
        $titulos     = $this->personajeModel->obtenerTitulosDisponibles($alumnoId, $estado);

        $pendientesElegir = array_values(array_filter($insigniasOp, fn($i) => $i['traje_elegido_id'] === null));
        $eventosActivos   = array_values(array_filter($eventos, fn($e) => $e['esta_activo']));
        $eventosProximos  = array_values(array_filter($eventos, fn($e) => !$e['esta_activo']));

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('alumno/personaje', array_merge($base, [
            'tabActivo'        => $tab,
            'estado'           => $estado,
            'especies'         => AguilaAvatar::ESPECIES,
            'pendientesElegir' => $pendientesElegir,
            'insigniasOp'      => $insigniasOp,
            'guardarropa'      => $guardarropa,
            'tienda'           => $tienda,
            'titulos'          => $titulos,
            'precioEscudo'     => AlumnoPersonajeModel::PRECIO_ESCUDO_RACHA,
            'maxEscudos'       => AlumnoPersonajeModel::MAX_ESCUDOS_RACHA,
            'eventosActivos'   => $eventosActivos,
            'eventosProximos'  => $eventosProximos,
            'flashExito'       => $flashExito,
            'flashError'       => $flashError,
        ]), 'alumno');
    }

    public function cambiarEspecie(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('especies', null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $especie  = trim((string)($_POST['especie'] ?? ''));

        try {
            $this->personajeModel->cambiarEspecie($alumnoId, $especie, Security::clientIp());
            $nombre = AguilaAvatar::ESPECIES[$especie]['nombre'] ?? 'Águila';
            $this->redirigir('especies', "Has elegido {$nombre} como tu compañera de vuelo.");
        } catch (Throwable $e) {
            $this->redirigir('especies', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo cambiar la especie de tu Águila.'));
        }
    }

    public function elegirTraje(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('recompensas', null, 'La sesión del formulario expiró.');
        }

        $alumnoId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $insigniaId = (int)($_POST['insignia_id'] ?? 0);
        $trajeId    = (int)($_POST['traje_id'] ?? 0);

        try {
            $res    = $this->personajeModel->elegirTrajeDeInsignia($alumnoId, $insigniaId, $trajeId, Security::clientIp());
            $nombre = (string)($res['nombre'] ?? 'Recompensa');
            $this->redirigir('recompensas', "Elegiste \"{$nombre}\". Se guardó en tu inventario y se equipó automáticamente.");
        } catch (Throwable $e) {
            $this->redirigir('recompensas', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo reclamar la recompensa seleccionada.'));
        }
    }

    public function equipar(): void
    {
        $tabRetorno = (string)($_POST['tab'] ?? 'vestidor');
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir($tabRetorno, null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $ranura   = trim((string)($_POST['ranura'] ?? ''));
        $trajeId  = (int)($_POST['traje_id'] ?? 0);

        try {
            $this->personajeModel->equiparTraje($alumnoId, $ranura, $trajeId);
            $this->redirigir($tabRetorno, $trajeId > 0 ? 'Artículo equipado en tu Águila.' : 'Ranura limpiada correctamente.');
        } catch (Throwable $e) {
            $this->redirigir($tabRetorno, null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el equipamiento.'));
        }
    }

    public function comprarItem(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('tienda', null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $trajeId  = (int)($_POST['traje_id'] ?? 0);

        try {
            $res = $this->personajeModel->comprarItemTienda($alumnoId, $trajeId, Security::clientIp());
            $this->redirigir('tienda', "Adquiriste \"{$res['nombre']}\" por {$res['precio']} Plumas Doradas y ya está equipado en tu Águila.");
        } catch (Throwable $e) {
            $this->redirigir('tienda', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo completar la compra.'));
        }
    }

    public function comprarEscudo(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('tienda', null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);

        try {
            $total = $this->personajeModel->comprarEscudoRacha($alumnoId, Security::clientIp());
            $this->redirigir('tienda', "Compraste un Escudo de Racha. Ahora tienes {$total} escudo(s) protegiendo tu racha puntual.");
        } catch (Throwable $e) {
            $this->redirigir('tienda', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo comprar el Escudo de Racha.'));
        }
    }

    public function cambiarTitulo(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('vestidor', null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $titulo   = trim((string)($_POST['titulo_perfil'] ?? ''));

        try {
            $this->personajeModel->cambiarTituloPerfil($alumnoId, $titulo, Security::clientIp());
            $this->redirigir('vestidor', $titulo !== '' ? "Título de perfil actualizado a \"{$titulo}\"." : 'Título de perfil retirado.');
        } catch (Throwable $e) {
            $this->redirigir('vestidor', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el título de perfil.'));
        }
    }

    public function reclamarEvento(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('eventos', null, 'La sesión del formulario expiró.');
        }

        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $eventoId = (int)($_POST['evento_id'] ?? 0);

        try {
            $nombreIns = $this->personajeModel->reclamarInsigniaEvento($alumnoId, $eventoId, Security::clientIp());
            $this->redirigir('recompensas', "Desbloqueaste \"{$nombreIns}\" (+30 Plumas Doradas). Ahora elige tu recompensa exclusiva.");
        } catch (Throwable $e) {
            $this->redirigir('eventos', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo reclamar el evento especial.'));
        }
    }

    private function redirigir(string $tab = 'vestidor', ?string $exito = null, ?string $error = null): never
    {
        if (!in_array($tab, ['vestidor', 'tienda', 'especies', 'recompensas', 'eventos'], true)) {
            $tab = 'vestidor';
        }
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /alumno/personaje?tab=' . urlencode($tab));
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
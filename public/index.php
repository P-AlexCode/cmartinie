<?php
declare(strict_types=1);
date_default_timezone_set('America/Hermosillo');

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        $_ENV[$key] = $value;
    }
}

$esLocal = strtolower((string)($_ENV['APP_ENV'] ?? 'production')) === 'local';
ini_set('display_errors', $esLocal ? '1' : '0');
error_reporting($esLocal ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_STRICT));

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relativePath = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = dirname(__DIR__) . '/app/' . $relativePath . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use App\Core\Router;
use App\Core\Security;
use App\Core\View;
use App\Presenters\AuthPresenter;
use App\Presenters\DirectivoPresenter;
use App\Presenters\DocentePresenter;
use App\Presenters\AlumnoPresenter;
use App\Presenters\TutorPresenter;
use App\Presenters\DirectivoUsuariosPresenter;
use App\Presenters\DirectivoCiclosPresenter;
use App\Presenters\DirectivoMateriasPresenter;
use App\Presenters\DirectivoProyectosPresenter;
use App\Presenters\DirectivoComunicadosPresenter;
use App\Presenters\DirectivoReportesPresenter;
use App\Presenters\DirectivoConfiguracionPresenter;
use App\Presenters\DocenteGestionPresenter;
use App\Presenters\AlumnoGestionPresenter;
use App\Presenters\TutorGestionPresenter;
use App\Presenters\AlumnoPersonajePresenter;
use App\Presenters\DocenteEquiposPresenter;
use App\Presenters\DocenteRubricasPresenter;
use App\Presenters\DocenteParticipacionPresenter;
use App\Presenters\DirectivoGamificacionPresenter;
use App\Presenters\DirectivoAdministradoresPresenter;
use App\Presenters\DirectivoBitacoraPresenter;
use App\Presenters\DocenteCanjesPresenter;
use App\Presenters\PerfilPublicoPresenter;
use App\Presenters\AlumnoZonaInteractivaPresenter;

set_exception_handler(function (\Throwable $e) use ($esLocal): void {
    Security::logError('UnhandledException', $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if ($esLocal) {
        echo '<pre>' . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>';
        exit;
    }
    View::render('errors/500');
    exit;
});

Security::sendHeaders();
Security::initSession();
AuthPresenter::intentarAutoLogin();

$router = new Router();

$router->get('/', function (): void {
    header('Location: /login');
    exit;
});
$router->get('/login', [AuthPresenter::class, 'mostrarLogin']);
$router->post('/login', [AuthPresenter::class, 'procesarLogin']);
$router->post('/logout', [AuthPresenter::class, 'logout']);

$rolesDir = ['directivo', 'coordinacion_academica'];
$router->get('/directivo/dashboard', [DirectivoPresenter::class, 'dashboard'], $rolesDir);

$router->get('/directivo/usuarios', [DirectivoUsuariosPresenter::class, 'index'],$rolesDir);
$router->post('/directivo/usuarios/crear', [DirectivoUsuariosPresenter::class, 'crear'],$rolesDir);
$router->post('/directivo/usuarios/editar', [DirectivoUsuariosPresenter::class, 'editar'],$rolesDir);
$router->post('/directivo/usuarios/estado', [DirectivoUsuariosPresenter::class, 'cambiarEstado'],$rolesDir);
$router->post('/directivo/usuarios/baja-masiva', [DirectivoUsuariosPresenter::class, 'bajaMasiva'],$rolesDir);
$router->post('/directivo/usuarios/importar', [DirectivoUsuariosPresenter::class, 'importar'],$rolesDir);
$router->get('/directivo/usuarios/plantilla', [DirectivoUsuariosPresenter::class, 'descargarPlantilla'],$rolesDir);
$router->get('/directivo/usuarios/exportar', [DirectivoUsuariosPresenter::class, 'exportar'],$rolesDir);

$router->get('/directivo/ciclos', [DirectivoCiclosPresenter::class, 'index'], $rolesDir);
$router->post('/directivo/ciclos/crear', [DirectivoCiclosPresenter::class, 'crear'], $rolesDir);
$router->post('/directivo/ciclos/estado', [DirectivoCiclosPresenter::class, 'cambiarEstado'], $rolesDir);
$router->post('/directivo/ciclos/deshabilitar-masivo', [DirectivoCiclosPresenter::class, 'deshabilitarMasivo'], $rolesDir);
$router->post('/directivo/ciclos/activar', [DirectivoCiclosPresenter::class, 'activarComoActual'], $rolesDir);
$router->post('/directivo/ciclos/cerrar', [DirectivoCiclosPresenter::class, 'cerrarSemestre'], $rolesDir);
$router->get('/directivo/ciclos/exportar', [DirectivoCiclosPresenter::class, 'exportar'], $rolesDir);

$router->get('/directivo/materias-grupos', [DirectivoMateriasPresenter::class, 'index'], $rolesDir);
$router->post('/directivo/materias-grupos/carreras/crear', [DirectivoMateriasPresenter::class, 'crearCarrera'], $rolesDir);
$router->post('/directivo/materias-grupos/carreras/estado', [DirectivoMateriasPresenter::class, 'cambiarEstadoCarrera'], $rolesDir);
$router->post('/directivo/materias-grupos/crear', [DirectivoMateriasPresenter::class, 'crearMateria'], $rolesDir);
$router->post('/directivo/materias-grupos/editar', [DirectivoMateriasPresenter::class, 'editarMateria'], $rolesDir);
$router->post('/directivo/materias-grupos/estado', [DirectivoMateriasPresenter::class, 'cambiarEstadoMateria'], $rolesDir);
$router->post('/directivo/materias-grupos/baja-masiva', [DirectivoMateriasPresenter::class, 'bajaMasivaMaterias'], $rolesDir);
$router->get('/directivo/materias-grupos/exportar', [DirectivoMateriasPresenter::class, 'exportar'], $rolesDir);

$router->get('/directivo/proyectos', [DirectivoProyectosPresenter::class, 'index'], $rolesDir);
$router->post('/directivo/proyectos/crear', [DirectivoProyectosPresenter::class, 'crear'], $rolesDir);
$router->post('/directivo/proyectos/editar', [DirectivoProyectosPresenter::class, 'editar'], $rolesDir);
$router->post('/directivo/proyectos/estado', [DirectivoProyectosPresenter::class, 'cambiarEstado'], $rolesDir);
$router->post('/directivo/proyectos/baja-masiva', [DirectivoProyectosPresenter::class, 'bajaMasiva'], $rolesDir);
$router->get('/directivo/proyectos/exportar', [DirectivoProyectosPresenter::class, 'exportar'], $rolesDir);

$router->get('/directivo/comunicados', [DirectivoComunicadosPresenter::class, 'index'], $rolesDir);
$router->post('/directivo/comunicados/crear', [DirectivoComunicadosPresenter::class, 'crear'], $rolesDir);
$router->post('/directivo/comunicados/editar', [DirectivoComunicadosPresenter::class, 'editar'], $rolesDir);
$router->post('/directivo/comunicados/estado', [DirectivoComunicadosPresenter::class, 'cambiarEstado'], $rolesDir);
$router->post('/directivo/comunicados/baja-masiva', [DirectivoComunicadosPresenter::class, 'bajaMasiva'], $rolesDir);
$router->get('/directivo/comunicados/adjunto/{id}', [DirectivoComunicadosPresenter::class, 'descargarAdjunto'], $rolesDir);
$router->get('/directivo/comunicados/exportar', [DirectivoComunicadosPresenter::class, 'exportar'], $rolesDir);

$router->get('/directivo/reportes', [DirectivoReportesPresenter::class, 'index'], $rolesDir);
$router->get('/directivo/reportes/exportar', [DirectivoReportesPresenter::class, 'exportar'], $rolesDir);

$router->get('/directivo/configuracion', [DirectivoConfiguracionPresenter::class, 'index'], ['directivo']);
$router->post('/directivo/configuracion/guardar', [DirectivoConfiguracionPresenter::class, 'guardar'], ['directivo']);
$router->post('/directivo/configuracion/respaldo', [DirectivoConfiguracionPresenter::class, 'generarRespaldo'], ['directivo']);
$router->get('/directivo/configuracion/respaldo/descargar/{id}', [DirectivoConfiguracionPresenter::class, 'descargarRespaldo'], ['directivo']);
$router->post('/directivo/configuracion/restaurar', [DirectivoConfiguracionPresenter::class, 'restaurar'], ['directivo']);

$router->get('/directivo/alertas', [DirectivoPresenter::class, 'alertas'], $rolesDir);
$router->post('/directivo/alertas/leer', [DirectivoPresenter::class, 'marcarAlertaLeida'],$rolesDir);
$router->post('/directivo/alertas/leer-todas', [DirectivoPresenter::class, 'marcarTodasAlertasLeidas'],$rolesDir);

$router->get('/directivo/usuarios/exportar-pdf', [DirectivoUsuariosPresenter::class, 'exportarPdf'], $rolesDir);
$router->get('/directivo/ciclos/exportar-pdf', [DirectivoCiclosPresenter::class, 'exportarPdf'], $rolesDir);
$router->get('/directivo/materias-grupos/exportar-pdf', [DirectivoMateriasPresenter::class, 'exportarPdf'], $rolesDir);
$router->get('/directivo/proyectos/exportar-pdf', [DirectivoProyectosPresenter::class, 'exportarPdf'], $rolesDir);
$router->get('/directivo/comunicados/exportar-pdf', [DirectivoComunicadosPresenter::class, 'exportarPdf'], $rolesDir);
$router->get('/directivo/reportes/exportar-pdf', [DirectivoReportesPresenter::class, 'exportarPdf'], $rolesDir);

$router->get('/docente/dashboard', [DocentePresenter::class, 'dashboard'], ['docente']);
$router->get('/docente/clase/{id}', [DocentePresenter::class, 'clase'], ['docente']);
$router->post('/docente/evaluar', [DocentePresenter::class, 'evaluarHito'], ['docente']);
$router->post('/docente/notificaciones/leer-todas', [DocentePresenter::class, 'marcarNotificacionesLeidas'], ['docente']);

$router->get('/docente/revision', [DocenteGestionPresenter::class, 'filaRevision'], ['docente']);
$router->get('/docente/proyectos', [DocenteGestionPresenter::class, 'proyectos'], ['docente']);
$router->get('/docente/historial', [DocenteGestionPresenter::class, 'historial'], ['docente']);
$router->get('/docente/notificaciones', [DocenteGestionPresenter::class, 'notificaciones'], ['docente']);
$router->post('/docente/notificaciones/leer', [DocenteGestionPresenter::class, 'marcarNotificacionLeida'], ['docente']);
$router->get('/docente/configuracion', [DocenteGestionPresenter::class, 'configuracion'], ['docente']);
$router->post('/docente/configuracion/perfil', [DocenteGestionPresenter::class, 'guardarPerfil'], ['docente']);
$router->post('/docente/configuracion/password', [DocenteGestionPresenter::class, 'guardarPassword'], ['docente']);
$router->post('/docente/configuracion/notificaciones', [DocenteGestionPresenter::class, 'guardarPreferencias'], ['docente']);

$router->get('/alumno/dashboard', [AlumnoPresenter::class, 'dashboard'], ['alumno']);
$router->get('/alumno/clase/{id}', [AlumnoPresenter::class, 'clase'], ['alumno']);
$router->get('/alumno/proyectos', [AlumnoPresenter::class, 'proyectos'], ['alumno']);
$router->post('/alumno/notificaciones/leer-todas', [AlumnoPresenter::class, 'marcarNotificacionesLeidas'], ['alumno']);

$router->get('/alumno/historial', [AlumnoGestionPresenter::class, 'historial'], ['alumno']);
$router->get('/alumno/insignias', [AlumnoGestionPresenter::class, 'insignias'], ['alumno']);
$router->get('/alumno/notificaciones', [AlumnoGestionPresenter::class, 'notificaciones'], ['alumno']);
$router->post('/alumno/notificaciones/leer', [AlumnoGestionPresenter::class, 'marcarNotificacionLeida'], ['alumno']);
$router->get('/alumno/configuracion', [AlumnoGestionPresenter::class, 'configuracion'], ['alumno']);
$router->post('/alumno/configuracion/perfil', [AlumnoGestionPresenter::class, 'guardarPerfil'], ['alumno']);
$router->post('/alumno/configuracion/password', [AlumnoGestionPresenter::class, 'guardarPassword'], ['alumno']);

$router->get('/tutor/dashboard', [TutorPresenter::class, 'dashboard'], ['tutor']);
$router->get('/tutor/proyectos', [TutorPresenter::class, 'proyectos'], ['tutor']);
$router->post('/tutor/confirmar-enterado', [TutorPresenter::class, 'confirmarEnterado'], ['tutor']);
$router->post('/tutor/notificaciones/leer-todas', [TutorPresenter::class, 'marcarNotificacionesLeidas'], ['tutor']);

$router->get('/tutor/historial', [TutorGestionPresenter::class, 'historial'], ['tutor']);
$router->get('/tutor/notificaciones', [TutorGestionPresenter::class, 'notificaciones'], ['tutor']);
$router->post('/tutor/notificaciones/leer', [TutorGestionPresenter::class, 'marcarNotificacionLeida'], ['tutor']);
$router->get('/tutor/configuracion', [TutorGestionPresenter::class, 'configuracion'], ['tutor']);
$router->post('/tutor/configuracion/perfil', [TutorGestionPresenter::class, 'guardarPerfil'], ['tutor']);
$router->post('/tutor/configuracion/password', [TutorGestionPresenter::class, 'guardarPassword'], ['tutor']);

$router->get('/recuperar-acceso', [AuthPresenter::class, 'mostrarRecuperar']);
$router->post('/recuperar-acceso', [AuthPresenter::class, 'enviarRecuperacion']);
$router->get('/restablecer-password', [AuthPresenter::class, 'mostrarRestablecer']);
$router->post('/restablecer-password', [AuthPresenter::class, 'procesarRestablecer']);

$todosRoles = ['directivo', 'coordinacion_academica', 'docente', 'alumno', 'tutor'];

$router->get('/cambiar-password-obligatorio', [AuthPresenter::class, 'mostrarCambioObligatorio'],$todosRoles);
$router->post('/cambiar-password-obligatorio', [AuthPresenter::class, 'procesarCambioObligatorio'],$todosRoles);
$router->post('/api/preferencias/tema', [AuthPresenter::class, 'guardarTemaOscuro'],$todosRoles);

$router->post('/directivo/alertas/escanear', [DirectivoPresenter::class, 'escanearAlertas'],$rolesDir);
$router->post('/directivo/alertas/estado', [DirectivoPresenter::class, 'cambiarEstadoAlerta'],$rolesDir);

$router->get('/alumno/personaje', [AlumnoPersonajePresenter::class, 'index'], ['alumno']);
$router->post('/alumno/personaje/especie', [AlumnoPersonajePresenter::class, 'cambiarEspecie'], ['alumno']);
$router->post('/alumno/personaje/elegir-traje', [AlumnoPersonajePresenter::class, 'elegirTraje'], ['alumno']);
$router->post('/alumno/personaje/equipar', [AlumnoPersonajePresenter::class, 'equipar'], ['alumno']);
$router->post('/alumno/personaje/reclamar-evento', [AlumnoPersonajePresenter::class, 'reclamarEvento'], ['alumno']);

$router->post('/alumno/insignias/visibilidad', [AlumnoGestionPresenter::class, 'alternarVisibilidadInsignia'], ['alumno']);

$router->get('/docente/equipos', [DocenteEquiposPresenter::class, 'index'], ['docente']);
$router->post('/docente/equipos/crear', [DocenteEquiposPresenter::class, 'crear'], ['docente']);
$router->post('/docente/equipos/agregar-miembro', [DocenteEquiposPresenter::class, 'agregarMiembro'], ['docente']);
$router->post('/docente/equipos/quitar-miembro', [DocenteEquiposPresenter::class, 'quitarMiembro'], ['docente']);
$router->post('/docente/equipos/lider', [DocenteEquiposPresenter::class, 'designarLider'], ['docente']);
$router->post('/docente/equipos/desactivar', [DocenteEquiposPresenter::class, 'desactivar'], ['docente']);

$router->get('/docente/rubricas', [DocenteRubricasPresenter::class, 'index'], ['docente']);
$router->post('/docente/rubricas/crear', [DocenteRubricasPresenter::class, 'crear'], ['docente']);
$router->post('/docente/rubricas/desactivar', [DocenteRubricasPresenter::class, 'desactivar'], ['docente']);

$router->get('/docente/participacion', [DocenteParticipacionPresenter::class, 'index'], ['docente']);
$router->post('/docente/participacion/registrar', [DocenteParticipacionPresenter::class, 'registrar'], ['docente']);

$router->post('/alumno/insignias/canjear', [AlumnoGestionPresenter::class, 'solicitarCanje'], ['alumno']);

$router->get('/directivo/gamificacion', [DirectivoGamificacionPresenter::class, 'index'], $rolesDir);
$router->post('/directivo/gamificacion/canjes/resolver', [DirectivoGamificacionPresenter::class, 'resolverCanje'], $rolesDir);
$router->post('/directivo/gamificacion/insignias/crear', [DirectivoGamificacionPresenter::class, 'crearInsignia'], $rolesDir);
$router->post('/directivo/gamificacion/insignias/editar', [DirectivoGamificacionPresenter::class, 'actualizarInsignia'], $rolesDir);
$router->post('/directivo/gamificacion/insignias/estado', [DirectivoGamificacionPresenter::class, 'cambiarEstadoInsignia'], $rolesDir);
$router->post('/directivo/gamificacion/eventos/crear', [DirectivoGamificacionPresenter::class, 'crearEvento'], $rolesDir);
$router->post('/directivo/gamificacion/eventos/editar', [DirectivoGamificacionPresenter::class, 'actualizarEvento'], $rolesDir);
$router->post('/directivo/gamificacion/eventos/estado', [DirectivoGamificacionPresenter::class, 'cambiarEstadoEvento'], $rolesDir);
$router->post('/directivo/gamificacion/niveles/crear', [DirectivoGamificacionPresenter::class, 'crearNivel'], $rolesDir);
$router->post('/directivo/gamificacion/niveles/editar', [DirectivoGamificacionPresenter::class, 'actualizarNivel'], $rolesDir);
$router->post('/directivo/gamificacion/niveles/estado', [DirectivoGamificacionPresenter::class, 'cambiarEstadoNivel'], $rolesDir);

$router->get('/directivo/administradores', [DirectivoAdministradoresPresenter::class, 'index'], ['directivo']);
$router->post('/directivo/administradores/crear', [DirectivoAdministradoresPresenter::class, 'crear'], ['directivo']);
$router->post('/directivo/administradores/editar', [DirectivoAdministradoresPresenter::class, 'editar'], ['directivo']);
$router->post('/directivo/administradores/estado', [DirectivoAdministradoresPresenter::class, 'cambiarEstado'], ['directivo']);
$router->get('/directivo/administradores/exportar', [DirectivoAdministradoresPresenter::class, 'exportar'], ['directivo']);
$router->get('/directivo/administradores/exportar-pdf', [DirectivoAdministradoresPresenter::class, 'exportarPdf'], ['directivo']);

$router->get('/comunicados/adjunto/{id}', [DirectivoComunicadosPresenter::class, 'descargarAdjunto'], $todosRoles);

$router->get('/directivo/bitacora', [DirectivoBitacoraPresenter::class, 'index'], ['directivo']);
$router->get('/directivo/bitacora/exportar', [DirectivoBitacoraPresenter::class, 'exportar'], ['directivo']);
$router->get('/directivo/bitacora/exportar-pdf', [DirectivoBitacoraPresenter::class, 'exportarPdf'], ['directivo']);

$router->get('/docente/canjes', [DocenteCanjesPresenter::class, 'index'], ['docente']);
$router->post('/docente/canjes/resolver', [DocenteCanjesPresenter::class, 'resolver'], ['docente']);

$router->get('/perfil/alumno/{id}', [PerfilPublicoPresenter::class, 'verAlumno'], $todosRoles);
$router->get('/alumno/salon-fama', [PerfilPublicoPresenter::class, 'salonFama'], ['alumno']);

$router->post('/alumno/personaje/comprar', [AlumnoPersonajePresenter::class, 'comprarItem'], ['alumno']);
$router->post('/alumno/personaje/comprar-escudo', [AlumnoPersonajePresenter::class, 'comprarEscudo'], ['alumno']);
$router->post('/alumno/personaje/titulo', [AlumnoPersonajePresenter::class, 'cambiarTitulo'], ['alumno']);

$router->get('/alumno/cuaderno', [AlumnoZonaInteractivaPresenter::class, 'cuaderno'], ['alumno']);
$router->post('/alumno/cuaderno/guardar', [AlumnoZonaInteractivaPresenter::class, 'guardarCuaderno'], ['alumno']);
$router->get('/alumno/minijuegos', [AlumnoZonaInteractivaPresenter::class, 'minijuegos'], ['alumno']);
$router->post('/alumno/minijuegos/iniciar', [AlumnoZonaInteractivaPresenter::class, 'iniciarPartida'], ['alumno']);
$router->post('/alumno/minijuegos/finalizar', [AlumnoZonaInteractivaPresenter::class, 'finalizarPartida'], ['alumno']);

$router->dispatch();
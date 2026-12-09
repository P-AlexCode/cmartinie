<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DirectivoGamificacionModel;
use App\Models\DirectivoModel;
use Throwable;

class DirectivoGamificacionPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoGamificacionModel $gamModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->gamModel       = new DirectivoGamificacionModel();
    }

    public function index(): void
    {
        $tab = (string)($_GET['tab'] ?? 'canjes');
        if (!in_array($tab, ['canjes', 'insignias', 'eventos', 'niveles'], true)) {
            $tab = 'canjes';
        }

        $base      = $this->datosBaseLayout('gamificacion', 'Gamificación y Canjes - Colegio Martinie', 'GAMIFICACIÓN Y RECOMPENSAS');
        $canjes    = $this->gamModel->obtenerCanjes();
        $insignias = $this->gamModel->obtenerInsignias();
        $eventos   = $this->gamModel->obtenerEventosTemporada();
        $niveles   = $this->gamModel->obtenerNiveles();

        $pendientesCanje = count(array_filter($canjes, fn($c) => $c['estado'] === 'solicitado'));

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/gamificacion', array_merge($base, [
            'tabActivo'       => $tab,
            'canjes'          => $canjes,
            'pendientesCanje' => $pendientesCanje,
            'insignias'       => $insignias,
            'eventos'         => $eventos,
            'niveles'         => $niveles,
            'flashExito'      => $flashExito,
            'flashError'      => $flashError,
        ]), 'directivo');
    }

    public function resolverCanje(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('canjes', null, 'La sesión del formulario expiró.');
        }

        $canjeId = (int)($_POST['canje_id'] ?? 0);
        $estado  = (string)($_POST['estado'] ?? '');
        $actorId = (int)($_SESSION['usuario']['id'] ?? 0);

        try {
            $this->gamModel->resolverCanje($canjeId, $estado, $actorId, Security::clientIp());
            $msg = $estado === 'aplicado'
                ? 'Canje aprobado y aplicado correctamente. Se notificó al estudiante.'
                : 'Solicitud de canje marcada como rechazada.';
            $this->redirigir('canjes', $msg);
        } catch (Throwable $e) {
            $this->redirigir($tab, null, Security::mensajeSeguro($e, __METHOD__, 'No se pudieron guardar los cambios de gamificación.'));
        }
    }

    public function actualizarInsignia(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('insignias', null, 'Token de seguridad inválido.');
        }

        $id      = (int)($_POST['insignia_id'] ?? 0);
        $nombre  = trim((string)($_POST['nombre'] ?? ''));
        $desc    = trim((string)($_POST['descripcion'] ?? ''));
        $ben     = trim((string)($_POST['beneficio_texto'] ?? ''));
        $regla   = trim((string)($_POST['regla_texto'] ?? ''));
        $meta    = (int)($_POST['valor_meta'] ?? 1);
        $xp      = (int)($_POST['xp_extra'] ?? 0);
        $actorId = (int)($_SESSION['usuario']['id'] ?? 0);

        if ($id <= 0 || $nombre === '' || $ben === '') {
            $this->redirigir('insignias', null, 'Completa el nombre y el beneficio de la insignia.');
        }

        try {
            $this->gamModel->actualizarInsignia($id, [
                'nombre'          => $nombre,
                'descripcion'     => $desc,
                'beneficio_texto' => $ben,
                'regla_texto'     => $regla,
                'valor_meta'      => $meta,
                'xp_extra'        => $xp,
            ], $actorId, Security::clientIp());

            $this->redirigir('insignias', "Reglas de la insignia \"{$nombre}\" actualizadas correctamente.");
        } catch (Throwable $e) {
            $this->redirigir($tab, null, Security::mensajeSeguro($e, __METHOD__, 'No se pudieron guardar los cambios de gamificación.'));
        }
    }

    public function cambiarEstadoInsignia(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('insignias', null, 'Token inválido.');
        }

        $id      = (int)($_POST['insignia_id'] ?? 0);
        $actorId = (int)($_SESSION['usuario']['id'] ?? 0);

        try {
            $nuevo = $this->gamModel->alternarEstadoInsignia($id, $actorId, Security::clientIp());
            $this->redirigir('insignias', $nuevo === 1 ? 'Insignia reactivada.' : 'Insignia desactivada.');
        } catch (Throwable $e) {
            $this->redirigir($tab, null, Security::mensajeSeguro($e, __METHOD__, 'No se pudieron guardar los cambios de gamificación.'));
        }
    }

    public function actualizarEvento(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('eventos', null, 'Token inválido.');
        }

        $id      = (int)($_POST['evento_id'] ?? 0);
        $nombre  = trim((string)($_POST['nombre'] ?? ''));
        $actorId = (int)($_SESSION['usuario']['id'] ?? 0);

        if ($id <= 0 || $nombre === '') {
            $this->redirigir('eventos', null, 'El nombre del evento es obligatorio.');
        }

        try {
            $this->gamModel->actualizarEventoTemporada($id, [
                'nombre'        => $nombre,
                'descripcion'   => trim((string)($_POST['descripcion'] ?? '')),
                'mes_inicio'    => (int)($_POST['mes_inicio'] ?? 1),
                'dia_inicio'    => (int)($_POST['dia_inicio'] ?? 1),
                'mes_fin'       => (int)($_POST['mes_fin'] ?? 1),
                'dia_fin'       => (int)($_POST['dia_fin'] ?? 15),
                'criterio_meta' => (int)($_POST['criterio_meta'] ?? 1),
                'color_hex'     => trim((string)($_POST['color_hex'] ?? '#0284C7')),
                'activo'        => isset($_POST['activo']) ? 1 : 0,
            ], $actorId, Security::clientIp());

            $this->redirigir('eventos', "Evento \"{$nombre}\" actualizado correctamente.");
        } catch (Throwable $e) {
            $this->redirigir($tab, null, Security::mensajeSeguro($e, __METHOD__, 'No se pudieron guardar los cambios de gamificación.'));
        }
    }

    public function actualizarNivel(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('niveles', null, 'Token inválido.');
        }

        $id      = (int)($_POST['nivel_id'] ?? 0);
        $titulo  = trim((string)($_POST['titulo'] ?? ''));
        $xpMin   = (int)($_POST['xp_minimo'] ?? 0);
        $actorId = (int)($_SESSION['usuario']['id'] ?? 0);

        if ($id <= 0 || $titulo === '') {
            $this->redirigir('niveles', null, 'El título del nivel es obligatorio.');
        }

        try {
            $this->gamModel->actualizarNivel($id, $titulo, $xpMin, $actorId, Security::clientIp());
            $this->redirigir('niveles', 'Nivel de gamificación actualizado correctamente.');
        } catch (Throwable $e) {
            $this->redirigir($tab, null, Security::mensajeSeguro($e, __METHOD__, 'No se pudieron guardar los cambios de gamificación.'));
        }
    }

    private function redirigir(string $tab, ?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) $_SESSION['flash_exito'] = $exito;
        if ($error !== null) $_SESSION['flash_error'] = $error;
        header('Location: /directivo/gamificacion?tab=' . urlencode($tab));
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
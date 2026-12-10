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
    private const CRITERIOS_PERMITIDOS = [
        'primera_entrega_tiempo',
        'arranque_estrategico',
        'primer_proyecto_completo',
        'racha_entregas',
        'racha_estrategico',
        'fases_destacadas_acumuladas',
        'fases_intermedias_sin_error',
        'cierres_estrategicos',
        'sinergia_transversal',
        'resiliencia_correccion',
        'defensa_final_todos',
        'leyenda_nivel_y_avance',
        'evento_temporada',
        'lider_equipo',
        'xp_acumulado',
        'hitos_aprobados_total',
        'participaciones_destacadas',
        'manual',
    ];

    private const EMBLEMAS_PERMITIDOS = [
        'emblem-bronze',
        'emblem-target',
        'emblem-pioneer',
        'emblem-fire',
        'emblem-diamond',
        'emblem-owl',
        'emblem-math',
        'emblem-globe',
        'emblem-synergy',
        'emblem-shield',
        'emblem-rocket',
        'emblem-crown',
    ];

    private DirectivoModel $directivoModel;
    private DirectivoGamificacionModel $gamModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->gamModel       = new DirectivoGamificacionModel();
    }

    public function index(): void
    {
        $tab = (string)($_GET['tab'] ?? 'insignias');
        if (!in_array($tab, ['canjes', 'insignias', 'eventos', 'niveles'], true)) {
            $tab = 'insignias';
        }

        $q       = trim((string)($_GET['q'] ?? ''));
        $estadoF = (string)($_GET['estado'] ?? 'todos');
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 10;

        $base           = $this->datosBaseLayout('gamificacion', 'Gamificación y Recompensas - Colegio Martinie', 'GAMIFICACIÓN Y RECOMPENSAS');
        $canjesAll      = $this->gamModel->obtenerCanjes();
        $insigniasAll   = $this->gamModel->obtenerInsignias();
        $eventosAll     = $this->gamModel->obtenerEventosTemporada();
        $nivelesAll     = $this->gamModel->obtenerNiveles();
        $catalogoTrajes = $this->gamModel->obtenerCatalogoTrajesMaestro();

        $pendientesCanje = count(array_filter($canjesAll, fn($c) => $c['estado'] === 'solicitado'));

        // Filtrado y paginacion para la pestana activa
        $canjesPag    = $this->paginarLista($this->filtrarCanjes($canjesAll, $q, $estadoF), $tab === 'canjes' ? $page : 1, $perPage);
        $insigniasPag = $this->paginarLista($this->filtrarActivosTexto($insigniasAll, $q, $estadoF, ['nombre', 'descripcion', 'beneficio_texto', 'regla_texto']), $tab === 'insignias' ? $page : 1, $perPage);
        $eventosPag   = $this->paginarLista($this->filtrarActivosTexto($eventosAll, $q, $estadoF, ['nombre', 'descripcion', 'insignia_nombre']), $tab === 'eventos' ? $page : 1, $perPage);

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/gamificacion', array_merge($base, [
            'tabActivo'       => $tab,
            'filtroQ'         => $q,
            'filtroEstado'    => $estadoF,
            'canjes'          => $canjesPag['items'],
            'canjesPag'       => $canjesPag,
            'totalCanjes'     => count($canjesAll),
            'pendientesCanje' => $pendientesCanje,
            'insignias'       => $insigniasPag['items'],
            'insigniasPag'    => $insigniasPag,
            'totalInsignias'  => count($insigniasAll),
            'eventos'         => $eventosPag['items'],
            'eventosPag'      => $eventosPag,
            'totalEventos'    => count($eventosAll),
            'niveles'         => $nivelesAll,
            'catalogoTrajes'  => $catalogoTrajes,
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
            $this->redirigir('canjes', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo procesar la solicitud de canje.'));
        }
    }

    public function crearInsignia(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('insignias', null, 'Token de seguridad inválido.');
        }

        $payload = $this->extraerPayloadInsignia();
        if ($payload['nombre'] === '' || $payload['beneficio_texto'] === '') {
            $this->redirigir('insignias', null, 'El nombre y el beneficio de la insignia son obligatorios.');
        }

        try {
            $this->gamModel->crearInsignia($payload, (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());
            $this->redirigir('insignias', "Insignia \"{$payload['nombre']}\" creada y agregada al catálogo.");
        } catch (Throwable $e) {
            $this->redirigir('insignias', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo crear la insignia.'));
        }
    }

    public function actualizarInsignia(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('insignias', null, 'Token de seguridad inválido.');
        }

        $id      = (int)($_POST['insignia_id'] ?? 0);
        $payload = $this->extraerPayloadInsignia();

        if ($id <= 0 || $payload['nombre'] === '' || $payload['beneficio_texto'] === '') {
            $this->redirigir('insignias', null, 'Completa el nombre y el beneficio de la insignia.');
        }

        try {
            $this->gamModel->actualizarInsignia($id, $payload, (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());
            $this->redirigir('insignias', "Insignia \"{$payload['nombre']}\" actualizada correctamente.");
        } catch (Throwable $e) {
            $this->redirigir('insignias', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar la insignia.'));
        }
    }

    public function cambiarEstadoInsignia(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('insignias', null, 'Token inválido.');
        }

        $id = (int)($_POST['insignia_id'] ?? 0);
        try {
            $nuevo = $this->gamModel->alternarEstadoInsignia($id, (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());
            $this->redirigir('insignias', $nuevo === 1 ? 'Insignia reactivada.' : 'Insignia desactivada.');
        } catch (Throwable $e) {
            $this->redirigir('insignias', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo cambiar el estado de la insignia.'));
        }
    }

    public function crearEvento(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('eventos', null, 'Token inválido.');
        }

        $nombre = trim((string)($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            $this->redirigir('eventos', null, 'El nombre del evento especial es obligatorio.');
        }

        $ctipo = (string)($_POST['criterio_tipo'] ?? 'evaluacion_o_actividad');
        if (!in_array($ctipo, ['actividad_en_periodo', 'evaluacion_en_periodo', 'evaluacion_o_actividad'], true)) {
            $ctipo = 'evaluacion_o_actividad';
        }
        $css = (string)($_POST['emblema_css'] ?? 'emblem-crown');
        if (!in_array($css, self::EMBLEMAS_PERMITIDOS, true)) {
            $css = 'emblem-crown';
        }

        try {
            $this->gamModel->crearEventoTemporada([
                'nombre'          => $nombre,
                'descripcion'     => trim((string)($_POST['descripcion'] ?? '')),
                'mes_inicio'      => (int)($_POST['mes_inicio'] ?? 1),
                'dia_inicio'      => (int)($_POST['dia_inicio'] ?? 1),
                'mes_fin'         => (int)($_POST['mes_fin'] ?? 1),
                'dia_fin'         => (int)($_POST['dia_fin'] ?? 15),
                'criterio_tipo'   => $ctipo,
                'criterio_meta'   => (int)($_POST['criterio_meta'] ?? 1),
                'color_hex'       => trim((string)($_POST['color_hex'] ?? '#0284C7')),
                'insignia_nombre' => trim((string)($_POST['insignia_nombre'] ?? '')),
                'beneficio_texto' => trim((string)($_POST['beneficio_texto'] ?? '')),
                'xp_extra'        => (int)($_POST['xp_extra'] ?? 100),
                'emblema_css'     => $css,
                'trajes_ids'      => is_array($_POST['trajes_ids'] ?? null) ? $_POST['trajes_ids'] : [],
            ], (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());

            $this->redirigir('eventos', "Evento especial \"{$nombre}\" creado con su insignia y recompensas.");
        } catch (Throwable $e) {
            $this->redirigir('eventos', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo crear el evento especial.'));
        }
    }

    public function actualizarEvento(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('eventos', null, 'Token inválido.');
        }

        $id     = (int)($_POST['evento_id'] ?? 0);
        $nombre = trim((string)($_POST['nombre'] ?? ''));

        if ($id <= 0 || $nombre === '') {
            $this->redirigir('eventos', null, 'El nombre del evento es obligatorio.');
        }

        $ctipo = (string)($_POST['criterio_tipo'] ?? 'evaluacion_o_actividad');
        if (!in_array($ctipo, ['actividad_en_periodo', 'evaluacion_en_periodo', 'evaluacion_o_actividad'], true)) {
            $ctipo = 'evaluacion_o_actividad';
        }

        try {
            $this->gamModel->actualizarEventoTemporada($id, [
                'nombre'        => $nombre,
                'descripcion'   => trim((string)($_POST['descripcion'] ?? '')),
                'mes_inicio'    => (int)($_POST['mes_inicio'] ?? 1),
                'dia_inicio'    => (int)($_POST['dia_inicio'] ?? 1),
                'mes_fin'       => (int)($_POST['mes_fin'] ?? 1),
                'dia_fin'       => (int)($_POST['dia_fin'] ?? 15),
                'criterio_tipo' => $ctipo,
                'criterio_meta' => (int)($_POST['criterio_meta'] ?? 1),
                'xp_extra'      => (int)($_POST['xp_extra'] ?? 100),
                'color_hex'     => trim((string)($_POST['color_hex'] ?? '#0284C7')),
                'activo'        => isset($_POST['activo']) ? 1 : 0,
                'trajes_ids'    => is_array($_POST['trajes_ids'] ?? null) ? $_POST['trajes_ids'] : [],
            ], (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());

            $this->redirigir('eventos', "Evento \"{$nombre}\" actualizado correctamente.");
        } catch (Throwable $e) {
            $this->redirigir('eventos', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el evento especial.'));
        }
    }

    public function cambiarEstadoEvento(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('eventos', null, 'Token inválido.');
        }

        $id = (int)($_POST['evento_id'] ?? 0);
        try {
            $nuevo = $this->gamModel->alternarEstadoEvento($id, (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());
            $this->redirigir('eventos', $nuevo === 1 ? 'Evento reactivado.' : 'Evento desactivado.');
        } catch (Throwable $e) {
            $this->redirigir('eventos', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el estado del evento.'));
        }
    }

    public function crearNivel(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('niveles', null, 'Token inválido.');
        }

        $num    = (int)($_POST['numero_nivel'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $xpMin  = (int)($_POST['xp_minimo'] ?? 0);

        if ($num <= 0 || $titulo === '') {
            $this->redirigir('niveles', null, 'Indica el número y el título del nuevo nivel.');
        }

        try {
            $this->gamModel->crearNivel($num, $titulo, $xpMin, (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());
            $this->redirigir('niveles', "Nivel {$num} ({$titulo}) agregado correctamente.");
        } catch (Throwable $e) {
            $this->redirigir('niveles', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo crear el nivel.'));
        }
    }

    public function actualizarNivel(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('niveles', null, 'Token inválido.');
        }

        $id     = (int)($_POST['nivel_id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $xpMin  = (int)($_POST['xp_minimo'] ?? 0);

        if ($id <= 0 || $titulo === '') {
            $this->redirigir('niveles', null, 'El título del nivel es obligatorio.');
        }

        try {
            $this->gamModel->actualizarNivel($id, $titulo, $xpMin, (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());
            $this->redirigir('niveles', 'Nivel de gamificación actualizado y rangos recalculados.');
        } catch (Throwable $e) {
            $this->redirigir('niveles', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el nivel.'));
        }
    }

    public function cambiarEstadoNivel(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('niveles', null, 'Token inválido.');
        }

        $id = (int)($_POST['nivel_id'] ?? 0);
        try {
            $nuevo = $this->gamModel->alternarEstadoNivel($id, (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());
            $this->redirigir('niveles', $nuevo === 1 ? 'Nivel reactivado.' : 'Nivel desactivado.');
        } catch (Throwable $e) {
            $this->redirigir('niveles', null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo actualizar el estado del nivel.'));
        }
    }

    private function extraerPayloadInsignia(): array
    {
        $crit = (string)($_POST['tipo_criterio'] ?? 'manual');
        if (!in_array($crit, self::CRITERIOS_PERMITIDOS, true)) {
            $crit = 'manual';
        }
        $css = (string)($_POST['emblema_css'] ?? 'emblem-bronze');
        if (!in_array($css, self::EMBLEMAS_PERMITIDOS, true)) {
            $css = 'emblem-bronze';
        }

        return [
            'nombre'          => trim((string)($_POST['nombre'] ?? '')),
            'descripcion'     => trim((string)($_POST['descripcion'] ?? '')),
            'beneficio_texto' => trim((string)($_POST['beneficio_texto'] ?? '')),
            'regla_texto'     => trim((string)($_POST['regla_texto'] ?? '')),
            'tipo_criterio'   => $crit,
            'valor_meta'      => max(1, (int)($_POST['valor_meta'] ?? 1)),
            'xp_extra'        => max(0, min(5000, (int)($_POST['xp_extra'] ?? 0))),
            'emblema_css'     => $css,
            'trajes_ids'      => is_array($_POST['trajes_ids'] ?? null) ? $_POST['trajes_ids'] : [],
        ];
    }

    private function filtrarCanjes(array $rows, string $q, string $estadoF): array
    {
        $qLow = mb_strtolower($q);
        return array_values(array_filter($rows, function (array $r) use ($qLow, $estadoF): bool {
            if ($estadoF !== 'todos' && (string)$r['estado'] !== $estadoF) {
                return false;
            }
            if ($qLow === '') {
                return true;
            }
            $haystack = mb_strtolower(
                ($r['alumno_nombre'] ?? '') . ' ' . ($r['matricula'] ?? '') . ' ' .
                ($r['insignia_nombre'] ?? '') . ' ' . ($r['beneficio_texto'] ?? '') . ' ' .
                ($r['materia_nombre'] ?? '') . ' ' . ($r['docente_materia_nombre'] ?? '')
            );
            return str_contains($haystack, $qLow);
        }));
    }

    private function filtrarActivosTexto(array $rows, string $q, string $estadoF, array $campos): array
    {
        $qLow = mb_strtolower($q);
        return array_values(array_filter($rows, function (array $r) use ($qLow, $estadoF, $campos): bool {
            if ($estadoF === 'activos' && (int)$r['activo'] !== 1) {
                return false;
            }
            if ($estadoF === 'inactivos' && (int)$r['activo'] !== 0) {
                return false;
            }
            if ($qLow === '') {
                return true;
            }
            $txt = '';
            foreach ($campos as $c) {
                $txt .= ' ' . (string)($r[$c] ?? '');
            }
            return str_contains(mb_strtolower($txt), $qLow);
        }));
    }

    private function paginarLista(array $items, int $page, int $perPage): array
    {
        $total      = count($items);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'items'       => array_slice($items, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    private function redirigir(string $tab, ?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /directivo/gamificacion?tab=' . urlencode($tab));
        exit;
    }

    private function datosBaseLayout(string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $alertasTopbarRaw = $this->directivoModel->obtenerAlertasTopbar(5);
        $alertasTopbar    = [];
        $meses            = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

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
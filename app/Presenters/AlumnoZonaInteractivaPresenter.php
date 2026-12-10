<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\AguilaAvatar;
use App\Core\Security;
use App\Core\View;
use App\Models\AlumnoModel;
use App\Models\AlumnoZonaInteractivaModel;
use Throwable;

class AlumnoZonaInteractivaPresenter
{
    private AlumnoModel $alumnoModel;
    private AlumnoZonaInteractivaModel $zonaModel;

    public function __construct()
    {
        $this->alumnoModel = new AlumnoModel();
        $this->zonaModel   = new AlumnoZonaInteractivaModel();
    }

    public function cuaderno(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'cuaderno', 'Mi Cuaderno ABP - Colegio Martinie', 'CUADERNO DE STICKERS ABP');

        $cuaderno = $this->zonaModel->obtenerCuaderno($alumnoId);
        $stickers = $this->zonaModel->obtenerCatalogoStickers($alumnoId);

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('alumno/cuaderno', array_merge($base, [
            'cuaderno'      => $cuaderno,
            'stickers'      => $stickers,
            'temasPasta'    => AlumnoZonaInteractivaModel::TEMAS_PASTA,
            'maxStickers'   => AlumnoZonaInteractivaModel::MAX_STICKERS_PORTADA,
            'alumnoId'      => $alumnoId,
            'flashExito'    => $flashExito,
            'flashError'    => $flashError,
        ]), 'alumno');
    }

    public function guardarCuaderno(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'La sesión del formulario expiró.';
            header('Location: /alumno/cuaderno');
            exit;
        }

        $alumnoId    = (int)($_SESSION['usuario']['id'] ?? 0);
        $titulo      = trim((string)($_POST['titulo'] ?? 'Mi Cuaderno ABP'));
        $temaPasta   = trim((string)($_POST['tema_pasta'] ?? 'azul_marino'));
        $stickersRaw = json_decode((string)($_POST['stickers_json'] ?? '[]'), true);

        if (!is_array($stickersRaw)) {
            $stickersRaw = [];
        }

        try {
            $this->zonaModel->guardarCuaderno($alumnoId, $titulo, $temaPasta, $stickersRaw, Security::clientIp());
            $_SESSION['flash_exito'] = 'Tu Cuaderno ABP fue guardado y ya es visible en tu perfil público.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = Security::mensajeSeguro($e, __METHOD__, 'No se pudo guardar tu cuaderno.');
        }

        header('Location: /alumno/cuaderno');
        exit;
    }

    public function minijuegos(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base     = $this->datosBaseLayout($alumnoId, 'minijuegos', 'Arcade del Águila - Colegio Martinie', 'ARCADE DEL ÁGUILA');

        $estadoArcade = $this->zonaModel->asegurarRecargaEnergiaDiaria($alumnoId);
        $stats        = $this->zonaModel->obtenerEstadisticasArcade($alumnoId);
        $especieClave = AguilaAvatar::normalizarEspecie($estadoArcade['avatar_clave'] ?? null);
        $paletaAguila = AguilaAvatar::ESPECIES[$especieClave] ?? AguilaAvatar::ESPECIES['aguila_real'];

        View::render('alumno/minijuegos', array_merge($base, [
            'estadoArcade' => $estadoArcade,
            'stats'        => $stats,
            'paletaAguila' => $paletaAguila,
            'alumnoId'     => $alumnoId,
        ]), 'alumno');
    }

    public function iniciarPartida(): void
    {
        $payload = $this->leerJsonBody();
        $token   = (string)($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

        if (!Security::verifyCsrf($token)) {
            $this->jsonResponse(['ok' => false, 'error' => 'Sesión de seguridad expirada. Recarga la página.'], 403);
        }

        $alumnoId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $juegoClave = trim((string)($payload['juego'] ?? ''));

        try {
            $energiaRestante = $this->zonaModel->consumirEnergiaParaPartida($alumnoId, $juegoClave);
            $partidaToken    = bin2hex(random_bytes(16));

            $_SESSION['minijuego_activo'] = [
                'token'      => $partidaToken,
                'juego'      => $juegoClave,
                'inicio_ts'  => time(),
                'consumido'  => false,
            ];

            $this->jsonResponse([
                'ok'               => true,
                'partida_token'    => $partidaToken,
                'energia_restante' => $energiaRestante,
            ]);
        } catch (Throwable $e) {
            $this->jsonResponse([
                'ok'    => false,
                'error' => Security::mensajeSeguro($e, __METHOD__, 'No se pudo iniciar la partida.'),
            ], 400);
        }
    }

    public function finalizarPartida(): void
    {
        $payload = $this->leerJsonBody();
        $token   = (string)($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

        if (!Security::verifyCsrf($token)) {
            $this->jsonResponse(['ok' => false, 'error' => 'Sesión de seguridad expirada.'], 403);
        }

        $alumnoId     = (int)($_SESSION['usuario']['id'] ?? 0);
        $juegoClave   = trim((string)($payload['juego'] ?? ''));
        $partidaToken = trim((string)($payload['partida_token'] ?? ''));
        $puntaje      = (int)($payload['puntaje'] ?? 0);

        $sesionJuego = $_SESSION['minijuego_activo'] ?? null;
        if (
            !is_array($sesionJuego)
            || !empty($sesionJuego['consumido'])
            || ($sesionJuego['juego'] ?? '') !== $juegoClave
            || !hash_equals((string)($sesionJuego['token'] ?? ''), $partidaToken)
        ) {
            $this->jsonResponse(['ok' => false, 'error' => 'La partida no es válida o ya fue registrada.'], 400);
        }

        $_SESSION['minijuego_activo']['consumido'] = true;

        try {
            $res = $this->zonaModel->registrarResultadoPartida($alumnoId, $juegoClave, $puntaje, Security::clientIp());
            $this->jsonResponse(array_merge(['ok' => true], $res));
        } catch (Throwable $e) {
            $this->jsonResponse([
                'ok'    => false,
                'error' => Security::mensajeSeguro($e, __METHOD__, 'No se pudo guardar el resultado de la partida.'),
            ], 400);
        }
    }

    private function leerJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && trim($raw) !== '') {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                return $dec;
            }
        }
        return $_POST;
    }

    private function jsonResponse(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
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
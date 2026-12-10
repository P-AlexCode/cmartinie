<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DocenteCanjesModel;
use App\Models\DocenteModel;
use Throwable;

class DocenteCanjesPresenter
{
    private DocenteModel $baseModel;
    private DocenteCanjesModel $canjesModel;

    public function __construct()
    {
        $this->baseModel   = new DocenteModel();
        $this->canjesModel = new DocenteCanjesModel();
    }

    public function index(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'canjes', 'Canjes de Beneficios - Colegio Martinie', 'CANJES DE BENEFICIOS');
        $cicloId   = isset($base['configColegio']['ciclo_actual_id']) && $base['configColegio']['ciclo_actual_id'] !== null
            ? (int)$base['configColegio']['ciclo_actual_id']
            : null;

        $canjes     = $this->canjesModel->obtenerCanjesDocente($docenteId, $cicloId);
        $pendientes = 0;
        $aplicados  = 0;
        $rechazados = 0;

        foreach ($canjes as $c) {
            if ($c['estado'] === 'solicitado' || $c['estado'] === 'disponible') {
                $pendientes++;
            } elseif ($c['estado'] === 'aplicado') {
                $aplicados++;
            } else {
                $rechazados++;
            }
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('docente/canjes', array_merge($base, [
            'canjes'     => $canjes,
            'pendientes' => $pendientes,
            'aplicados'  => $aplicados,
            'rechazados' => $rechazados,
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'docente');
    }

    public function resolver(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'La sesión del formulario expiró.';
            header('Location: /docente/canjes');
            exit;
        }

        $docenteId     = (int)($_SESSION['usuario']['id'] ?? 0);
        $docenteNombre = (string)($_SESSION['usuario']['nombre_completo'] ?? 'Docente');
        $canjeId       = (int)($_POST['canje_id'] ?? 0);
        $estado        = trim((string)($_POST['estado'] ?? ''));

        try {
            $this->canjesModel->resolverCanjeDocente($canjeId, $estado, $docenteId, $docenteNombre, Security::clientIp());
            $_SESSION['flash_exito'] = $estado === 'aplicado'
                ? 'Beneficio aprobado y aplicado correctamente. El estudiante fue notificado.'
                : 'Solicitud rechazada correctamente. El estudiante fue notificado.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = Security::mensajeSeguro($e, __METHOD__, 'No se pudo procesar la solicitud de canje.');
        }

        header('Location: /docente/canjes');
        exit;
    }

    private function datosBaseLayout(int $docenteId, string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $config  = $this->baseModel->obtenerConfiguracionColegio();
        $cicloId = isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;

        $clasesMenu   = $this->baseModel->obtenerClasesDocente($docenteId, $cicloId);
        $notifsRaw    = $this->baseModel->obtenerNotificacionesTopbar($docenteId, 5);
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
            'totalNotifsNoLeidas' => $this->baseModel->contarNotificacionesNoLeidas($docenteId),
            'csrf_token'          => Security::csrfToken(),
        ];
    }
}
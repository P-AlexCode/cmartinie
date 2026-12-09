<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DocenteModel;
use App\Models\DocenteRubricasModel;
use Throwable;

class DocenteRubricasPresenter
{
    private DocenteModel $docenteModel;
    private DocenteRubricasModel $rubricasModel;

    public function __construct()
    {
        $this->docenteModel  = new DocenteModel();
        $this->rubricasModel = new DocenteRubricasModel();
    }

    public function index(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'rubricas', 'Rúbricas Analíticas - Colegio Martinie', 'RÚBRICAS ANALÍTICAS ABP');
        $rubricas  = $this->rubricasModel->obtenerRubricasActivas();

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('docente/rubricas', array_merge($base, [
            'rubricas'   => $rubricas,
            'docenteId'  => $docenteId,
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'docente');
    }

    public function crear(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $docenteId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $titulo      = trim((string)($_POST['titulo'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));

        $nombres = is_array($_POST['crit_nombre'] ?? null) ? $_POST['crit_nombre'] : [];
        $pesos   = is_array($_POST['crit_peso'] ?? null) ? $_POST['crit_peso'] : [];
        $dPref   = is_array($_POST['desc_preformal'] ?? null) ? $_POST['desc_preformal'] : [];
        $dRecep  = is_array($_POST['desc_receptivo'] ?? null) ? $_POST['desc_receptivo'] : [];
        $dResol  = is_array($_POST['desc_resolutivo'] ?? null) ? $_POST['desc_resolutivo'] : [];
        $dAuto   = is_array($_POST['desc_autonomo'] ?? null) ? $_POST['desc_autonomo'] : [];
        $dEstr   = is_array($_POST['desc_estrategico'] ?? null) ? $_POST['desc_estrategico'] : [];

        $criterios = [];
        $total     = min(count($nombres), count($pesos));
        for ($i = 0; $i < $total; $i++) {
            $criterios[] = [
                'nombre'       => trim((string)$nombres[$i]),
                'peso'         => (float)$pesos[$i],
                'descriptores' => [
                    'Preformal'   => trim((string)($dPref[$i] ?? '')),
                    'Receptivo'   => trim((string)($dRecep[$i] ?? '')),
                    'Resolutivo'  => trim((string)($dResol[$i] ?? '')),
                    'Autonomo'    => trim((string)($dAuto[$i] ?? '')),
                    'Estrategico' => trim((string)($dEstr[$i] ?? '')),
                ],
            ];
        }

        try {
            $this->rubricasModel->crearRubrica($titulo, $descripcion, $criterios, $docenteId, Security::clientIp());
            $this->redirigir("Rúbrica \"{$titulo}\" creada y disponible para evaluación en aula.");
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo procesar la rúbrica analítica.'));
        }
    }

    public function desactivar(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $rubricaId = (int)($_POST['rubrica_id'] ?? 0);

        try {
            $this->rubricasModel->desactivarRubrica($rubricaId, $docenteId, Security::clientIp());
            $this->redirigir('Rúbrica desactivada correctamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo procesar la rúbrica analítica.'));
        }
    }

    private function redirigir(?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) $_SESSION['flash_exito'] = $exito;
        if ($error !== null) $_SESSION['flash_error'] = $error;
        header('Location: /docente/rubricas');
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
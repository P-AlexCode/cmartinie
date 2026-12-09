<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\ExcelReport;
use App\Core\PdfReport;
use App\Core\View;
use App\Models\DirectivoComunicadosModel;
use App\Models\DirectivoModel;
use RuntimeException;
use Throwable;

class DirectivoComunicadosPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoComunicadosModel $comunicadosModel;

    private const AUDIENCIAS_VALIDAS = [
        'Toda la Comunidad Escolar',
        'Solo Docentes',
        'Solo Alumnos',
        'Solo Tutores / Padres',
    ];

    private const PRIORIDADES_VALIDAS = ['Alta', 'Normal', 'Baja'];

    public function __construct()
    {
        $this->directivoModel   = new DirectivoModel();
        $this->comunicadosModel = new DirectivoComunicadosModel();
    }

    public function index(): void
    {
        $base = $this->datosBaseLayout(
            'comunicados',
            'Comunicados Institucionales - Colegio Martinie',
            'COMUNICADOS INSTITUCIONALES'
        );

        $cicloId = isset($base['configColegio']['ciclo_actual_id']) && $base['configColegio']['ciclo_actual_id'] !== null
            ? (int)$base['configColegio']['ciclo_actual_id']
            : null;

        $materias    = $this->comunicadosModel->obtenerMateriasActivas($cicloId);
        $comunicados = $this->comunicadosModel->obtenerComunicados();

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/comunicados', array_merge($base, [
            'materias'    => $materias,
            'comunicados' => $comunicados,
            'flashExito'  => $flashExito,
            'flashError'  => $flashError,
        ]), 'directivo');
    }

    public function crear(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró. Intenta nuevamente.');
        }

        $audiencia = trim((string)($_POST['audiencia'] ?? ''));
        $prioridad = trim((string)($_POST['prioridad'] ?? 'Normal'));
        $semestre  = (int)($_POST['filtro_semestre'] ?? 0);
        $grupo     = trim((string)($_POST['filtro_grupo'] ?? ''));
        $materiaId = (int)($_POST['filtro_materia_id'] ?? 0);
        $titulo    = trim((string)($_POST['titulo'] ?? ''));
        $mensaje   = trim((string)($_POST['mensaje'] ?? ''));
        $expira    = trim((string)($_POST['fecha_expiracion'] ?? ''));

        if (!in_array($audiencia, self::AUDIENCIAS_VALIDAS, true) || !in_array($prioridad, self::PRIORIDADES_VALIDAS, true)) {
            $this->redirigir(null, 'Selecciona una audiencia y prioridad válidas.');
        }

        if ($titulo === '' || $mensaje === '' || $expira === '') {
            $this->redirigir(null, 'Completa el título, mensaje y fecha de expiración del comunicado.');
        }

        if ($grupo !== '' && !preg_match('/^\d{3}$/', $grupo)) {
            $this->redirigir(null, 'Si especificas grupo, debe ser un código numérico de 3 dígitos (ej. 401).');
        }

        try {
            $adjuntoGuardado = null;
            if (!empty($_FILES['archivo_adjunto']['name'])) {
                $adjuntoGuardado = $this->procesarAdjunto($_FILES['archivo_adjunto']);
            }

            $res = $this->comunicadosModel->crearComunicado([
                'audiencia'           => $audiencia,
                'prioridad'           => $prioridad,
                'filtro_semestre'     => ($semestre >= 1 && $semestre <= 6) ? $semestre : null,
                'filtro_grupo'        => $grupo !== '' ? $grupo : null,
                'filtro_materia_id'   => $materiaId > 0 ? $materiaId : null,
                'titulo'              => $titulo,
                'mensaje'             => $mensaje,
                'fecha_expiracion'    => $expira,
                'archivo_adjunto_url' => $adjuntoGuardado,
            ], (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());

            $this->redirigir("Comunicado publicado y notificado a {$res['destinatarios']} destinatario(s).");
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo guardar o actualizar el comunicado.'));
        }
    }

    public function editar(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $comunicadoId = (int)($_POST['comunicado_id'] ?? 0);
        $audiencia    = trim((string)($_POST['audiencia'] ?? ''));
        $prioridad    = trim((string)($_POST['prioridad'] ?? 'Normal'));
        $semestre     = (int)($_POST['filtro_semestre'] ?? 0);
        $grupo        = trim((string)($_POST['filtro_grupo'] ?? ''));
        $materiaId    = (int)($_POST['filtro_materia_id'] ?? 0);
        $titulo       = trim((string)($_POST['titulo'] ?? ''));
        $mensaje      = trim((string)($_POST['mensaje'] ?? ''));
        $expira       = trim((string)($_POST['fecha_expiracion'] ?? ''));

        if ($comunicadoId <= 0 || !in_array($audiencia, self::AUDIENCIAS_VALIDAS, true) || !in_array($prioridad, self::PRIORIDADES_VALIDAS, true) || $titulo === '' || $mensaje === '' || $expira === '') {
            $this->redirigir(null, 'Completa todos los campos obligatorios del comunicado.');
        }

        if ($grupo !== '' && !preg_match('/^\d{3}$/', $grupo)) {
            $this->redirigir(null, 'El filtro de grupo debe contener exactamente 3 dígitos.');
        }

        try {
            $actualizarAdjunto = false;
            $nuevoAdjunto      = null;

            if (!empty($_FILES['archivo_adjunto']['name'])) {
                $nuevoAdjunto      = $this->procesarAdjunto($_FILES['archivo_adjunto']);
                $actualizarAdjunto = true;
            } elseif (isset($_POST['quitar_adjunto'])) {
                $actualizarAdjunto = true;
                $nuevoAdjunto      = null;
            }

            $this->comunicadosModel->editarComunicado($comunicadoId, [
                'audiencia'           => $audiencia,
                'prioridad'           => $prioridad,
                'filtro_semestre'     => ($semestre >= 1 && $semestre <= 6) ? $semestre : null,
                'filtro_grupo'        => $grupo !== '' ? $grupo : null,
                'filtro_materia_id'   => $materiaId > 0 ? $materiaId : null,
                'titulo'              => $titulo,
                'mensaje'             => $mensaje,
                'fecha_expiracion'    => $expira,
                'actualizar_adjunto'  => $actualizarAdjunto,
                'archivo_adjunto_url' => $nuevoAdjunto,
            ], (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());

            $this->redirigir('Comunicado actualizado correctamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo guardar o actualizar el comunicado.'));
        }
    }

    public function cambiarEstado(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $comunicadoId = (int)($_POST['comunicado_id'] ?? 0);
        try {
            $nuevo = $this->comunicadosModel->alternarEstadoComunicado(
                $comunicadoId,
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir($nuevo === 0 ? 'Comunicado archivado (baja lógica aplicada).' : 'Comunicado reactivado correctamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo guardar o actualizar el comunicado.'));
        }
    }

    public function bajaMasiva(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $ids = $_POST['comunicado_ids'] ?? [];
        try {
            $total = $this->comunicadosModel->bajaMasivaComunicados(
                is_array($ids) ? $ids : [],
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $this->redirigir("Se desactivaron {$total} comunicado(s).");
        } catch (Throwable $e) {
            $this->redirigir(null, 'No se pudo completar la desactivación masiva.');
        }
    }

    public function descargarAdjunto(string $id): void
    {
        $comunicado = $this->comunicadosModel->obtenerComunicadoPorId((int)$id);
        if (!$comunicado || empty($comunicado['archivo_adjunto_url'])) {
            http_response_code(404);
            exit('Archivo adjunto no encontrado.');
        }

        $usuarioId = (int)($_SESSION['usuario']['id'] ?? 0);
        $rolClave  = (string)($_SESSION['usuario']['rol_clave'] ?? '');

        if (!$this->comunicadosModel->usuarioPuedeVerComunicado($comunicado, $usuarioId, $rolClave)) {
            http_response_code(403);
            View::render('errors/403');
            exit;
        }

        $baseDir  = realpath(dirname(__DIR__, 2) . '/storage/adjuntos');
        $fileName = basename((string)$comunicado['archivo_adjunto_url']);
        $fullPath = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $fileName) : false;

        if ($baseDir === false || $fullPath === false || !str_starts_with($fullPath, $baseDir) || !is_file($fullPath)) {
            http_response_code(404);
            exit('El archivo no existe en el servidor.');
        }

        if (!in_array($rolClave, ['directivo', 'coordinacion_academica'], true)) {
            $this->comunicadosModel->registrarLecturaComunicado((int)$comunicado['id'], $usuarioId);
        }

        $finfo        = new \finfo(FILEINFO_MIME_TYPE);
        $mime         = $finfo->file($fullPath) ?: 'application/octet-stream';
        $safeDownload = Security::sanitizarNombreDescarga($fileName, 'adjunto');

        $solicitaInline = isset($_GET['inline']) && (string)$_GET['inline'] === '1';
        $esImagenSegura = in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true);
        $disposition    = ($solicitaInline && $esImagenSegura) ? 'inline' : 'attachment';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($fullPath));
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeDownload . '"');
        header('X-Content-Type-Options: nosniff');
        if ($disposition === 'inline') {
            header('Cache-Control: private, max-age=300');
        }
        readfile($fullPath);
        exit;
    }

    private function procesarAdjunto(array $file): string
    {
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al subir el archivo adjunto.');
        }

        if ((int)($file['size'] ?? 0) <= 0 || (int)($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new RuntimeException('El archivo adjunto excede el límite máximo de 5 MB.');
        }

        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Archivo adjunto no válido.');
        }

        $mimesPorExt = [
            'pdf'  => ['application/pdf'],
            'png'  => ['image/png'],
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'docx' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
            ],
        ];

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!isset($mimesPorExt[$ext])) {
            throw new RuntimeException('Formato de adjunto no permitido. Usa PDF, PNG, JPG o DOCX.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($tmp);

        if (!in_array($mime, $mimesPorExt[$ext], true)) {
            throw new RuntimeException('El contenido del archivo no corresponde a su extensión.');
        }

        if (in_array($ext, ['png', 'jpg', 'jpeg'], true) && @getimagesize($tmp) === false) {
            throw new RuntimeException('La imagen adjunta está dañada o no es válida.');
        }

        $destinoDir = dirname(__DIR__, 2) . '/storage/adjuntos';
        if (!is_dir($destinoDir) && !mkdir($destinoDir, 0755, true) && !is_dir($destinoDir)) {
            throw new RuntimeException('No se pudo preparar la carpeta storage/adjuntos en el servidor.');
        }

        $nombreFinal = 'com_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $rutaDestino = $destinoDir . DIRECTORY_SEPARATOR . $nombreFinal;

        if (!move_uploaded_file($tmp, $rutaDestino)) {
            throw new RuntimeException('No se pudo guardar el archivo adjunto en el servidor.');
        }

        @chmod($rutaDestino, 0644);
        return $nombreFinal;
    }

   public function exportar(): void
    {
        [$headers, $rows] = $this->prepararDatosExportacion();
        ExcelReport::descargar('Comunicados Institucionales', 'Comunicados', $headers, $rows, 'comunicados_' . date('Ymd') . '.xlsx');
    }

    public function exportarPdf(): void
    {
        [$headers, $rows] = $this->prepararDatosExportacion();
        PdfReport::generarTabla(
            'Comunicados Institucionales',
            'Historial de Avisos y Alcance de Lectura',
            $headers,
            $rows,
            'comunicados_' . date('Ymd') . '.pdf',
            [24, 16, 8, 12, 11, 10, 11, 8]
        );
    }

    private function prepararDatosExportacion(): array
    {
        $headers = ['Título', 'Audiencia', 'Prioridad', 'Segmento', 'Publicado', 'Expira', 'Lectura', 'Estado'];
        $rows    = [];
        foreach ($this->comunicadosModel->obtenerComunicados() as $c) {
            $seg = [];
            if ($c['filtro_semestre'] !== null) $seg[] = $c['filtro_semestre'] . '° Sem';
            if (!empty($c['filtro_grupo'])) $seg[] = 'Gpo ' . $c['filtro_grupo'];
            if (!empty($c['materia_nombre'])) $seg[] = $c['materia_nombre'];
            $rows[] = [
                $c['titulo'],
                $c['audiencia'],
                $c['prioridad'],
                !empty($seg) ? implode(' · ', $seg) : 'General',
                substr((string)$c['creado_en'], 0, 10),
                $c['fecha_expiracion'],
                (int)$c['total_lecturas'] . '/' . (int)$c['total_destinatarios'] . ' (' . (int)$c['porcentaje_lectura'] . '%)',
                (int)$c['activo'] === 1 ? 'Activo' : 'Archivado',
            ];
        }
        return [$headers, $rows];
    }

    private function redirigir(?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /directivo/comunicados');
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
<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DirectivoConfiguracionModel;
use App\Models\DirectivoModel;
use App\Core\Theme;
use RuntimeException;
use Throwable;

class DirectivoConfiguracionPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoConfiguracionModel $configModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->configModel    = new DirectivoConfiguracionModel();
    }

    public function index(): void
    {
        $base = $this->datosBaseLayout(
            'configuracion',
            'Ajustes Institucionales',
            'ADMINISTRACIÓN DEL SISTEMA'
        );

        $ciclos    = $this->configModel->obtenerCiclosSeleccionables();
        $respaldos = $this->configModel->obtenerHistorialRespaldos();

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/configuracion_colegio', array_merge($base, [
            'ciclos'     => $ciclos,
            'respaldos'  => $respaldos,
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'directivo');
    }

    public function guardar(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró. Intenta nuevamente.');
        }

        $nombre    = trim((string)($_POST['nombre_institucion'] ?? ''));
        $cct       = strtoupper(trim((string)($_POST['cct'] ?? '')));
        $cicloId   = (int)($_POST['ciclo_actual_id'] ?? 0);
        $umbral    = max(1, min(60, (int)($_POST['umbral_inactividad_dias'] ?? 5)));
        $colorPrim = Theme::sanitizarHex($_POST['color_primario'] ?? null, Theme::DEFAULT_PRIMARY);
        $colorSec  = Theme::sanitizarHex($_POST['color_secundario'] ?? null, Theme::DEFAULT_SECONDARY);

        if ($nombre === '' || $cct === '') {
            $this->redirigir(null, 'El nombre oficial del plantel y la Clave de Centro de Trabajo (CCT) son obligatorios.');
        }

        try {
            $actualizarLogo = false;
            $logoUrl        = null;

            if (!empty($_FILES['logo_colegio']['name'])) {
                $logoUrl        = $this->procesarImagenInstitucional($_FILES['logo_colegio'], 'logo_colegio', 2);
                $actualizarLogo = true;
            } elseif (isset($_POST['restablecer_logo'])) {
                $logoUrl        = null;
                $actualizarLogo = true;
            }

            $actualizarLoginBg = false;
            $loginBgUrl        = null;

            if (!empty($_FILES['login_bg']['name'])) {
                $loginBgUrl        = $this->procesarImagenInstitucional($_FILES['login_bg'], 'login_bg', 4);
                $actualizarLoginBg = true;
            } elseif (isset($_POST['restablecer_login_bg'])) {
                $loginBgUrl        = null;
                $actualizarLoginBg = true;
            }

            $this->configModel->guardarConfiguracion([
                'nombre_institucion'      => $nombre,
                'cct'                     => $cct,
                'color_primario'          => $colorPrim,
                'color_secundario'        => $colorSec,
                'ciclo_actual_id'         => $cicloId > 0 ? $cicloId : null,
                'umbral_inactividad_dias' => $umbral,
                'actualizar_logo'         => $actualizarLogo,
                'logo_url'                => $logoUrl,
                'actualizar_login_bg'     => $actualizarLoginBg,
                'login_bg_url'            => $loginBgUrl,
            ], (int)($_SESSION['usuario']['id'] ?? 0), Security::clientIp());

            $this->redirigir('Configuración institucional y apariencia guardadas correctamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, $e->getMessage());
        }
    }

    private function procesarImagenInstitucional(array $file, string $prefijo, int $maxMb): string
    {
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al subir la imagen.');
        }

        if ((int)($file['size'] ?? 0) > $maxMb * 1024 * 1024) {
            throw new RuntimeException("La imagen no debe exceder {$maxMb} MB.");
        }

        $extPermitidas = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!isset($extPermitidas[$ext])) {
            throw new RuntimeException('Formato de imagen no permitido. Usa PNG, JPG o WEBP.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($file['tmp_name']);
        if (!in_array($mime, array_values($extPermitidas), true)) {
            throw new RuntimeException('El archivo cargado no corresponde a una imagen válida.');
        }

        $dirUploads = dirname(__DIR__, 2) . '/public/assets/uploads';
        if (!is_dir($dirUploads) && !mkdir($dirUploads, 0755, true) && !is_dir($dirUploads)) {
            throw new RuntimeException('No se pudo crear la carpeta public/assets/uploads.');
        }

        $nombreFinal = $prefijo . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino     = $dirUploads . DIRECTORY_SEPARATOR . $nombreFinal;

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
        }

        return '/assets/uploads/' . $nombreFinal;
    }

    public function generarRespaldo(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        try {
            $res = $this->configModel->generarRespaldoSql(
                (int)($_SESSION['usuario']['id'] ?? 0),
                Security::clientIp()
            );
            $kb = number_format($res['tamano'] / 1024, 1);
            $this->redirigir("Respaldo generado correctamente: {$res['nombre']} ({$kb} KB). Ya puedes descargarlo en el historial.");
        } catch (Throwable $e) {
            $this->redirigir(null, 'Error al generar el respaldo SQL: ' . $e->getMessage());
        }
    }

    public function descargarRespaldo(string $id): void
    {
        $respaldo = $this->configModel->obtenerRespaldoPorId((int)$id);
        if (!$respaldo || $respaldo['tipo'] !== 'respaldo') {
            http_response_code(404);
            exit('Respaldo no encontrado.');
        }

        $baseDir  = realpath(dirname(__DIR__, 2) . '/storage/backups');
        $fileName = basename((string)$respaldo['nombre_archivo']);
        $fullPath = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $fileName) : false;

        if ($baseDir === false || $fullPath === false || !str_starts_with($fullPath, $baseDir) || !is_file($fullPath)) {
            http_response_code(404);
            exit('El archivo de respaldo ya no se encuentra disponible en el servidor.');
        }

        header('Content-Type: application/sql; charset=UTF-8');
        header('Content-Length: ' . (string)filesize($fullPath));
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($fullPath);
        exit;
    }

    public function restaurar(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $password  = (string)($_POST['password_confirmacion'] ?? '');
        $confirmar = isset($_POST['confirmar_restauracion']);
        $actorId   = (int)($_SESSION['usuario']['id'] ?? 0);

        if (!$confirmar || $password === '') {
            $this->redirigir(null, 'Debes confirmar la operación e ingresar tu contraseña de directivo.');
        }

        if (!$this->configModel->verificarPasswordUsuario($actorId, $password)) {
            $this->redirigir(null, 'La contraseña de confirmación es incorrecta. Restauración cancelada.');
        }

        if (empty($_FILES['archivo_sql']['tmp_name']) || (int)$_FILES['archivo_sql']['error'] !== UPLOAD_ERR_OK) {
            $this->redirigir(null, 'Selecciona un archivo de respaldo .sql válido.');
        }

        $tamano = (int)($_FILES['archivo_sql']['size'] ?? 0);
        if ($tamano <= 0 || $tamano > 15 * 1024 * 1024) {
            $this->redirigir(null, 'El archivo SQL debe pesar entre 1 byte y 15 MB.');
        }

        $ext = strtolower(pathinfo((string)$_FILES['archivo_sql']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'sql') {
            $this->redirigir(null, 'Solo se permiten archivos con extensión .sql.');
        }

        $contenido = file_get_contents($_FILES['archivo_sql']['tmp_name']);
        if ($contenido === false || trim($contenido) === '') {
            $this->redirigir(null, 'No fue posible leer el contenido del archivo SQL.');
        }

        try {
            $ejecutadas = $this->configModel->restaurarDesdeSql(
                $contenido,
                (string)$_FILES['archivo_sql']['name'],
                $tamano,
                $actorId,
                Security::clientIp()
            );
            $this->redirigir("Base de datos restaurada correctamente ({$ejecutadas} sentencias ejecutadas).");
        } catch (Throwable $e) {
            $this->redirigir(null, 'Error durante la restauración SQL: ' . $e->getMessage());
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
        header('Location: /directivo/configuracion');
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
            'configColegio'        => Theme::obtenerConfig(),
            'alertasTopbar'        => $alertasTopbar,
            'totalAlertasNoLeidas' => $this->directivoModel->contarAlertasNoLeidas(),
            'csrf_token'           => Security::csrfToken(),
        ];
    }
}
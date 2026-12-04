<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\TutorGestionModel;
use App\Models\TutorModel;
use PDOException;
use RuntimeException;
use Throwable;

class TutorGestionPresenter
{
    private TutorModel $tutorModel;
    private TutorGestionModel $gestionModel;

    public function __construct()
    {
        $this->tutorModel   = new TutorModel();
        $this->gestionModel = new TutorGestionModel();
    }

    public function historial(): void
    {
        $tutorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base    = $this->datosBaseLayout($tutorId, 'historial', 'Historial de Evaluación Familiar - Colegio Martinie', 'HISTORIAL DE EVALUACIÓN');

        $hijos      = $this->tutorModel->obtenerHijosVinculados($tutorId);
        $hijoActivo = $this->resolverHijoActivo($hijos);

        $evaluaciones = [];
        $materias     = [];
        $proyectos    = [];

        if ($hijoActivo !== null) {
            foreach ($this->gestionModel->obtenerHistorialHijo((int)$hijoActivo['id']) as $ev) {
                $dom = $this->formatearDominio($ev['nivel_dominio']);
                $ev['dominio_label'] = $dom['label'];
                $ev['dominio_class'] = $dom['class'];
                $ev['level_key']     = $ev['estado'] === 'con_correcciones'
                    ? 'correcciones'
                    : strtolower((string)$ev['nivel_dominio']);
                $ev['fecha_legible'] = $this->formatearFechaHora($ev['evaluado_en']);
                $ev['fecha_iso']     = substr((string)$ev['evaluado_en'], 0, 10);

                $materias[$ev['materia_nombre']]   = $ev['materia_nombre'] . ' (Gpo ' . $ev['grupo_codigo'] . ')';
                $proyectos[$ev['proyecto_nombre']] = $ev['proyecto_nombre'] . ($ev['proyecto_estado'] === 'concluido' ? ' (Concluido)' : ' (En curso)');

                $evaluaciones[] = $ev;
            }
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('tutor/historial', array_merge($base, [
            'hijos'        => $hijos,
            'hijoActivo'   => $hijoActivo,
            'evaluaciones' => $evaluaciones,
            'materias'     => $materias,
            'proyectos'    => $proyectos,
            'flashExito'   => $flashExito,
            'flashError'   => $flashError,
        ]), 'tutor');
    }

    public function notificaciones(): void
    {
        $tutorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base    = $this->datosBaseLayout($tutorId, 'notificaciones', 'Centro de Notificaciones Familiar - Colegio Martinie', 'CENTRO DE NOTIFICACIONES');

        $hijos     = $this->tutorModel->obtenerHijosVinculados($tutorId);
        $notifsRaw = $this->gestionModel->obtenerNotificacionesTutor($tutorId);
        $notifs    = [];
        $noLeidas  = 0;

        foreach ($notifsRaw as $n) {
            if ((int)$n['leida'] === 0) {
                $noLeidas++;
            }
            $n['fecha_legible'] = $this->formatearFechaHora($n['creada_en']);
            $notifs[] = $n;
        }

        View::render('tutor/notificaciones', array_merge($base, [
            'hijos'          => $hijos,
            'notificaciones' => $notifs,
            'noLeidas'       => $noLeidas,
        ]), 'tutor');
    }

    public function marcarNotificacionLeida(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $notifId = (int)($_POST['notificacion_id'] ?? 0);
            $tutorId = (int)($_SESSION['usuario']['id'] ?? 0);
            if ($notifId > 0 && $tutorId > 0) {
                $this->gestionModel->marcarNotificacionLeida($notifId, $tutorId);
            }
        }
        header('Location: /tutor/notificaciones');
        exit;
    }

    public function configuracion(): void
    {
        $tutorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base    = $this->datosBaseLayout($tutorId, 'configuracion', 'Configuración de Cuenta Familiar - Colegio Martinie', 'CONFIGURACIÓN DE CUENTA');
        $perfil  = $this->gestionModel->obtenerPerfilTutor($tutorId);
        $hijos   = $this->tutorModel->obtenerHijosVinculados($tutorId);

        $tab = (string)($_GET['tab'] ?? 'perfil');
        if (!in_array($tab, ['perfil', 'seguridad'], true)) {
            $tab = 'perfil';
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('tutor/configuracion', array_merge($base, [
            'perfil'     => $perfil,
            'hijos'      => $hijos,
            'tabActivo'  => $tab,
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'tutor');
    }

    public function guardarPerfil(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConfig('perfil', null, 'La sesión del formulario expiró.');
        }

        $tutorId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $nombre    = trim((string)($_POST['nombre'] ?? ''));
        $apellidos = trim((string)($_POST['apellidos'] ?? ''));
        $telefono  = trim((string)($_POST['telefono'] ?? ''));
        $correo    = mb_strtolower(trim((string)($_POST['correo'] ?? '')));

        if ($nombre === '' || $telefono === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->redirigirConfig('perfil', null, 'Completa tu nombre, teléfono de contacto y correo electrónico válido.');
        }

        try {
            $actualizarFoto = false;
            $fotoUrl        = null;

            if (!empty($_FILES['foto_perfil']['name'])) {
                $fotoUrl        = $this->procesarFotoPerfil($_FILES['foto_perfil'], $tutorId);
                $actualizarFoto = true;
            }

            $this->gestionModel->actualizarPerfil($tutorId, [
                'nombre'          => $nombre,
                'apellidos'       => $apellidos,
                'telefono'        => $telefono,
                'correo'          => $correo,
                'actualizar_foto' => $actualizarFoto,
                'foto_url'        => $fotoUrl,
            ], Security::clientIp());

            $_SESSION['usuario']['nombre_completo'] = trim($nombre . ' ' . $apellidos);
            $_SESSION['usuario']['correo']          = $correo;
            if ($actualizarFoto) {
                $_SESSION['usuario']['foto_url'] = $fotoUrl;
            }

            $this->redirigirConfig('perfil', 'Datos de tu cuenta familiar actualizados correctamente.');
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigirConfig('perfil', null, 'El correo electrónico ya está registrado por otro usuario.');
            }
            $this->redirigirConfig('perfil', null, 'No se pudo actualizar el perfil familiar.');
        } catch (Throwable $e) {
            $this->redirigirConfig('perfil', null, $e->getMessage());
        }
    }

    public function guardarPassword(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConfig('seguridad', null, 'La sesión del formulario expiró.');
        }

        $tutorId  = (int)($_SESSION['usuario']['id'] ?? 0);
        $actual   = (string)($_POST['password_actual'] ?? '');
        $nueva    = (string)($_POST['password_nueva'] ?? '');
        $confirma = (string)($_POST['password_confirma'] ?? '');

        if ($actual === '' || strlen($nueva) < 6) {
            $this->redirigirConfig('seguridad', null, 'Ingresa tu contraseña actual y una nueva de al menos 6 caracteres.');
        }
        if ($nueva !== $confirma) {
            $this->redirigirConfig('seguridad', null, 'La nueva contraseña y su confirmación no coinciden.');
        }

        try {
            $this->gestionModel->actualizarPassword($tutorId, $actual, $nueva, Security::clientIp());
            $this->redirigirConfig('seguridad', 'Contraseña actualizada exitosamente.');
        } catch (Throwable $e) {
            $this->redirigirConfig('seguridad', null, $e->getMessage());
        }
    }

    private function procesarFotoPerfil(array $file, int $usuarioId): string
    {
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al cargar la imagen de perfil.');
        }
        if ((int)($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new RuntimeException('La fotografía no debe superar los 2 MB.');
        }

        $extPermitidas = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!isset($extPermitidas[$ext])) {
            throw new RuntimeException('Formato no válido. Usa PNG, JPG o WEBP.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($file['tmp_name']);
        if (!in_array($mime, array_values($extPermitidas), true)) {
            throw new RuntimeException('El archivo cargado no corresponde a una imagen válida.');
        }

        $dir = dirname(__DIR__, 2) . '/public/assets/uploads';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo preparar la carpeta public/assets/uploads.');
        }

        $nombreFinal = 'avatar_' . $usuarioId . '_' . date('YmdHis') . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $nombreFinal)) {
            throw new RuntimeException('No se pudo guardar la fotografía en el servidor.');
        }

        return '/assets/uploads/' . $nombreFinal;
    }

    private function resolverHijoActivo(array $hijos): ?array
    {
        if (empty($hijos)) {
            return null;
        }

        $solicitado = isset($_GET['hijo']) ? (int)$_GET['hijo'] : (int)($_SESSION['tutor_hijo_activo'] ?? 0);
        foreach ($hijos as $h) {
            if ((int)$h['id'] === $solicitado) {
                $_SESSION['tutor_hijo_activo'] = (int)$h['id'];
                return $h;
            }
        }

        $_SESSION['tutor_hijo_activo'] = (int)$hijos[0]['id'];
        return $hijos[0];
    }

    private function redirigirConfig(string $tab, ?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /tutor/configuracion?tab=' . urlencode($tab));
        exit;
    }

    private function datosBaseLayout(int $tutorId, string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $config       = $this->tutorModel->obtenerConfiguracionColegio();
        $notifsRaw    = $this->tutorModel->obtenerNotificacionesTopbar($tutorId, 5);
        $notifsTopbar = [];

        foreach ($notifsRaw as $n) {
            $n['fecha_legible'] = $this->formatearFechaHora($n['creada_en']);
            $notifsTopbar[] = $n;
        }

        return [
            'paginaActiva'        => $paginaActiva,
            'tituloPagina'        => $tituloPagina,
            'tituloTopbar'        => $tituloTopbar,
            'configColegio'       => $config,
            'notifsTopbar'        => $notifsTopbar,
            'totalNotifsNoLeidas' => $this->tutorModel->contarNotificacionesNoLeidas($tutorId),
            'csrf_token'          => Security::csrfToken(),
        ];
    }

    private function formatearDominio(?string $nivel): array
    {
        return match ($nivel) {
            'Estrategico' => ['label' => 'Estratégico', 'class' => 'estrategico'],
            'Autonomo'    => ['label' => 'Autónomo',    'class' => 'autonomo'],
            'Resolutivo'  => ['label' => 'Resolutivo',  'class' => 'resolutivo'],
            'Receptivo'   => ['label' => 'Receptivo',   'class' => 'receptivo'],
            'Preformal'   => ['label' => 'Preformal',   'class' => 'preformal'],
            default       => ['label' => 'Pendiente',   'class' => ''],
        };
    }

    private function formatearFechaHora(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        return sprintf('%02d %s %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('Y', $ts), date('h:i A', $ts));
    }
}
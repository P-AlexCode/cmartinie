<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\DocenteGestionModel;
use App\Models\DocenteModel;
use PDOException;
use RuntimeException;
use Throwable;

class DocenteGestionPresenter
{
    private DocenteModel $docenteModel;
    private DocenteGestionModel $gestionModel;

    public function __construct()
    {
        $this->docenteModel = new DocenteModel();
        $this->gestionModel = new DocenteGestionModel();
    }

    public function filaRevision(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'revision', 'Fila de Revisión - Colegio Martinie', 'FILA DE REVISIÓN EN AULA');
        $cicloId   = $this->cicloActualId($base['configColegio']);

        $itemsRaw = $this->gestionModel->obtenerFilaRevision($docenteId, $cicloId);
        $hoy      = date('Y-m-d');

        $items        = [];
        $totalCorr    = 0;
        $totalVenc    = 0;
        $clasesUnicas = [];

        foreach ($itemsRaw as $it) {
            $esVencido = $it['fecha_limite'] < $hoy;
            $esCorr    = $it['estado'] === 'con_correcciones';
            if ($esCorr) {
                $totalCorr++;
            }
            if ($esVencido) {
                $totalVenc++;
            }
            $clasesUnicas[$it['materia_grupo_id']] = $it['materia_nombre'] . ' (Gpo ' . $it['grupo_codigo'] . ')';

            $it['es_vencido'] = $esVencido;
            $items[]          = $it;
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('docente/fila_revision', array_merge($base, [
            'items'        => $items,
            'totalCorr'    => $totalCorr,
            'totalVenc'    => $totalVenc,
            'clasesUnicas' => $clasesUnicas,
            'flashExito'   => $flashExito,
            'flashError'   => $flashError,
        ]), 'docente');
    }

    public function proyectos(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'proyectos', 'Proyectos ABP - Colegio Martinie', 'PROYECTOS ABP ASIGNADOS');
        $cicloId   = $this->cicloActualId($base['configColegio']);

        $proyectosRaw = $this->gestionModel->obtenerProyectosDocente($docenteId, $cicloId);
        $proyectos    = [];
        $enCurso      = 0;
        $concluidos   = 0;

        foreach ($proyectosRaw as $p) {
            if ($p['estado'] === 'concluido') {
                $concluidos++;
            } else {
                $enCurso++;
            }
            $dom = $this->mapearPromedioDominio($p['promedio_general']);
            $p['dominio_label'] = $dom['label'];
            $p['dominio_class'] = $dom['class'];
            $proyectos[] = $p;
        }

        View::render('docente/proyectos', array_merge($base, [
            'proyectos'  => $proyectos,
            'enCurso'    => $enCurso,
            'concluidos' => $concluidos,
        ]), 'docente');
    }

    public function historial(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'historial', 'Historial de Evaluación - Colegio Martinie', 'HISTORIAL DE EVALUACIÓN');

        $evalsRaw  = $this->gestionModel->obtenerHistorialEvaluaciones($docenteId);
        $evals     = [];
        $materias  = [];
        $proyectos = [];

        foreach ($evalsRaw as $ev) {
            $dom = $this->formatearDominio($ev['nivel_dominio']);
            $ev['dominio_label'] = $dom['label'];
            $ev['dominio_class'] = $dom['class'];
            $ev['level_key']     = $ev['estado'] === 'con_correcciones'
                ? 'correcciones'
                : strtolower((string)$ev['nivel_dominio']);
            $ev['fecha_legible'] = $this->formatearFechaCorta($ev['evaluado_en']);
            $ev['fecha_iso']     = substr((string)$ev['evaluado_en'], 0, 10);

            $matLabel = $ev['materia_nombre'] . ' (Gpo ' . $ev['grupo_codigo'] . ')';
            $materias[$matLabel] = $matLabel;
            $proyectos[$ev['proyecto_nombre']] = $ev['proyecto_nombre'];

            $evals[] = $ev;
        }

        View::render('docente/historial', array_merge($base, [
            'evaluaciones' => $evals,
            'materias'     => array_values($materias),
            'proyectos'    => array_values($proyectos),
        ]), 'docente');
    }

    public function notificaciones(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'notificaciones', 'Centro de Notificaciones - Colegio Martinie', 'CENTRO DE NOTIFICACIONES');

        $notifsRaw = $this->gestionModel->obtenerNotificaciones($docenteId);
        $notifs    = [];
        $noLeidas  = 0;

        foreach ($notifsRaw as $n) {
            if ((int)$n['leida'] === 0) {
                $noLeidas++;
            }
            $n['fecha_legible'] = $this->formatearFechaCorta($n['creada_en']);
            $notifs[] = $n;
        }

        View::render('docente/notificaciones', array_merge($base, [
            'notificaciones' => $notifs,
            'noLeidas'       => $noLeidas,
        ]), 'docente');
    }

    public function marcarNotificacionLeida(): void
    {
        if (Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $notifId   = (int)($_POST['notificacion_id'] ?? 0);
            $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
            if ($notifId > 0 && $docenteId > 0) {
                $this->gestionModel->marcarNotificacionLeida($notifId, $docenteId);
            }
        }
        header('Location: /docente/notificaciones');
        exit;
    }

    public function configuracion(): void
    {
        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $base      = $this->datosBaseLayout($docenteId, 'configuracion', 'Configuración de Cuenta - Colegio Martinie', 'CONFIGURACIÓN DE CUENTA');
        $perfil    = $this->gestionModel->obtenerPerfilDocente($docenteId);

        $tab = (string)($_GET['tab'] ?? 'perfil');
        if (!in_array($tab, ['perfil', 'seguridad', 'notificaciones'], true)) {
            $tab = 'perfil';
        }

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('docente/configuracion', array_merge($base, [
            'perfil'     => $perfil,
            'tabActivo'  => $tab,
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'docente');
    }

    public function guardarPerfil(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConfig('perfil', null, 'La sesión del formulario expiró.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $titulo    = (string)($_POST['titulo_academico'] ?? 'Lic.');
        $nombre    = trim((string)($_POST['nombre'] ?? ''));
        $apellidos = trim((string)($_POST['apellidos'] ?? ''));
        $correo    = mb_strtolower(trim((string)($_POST['correo'] ?? '')));

        $titulosValidos = ['Dra.', 'Dr.', 'Mtra.', 'Mtro.', 'Ing.', 'Lic.'];
        if (!in_array($titulo, $titulosValidos, true)) {
            $titulo = 'Lic.';
        }

        if ($nombre === '' || $apellidos === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->redirigirConfig('perfil', null, 'Completa tu nombre, apellidos y un correo electrónico válido.');
        }

        try {
            $actualizarFoto = false;
            $fotoUrl        = null;

            if (!empty($_FILES['foto_perfil']['name'])) {
                $fotoUrl        = $this->procesarFotoPerfil($_FILES['foto_perfil'], $docenteId);
                $actualizarFoto = true;
            }

            $this->gestionModel->actualizarPerfil($docenteId, [
                'titulo_academico' => $titulo,
                'nombre'           => $nombre,
                'apellidos'        => $apellidos,
                'correo'           => $correo,
                'actualizar_foto'  => $actualizarFoto,
                'foto_url'         => $fotoUrl,
            ], Security::clientIp());

            $_SESSION['usuario']['nombre_completo'] = trim($titulo . ' ' . $nombre . ' ' . $apellidos);
            $_SESSION['usuario']['correo']          = $correo;
            if ($actualizarFoto) {
                $_SESSION['usuario']['foto_url'] = $fotoUrl;
            }

            $this->redirigirConfig('perfil', 'Datos de perfil actualizados correctamente.');
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigirConfig('perfil', null, 'El correo electrónico ya está registrado por otro usuario.');
            }
            $this->redirigirConfig('perfil', null, 'No se pudo actualizar tu perfil.');
        } catch (Throwable $e) {
            $this->redirigirConfig('perfil', null, $e->getMessage());
        }
    }

    public function guardarPassword(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConfig('seguridad', null, 'La sesión del formulario expiró.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);
        $actual    = (string)($_POST['password_actual'] ?? '');
        $nueva     = (string)($_POST['password_nueva'] ?? '');
        $confirma  = (string)($_POST['password_confirma'] ?? '');

        if ($actual === '' || strlen($nueva) < 6) {
            $this->redirigirConfig('seguridad', null, 'Ingresa tu contraseña actual y una nueva de al menos 6 caracteres.');
        }
        if ($nueva !== $confirma) {
            $this->redirigirConfig('seguridad', null, 'La nueva contraseña y su confirmación no coinciden.');
        }

        try {
            $this->gestionModel->actualizarPassword($docenteId, $actual, $nueva, Security::clientIp());
            $this->redirigirConfig('seguridad', 'Contraseña actualizada exitosamente.');
        } catch (Throwable $e) {
            $this->redirigirConfig('seguridad', null, $e->getMessage());
        }
    }

    public function guardarPreferencias(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConfig('notificaciones', null, 'La sesión del formulario expiró.');
        }

        $docenteId = (int)($_SESSION['usuario']['id'] ?? 0);

        try {
            $this->gestionModel->actualizarPreferenciasNotif($docenteId, [
                'notif_recordatorios'  => isset($_POST['notif_recordatorios']) ? 1 : 0,
                'notif_foco_rojo'      => isset($_POST['notif_foco_rojo']) ? 1 : 0,
                'notif_avisos_tutoria' => isset($_POST['notif_avisos_tutoria']) ? 1 : 0,
            ], Security::clientIp());

            $this->redirigirConfig('notificaciones', 'Preferencias de notificación guardadas correctamente.');
        } catch (Throwable $e) {
            $this->redirigirConfig('notificaciones', null, 'No se pudieron guardar tus preferencias.');
        }
    }

    private function procesarFotoPerfil(array $file, int $usuarioId): string
    {
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al cargar la imagen de perfil.');
        }
        if ((int)($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new RuntimeException('La foto de perfil no debe superar los 2 MB.');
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
            throw new RuntimeException('No se pudo guardar la foto de perfil en el servidor.');
        }

        return '/assets/uploads/' . $nombreFinal;
    }

    private function redirigirConfig(string $tab, ?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /docente/configuracion?tab=' . urlencode($tab));
        exit;
    }

    private function cicloActualId(array $config): ?int
    {
        return isset($config['ciclo_actual_id']) && $config['ciclo_actual_id'] !== null
            ? (int)$config['ciclo_actual_id']
            : null;
    }

    private function datosBaseLayout(int $docenteId, string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $config       = $this->docenteModel->obtenerConfiguracionColegio();
        $cicloId      = $this->cicloActualId($config);
        $clasesMenu   = $this->docenteModel->obtenerClasesDocente($docenteId, $cicloId);
        $notifsRaw    = $this->docenteModel->obtenerNotificacionesTopbar($docenteId, 5);
        $notifsTopbar = [];

        foreach ($notifsRaw as $n) {
            $n['fecha_legible'] = $this->formatearFechaCorta($n['creada_en']);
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

    private function formatearDominio(?string $nivel): array
    {
        return match ($nivel) {
            'Estrategico' => ['label' => 'Estratégico', 'class' => 'estrategico'],
            'Autonomo'    => ['label' => 'Autónomo',    'class' => 'autonomo'],
            'Resolutivo'  => ['label' => 'Resolutivo',  'class' => 'resolutivo'],
            'Receptivo'   => ['label' => 'Receptivo',   'class' => 'receptivo'],
            'Preformal'   => ['label' => 'Preformal',   'class' => 'preformal'],
            default       => ['label' => 'Sin evaluar', 'class' => 'pendiente'],
        };
    }

    private function mapearPromedioDominio(?float $prom): array
    {
        if ($prom === null) {
            return ['label' => 'Sin evaluar', 'class' => 'pendiente'];
        }
        if ($prom >= 90) return ['label' => 'Estratégico', 'class' => 'estrategico'];
        if ($prom >= 80) return ['label' => 'Autónomo',    'class' => 'autonomo'];
        if ($prom >= 70) return ['label' => 'Resolutivo',  'class' => 'resolutivo'];
        if ($prom >= 60) return ['label' => 'Receptivo',   'class' => 'receptivo'];
        return ['label' => 'Preformal', 'class' => 'preformal'];
    }

    private function formatearFechaCorta(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        return sprintf('%02d %s %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('Y', $ts), date('h:i A', $ts));
    }
}
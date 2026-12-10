<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\AlumnoModel;
use App\Models\DirectivoModel;
use App\Models\DocenteModel;
use App\Models\PerfilPublicoModel;
use App\Models\TutorModel;

class PerfilPublicoPresenter
{
    private PerfilPublicoModel $perfilModel;

    public function __construct()
    {
        $this->perfilModel = new PerfilPublicoModel();
    }

    public function verAlumno(string $id): void
    {
        $alumnoObjetivoId = (int)$id;
        $visitanteId      = (int)($_SESSION['usuario']['id'] ?? 0);
        $rolClave         = (string)($_SESSION['usuario']['rol_clave'] ?? '');

        if (!$this->perfilModel->puedeVerPerfil($visitanteId, $rolClave, $alumnoObjetivoId)) {
            http_response_code(403);
            View::render('errors/403');
            return;
        }

        $perfil = $this->perfilModel->obtenerPerfilPublicoAlumno($alumnoObjetivoId);
        if ($perfil === null) {
            http_response_code(404);
            View::render('errors/404');
            return;
        }

        $esPropio = ($rolClave === 'alumno' && $visitanteId === $alumnoObjetivoId);
        [$layout, $base] = $this->resolverLayoutYBase(
            $rolClave,
            $visitanteId,
            'perfil_publico',
            'Perfil de ' . $perfil['nombre_completo'] . ' - Colegio Martinie',
            'PERFIL DEL ESTUDIANTE'
        );

        View::render('perfil/alumno_publico', array_merge($base, [
            'perfil'   => $perfil,
            'esPropio' => $esPropio,
            'rolVista' => $rolClave,
        ]), $layout);
    }

    public function salonFama(): void
    {
        $alumnoId = (int)($_SESSION['usuario']['id'] ?? 0);
        $alcance  = (string)($_GET['alcance'] ?? 'grupo');
        if (!in_array($alcance, ['grupo', 'plantel'], true)) {
            $alcance = 'grupo';
        }

        [$layout, $base] = $this->resolverLayoutYBase(
            'alumno',
            $alumnoId,
            'salon_fama',
            'Salón de la Fama - Colegio Martinie',
            'SALÓN DE LA FAMA'
        );

        $datosFama = $this->perfilModel->obtenerSalonFama($alumnoId, $alcance);

        View::render('alumno/salon_fama', array_merge($base, [
            'alcance'   => $alcance,
            'datosFama' => $datosFama,
            'miId'      => $alumnoId,
        ]), $layout);
    }

    private function resolverLayoutYBase(
        string $rolClave,
        int $usuarioId,
        string $paginaActiva,
        string $tituloPagina,
        string $tituloTopbar
    ): array {
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        $fmtFecha = static function (string $dt) use ($meses): string {
            $ts = strtotime($dt);
            if ($ts === false) {
                return $dt;
            }
            return sprintf('%02d %s %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('Y', $ts), date('h:i A', $ts));
        };

        if ($rolClave === 'directivo' || $rolClave === 'coordinacion_academica') {
            $m      = new DirectivoModel();
            $raw    = $m->obtenerAlertasTopbar(5);
            $topbar = [];
            foreach ($raw as $a) {
                $a['fecha_legible'] = $fmtFecha($a['creada_en']);
                $topbar[]           = $a;
            }
            return ['directivo', [
                'paginaActiva'         => $paginaActiva,
                'tituloPagina'         => $tituloPagina,
                'tituloTopbar'         => $tituloTopbar,
                'configColegio'        => $m->obtenerConfiguracionColegio(),
                'alertasTopbar'        => $topbar,
                'totalAlertasNoLeidas' => $m->contarAlertasNoLeidas(),
                'csrf_token'           => Security::csrfToken(),
                'urlVolver'            => '/directivo/reportes?tab=alumnos',
            ]];
        }

        if ($rolClave === 'docente') {
            $m       = new DocenteModel();
            $cfg     = $m->obtenerConfiguracionColegio();
            $cicloId = isset($cfg['ciclo_actual_id']) && $cfg['ciclo_actual_id'] !== null ? (int)$cfg['ciclo_actual_id'] : null;
            $raw     = $m->obtenerNotificacionesTopbar($usuarioId, 5);
            $topbar  = [];
            foreach ($raw as $n) {
                $n['fecha_legible'] = $fmtFecha($n['creada_en']);
                $topbar[]           = $n;
            }
            return ['docente', [
                'paginaActiva'        => $paginaActiva,
                'claseActivaId'       => 0,
                'tituloPagina'        => $tituloPagina,
                'tituloTopbar'        => $tituloTopbar,
                'configColegio'       => $cfg,
                'clasesMenu'          => $m->obtenerClasesDocente($usuarioId, $cicloId),
                'notifsTopbar'        => $topbar,
                'totalNotifsNoLeidas' => $m->contarNotificacionesNoLeidas($usuarioId),
                'csrf_token'          => Security::csrfToken(),
                'urlVolver'           => '/docente/dashboard',
            ]];
        }

        if ($rolClave === 'tutor') {
            $m      = new TutorModel();
            $raw    = $m->obtenerNotificacionesTopbar($usuarioId, 5);
            $topbar = [];
            foreach ($raw as $n) {
                $n['fecha_legible'] = $fmtFecha($n['creada_en']);
                $topbar[]           = $n;
            }
            return ['tutor', [
                'paginaActiva'        => $paginaActiva,
                'tituloPagina'        => $tituloPagina,
                'tituloTopbar'        => $tituloTopbar,
                'configColegio'       => $m->obtenerConfiguracionColegio(),
                'notifsTopbar'        => $topbar,
                'totalNotifsNoLeidas' => $m->contarNotificacionesNoLeidas($usuarioId),
                'csrf_token'          => Security::csrfToken(),
                'urlVolver'           => '/tutor/dashboard',
            ]];
        }

        $m       = new AlumnoModel();
        $cfg     = $m->obtenerConfiguracionColegio();
        $cicloId = isset($cfg['ciclo_actual_id']) && $cfg['ciclo_actual_id'] !== null ? (int)$cfg['ciclo_actual_id'] : null;
        $raw     = $m->obtenerNotificacionesTopbar($usuarioId, 5);
        $topbar  = [];
        foreach ($raw as $n) {
            $n['fecha_legible'] = $fmtFecha($n['creada_en']);
            $topbar[]           = $n;
        }
        return ['alumno', [
            'paginaActiva'        => $paginaActiva,
            'claseActivaId'       => 0,
            'tituloPagina'        => $tituloPagina,
            'tituloTopbar'        => $tituloTopbar,
            'configColegio'       => $cfg,
            'clasesMenu'          => $m->obtenerClasesAlumno($usuarioId, $cicloId),
            'notifsTopbar'        => $topbar,
            'totalNotifsNoLeidas' => $m->contarNotificacionesNoLeidas($usuarioId),
            'csrf_token'          => Security::csrfToken(),
            'urlVolver'           => '/alumno/dashboard',
        ]];
    }
}
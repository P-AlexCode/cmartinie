<?php
declare(strict_types=1);

use App\Core\Security;
use App\Core\Theme;

$configColegio = Theme::obtenerConfig();

$usuario = $_SESSION['usuario'] ?? [];
$nombreUsuario = $usuario['nombre_completo'] ?? 'Coordinación';
$rolNombre = $usuario['rol_nombre'] ?? 'Administrador General';
$rolClave = $usuario['rol_clave'] ?? 'directivo';

$partesNombre = preg_split('/\s+/', trim($nombreUsuario)) ?: ['CA'];
$iniciales = mb_strtoupper(
    mb_substr($partesNombre[0] ?? 'C', 0, 1) .
    mb_substr($partesNombre[1] ?? ($partesNombre[0] ?? 'A'), 0, 1)
);

$nombreColegio = $configColegio['nombre_institucion'] ?? 'Colegio Martinie';
$palabrasColegio = explode(' ', trim($nombreColegio), 2);
$colegioLinea1 = mb_strtoupper($palabrasColegio[0] ?? 'COLEGIO');
$colegioLinea2 = mb_strtoupper($palabrasColegio[1] ?? 'MARTINIE');
$logoColegio = $configColegio['logo_url'] ?? null;

$paginaActiva = $paginaActiva ?? 'dashboard';
$grupoUsuariosAbierto = str_starts_with($paginaActiva, 'usuarios');
$grupoAcademicaAbierto = in_array($paginaActiva, ['ciclos', 'materias', 'proyectos'], true);
$alertasTopbar = $alertasTopbar ?? [];
$totalNoLeidas = (int)($totalAlertasNoLeidas ?? 0);
$csrfToken = $csrf_token ?? Security::csrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Security::e($csrfToken) ?>">
    <title><?= Security::e($tituloPagina ?? 'Panel de Coordinación - Colegio Martinie') ?></title>
    <link rel="stylesheet" href="<?= Security::e(Theme::asset('/assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= Security::e(Theme::asset('/assets/css/directivo.css')) ?>">
    <?= Theme::renderCssVars($configColegio) ?>
    <?= Theme::renderFavicon($configColegio) ?>
</head>
<body>
    <script>
        (function () {
            var temaDb = <?= !empty($_SESSION['usuario']['tema_oscuro']) ? 'true' : 'false' ?>;
            if (temaDb) {
                document.body.classList.add('dark-mode');
                localStorage.setItem('martinie_theme', 'dark');
            } else {
                localStorage.setItem('martinie_theme', 'light');
            }
        })();
    </script>

    <aside class="sidebar" id="sidebar">
        <div class="logo-container">
            <div class="logo-group">
                <div id="sidebarLogoContainer" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <?php if (!empty($logoColegio)): ?>
                        <img src="<?= Security::e($logoColegio) ?>" alt="Logo Institucional" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                    <?php else: ?>
                        <svg class="eagle-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                            <path d="M50 10 L85 45 L95 25 L50 85 L5 25 L15 45 Z" fill="none" stroke="currentColor" stroke-width="6" stroke-linejoin="round"/>
                            <path d="M50 35 L65 55 L50 75 L35 55 Z" fill="currentColor"/>
                        </svg>
                    <?php endif; ?>
                </div>
                <h1 id="sidebarSchoolName"><?= Security::e($colegioLinea1) ?><br><?= Security::e($colegioLinea2) ?></h1>
            </div>
            <button type="button" class="close-sidebar-btn" id="closeSidebarBtn" title="Ocultar menú lateral">
                <svg class="icon-collapse-desktop" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="11 17 6 12 11 7"></polyline><polyline points="18 17 13 12 18 7"></polyline></svg>
                <svg class="icon-close-mobile" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="nav-menu">
            <a href="/directivo/dashboard" class="nav-item <?= $paginaActiva === 'dashboard' ? 'active' : '' ?>">Analítica Global</a>

            <details class="nav-details" <?= $grupoUsuariosAbierto ? 'open' : '' ?>>
                <summary class="nav-item <?= $grupoUsuariosAbierto ? 'active' : '' ?>">
                    Gestión de Usuarios <span style="font-size: 10px;">&#9660;</span>
                </summary>
                <div class="sub-nav">
                    <a href="/directivo/usuarios?tipo=docente" class="sub-nav-item <?= $paginaActiva === 'usuarios_docente' ? 'active-sub' : '' ?>">Alta de Docentes</a>
                    <a href="/directivo/usuarios?tipo=alumno" class="sub-nav-item <?= $paginaActiva === 'usuarios_alumno' ? 'active-sub' : '' ?>">Alta de Alumnos</a>
                    <a href="/directivo/usuarios?tipo=tutor" class="sub-nav-item <?= $paginaActiva === 'usuarios_tutor' ? 'active-sub' : '' ?>">Alta de Padre/Tutor</a>
                </div>
            </details>

            <details class="nav-details" <?= $grupoAcademicaAbierto ? 'open' : '' ?>>
                <summary class="nav-item <?= $grupoAcademicaAbierto ? 'active' : '' ?>">
                    Gestión Académica <span style="font-size: 10px;">&#9660;</span>
                </summary>
                <div class="sub-nav">
                    <a href="/directivo/ciclos" class="sub-nav-item <?= $paginaActiva === 'ciclos' ? 'active-sub' : '' ?>">Ciclos Escolares</a>
                    <a href="/directivo/materias-grupos" class="sub-nav-item <?= $paginaActiva === 'materias' ? 'active-sub' : '' ?>">Materias y Grupos</a>
                    <a href="/directivo/proyectos" class="sub-nav-item <?= $paginaActiva === 'proyectos' ? 'active-sub' : '' ?>">Proyectos Transversales</a>
                </div>
            </details>

            <a href="/directivo/comunicados" class="nav-item <?= $paginaActiva === 'comunicados' ? 'active' : '' ?>">Comunicados</a>
            <a href="/directivo/reportes" class="nav-item <?= $paginaActiva === 'reportes' ? 'active' : '' ?>">Reportes de Desempeño</a>
            <a href="/directivo/gamificacion" class="nav-item <?= $paginaActiva === 'gamificacion' ? 'active' : '' ?>">Gamificación y Canjes</a>

            <?php if ($rolClave === 'directivo'): ?>
                <a href="/directivo/administradores" class="nav-item <?= $paginaActiva === 'administradores' ? 'active' : '' ?>">Directivos y Coordinación</a>
                <a href="/directivo/bitacora" class="nav-item <?= $paginaActiva === 'bitacora' ? 'active' : '' ?>">Bitácora de Auditoría</a>
                <a href="/directivo/configuracion" class="nav-item <?= $paginaActiva === 'configuracion' ? 'active' : '' ?>">Ajustes Institucionales</a>
            <?php endif; ?>
        </div>

        <div>
            <div class="nav-divider"></div>
            <?php if ($paginaActiva !== 'dashboard'): ?>
                <a href="<?= Security::e($urlVolver ?? '/directivo/dashboard') ?>" class="nav-item nav-item-back">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Volver al Panel
                </a>
            <?php endif; ?>
            <form action="/logout" method="POST" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
                <button type="submit" class="nav-item" style="color: var(--danger);">Cerrar sesión</button>
            </form>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn menu-toggle-top" id="openSidebarBtn" title="Abrir menú">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                </button>
                <h2><?= Security::e($tituloTopbar ?? 'PANEL') ?></h2>
            </div>

            <div class="topbar-actions">
                <div class="notifications-wrapper" id="notifWrapper">
                    <button class="icon-btn <?= $totalNoLeidas > 0 ? 'has-notifications' : '' ?>" id="notifToggleBtn" title="Notificaciones">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    </button>
                    <div class="notif-panel" id="notifDropdown">
                        <div class="notif-header">
                            <h4>Notificaciones del Sistema</h4>
                            <?php if ($totalNoLeidas > 0): ?>
                                <form action="/directivo/alertas/leer-todas" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
                                    <input type="hidden" name="redirect" value="<?= Security::e($_SERVER['REQUEST_URI'] ?? '/directivo/dashboard') ?>">
                                    <button type="submit">Marcar leídas</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="notif-list">
                            <?php if (empty($alertasTopbar)): ?>
                                <div class="notif-item" style="justify-content: center; cursor: default;">
                                    <div class="notif-text">
                                        <p style="color: var(--text-muted); margin: 0;">No hay notificaciones recientes.</p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($alertasTopbar as $alerta): ?>
                                    <?php
                                    $bgAvatar = match ($alerta['severidad']) {
                                        'critical' => 'var(--danger)',
                                        'warning'  => 'var(--yellow)',
                                        default    => 'var(--blue)',
                                    };
                                    ?>
                                    <div class="notif-item <?= (int)$alerta['leida'] === 0 ? 'unread' : '' ?>"
                                         onclick="window.location.href='/directivo/alertas'">
                                        <div class="notif-avatar" style="background: <?= $bgAvatar ?>;">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                                        </div>
                                        <div class="notif-text">
                                            <p><strong><?= Security::e($alerta['titulo']) ?>:</strong> <?= Security::e($alerta['descripcion']) ?></p>
                                            <small><?= Security::e($alerta['fecha_legible']) ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="notif-footer">
                            <a href="/directivo/alertas">Ver todas las alertas</a>
                        </div>
                    </div>
                </div>

                <div class="profile-wrapper" id="profileWrapper">
                    <button type="button" class="profile" id="profileToggleBtn" title="Perfil">
                        <div class="avatar" style="background: var(--blue);"><?= Security::e($iniciales) ?></div>
                    </button>

                    <div class="profile-dropdown" id="profileDropdown">
                        <div class="profile-dropdown-header">
                            <div class="avatar large" style="background: var(--blue);"><?= Security::e($iniciales) ?></div>
                            <div class="profile-dropdown-info">
                                <h4><?= Security::e($nombreUsuario) ?></h4>
                                <p><?= Security::e($rolNombre) ?></p>
                            </div>
                        </div>
                        <div class="profile-dropdown-body">
                            <button type="button" class="dropdown-item" id="themeToggleBtn">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                                Activar Modo Oscuro
                            </button>
                            <div class="nav-divider" style="margin: 5px 0;"></div>
                            <form action="/logout" method="POST" style="margin: 0;">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
                                <button type="submit" class="dropdown-item" style="color: var(--danger);">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                    Cerrar sesión
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <?= $contenido ?>
    </main>

    <script src="<?= Security::e(Theme::asset('/assets/js/app.js')) ?>"></script>
</body>
</html>
<?php
declare(strict_types=1);

use App\Core\Security;
use App\Core\Theme;

$configColegio = Theme::obtenerConfig();

$usuario       = $_SESSION['usuario'] ?? [];
$nombreUsuario = $usuario['nombre_completo'] ?? 'Docente';
$correoUsuario = $usuario['correo'] ?? '';
$fotoUrl       = $usuario['foto_url'] ?? null;

$limpioNombre = preg_replace('/^(Dra\.|Dr\.|Mtra\.|Mtro\.|Ing\.|Lic\.)\s*/i', '', trim($nombreUsuario)) ?? $nombreUsuario;
$partesNombre = preg_split('/\s+/', trim($limpioNombre)) ?: ['DO'];
$iniciales    = mb_strtoupper(
    mb_substr($partesNombre[0] ?? 'D', 0, 1) .
    mb_substr($partesNombre[1] ?? ($partesNombre[0] ?? 'O'), 0, 1)
);

$nombreColegio   = $configColegio['nombre_institucion'] ?? 'Colegio Martinie';
$palabrasColegio = explode(' ', trim($nombreColegio), 2);
$colegioLinea1   = mb_strtoupper($palabrasColegio[0] ?? 'COLEGIO');
$colegioLinea2   = mb_strtoupper($palabrasColegio[1] ?? 'MARTINIE');
$logoColegio     = $configColegio['logo_url'] ?? null;

$paginaActiva     = $paginaActiva ?? 'dashboard';
$claseActivaId    = (int)($claseActivaId ?? 0);
$clasesMenu       = $clasesMenu ?? [];
$notifsTopbar     = $notifsTopbar ?? [];
$totalNoLeidas    = (int)($totalNotifsNoLeidas ?? 0);
$csrfToken        = $csrf_token ?? Security::csrfToken();
$clasesAbierto    = $paginaActiva === 'clase';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Security::e($csrfToken) ?>">
    <title><?= Security::e($tituloPagina ?? 'Portal Docente - Colegio Martinie') ?></title>
    <link rel="stylesheet" href="<?= Security::e(Theme::asset('/assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= Security::e(Theme::asset('/assets/css/docente.css')) ?>">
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
                <div style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <?php if (!empty($logoColegio)): ?>
                        <img src="<?= Security::e($logoColegio) ?>" alt="Logo Institucional" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                    <?php else: ?>
                        <svg class="eagle-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                            <path d="M50 10 L85 45 L95 25 L50 85 L5 25 L15 45 Z" fill="none" stroke="currentColor" stroke-width="6" stroke-linejoin="round"/>
                            <path d="M50 35 L65 55 L50 75 L35 55 Z" fill="currentColor"/>
                        </svg>
                    <?php endif; ?>
                </div>
                <h1><?= Security::e($colegioLinea1) ?><br><?= Security::e($colegioLinea2) ?></h1>
            </div>
            <button type="button" class="close-sidebar-btn" id="closeSidebarBtn" title="Ocultar menú lateral">
                <svg class="icon-collapse-desktop" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="11 17 6 12 11 7"></polyline><polyline points="18 17 13 12 18 7"></polyline></svg>
                <svg class="icon-close-mobile" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="nav-menu">
            <a href="/docente/dashboard" class="nav-item <?= $paginaActiva === 'dashboard' ? 'active' : '' ?>">Página principal</a>

            <details class="nav-details" <?= $clasesAbierto ? 'open' : '' ?>>
                <summary class="nav-item <?= $clasesAbierto ? 'active' : '' ?>">
                    Mis Clases <span style="font-size: 10px;">&#9660;</span>
                </summary>
                <div class="sub-nav">
                    <?php if (empty($clasesMenu)): ?>
                        <span class="sub-nav-item" style="cursor: default; opacity: 0.7;">Sin clases asignadas</span>
                    <?php else: ?>
                        <?php foreach ($clasesMenu as $cm): ?>
                            <a href="/docente/clase/<?= (int)$cm['id'] ?>"
                               class="sub-nav-item <?= $claseActivaId === (int)$cm['id'] ? 'active-sub' : '' ?>">
                                <?= Security::e($cm['nombre'] . ' (' . $cm['grupo_codigo'] . ')') ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </details>

            <a href="/docente/revision" class="nav-item <?= $paginaActiva === 'revision' ? 'active' : '' ?>">Fila de revisión</a>
            <a href="/docente/proyectos" class="nav-item <?= $paginaActiva === 'proyectos' ? 'active' : '' ?>">Proyectos ABP</a>
            <a href="/docente/equipos" class="nav-item <?= $paginaActiva === 'equipos' ? 'active' : '' ?>">Equipos de trabajo</a>
            <a href="/docente/rubricas" class="nav-item <?= $paginaActiva === 'rubricas' ? 'active' : '' ?>">Rúbricas analíticas</a>
            <a href="/docente/participacion" class="nav-item <?= $paginaActiva === 'participacion' ? 'active' : '' ?>">Participación en aula</a>
            <a href="/docente/canjes" class="nav-item <?= $paginaActiva === 'canjes' ? 'active' : '' ?>">Canjes de beneficios</a>
            <a href="/docente/historial" class="nav-item <?= $paginaActiva === 'historial' ? 'active' : '' ?>">Historial de evaluación</a>
        </div>

        <div>
            <div class="nav-divider"></div>
            <?php if ($paginaActiva !== 'dashboard'): ?>
                <a href="<?= Security::e($urlVolver ?? '/docente/dashboard') ?>" class="nav-item nav-item-back">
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
                            <h4>Notificaciones Docentes</h4>
                            <?php if ($totalNoLeidas > 0): ?>
                                <form action="/docente/notificaciones/leer-todas" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
                                    <input type="hidden" name="redirect" value="<?= Security::e($_SERVER['REQUEST_URI'] ?? '/docente/dashboard') ?>">
                                    <button type="submit">Marcar leídas</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="notif-list">
                            <?php if (empty($notifsTopbar)): ?>
                                <div class="notif-item" style="justify-content: center; cursor: default;">
                                    <div class="notif-text">
                                        <p style="color: var(--text-muted); margin: 0;">No tienes notificaciones recientes.</p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($notifsTopbar as $n): ?>
                                    <?php
                                    $bgNotif = match ($n['tipo']) {
                                        'alerta_rendimiento' => 'var(--danger)',
                                        'visita_tutor'       => 'var(--success)',
                                        'comunicado'         => 'var(--blue)',
                                        default              => 'var(--accent)',
                                    };
                                    ?>
                                    <div class="notif-item <?= (int)$n['leida'] === 0 ? 'unread' : '' ?>"
                                         onclick="window.location.href='<?= Security::e($n['url_destino'] ?: '/docente/notificaciones') ?>'">
                                        <div class="notif-avatar" style="background: <?= $bgNotif ?>;">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path></svg>
                                        </div>
                                        <div class="notif-text">
                                            <p><strong><?= Security::e($n['titulo']) ?>:</strong> <?= Security::e($n['mensaje']) ?></p>
                                            <small><?= Security::e($n['fecha_legible']) ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="notif-footer">
                            <a href="/docente/notificaciones">Ver todas las notificaciones &rarr;</a>
                        </div>
                    </div>
                </div>

                <div class="profile-wrapper" id="profileWrapper">
                    <button type="button" class="profile" id="profileToggleBtn" title="Perfil">
                        <div class="avatar" style="background: var(--accent);">
                            <?php if (!empty($fotoUrl)): ?>
                                <img src="<?= Security::e($fotoUrl) ?>" alt="Foto de perfil" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <?= Security::e($iniciales) ?>
                            <?php endif; ?>
                        </div>
                    </button>

                    <div class="profile-dropdown" id="profileDropdown">
                        <div class="profile-dropdown-header">
                            <div class="avatar large" style="background: var(--accent);">
                                <?php if (!empty($fotoUrl)): ?>
                                    <img src="<?= Security::e($fotoUrl) ?>" alt="Foto de perfil" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <?= Security::e($iniciales) ?>
                                <?php endif; ?>
                            </div>
                            <div class="profile-dropdown-info">
                                <h4><?= Security::e($nombreUsuario) ?></h4>
                                <p><?= Security::e($correoUsuario) ?></p>
                            </div>
                        </div>
                        <div class="profile-dropdown-body">
                            <a href="/docente/configuracion" class="dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                                Configuración de cuenta
                            </a>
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
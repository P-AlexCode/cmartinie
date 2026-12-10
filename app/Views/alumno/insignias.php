<?php
declare(strict_types=1);

use App\Core\Security;

$sig         = $perfil['siguiente_nivel'] ?? null;
$nombreAl    = $_SESSION['usuario']['nombre_completo'] ?? 'Estudiante';
$totalDesbl  = count($desbloqueadas);
$totalBloq   = count($bloqueadas);

$svgEmblemas = [
    'emblem-bronze'  => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"></circle><path d="M12 9v4l2 2"></path><path d="M5 3 2 6"></path><path d="m22 6-3-3"></path><path d="M6.38 18.7 4 21"></path><path d="M17.64 18.67 20 21"></path></svg>',
    'emblem-target'  => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg>',
    'emblem-pioneer' => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path><line x1="4" y1="22" x2="4" y2="15"></line></svg>',
    'emblem-fire'    => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path></svg>',
    'emblem-diamond' => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12l4 6-10 13L2 9Z"></path><path d="M11 3 8 9l4 13 4-13-3-6"></path><path d="M2 9h20"></path></svg>',
    'emblem-owl'     => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>',
    'emblem-math'    => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"></rect><line x1="8" y1="6" x2="16" y2="6"></line><line x1="16" y1="14" x2="16" y2="18"></line><path d="M16 10h.01"></path><path d="M12 10h.01"></path><path d="M8 10h.01"></path><path d="M12 14h.01"></path><path d="M8 14h.01"></path><path d="M12 18h.01"></path><path d="M8 18h.01"></path></svg>',
    'emblem-globe'   => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>',
    'emblem-synergy' => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>',
    'emblem-shield'  => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg>',
    'emblem-rocket'  => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"></path><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"></path><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path></svg>',
    'emblem-crown'   => '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"></path></svg>',
];
?>
<div class="content-pad" style="max-width: 1250px;">
<?php if (!empty($flashExito)): ?>
    <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
<?php endif; ?>
<?php if (!empty($flashError)): ?>
    <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
<?php endif; ?>

    <div class="level-hero">
        <div class="level-hero-left">
            <div class="rank-shield">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"></path>
                </svg>
            </div>
            <div class="level-hero-text">
                <span class="level-pill">Rango Estudiantil ABP</span>
                <h3>Nivel <?= (int)$perfil['numero_nivel'] ?>: <?= Security::e($perfil['nivel_titulo']) ?></h3>
                <p><?= Security::e($nombreAl) ?> · Matrícula: <?= Security::e($perfil['matricula']) ?> · Grupo <?= Security::e($perfil['grupo_codigo']) ?></p>
            </div>
        </div>

        <div class="level-progress-box">
            <div class="level-progress-top">
                <?php if ($sig !== null): ?>
                    <span>Progreso al Nivel <?= (int)$sig['numero_nivel'] ?>: <?= Security::e($sig['titulo']) ?></span>
                    <span><?= number_format((int)$perfil['xp_total']) ?> / <?= number_format((int)$sig['xp_minimo']) ?> XP</span>
                <?php else: ?>
                    <span>Nivel Máximo Alcanzado</span>
                    <span><?= number_format((int)$perfil['xp_total']) ?> XP</span>
                <?php endif; ?>
            </div>
            <div class="level-progress-bar">
                <div class="level-progress-fill" style="width: <?= (int)$perfil['pct_nivel'] ?>%;"></div>
            </div>
            <div class="level-progress-sub">
                <span><?= (int)$perfil['pct_nivel'] ?>% completado</span>
                <span>
                    <?php if ($sig !== null): ?>
                        Faltan <?= number_format((int)$perfil['xp_faltante']) ?> XP para subir de rango
                    <?php else: ?>
                        Rango máximo de excelencia ABP
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </div>

    <div class="gamification-header">
        <div class="stat-card">
            <div class="stat-card-icon" style="background: var(--warning-light); color: var(--warning-text);">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path><path d="M4 22h16"></path><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path></svg>
            </div>
            <div class="stat-info">
                <h4>Nivel Actual</h4>
                <strong>Nivel <?= (int)$perfil['numero_nivel'] ?>: <?= Security::e($perfil['nivel_titulo']) ?></strong>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-icon" style="background: var(--blue-light); color: var(--blue-text);">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
            </div>
            <div class="stat-info">
                <h4>Puntos de Experiencia</h4>
                <strong><?= number_format((int)$perfil['xp_total']) ?> XP</strong>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-icon" style="background: var(--danger-light); color: var(--danger-text);">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path></svg>
            </div>
            <div class="stat-info">
                <h4>Racha Actual</h4>
                <strong><?= (int)$perfil['racha_entregas_tiempo'] ?> Entregas a Tiempo</strong>
            </div>
        </div>
    </div>

    <div class="controls-bar">
        <div class="filter-tabs">
            <button type="button" class="filter-tab active" onclick="filtrarInsignias('todas', this)">Todas las Insignias (<?= (int)$totalCatalogo ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarInsignias('desbloqueadas', this)">Desbloqueadas (<?= $totalDesbl ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarInsignias('bloqueadas', this)">Próximos Desafíos (<?= $totalBloq ?>)</button>
        </div>
    </div>

    <div id="unlockedSection">
        <h3 class="section-title">Insignias Desbloqueadas <span><?= $totalDesbl ?> / <?= (int)$totalCatalogo ?> Obtenidas</span></h3>
        <?php if (empty($desbloqueadas)): ?>
            <div class="card">
                <div class="empty-state" style="padding: 20px;">
                    Aún no has desbloqueado insignias. Acredita tus primeros hitos a tiempo para comenzar tu colección.
                </div>
            </div>
        <?php else: ?>
            <div class="insignias-grid">
                <?php foreach ($desbloqueadas as $ins): ?>
                    <?php
                    $css = $ins['emblema_css'] ?: 'emblem-bronze';
                    $svg = $svgEmblemas[$css] ?? $svgEmblemas['emblem-bronze'];
                    ?>
                    <div class="insignia-card"
                         data-title="<?= Security::e($ins['nombre']) ?>"
                         data-desc="<?= Security::e($ins['descripcion']) ?>"
                         data-benefit="<?= Security::e($ins['beneficio_texto']) ?>"
                         data-status="<?= Security::e('Obtenida el ' . $ins['fecha_obtenida'] . '. ' . $ins['regla_texto']) ?>"
                         onclick="abrirModalInsignia(this)">
                        <div>
                            <div class="emblem-badge <?= Security::e($css) ?>"><?= $svg ?></div>
                            <h3><?= Security::e($ins['nombre']) ?></h3>
                            <p><?= Security::e($ins['descripcion']) ?></p>
                        </div>
                        <div>
                            <div class="benefit-tag">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                <?= Security::e($ins['beneficio_texto']) ?>
                            </div><br>
                            <div class="date-earned">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Obtenida el <?= Security::e($ins['fecha_obtenida']) ?>
                            </div>
                            <?php $esVisible = (int)($ins['visible_en_perfil'] ?? 1) === 1; ?>
                            <form action="/alumno/insignias/visibilidad" method="POST" style="margin-top: 10px;" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                <input type="hidden" name="insignia_id" value="<?= (int)$ins['id'] ?>">
                                <button type="submit" class="btn-action-outline" style="padding: 5px 10px; font-size: 11.5px; width: 100%; justify-content: center;">
                                    <?= $esVisible ? 'Visible en perfil (Ocultar)' : 'Oculta en perfil (Mostrar)' ?>
                                </button>
                            </form>
                            <?php $estadoCanje = $ins['canje_estado'] ?? null; ?>
                            <div style="margin-top: 8px;" onclick="event.stopPropagation();">
                                <?php if ($estadoCanje === 'aplicado'): ?>
                                    <span class="badge completed" style="width: 100%; justify-content: center;">
                                        Beneficio aplicado<?= !empty($ins['canje_materia_nombre']) ? ' · ' . Security::e($ins['canje_materia_nombre']) : '' ?>
                                    </span>
                                <?php elseif ($estadoCanje === 'solicitado'): ?>
                                    <span class="badge in-review" style="width: 100%; justify-content: center;">
                                        En revisión docente<?= !empty($ins['canje_materia_nombre']) ? ' · ' . Security::e($ins['canje_materia_nombre']) : '' ?>
                                    </span>
                                <?php else: ?>
                                    <button type="button"
                                            class="btn-action-primary"
                                            style="padding: 6px 10px; font-size: 11.5px; width: 100%; justify-content: center;"
                                            data-ins-id="<?= (int)$ins['id'] ?>"
                                            data-ins-nombre="<?= Security::e($ins['nombre']) ?>"
                                            data-ins-beneficio="<?= Security::e($ins['beneficio_texto']) ?>"
                                            onclick="abrirModalCanje(this)">
                                        <?= $estadoCanje === 'rechazado' ? 'Volver a solicitar canje' : 'Solicitar beneficio' ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="lockedSection">
        <h3 class="section-title" style="margin-top: 10px;">Próximos Desafíos <span><?= $totalBloq ?> En progreso</span></h3>
        <?php if (empty($bloqueadas)): ?>
            <div class="card">
                <div class="empty-state" style="padding: 20px;">Has desbloqueado todas las insignias disponibles en la vitrina.</div>
            </div>
        <?php else: ?>
            <div class="insignias-grid">
                <?php foreach ($bloqueadas as $ins): ?>
                    <?php
                    $css = $ins['emblema_css'] ?: 'emblem-diamond';
                    $svg = $svgEmblemas[$css] ?? $svgEmblemas['emblem-diamond'];
                    ?>
                    <div class="insignia-card locked"
                         data-title="<?= Security::e($ins['nombre']) ?>"
                         data-desc="<?= Security::e($ins['descripcion']) ?>"
                         data-benefit="<?= Security::e($ins['beneficio_texto']) ?>"
                         data-status="<?= Security::e($ins['regla_texto'] . ' (' . $ins['progreso_texto'] . ')') ?>"
                         onclick="abrirModalInsignia(this)">
                        <div style="width: 100%;">
                            <div class="emblem-badge <?= Security::e($css) ?>"><?= $svg ?></div>
                            <h3><?= Security::e($ins['nombre']) ?></h3>
                            <p><?= Security::e($ins['descripcion']) ?></p>

                            <div class="challenge-progress">
                                <div class="challenge-progress-top">
                                    <span><?= Security::e($ins['progreso_label']) ?></span>
                                    <span><?= Security::e($ins['progreso_texto']) ?></span>
                                </div>
                                <div class="challenge-bar">
                                    <div class="challenge-fill" style="width: <?= (int)$ins['progreso_pct'] ?>%;"></div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <div class="benefit-tag"><?= Security::e($ins['beneficio_texto']) ?></div><br>
                            <div class="requirement">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                <?= Security::e($ins['regla_texto']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal-overlay" id="badgeModal">
    <div class="modal-card">
        <button type="button" class="modal-close" onclick="cerrarModalInsignia()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
        <h3 id="modalBadgeTitle" style="font-size: 19px; font-weight: 800; margin-bottom: 8px; color: var(--text-dark);">Insignia</h3>
        <p id="modalBadgeDesc" style="font-size: 13.5px; color: var(--text-muted); line-height: 1.5; margin-bottom: 14px;"></p>
        <div class="benefit-tag" id="modalBadgeBenefit" style="margin-bottom: 0;"></div>
        <div class="modal-info-box">
            <span>Regla Automática del Sistema</span>
            <div id="modalBadgeStatus"></div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="canjeModal">
    <form class="modal-card" action="/alumno/insignias/canjear" method="POST" style="max-width: 460px;">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="insignia_id" id="canjeInsigniaId">

        <button type="button" class="modal-close" onclick="cerrarModalCanje()" aria-label="Cerrar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>

        <h3 style="font-size: 19px; font-weight: 800; color: var(--text-dark); margin-bottom: 6px;">Solicitar Canje de Beneficio</h3>
        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
            Insignia: <strong id="canjeInsigniaNombre"></strong>
        </p>

        <div class="benefit-tag" id="canjeBeneficioTexto" style="margin-bottom: 16px;"></div>

        <div class="form-group">
            <label for="canjeMateriaSelect">¿En qué materia deseas aplicar este beneficio? *</label>
            <select class="form-control" name="materia_grupo_id" id="canjeMateriaSelect" required>
                <?php if (empty($clasesMenu)): ?>
                    <option value="">No tienes materias activas inscritas</option>
                <?php else: ?>
                    <option value="">Selecciona una materia...</option>
                    <?php foreach ($clasesMenu as $cm): ?>
                        <option value="<?= (int)$cm['id'] ?>">
                            <?= Security::e($cm['nombre'] . ' — Grupo ' . $cm['grupo_codigo'] . ' (' . $cm['docente_nombre'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <small style="display: block; margin-top: 6px; font-size: 11.5px; color: var(--text-muted);">
                La solicitud se enviará directamente al docente titular de la materia que elijas para su aprobación.
            </small>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 18px;">
            <button type="button" class="btn-action-outline" style="flex: 1; justify-content: center;" onclick="cerrarModalCanje()">Cancelar</button>
            <button type="submit" class="btn-action-primary" style="flex: 1; justify-content: center;" <?= empty($clasesMenu) ? 'disabled' : '' ?>>Enviar al docente</button>
        </div>
    </form>
</div>

<script>
    function filtrarInsignias(tipo, btn) {
        document.querySelectorAll('.filter-tab').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');

        const unlocked = document.getElementById('unlockedSection');
        const locked   = document.getElementById('lockedSection');

        unlocked.style.display = (tipo === 'todas' || tipo === 'desbloqueadas') ? 'block' : 'none';
        locked.style.display   = (tipo === 'todas' || tipo === 'bloqueadas') ? 'block' : 'none';
    }

    function abrirModalInsignia(card) {
        document.getElementById('modalBadgeTitle').textContent   = card.getAttribute('data-title') || '';
        document.getElementById('modalBadgeDesc').textContent    = card.getAttribute('data-desc') || '';
        document.getElementById('modalBadgeBenefit').textContent = 'Recompensa: ' + (card.getAttribute('data-benefit') || '');
        document.getElementById('modalBadgeStatus').textContent  = card.getAttribute('data-status') || '';
        document.getElementById('badgeModal').classList.add('active');
    }

    function cerrarModalInsignia() {
        document.getElementById('badgeModal').classList.remove('active');
    }

    window.addEventListener('click', (e) => {
        const modal = document.getElementById('badgeModal');
        if (e.target === modal) cerrarModalInsignia();
    });

    function abrirModalCanje(btn) {
        document.getElementById('canjeInsigniaId').value            = btn.getAttribute('data-ins-id') || '';
        document.getElementById('canjeInsigniaNombre').textContent  = btn.getAttribute('data-ins-nombre') || '';
        document.getElementById('canjeBeneficioTexto').textContent  = 'Beneficio: ' + (btn.getAttribute('data-ins-beneficio') || '');
        const sel = document.getElementById('canjeMateriaSelect');
        if (sel) sel.value = '';
        document.getElementById('canjeModal').classList.add('active');
    }

    function cerrarModalCanje() {
        document.getElementById('canjeModal').classList.remove('active');
    }

    window.addEventListener('click', (e) => {
        const cm = document.getElementById('canjeModal');
        if (e.target === cm) cerrarModalCanje();
    });
</script>
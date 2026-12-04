<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad narrow">
    <div class="page-header">
        <div>
            <h3>Bandeja de Sistema</h3>
            <p>Registro completo de notificaciones operativas, alertas académicas y avisos del sistema ABP.</p>
        </div>
    </div>

    <div class="role-tabs">
        <button type="button" class="role-tab-btn active" onclick="filtrarAlertas('todas', this)">Todas las Alertas (<?= count($alertas) ?>)</button>
        <button type="button" class="role-tab-btn" onclick="filtrarAlertas('unread', this)">No Leídas (<?= (int)$noLeidas ?>)</button>
        <button type="button" class="role-tab-btn" onclick="filtrarAlertas('critical', this)">Críticas</button>
        <button type="button" class="role-tab-btn" onclick="filtrarAlertas('warning', this)">Advertencias</button>
    </div>

    <?php if ((int)$noLeidas > 0): ?>
        <div class="inbox-actions">
            <form action="/directivo/alertas/leer-todas" method="POST" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <input type="hidden" name="redirect" value="/directivo/alertas">
                <button type="submit" class="btn-text">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Marcar todas como leídas
                </button>
            </form>
        </div>
    <?php endif; ?>

    <div class="alerts-container" id="alertsContainer">
        <?php if (empty($alertas)): ?>
            <div class="empty-box">
                No existen alertas registradas en el historial del sistema.
            </div>
        <?php else: ?>
            <?php foreach ($alertas as $alerta): ?>
                <?php
                $esNoLeida = (int)$alerta['leida'] === 0;
                $sev = in_array($alerta['severidad'], ['critical', 'warning', 'info'], true) ? $alerta['severidad'] : 'info';
                ?>
                <div class="alert-row <?= $esNoLeida ? 'unread' : '' ?> <?= Security::e($sev) ?>"
                     data-status="<?= $esNoLeida ? 'unread' : 'read' ?>"
                     data-type="<?= Security::e($sev) ?>">
                    <div class="alert-icon-box">
                        <?php if ($sev === 'critical'): ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                        <?php elseif ($sev === 'warning'): ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <?php else: ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        <?php endif; ?>
                    </div>
                    <div class="alert-content">
                        <div class="alert-content-header">
                            <h4 class="alert-title"><?= Security::e($alerta['titulo']) ?></h4>
                            <span class="alert-time"><?= Security::e($alerta['fecha_legible']) ?></span>
                        </div>
                        <p class="alert-desc"><?= Security::e($alerta['descripcion']) ?></p>
                        <div class="alert-actions-bar">
                            <?php if (!empty($alerta['url_accion'])): ?>
                                <a href="<?= Security::e($alerta['url_accion']) ?>" class="btn-action-primary">
                                    Atender alerta
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                </a>
                            <?php endif; ?>

                            <?php if ($esNoLeida): ?>
                                <form action="/directivo/alertas/leer" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="alerta_id" value="<?= (int)$alerta['id'] ?>">
                                    <button type="submit" class="btn-text" style="color: var(--text-muted); font-weight: 500;">Marcar leída</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    function filtrarAlertas(filtro, btnElement) {
        document.querySelectorAll('.role-tab-btn').forEach((btn) => btn.classList.remove('active'));
        btnElement.classList.add('active');

        const rows = document.querySelectorAll('.alert-row');
        rows.forEach((row) => {
            if (filtro === 'todas') {
                row.style.display = 'flex';
            } else if (filtro === 'unread') {
                row.style.display = row.classList.contains('unread') ? 'flex' : 'none';
            } else {
                row.style.display = row.getAttribute('data-type') === filtro ? 'flex' : 'none';
            }
        });
    }
</script>
<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad narrow">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap;">
        <div>
            <h3>Bandeja de Alertas Tempranas</h3>
            <p>Monitoreo automático de focos rojos por inactividad, nivel Preformal e hitos vencidos sin evaluar.</p>
        </div>

        <form action="/directivo/alertas/escanear" method="POST" style="margin: 0;">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
            <button type="submit" class="btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                Escanear Inactividad y Atrasos
            </button>
        </form>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><span><?= Security::e($flashExito) ?></span></div>
    <?php endif; ?>

    <div class="role-tabs">
        <button type="button" class="role-tab-btn active" onclick="filtrarAlertas('todas', this)">Todas (<?= count($alertas) ?>)</button>
        <button type="button" class="role-tab-btn" onclick="filtrarAlertas('unread', this)">No Leídas (<?= (int)$noLeidas ?>)</button>
        <button type="button" class="role-tab-btn" onclick="filtrarAlertas('critical', this)">Críticas</button>
        <button type="button" class="role-tab-btn" onclick="filtrarAlertas('en_seguimiento', this)">En seguimiento (<?= (int)$seguimiento ?>)</button>
        <button type="button" class="role-tab-btn" onclick="filtrarAlertas('resuelta', this)">Resueltas (<?= (int)$resueltas ?>)</button>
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
                $esNoLeida   = (int)$alerta['leida'] === 0 && $alerta['estado'] !== 'resuelta';
                $sev         = in_array($alerta['severidad'], ['critical', 'warning', 'info'], true) ? $alerta['severidad'] : 'info';
                $estado      = (string)($alerta['estado'] ?? 'activa');
                $estadoLabel = match ($estado) {
                    'en_seguimiento' => 'En seguimiento',
                    'resuelta'       => 'Resuelta',
                    default          => 'Activa',
                };
                $estadoStyle = match ($estado) {
                    'en_seguimiento' => 'background: var(--warning-light); color: var(--warning-text);',
                    'resuelta'       => 'background: var(--success-light); color: var(--success-text);',
                    default          => 'background: var(--danger-light); color: var(--danger-text);',
                };
                ?>
                <div class="alert-row <?= $esNoLeida ? 'unread' : '' ?> <?= Security::e($sev) ?>"
                     data-status="<?= $esNoLeida ? 'unread' : 'read' ?>"
                     data-type="<?= Security::e($sev) ?>"
                     data-state="<?= Security::e($estado) ?>">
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
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <h4 class="alert-title"><?= Security::e($alerta['titulo']) ?></h4>
                                <span style="padding: 3px 9px; border-radius: 12px; font-size: 11px; font-weight: 700; <?= $estadoStyle ?>">
                                    <?= Security::e($estadoLabel) ?>
                                </span>
                            </div>
                            <span class="alert-time"><?= Security::e($alerta['fecha_legible']) ?></span>
                        </div>
                        <p class="alert-desc"><?= Security::e($alerta['descripcion']) ?></p>

                        <?php if (!empty($alerta['atendida_por_nombre'])): ?>
                            <div style="font-size: 11.5px; color: var(--text-muted); margin-bottom: 8px;">
                                Atendida por <?= Security::e($alerta['atendida_por_nombre']) ?><?= !empty($alerta['resuelta_fmt']) ? ' · Resuelta el ' . Security::e($alerta['resuelta_fmt']) : '' ?>
                            </div>
                        <?php endif; ?>

                        <div class="alert-actions-bar" style="flex-wrap: wrap;">
                            <?php if (!empty($alerta['url_accion'])): ?>
                                <a href="<?= Security::e($alerta['url_accion']) ?>" class="btn-action-primary">
                                    Ir al módulo
                                </a>
                            <?php endif; ?>

                            <?php if ($estado !== 'en_seguimiento' && $estado !== 'resuelta'): ?>
                                <form action="/directivo/alertas/estado" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="alerta_id" value="<?= (int)$alerta['id'] ?>">
                                    <input type="hidden" name="estado" value="en_seguimiento">
                                    <button type="submit" class="btn-secondary" style="padding: 6px 12px; font-size: 12px;">En seguimiento</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($estado !== 'resuelta'): ?>
                                <form action="/directivo/alertas/estado" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="alerta_id" value="<?= (int)$alerta['id'] ?>">
                                    <input type="hidden" name="estado" value="resuelta">
                                    <button type="submit" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; color: var(--success-text);">Marcar resuelta</button>
                                </form>
                            <?php else: ?>
                                <form action="/directivo/alertas/estado" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="alerta_id" value="<?= (int)$alerta['id'] ?>">
                                    <input type="hidden" name="estado" value="activa">
                                    <button type="submit" class="btn-text" style="color: var(--text-muted);">Reabrir</button>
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

        document.querySelectorAll('.alert-row').forEach((row) => {
            let show = true;
            if (filtro === 'unread') {
                show = row.classList.contains('unread');
            } else if (filtro === 'critical') {
                show = row.getAttribute('data-type') === 'critical';
            } else if (filtro === 'en_seguimiento' || filtro === 'resuelta') {
                show = row.getAttribute('data-state') === filtro;
            }
            row.style.display = show ? 'flex' : 'none';
        });
    }
</script>
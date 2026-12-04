<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1000px;">
    <div class="page-header">
        <h3>Tus Notificaciones</h3>
        <?php if ((int)$noLeidas > 0): ?>
            <form action="/alumno/notificaciones/leer-todas" method="POST" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <input type="hidden" name="redirect" value="/alumno/notificaciones">
                <button type="submit" class="btn-action-outline" style="color: var(--blue);">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Marcar todas como leídas
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div class="tabs">
        <button type="button" class="tab-btn active" onclick="filtrarNotificaciones('todas', this)">Todas (<?= count($notificaciones) ?>)</button>
        <button type="button" class="tab-btn" onclick="filtrarNotificaciones('unread', this)">No leídas (<?= (int)$noLeidas ?>)</button>
        <button type="button" class="tab-btn" onclick="filtrarNotificaciones('evaluaciones', this)">Evaluaciones y Logros</button>
        <button type="button" class="tab-btn" onclick="filtrarNotificaciones('sistema', this)">Avisos del Sistema</button>
    </div>

    <div class="notif-container" id="listaNotificaciones">
        <?php if (empty($notificaciones)): ?>
            <div class="empty-state">No tienes notificaciones registradas por el momento.</div>
        <?php else: ?>
            <?php foreach ($notificaciones as $n): ?>
                <?php
                $noLeida   = (int)$n['leida'] === 0;
                $iconClass = match ($n['tipo']) {
                    'evaluacion' => 'icon-green',
                    'insignia'   => 'icon-gold',
                    'comunicado' => 'icon-system',
                    default      => 'icon-blue',
                };
                ?>
                <div class="notif-row <?= $noLeida ? 'unread' : '' ?>" data-category="<?= Security::e($n['categoria']) ?>">
                    <div class="notif-icon <?= $iconClass ?>">
                        <?php if ($n['tipo'] === 'insignia'): ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>
                        <?php elseif ($n['tipo'] === 'evaluacion'): ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php else: ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        <?php endif; ?>
                    </div>

                    <div class="notif-content">
                        <p><strong><?= Security::e($n['titulo']) ?>:</strong> <?= Security::e($n['mensaje']) ?></p>
                        <div class="notif-time"><?= Security::e($n['fecha_legible']) ?></div>

                        <div class="notif-actions">
                            <?php if (!empty($n['url_destino'])): ?>
                                <a href="<?= Security::e($n['url_destino']) ?>" class="btn-action-outline" style="color: var(--blue);">Ver detalle</a>
                            <?php endif; ?>
                            <?php if ($noLeida): ?>
                                <form action="/alumno/notificaciones/leer" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="notificacion_id" value="<?= (int)$n['id'] ?>">
                                    <button type="submit" class="btn-action-outline">Marcar como leída</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="empty-state" id="emptyNotifState" style="display: none;">
                No tienes notificaciones en esta categoría.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function filtrarNotificaciones(filtro, btn) {
        document.querySelectorAll('.tabs .tab-btn').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');

        const rows = document.querySelectorAll('#listaNotificaciones .notif-row');
        let visibles = 0;

        rows.forEach((row) => {
            const ok = filtro === 'todas'
                || (filtro === 'unread' && row.classList.contains('unread'))
                || row.getAttribute('data-category') === filtro;
            row.style.display = ok ? 'flex' : 'none';
            if (ok) visibles++;
        });

        const empty = document.getElementById('emptyNotifState');
        if (empty) empty.style.display = visibles === 0 ? 'block' : 'none';
    }
</script>
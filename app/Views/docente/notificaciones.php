<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1000px;">
    <div class="page-header">
        <div>
            <h3>Notificaciones Docentes</h3>
            <p>Avisos de Coordinación Académica, confirmaciones de enterado de tutores y alertas del sistema ABP.</p>
        </div>

        <?php if ((int)$noLeidas > 0): ?>
            <form action="/docente/notificaciones/leer-todas" method="POST" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <input type="hidden" name="redirect" value="/docente/notificaciones">
                <button type="submit" class="btn-secondary">Marcar todas como leídas</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="controls-bar">
        <div class="filter-tabs">
            <button type="button" class="filter-tab active" onclick="filtrarNotifsDoc('todas', this)">Todas (<?= count($notificaciones) ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarNotifsDoc('unread', this)">No leídas (<?= (int)$noLeidas ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarNotifsDoc('evaluaciones', this)">Seguimiento y Tutores</button>
            <button type="button" class="filter-tab" onclick="filtrarNotifsDoc('sistema', this)">Avisos Institucionales</button>
        </div>
    </div>

    <div class="notif-container" id="listaNotifsDoc">
        <?php if (empty($notificaciones)): ?>
            <div class="empty-box">No tienes notificaciones registradas.</div>
        <?php else: ?>
            <?php foreach ($notificaciones as $n): ?>
                <?php
                $noLeida   = (int)$n['leida'] === 0;
                $iconClass = match ($n['tipo']) {
                    'visita_tutor'       => 'icon-green',
                    'alerta_rendimiento' => 'icon-red',
                    'comunicado'         => 'icon-blue',
                    default              => 'icon-system',
                };
                ?>
                <div class="notif-row <?= $noLeida ? 'unread' : '' ?>" data-category="<?= Security::e($n['categoria']) ?>">
                    <div class="notif-icon <?= $iconClass ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    </div>
                    <div class="notif-content">
                        <p><strong><?= Security::e($n['titulo']) ?>:</strong> <?= Security::e($n['mensaje']) ?></p>
                        <div class="notif-time"><?= Security::e($n['fecha_legible']) ?></div>
                        <div class="notif-actions">
                            <?php if (!empty($n['url_destino'])): ?>
                                <a href="<?= Security::e($n['url_destino']) ?>" class="btn-secondary">Ver detalle</a>
                            <?php endif; ?>
                            <?php if ($noLeida): ?>
                                <form action="/docente/notificaciones/leer" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="notificacion_id" value="<?= (int)$n['id'] ?>">
                                    <button type="submit" class="btn-secondary">Marcar como leída</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="empty-box" id="emptyNotifDoc" style="display: none;">No hay notificaciones en esta categoría.</div>
        <?php endif; ?>
    </div>
</div>

<script>
    function filtrarNotifsDoc(filtro, btn) {
        document.querySelectorAll('.filter-tab').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');

        const rows = document.querySelectorAll('#listaNotifsDoc .notif-row');
        let visibles = 0;
        rows.forEach((row) => {
            const ok = filtro === 'todas'
                || (filtro === 'unread' && row.classList.contains('unread'))
                || row.getAttribute('data-category') === filtro;
            row.style.display = ok ? 'flex' : 'none';
            if (ok) visibles++;
        });

        const empty = document.getElementById('emptyNotifDoc');
        if (empty) empty.style.display = visibles === 0 ? 'block' : 'none';
    }
</script>
<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1000px;">
    <div class="page-header">
        <h3>Notificaciones Familiares</h3>
        <?php if ((int)$noLeidas > 0): ?>
            <form action="/tutor/notificaciones/leer-todas" method="POST" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <input type="hidden" name="redirect" value="/tutor/notificaciones">
                <button type="submit" class="btn-action-outline" style="color: var(--blue);">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Marcar todas como leídas
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div class="filters-bar">
        <div class="tabs">
            <button type="button" class="tab-btn active" onclick="cambiarCategoriaNotif('todas', this)">Todas (<?= count($notificaciones) ?>)</button>
            <button type="button" class="tab-btn" onclick="cambiarCategoriaNotif('unread', this)">No leídas (<?= (int)$noLeidas ?>)</button>
            <button type="button" class="tab-btn" onclick="cambiarCategoriaNotif('evaluaciones', this)">Evaluaciones y Seguimiento</button>
            <button type="button" class="tab-btn" onclick="cambiarCategoriaNotif('sistema', this)">Avisos Institucionales</button>
        </div>

        <select class="child-filter-select" id="childFilterSelect" onchange="aplicarFiltrosNotifTutor()">
            <option value="todos">Todos los hijos vinculados</option>
            <?php foreach ($hijos as $h): ?>
                <option value="<?= (int)$h['id'] ?>">Hijo(a): <?= Security::e($h['nombre_completo']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="notif-container" id="listaNotificaciones">
        <?php if (empty($notificaciones)): ?>
            <div class="empty-state">No tienes notificaciones familiares registradas.</div>
        <?php else: ?>
            <?php foreach ($notificaciones as $n): ?>
                <?php
                $noLeida   = (int)$n['leida'] === 0;
                $childAttr = $n['alumno_relacionado_id'] !== null ? (string)(int)$n['alumno_relacionado_id'] : 'todos';
                $iconClass = match ($n['tipo']) {
                    'evaluacion' => 'icon-green',
                    'insignia'   => 'icon-gold',
                    'comunicado' => 'icon-system',
                    default      => 'icon-blue',
                };
                $etiqueta = !empty($n['alumno_nombre'])
                    ? 'Estudiante: ' . $n['alumno_nombre'] . (!empty($n['alumno_matricula']) ? ' (' . $n['alumno_matricula'] . ')' : '')
                    : 'Comunicado Oficial · Coordinación Académica';

                $urlDetalle = $n['url_destino'] ?: '/tutor/historial';
                if ($n['alumno_relacionado_id'] !== null && str_starts_with($urlDetalle, '/tutor/') && !str_contains($urlDetalle, '?')) {
                    $urlDetalle .= '?hijo=' . (int)$n['alumno_relacionado_id'];
                }
                ?>
                <div class="notif-row <?= $noLeida ? 'unread' : '' ?>"
                     data-category="<?= Security::e($n['categoria']) ?>"
                     data-child="<?= Security::e($childAttr) ?>">
                    <div class="notif-icon <?= $iconClass ?>">
                        <?php if ($n['tipo'] === 'evaluacion'): ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php elseif ($n['tipo'] === 'insignia'): ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>
                        <?php else: ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        <?php endif; ?>
                    </div>

                    <div class="notif-content">
                        <span class="student-tag"><?= Security::e($etiqueta) ?></span>
                        <p><strong><?= Security::e($n['titulo']) ?>:</strong> <?= Security::e($n['mensaje']) ?></p>
                        <div class="notif-time"><?= Security::e($n['fecha_legible']) ?></div>

                        <div class="notif-actions">
                            <a href="<?= Security::e($urlDetalle) ?>" class="btn-action-outline" style="color: var(--blue);">
                                <?= $n['tipo'] === 'evaluacion' ? 'Ver retroalimentación en historial' : 'Ver detalle' ?>
                            </a>
                            <?php if ($noLeida): ?>
                                <form action="/tutor/notificaciones/leer" method="POST" style="margin: 0;">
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
                No tienes notificaciones registradas con este filtro.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    let currentCategoryFilter = 'todas';

    function cambiarCategoriaNotif(categoria, btn) {
        currentCategoryFilter = categoria;
        document.querySelectorAll('.tabs .tab-btn').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        aplicarFiltrosNotifTutor();
    }

    function aplicarFiltrosNotifTutor() {
        const childSelected = document.getElementById('childFilterSelect').value;
        const rows = document.querySelectorAll('#listaNotificaciones .notif-row');
        let visibles = 0;

        rows.forEach((row) => {
            const isUnread = row.classList.contains('unread');
            const cat      = row.getAttribute('data-category');
            const rowChild = row.getAttribute('data-child');

            const matchCat = currentCategoryFilter === 'todas'
                || (currentCategoryFilter === 'unread' && isUnread)
                || cat === currentCategoryFilter;

            const matchChild = childSelected === 'todos' || rowChild === 'todos' || rowChild === childSelected;

            if (matchCat && matchChild) {
                row.style.display = 'flex';
                visibles++;
            } else {
                row.style.display = 'none';
            }
        });

        const empty = document.getElementById('emptyNotifState');
        if (empty) empty.style.display = visibles === 0 ? 'block' : 'none';
    }
</script>
<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1100px;">

    <div class="controls-bar" style="margin-bottom: 20px;">
        <div class="filter-tabs">
            <button type="button" class="filter-tab active" onclick="cambiarTabHistorial('evals', this)">Evaluaciones (<?= count($evaluaciones) ?>)</button>
            <button type="button" class="filter-tab" onclick="cambiarTabHistorial('xp', this)">Movimientos de XP (<?= count($historialXp) ?>)</button>
        </div>
    </div>

    <!-- PESTAÑA 1: EVALUACIONES + TRAZABILIDAD DE REVISIONES -->
    <div id="histPaneEvals">
        <div class="toolbar">
            <div class="search-box" style="max-width: none; flex: 1;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="search-input" id="searchInput" placeholder="Buscar por fase, proyecto, docente o comentario..." oninput="aplicarFiltrosHistorial()">
            </div>

            <details class="dropdown-filter">
                <summary class="filter-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg>
                    Orden y Filtros
                </summary>
                <div class="dropdown-content">
                    <div class="filter-group">
                        <label>Materia</label>
                        <select id="filterClass" onchange="aplicarFiltrosHistorial()">
                            <option value="all">Todas mis materias</option>
                            <?php foreach ($materias as $matNombre => $matLabel): ?>
                                <option value="<?= Security::e($matNombre) ?>"><?= Security::e($matLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Proyectos</label>
                        <select id="filterProject" onchange="aplicarFiltrosHistorial()">
                            <option value="all">Todos los proyectos</option>
                            <?php foreach ($proyectos as $proyNombre => $proyLabel): ?>
                                <option value="<?= Security::e($proyNombre) ?>"><?= Security::e($proyLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Nivel Obtenido</label>
                        <select id="filterLevel" onchange="aplicarFiltrosHistorial()">
                            <option value="all">Cualquier Nivel</option>
                            <option value="preformal">Preformal (Requiere mejorar)</option>
                            <option value="receptivo">Receptivo (Básico)</option>
                            <option value="resolutivo">Resolutivo (Adecuado)</option>
                            <option value="autonomo">Autónomo (Avanzado)</option>
                            <option value="estrategico">Estratégico (Sobresaliente)</option>
                            <option value="correcciones">Con correcciones</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Ordenar por</label>
                        <select id="sortOrder" onchange="aplicarFiltrosHistorial()">
                            <option value="desc">Más recientes primero</option>
                            <option value="asc">Más antiguos primero</option>
                            <option value="az">Alfabético (A-Z)</option>
                            <option value="za">Alfabético (Z-A)</option>
                        </select>
                    </div>
                </div>
            </details>
        </div>

        <div class="card" id="historyContainer">
            <?php if (empty($evaluaciones)): ?>
                <div class="empty-state">Aún no cuentas con evaluaciones registradas en tu historial.</div>
            <?php else: ?>
                <?php foreach ($evaluaciones as $ev): ?>
                    <div class="history-item"
                         data-class="<?= Security::e($ev['materia_nombre']) ?>"
                         data-project="<?= Security::e($ev['proyecto_nombre']) ?>"
                         data-level="<?= Security::e($ev['level_key']) ?>"
                         data-date="<?= Security::e($ev['fecha_iso']) ?>">
                        <div class="history-header">
                            <div class="history-info">
                                <h4>Fase <?= (int)$ev['hito_orden'] ?>: <?= Security::e($ev['hito_nombre']) ?></h4>
                                <p>
                                    Proyecto: <?= Security::e($ev['proyecto_nombre']) ?><?= $ev['proyecto_estado'] === 'concluido' ? ' (Concluido)' : '' ?>
                                    | Materia: <?= Security::e($ev['materia_nombre']) ?> (<?= Security::e($ev['grupo_codigo']) ?>)
                                    | <?= Security::e($ev['docente_nombre']) ?>
                                    | Evaluado: <?= Security::e($ev['fecha_legible']) ?>
                                </p>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                                <span class="badge <?= Security::e($ev['dominio_class']) ?>">
                                    <?= Security::e($ev['dominio_label']) ?><?= (int)$ev['xp_otorgado'] > 0 ? ' (+' . (int)$ev['xp_otorgado'] . ' XP)' : '' ?>
                                </span>
                                <?php if ($ev['estado'] === 'con_correcciones'): ?>
                                    <span class="badge correcciones">Con correcciones</span>
                                <?php elseif ($ev['estado'] === 'en_revision'): ?>
                                    <span class="badge in-review">En revisión</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($ev['retroalimentacion'])): ?>
                            <div class="history-feedback">
                                "<?= Security::e($ev['retroalimentacion']) ?>"
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($ev['revisiones']) && count($ev['revisiones']) > 1): ?>
                            <details class="revisions-trace">
                                <summary>Ver historial de revisiones (<?= count($ev['revisiones']) ?> registros)</summary>
                                <div class="revisions-list">
                                    <?php foreach ($ev['revisiones'] as $rev): ?>
                                        <div class="revision-entry">
                                            <div style="display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                                                <strong><?= Security::e($rev['docente_nombre']) ?> · <?= Security::e($rev['dominio_label']) ?> (<?= number_format((float)$rev['calificacion_100'], 0) ?>)</strong>
                                                <small style="color: var(--text-muted);"><?= Security::e($rev['fecha_legible']) ?></small>
                                            </div>
                                            <p style="font-size: 12.5px; color: var(--text-muted);">"<?= Security::e($rev['retroalimentacion']) ?>"</p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="empty-state" id="emptyState" style="display: none;">
                    No se encontraron evaluaciones que coincidan con los filtros seleccionados.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- PESTAÑA 2: HISTORIAL DE XP -->
    <div id="histPaneXp" style="display: none;">
        <div class="card">
            <div class="card-header">
                <h3>Movimientos de Experiencia (XP)</h3>
            </div>
            <?php if (empty($historialXp)): ?>
                <div class="empty-state">Aún no registras movimientos de XP.</div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="doc-table">
                        <thead>
                            <tr>
                                <th>Fecha y Hora</th>
                                <th>Origen</th>
                                <th>Concepto</th>
                                <th style="text-align: right;">XP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historialXp as $x): ?>
                                <?php
                                $origenLbl = match ($x['origen']) {
                                    'insignia'      => 'Insignia',
                                    'participacion' => 'Participación',
                                    'ajuste'        => 'Ajuste',
                                    default         => 'Evaluación',
                                };
                                ?>
                                <tr>
                                    <td style="font-size: 12.5px; color: var(--text-muted);"><?= Security::e($x['fecha_legible']) ?></td>
                                    <td><span class="badge <?= $x['origen'] === 'insignia' ? 'resolutivo' : 'autonomo' ?>"><?= Security::e($origenLbl) ?></span></td>
                                    <td style="font-weight: 600; color: var(--text-dark);"><?= Security::e($x['motivo']) ?></td>
                                    <td style="text-align: right; font-weight: 800; color: var(--success);">+<?= (int)$x['xp'] ?> XP</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function cambiarTabHistorial(tab, btn) {
        document.querySelectorAll('.filter-tab').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('histPaneEvals').style.display = tab === 'evals' ? 'block' : 'none';
        document.getElementById('histPaneXp').style.display    = tab === 'xp' ? 'block' : 'none';
    }

    function aplicarFiltrosHistorial() {
        const query    = document.getElementById('searchInput').value.toLowerCase().trim();
        const clase    = document.getElementById('filterClass').value;
        const proyecto = document.getElementById('filterProject').value;
        const nivel    = document.getElementById('filterLevel').value;
        const orden    = document.getElementById('sortOrder').value;

        const container  = document.getElementById('historyContainer');
        const emptyState = document.getElementById('emptyState');
        const items      = Array.from(container.querySelectorAll('.history-item'));
        let visibleCount = 0;

        items.sort((a, b) => {
            if (orden === 'az' || orden === 'za') {
                const titleA = a.querySelector('h4').innerText.trim();
                const titleB = b.querySelector('h4').innerText.trim();
                return orden === 'az'
                    ? titleA.localeCompare(titleB, 'es', { sensitivity: 'base' })
                    : titleB.localeCompare(titleA, 'es', { sensitivity: 'base' });
            }
            const dateA = new Date(a.getAttribute('data-date') || '1970-01-01');
            const dateB = new Date(b.getAttribute('data-date') || '1970-01-01');
            return orden === 'desc' ? dateB - dateA : dateA - dateB;
        });

        items.forEach((item) => {
            if (emptyState) container.insertBefore(item, emptyState);
            const text      = item.textContent.toLowerCase();
            const itemClass = item.getAttribute('data-class');
            const itemProj  = item.getAttribute('data-project');
            const itemLevel = item.getAttribute('data-level');

            const ok = text.includes(query)
                && (clase === 'all' || itemClass === clase)
                && (proyecto === 'all' || itemProj === proyecto)
                && (nivel === 'all' || itemLevel === nivel);

            item.style.display = ok ? 'flex' : 'none';
            if (ok) visibleCount++;
        });

        if (emptyState) emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
    }

    document.addEventListener('click', (event) => {
        const dropdown = document.querySelector('.dropdown-filter');
        if (dropdown && !dropdown.contains(event.target)) {
            dropdown.removeAttribute('open');
        }
    });
</script>
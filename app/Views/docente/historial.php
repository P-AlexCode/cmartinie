<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1120px;">
    <div class="toolbar">
        <div class="search-bar" style="max-width: 420px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="text" class="form-input" id="searchHistDoc" placeholder="Buscar por alumno, matrícula, hito o retroalimentación..." oninput="aplicarFiltrosHistorialDoc()">
        </div>

        <details class="dropdown-filter">
            <summary class="filter-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line></svg>
                Orden y Filtros
            </summary>
            <div class="dropdown-content">
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Materia y Grupo</label>
                    <select class="form-input" id="filterClassDoc" onchange="aplicarFiltrosHistorialDoc()">
                        <option value="all">Todas mis materias</option>
                        <?php foreach ($materias as $mat): ?>
                            <option value="<?= Security::e($mat) ?>"><?= Security::e($mat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label>Proyecto ABP</label>
                    <select class="form-input" id="filterProjDoc" onchange="aplicarFiltrosHistorialDoc()">
                        <option value="all">Todos los proyectos</option>
                        <?php foreach ($proyectos as $pr): ?>
                            <option value="<?= Security::e($pr) ?>"><?= Security::e($pr) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label>Nivel Obtenido</label>
                    <select class="form-input" id="filterLevelDoc" onchange="aplicarFiltrosHistorialDoc()">
                        <option value="all">Cualquier nivel</option>
                        <option value="estrategico">Estratégico</option>
                        <option value="autonomo">Autónomo</option>
                        <option value="resolutivo">Resolutivo</option>
                        <option value="receptivo">Receptivo</option>
                        <option value="preformal">Preformal</option>
                        <option value="correcciones">Con correcciones</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label>Ordenar por</label>
                    <select class="form-input" id="sortOrderDoc" onchange="aplicarFiltrosHistorialDoc()">
                        <option value="desc">Más recientes primero</option>
                        <option value="asc">Más antiguos primero</option>
                        <option value="az">Alumno (A-Z)</option>
                        <option value="za">Alumno (Z-A)</option>
                    </select>
                </div>
            </div>
        </details>
    </div>

    <div class="card" id="historyDocContainer">
        <?php if (empty($evaluaciones)): ?>
            <div class="empty-box">Todavía no has registrado evaluaciones en tus materias.</div>
        <?php else: ?>
            <?php foreach ($evaluaciones as $ev): ?>
                <?php $matLabel = $ev['materia_nombre'] . ' (Gpo ' . $ev['grupo_codigo'] . ')'; ?>
                <div class="history-item"
                     data-class="<?= Security::e($matLabel) ?>"
                     data-project="<?= Security::e($ev['proyecto_nombre']) ?>"
                     data-level="<?= Security::e($ev['level_key']) ?>"
                     data-date="<?= Security::e($ev['fecha_iso']) ?>"
                     data-alumno="<?= Security::e($ev['alumno_nombre']) ?>">
                    <div class="history-header">
                        <div class="history-info">
                            <h4><?= Security::e($ev['alumno_nombre']) ?> (<?= Security::e($ev['matricula']) ?>) · Hito <?= (int)$ev['hito_orden'] ?>: <?= Security::e($ev['hito_nombre']) ?></h4>
                            <p>Proyecto: <?= Security::e($ev['proyecto_nombre']) ?> | Materia: <?= Security::e($matLabel) ?> | Evaluado: <?= Security::e($ev['fecha_legible']) ?></p>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span class="badge <?= Security::e($ev['dominio_class']) ?>">
                                <?= Security::e($ev['dominio_label']) ?><?= (int)$ev['xp_otorgado'] > 0 ? ' (+' . (int)$ev['xp_otorgado'] . ' XP)' : '' ?>
                            </span>
                            <?php if ($ev['estado'] === 'con_correcciones'): ?>
                                <span class="badge correcciones">Con correcciones</span>
                            <?php endif; ?>
                            <?php if ((int)$ev['enterado_tutor'] === 1): ?>
                                <span class="tutor-ack">Tutor enterado</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($ev['retroalimentacion'])): ?>
                        <div class="history-feedback">"<?= Security::e($ev['retroalimentacion']) ?>"</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="empty-box" id="emptyHistDoc" style="display: none;">No se encontraron evaluaciones con los filtros aplicados.</div>
        <?php endif; ?>
    </div>
</div>

<script>
    function aplicarFiltrosHistorialDoc() {
        const q     = document.getElementById('searchHistDoc').value.toLowerCase().trim();
        const cls   = document.getElementById('filterClassDoc').value;
        const proj  = document.getElementById('filterProjDoc').value;
        const lvl   = document.getElementById('filterLevelDoc').value;
        const order = document.getElementById('sortOrderDoc').value;

        const container = document.getElementById('historyDocContainer');
        const emptyBox  = document.getElementById('emptyHistDoc');
        const items     = Array.from(container.querySelectorAll('.history-item'));

        items.sort((a, b) => {
            if (order === 'az' || order === 'za') {
                const nA = a.getAttribute('data-alumno') || '';
                const nB = b.getAttribute('data-alumno') || '';
                return order === 'az' ? nA.localeCompare(nB, 'es') : nB.localeCompare(nA, 'es');
            }
            const dA = new Date(a.getAttribute('data-date') || '1970-01-01');
            const dB = new Date(b.getAttribute('data-date') || '1970-01-01');
            return order === 'desc' ? dB - dA : dA - dB;
        });

        let visibles = 0;
        items.forEach((item) => {
            if (emptyBox) container.insertBefore(item, emptyBox);
            const okQ    = !q || item.textContent.toLowerCase().includes(q);
            const okCls  = cls === 'all' || item.getAttribute('data-class') === cls;
            const okProj = proj === 'all' || item.getAttribute('data-project') === proj;
            const okLvl  = lvl === 'all' || item.getAttribute('data-level') === lvl;

            const show = okQ && okCls && okProj && okLvl;
            item.style.display = show ? 'flex' : 'none';
            if (show) visibles++;
        });

        if (emptyBox) emptyBox.style.display = visibles === 0 ? 'block' : 'none';
    }

    document.addEventListener('click', (e) => {
        const dd = document.querySelector('.dropdown-filter');
        if (dd && !dd.contains(e.target)) dd.removeAttribute('open');
    });
</script>
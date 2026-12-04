<?php
declare(strict_types=1);

use App\Core\Security;

$cicloNombre = $configColegio['ciclo_nombre'] ?? 'Ciclo Actual';
?>
<div class="content-pad">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <?php if ($hijoActivo === null): ?>
        <div class="card">
            <div class="empty-state">Tu cuenta familiar aún no tiene estudiantes vinculados.</div>
        </div>
    <?php else: ?>

        <div class="student-hero">
            <div class="student-hero-left">
                <div class="student-avatar">
                    <?php if (!empty($hijoActivo['foto_url'])): ?>
                        <img src="<?= Security::e($hijoActivo['foto_url']) ?>" alt="Foto del estudiante">
                    <?php else: ?>
                        <?= Security::e($hijoActivo['iniciales']) ?>
                    <?php endif; ?>
                </div>
                <div class="student-hero-info">
                    <h3>Estudiante: <?= Security::e($hijoActivo['nombre_completo']) ?></h3>
                    <p>
                        Matrícula: <?= Security::e($hijoActivo['matricula']) ?>
                        | <?= (int)$hijoActivo['semestre'] ?>° Semestre · Grupo <?= Security::e($hijoActivo['grupo_codigo']) ?>
                        | <?= number_format((int)$hijoActivo['xp_total']) ?> XP Acumulados
                    </p>
                    <div class="student-badges-row">
                        <span class="badge <?= $hijoActivo['al_corriente'] ? 'estrategico' : 'correcciones' ?>">
                            <?= $hijoActivo['al_corriente'] ? 'Al Corriente' : 'Requiere Seguimiento' ?>
                        </span>
                        <span class="badge resolutivo">
                            Nivel <?= (int)$hijoActivo['numero_nivel'] ?>: <?= Security::e($hijoActivo['nivel_titulo']) ?>
                        </span>
                        <span class="badge autonomo">
                            Ciclo Escolar: <?= Security::e($cicloNombre) ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="student-hero-right">
                <span class="switcher-label">Estudiante Supervisado</span>
                <form action="/tutor/historial" method="GET" style="margin: 0; width: 100%;">
                    <select class="student-switcher" name="hijo" onchange="this.form.submit()">
                        <?php foreach ($hijos as $h): ?>
                            <option value="<?= (int)$h['id'] ?>" <?= (int)$hijoActivo['id'] === (int)$h['id'] ? 'selected' : '' ?>>
                                Hijo(a): <?= Security::e($h['nombre_completo'] . ' (' . $h['matricula'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>

        <div class="toolbar">
            <div class="search-box" style="max-width: none; flex: 1;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="search-input" id="searchHistTutor" placeholder="Buscar por fase, proyecto, docente o retroalimentación..." oninput="aplicarFiltrosHistTutor()">
            </div>

            <details class="dropdown-filter">
                <summary class="filter-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line></svg>
                    Orden y Filtros
                </summary>
                <div class="dropdown-content">
                    <div class="filter-group">
                        <label>Materia</label>
                        <select id="filterClassTutor" onchange="aplicarFiltrosHistTutor()">
                            <option value="all">Todas las materias</option>
                            <?php foreach ($materias as $matNombre => $matLabel): ?>
                                <option value="<?= Security::e($matNombre) ?>"><?= Security::e($matLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Proyecto ABP</label>
                        <select id="filterProjTutor" onchange="aplicarFiltrosHistTutor()">
                            <option value="all">Todos los proyectos</option>
                            <?php foreach ($proyectos as $proyNombre => $proyLabel): ?>
                                <option value="<?= Security::e($proyNombre) ?>"><?= Security::e($proyLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Nivel Obtenido</label>
                        <select id="filterLevelTutor" onchange="aplicarFiltrosHistTutor()">
                            <option value="all">Cualquier nivel</option>
                            <option value="estrategico">Estratégico</option>
                            <option value="autonomo">Autónomo</option>
                            <option value="resolutivo">Resolutivo</option>
                            <option value="receptivo">Receptivo</option>
                            <option value="preformal">Preformal</option>
                            <option value="correcciones">Con correcciones</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Ordenar por</label>
                        <select id="sortOrderTutor" onchange="aplicarFiltrosHistTutor()">
                            <option value="desc">Más recientes primero</option>
                            <option value="asc">Más antiguos primero</option>
                            <option value="az">Alfabético (A-Z)</option>
                            <option value="za">Alfabético (Z-A)</option>
                        </select>
                    </div>
                </div>
            </details>
        </div>

        <div class="card" id="historyTutorContainer">
            <?php if (empty($evaluaciones)): ?>
                <div class="empty-state">Aún no existen evaluaciones registradas para este estudiante.</div>
            <?php else: ?>
                <?php foreach ($evaluaciones as $ev): ?>
                    <div class="eval-summary-item history-row-tutor"
                         data-class="<?= Security::e($ev['materia_nombre']) ?>"
                         data-project="<?= Security::e($ev['proyecto_nombre']) ?>"
                         data-level="<?= Security::e($ev['level_key']) ?>"
                         data-date="<?= Security::e($ev['fecha_iso']) ?>">
                        <div class="eval-summary-top">
                            <div>
                                <h4>Fase <?= (int)$ev['hito_orden'] ?>: <?= Security::e($ev['hito_nombre']) ?></h4>
                                <p>
                                    Proyecto: <?= Security::e($ev['proyecto_nombre']) ?>
                                    | Materia: <?= Security::e($ev['materia_nombre']) ?> (Gpo <?= Security::e($ev['grupo_codigo']) ?>)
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
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($ev['retroalimentacion'])): ?>
                            <div class="teacher-feedback-note">"<?= Security::e($ev['retroalimentacion']) ?>"</div>
                        <?php endif; ?>

                        <div>
                            <?php if ((int)$ev['enterado_tutor'] === 1): ?>
                                <span class="btn-action-outline confirmed">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    Enterado confirmado
                                </span>
                            <?php else: ?>
                                <form action="/tutor/confirmar-enterado" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="evaluacion_id" value="<?= (int)$ev['id'] ?>">
                                    <input type="hidden" name="redirect" value="/tutor/historial?hijo=<?= (int)$hijoActivo['id'] ?>">
                                    <button type="submit" class="btn-action-outline" style="color: var(--blue);">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        Confirmar de enterado al docente
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="empty-state" id="emptyHistTutor" style="display: none;">
                    No se encontraron evaluaciones que coincidan con los filtros seleccionados.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    function aplicarFiltrosHistTutor() {
        const q     = document.getElementById('searchHistTutor').value.toLowerCase().trim();
        const cls   = document.getElementById('filterClassTutor').value;
        const proj  = document.getElementById('filterProjTutor').value;
        const lvl   = document.getElementById('filterLevelTutor').value;
        const order = document.getElementById('sortOrderTutor').value;

        const container = document.getElementById('historyTutorContainer');
        const empty     = document.getElementById('emptyHistTutor');
        const items     = Array.from(container.querySelectorAll('.history-row-tutor'));

        items.sort((a, b) => {
            if (order === 'az' || order === 'za') {
                const tA = a.querySelector('h4').innerText.trim();
                const tB = b.querySelector('h4').innerText.trim();
                return order === 'az' ? tA.localeCompare(tB, 'es') : tB.localeCompare(tA, 'es');
            }
            const dA = new Date(a.getAttribute('data-date') || '1970-01-01');
            const dB = new Date(b.getAttribute('data-date') || '1970-01-01');
            return order === 'desc' ? dB - dA : dA - dB;
        });

        let visibles = 0;
        items.forEach((item) => {
            if (empty) container.insertBefore(item, empty);
            const ok = (!q || item.textContent.toLowerCase().includes(q))
                && (cls === 'all' || item.getAttribute('data-class') === cls)
                && (proj === 'all' || item.getAttribute('data-project') === proj)
                && (lvl === 'all' || item.getAttribute('data-level') === lvl);

            item.style.display = ok ? 'flex' : 'none';
            if (ok) visibles++;
        });

        if (empty) empty.style.display = visibles === 0 ? 'block' : 'none';
    }

    document.addEventListener('click', (e) => {
        const dd = document.querySelector('.dropdown-filter');
        if (dd && !dd.contains(e.target)) dd.removeAttribute('open');
    });
</script>
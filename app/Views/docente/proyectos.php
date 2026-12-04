<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad">
    <div class="controls-bar">
        <div class="filter-tabs">
            <button type="button" class="filter-tab active" onclick="filtrarEstadoDoc('todos', this)">Todos los Proyectos (<?= count($proyectos) ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarEstadoDoc('en_curso', this)">En Curso (<?= (int)$enCurso ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarEstadoDoc('concluido', this)">Concluidos (<?= (int)$concluidos ?>)</button>
        </div>

        <div class="controls-right">
            <div class="search-bar">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="form-input" id="searchProjDoc" placeholder="Buscar por proyecto, materia o grupo..." oninput="aplicarFiltrosProjDoc()">
            </div>

            <button type="button" class="expand-all-btn" id="expandAllBtn" onclick="alternarTodosCronogramas()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="7 13 12 18 17 13"></polyline><polyline points="7 6 12 11 17 6"></polyline></svg>
                Expandir todos los proyectos
            </button>
        </div>
    </div>

    <?php if (empty($proyectos)): ?>
        <div class="card">
            <div class="empty-box">No tienes proyectos transversales vinculados a tus materias en este ciclo.</div>
        </div>
    <?php else: ?>
        <div class="projects-list" id="projectsListDoc">
            <?php foreach ($proyectos as $p): ?>
                <?php $esConcluido = $p['estado'] === 'concluido'; ?>
                <div class="project-card" data-estado="<?= $esConcluido ? 'concluido' : 'en_curso' ?>">
                    <div class="project-header">
                        <div class="project-title-block">
                            <span class="subject-pill"><?= Security::e($p['materia_nombre'] . ' · Grupo ' . $p['grupo_codigo']) ?></span>
                            <h3><?= Security::e($p['proyecto_nombre']) ?></h3>
                        </div>
                        <span class="badge <?= $esConcluido ? 'estrategico' : 'autonomo' ?>">
                            <?= $esConcluido ? 'Concluido' : 'En Curso' ?>
                        </span>
                    </div>

                    <div class="project-metrics-grid">
                        <div class="metric-cell">
                            <span>Periodo</span>
                            <strong><?= Security::e($p['fecha_inicio'] . ' a ' . $p['fecha_fin']) ?></strong>
                        </div>
                        <div class="metric-cell">
                            <span>Fase Actual</span>
                            <strong>Hito <?= (int)$p['hito_actual_num'] ?> de <?= (int)$p['total_hitos'] ?></strong>
                        </div>
                        <div class="metric-cell">
                            <span>Alumnos del Grupo</span>
                            <strong><?= (int)$p['total_alumnos'] ?> inscritos</strong>
                        </div>
                        <div class="metric-cell">
                            <span>Dominio Promedio</span>
                            <strong><span class="badge <?= Security::e($p['dominio_class']) ?>"><?= Security::e($p['dominio_label']) ?></span></strong>
                        </div>
                    </div>

                    <div class="progress-section">
                        <div class="progress-header">
                            <span>Avance Grupal de Hitos Acreditados</span>
                            <span><?= (int)$p['avance_pct'] ?>%</span>
                        </div>
                        <div class="progress-bg">
                            <div class="progress-fill" style="width: <?= (int)$p['avance_pct'] ?>%;"></div>
                        </div>
                    </div>

                    <div class="project-footer">
                        <button type="button" class="btn-secondary" onclick="toggleCronogramaIndividual(this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            <span class="btn-label">Ver Cronograma</span>
                        </button>
                        <a href="/docente/clase/<?= (int)$p['materia_grupo_id'] ?>?proyecto=<?= (int)$p['proyecto_id'] ?>" class="btn-primary">
                            Evaluar en Clase &rarr;
                        </a>
                    </div>

                    <div class="cronograma-collapse">
                        <div class="timeline">
                            <?php foreach ($p['hitos'] as $h): ?>
                                <?php
                                $pct = (int)$h['pct_grupo'];
                                $cls = $pct >= 100 ? 'completed' : ($pct > 0 ? 'in-progress' : '');
                                ?>
                                <div class="timeline-item <?= $cls ?>">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <div class="timeline-header">
                                            <div>
                                                <h5>Fase <?= (int)$h['orden'] ?>: <?= Security::e($h['nombre']) ?></h5>
                                                <div class="timeline-date">Fecha límite: <?= Security::e($h['fecha_limite']) ?></div>
                                            </div>
                                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                                <span class="badge <?= $pct >= 100 ? 'estrategico' : ($pct > 0 ? 'autonomo' : 'pendiente') ?>">
                                                    <?= (int)$h['aprobadas'] ?> / <?= (int)$p['total_alumnos'] ?> aprobados (<?= $pct ?>%)
                                                </span>
                                                <a href="/docente/clase/<?= (int)$p['materia_grupo_id'] ?>?proyecto=<?= (int)$p['proyecto_id'] ?>&hito=<?= (int)$h['id'] ?>" class="btn-secondary" style="padding: 5px 10px; font-size: 12px;">
                                                    Abrir hito
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    let filtroEstadoDoc = 'todos';
    let todosExpandidosDoc = false;

    function toggleCronogramaIndividual(btn) {
        const card  = btn.closest('.project-card');
        const panel = card.querySelector('.cronograma-collapse');
        const label = btn.querySelector('.btn-label');
        panel.classList.toggle('open');
        label.textContent = panel.classList.contains('open') ? 'Ocultar Cronograma' : 'Ver Cronograma';
    }

    function alternarTodosCronogramas() {
        todosExpandidosDoc = !todosExpandidosDoc;
        document.querySelectorAll('.project-card').forEach((card) => {
            if (card.style.display === 'none') return;
            const panel = card.querySelector('.cronograma-collapse');
            const label = card.querySelector('.btn-label');
            panel.classList.toggle('open', todosExpandidosDoc);
            if (label) label.textContent = todosExpandidosDoc ? 'Ocultar Cronograma' : 'Ver Cronograma';
        });

        const btn = document.getElementById('expandAllBtn');
        btn.textContent = todosExpandidosDoc ? 'Contraer todos los proyectos' : 'Expandir todos los proyectos';
    }

    function filtrarEstadoDoc(estado, btn) {
        filtroEstadoDoc = estado;
        document.querySelectorAll('.filter-tab').forEach((t) => t.classList.remove('active'));
        btn.classList.add('active');
        aplicarFiltrosProjDoc();
    }

    function aplicarFiltrosProjDoc() {
        const q = document.getElementById('searchProjDoc').value.toLowerCase().trim();
        document.querySelectorAll('.project-card').forEach((card) => {
            const okEst = filtroEstadoDoc === 'todos' || card.getAttribute('data-estado') === filtroEstadoDoc;
            const okTxt = !q || card.textContent.toLowerCase().includes(q);
            card.style.display = (okEst && okTxt) ? 'block' : 'none';
        });
    }
</script>
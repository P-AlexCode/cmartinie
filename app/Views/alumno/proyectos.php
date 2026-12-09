<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad">
    <div class="controls-bar">
        <div class="filter-tabs">
            <button type="button" class="filter-tab active" onclick="filtrarEstadoAlumno('todos', this)">Todos los Proyectos (<?= count($proyectos) ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarEstadoAlumno('en_curso', this)">En Curso (<?= (int)$enCurso ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarEstadoAlumno('concluido', this)">Concluidos (<?= (int)$concluidos ?>)</button>
        </div>

        <div class="controls-right">
            <div class="search-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="search-input" id="searchInput" placeholder="Buscar por proyecto, materia o docente..." oninput="aplicarFiltrosAlumno()">
            </div>

            <button type="button" class="expand-all-btn" id="expandAllBtn" onclick="alternarTodosCronogramas()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="7 13 12 18 17 13"></polyline><polyline points="7 6 12 11 17 6"></polyline></svg>
                Expandir todos los proyectos
            </button>
        </div>
    </div>

    <div class="projects-list" id="projectsList">
        <?php if (empty($proyectos)): ?>
            <div class="card">
                <div class="empty-state">Todavía no tienes proyectos transversales ABP asignados en tus clases.</div>
            </div>
        <?php else: ?>
            <?php foreach ($proyectos as $p): ?>
                <?php
                $esConcluido = $p['estado'] === 'concluido';
                $pctAcumFmt  = rtrim(rtrim(number_format((float)($p['pct_acumulado'] ?? 0), 1), '0'), '.');
                $pctTotFmt   = rtrim(rtrim(number_format((float)($p['pct_total'] ?? 100), 1), '0'), '.');
                ?>
                <div class="project-card" data-estado="<?= $esConcluido ? 'concluido' : 'en_curso' ?>">
                    <div class="project-header">
                        <div class="project-title-block">
                            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 6px;">
                                <?php foreach ($p['materias'] as $mat): ?>
                                    <span class="subject-pill"><?= Security::e($mat['materia_nombre'] . ' · Gpo ' . $mat['grupo_codigo']) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <h3><?= Security::e($p['proyecto_nombre']) ?></h3>
                        </div>
                        <span class="badge <?= $esConcluido ? 'completed' : 'in-review' ?>">
                            <?= $esConcluido ? 'Concluido' : 'En Curso' ?>
                        </span>
                    </div>

                    <div class="project-metrics-grid">
                        <div class="metric-cell">
                            <span>Periodo</span>
                            <strong><?= Security::e($p['fecha_inicio'] . ' a ' . $p['fecha_fin']) ?></strong>
                        </div>
                        <div class="metric-cell">
                            <span>Hitos Completados</span>
                            <strong>
                                <?= (int)$p['hitos_aprobados'] ?> de <?= (int)$p['total_hitos'] ?><?= $esConcluido ? ' (Finalizado)' : '' ?>
                            </strong>
                        </div>
                        <div class="metric-cell">
                            <span>Materias Integradas</span>
                            <strong><?= count($p['materias']) ?> materia(s)</strong>
                        </div>
                        <div class="metric-cell">
                            <span>Dominio Ponderado</span>
                            <strong>
                                <span class="badge <?= Security::e($p['dominio_class']) ?>">
                                    <?= Security::e($p['dominio_label']) ?><?= $p['promedio'] !== null ? ' (' . number_format((float)$p['promedio'], 1) . ')' : '' ?>
                                </span>
                            </strong>
                        </div>
                    </div>

                    <div class="progress-section">
                        <div class="progress-header">
                            <span>Avance Ponderado del Proyecto (<?= Security::e($pctAcumFmt) ?>% / <?= Security::e($pctTotFmt) ?>%)</span>
                            <span><?= (int)$p['avance_pct'] ?>%</span>
                        </div>
                        <div class="progress-bg">
                            <div class="progress-fill" style="width: <?= (int)$p['avance_pct'] ?>%;"></div>
                        </div>
                    </div>

                    <div class="project-footer" style="flex-wrap: wrap; gap: 10px;">
                        <button type="button" class="btn-action-outline" onclick="toggleCronogramaIndividual(this)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            <span class="btn-label">Ver Cronograma y Desglose</span>
                        </button>

                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                            <?php foreach ($p['materias'] as $mat): ?>
                                <a href="/alumno/clase/<?= (int)$mat['materia_grupo_id'] ?>?proyecto=<?= (int)$p['proyecto_id'] ?>" class="btn-action-primary" style="padding: 8px 14px; font-size: 12.5px;">
                                    <?= Security::e($mat['materia_nombre']) ?> &rarr;
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="cronograma-collapse">
                        <?php if (!empty($p['proyecto_metas']) || !empty($p['proyecto_productos'])): ?>
                            <div style="background: var(--bg-body); border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px; margin-bottom: 16px; font-size: 12.8px; color: var(--text-muted); line-height: 1.5;">
                                <?php if (!empty($p['proyecto_metas'])): ?>
                                    <div style="margin-bottom: 4px;"><strong style="color: var(--text-dark);">Metas:</strong> <?= Security::e($p['proyecto_metas']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($p['proyecto_productos'])): ?>
                                    <div><strong style="color: var(--text-dark);">Productos esperados:</strong> <?= Security::e($p['proyecto_productos']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="timeline">
                            <?php foreach ($p['hitos'] as $h): ?>
                                <?php
                                $estGlobal = $h['estado_global'] ?? 'pendiente';
                                $dotClass  = match ($estGlobal) {
                                    'aprobada'         => 'completed',
                                    'con_correcciones' => 'corrections',
                                    'parcial', 'en_revision' => 'in-progress',
                                    default            => '',
                                };
                                $pesoHitoFmt   = rtrim(rtrim(number_format((float)$h['peso_porcentual'], 2), '0'), '.');
                                $pctPorMatFmt  = rtrim(rtrim(number_format((float)$h['pct_por_materia'], 2), '0'), '.');
                                $pctGanadoFmt  = rtrim(rtrim(number_format((float)$h['pct_ganado_hito'], 2), '0'), '.');
                                $esCompartido  = (int)$h['total_materias_hito'] > 1;
                                ?>
                                <div class="timeline-item <?= $dotClass ?>">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <div class="timeline-header">
                                            <div>
                                                <h5>Fase <?= (int)$h['orden'] ?>: <?= Security::e($h['nombre']) ?></h5>
                                                <div class="timeline-date">
                                                    Fecha límite: <?= Security::e($h['fecha_limite']) ?>
                                                    · Peso del hito: <strong><?= Security::e($pesoHitoFmt) ?>%</strong>
                                                    <?php if ($esCompartido): ?>
                                                        (dividido entre <?= (int)$h['total_materias_hito'] ?> materias · <?= Security::e($pctPorMatFmt) ?>% c/u)
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <?php if ($estGlobal === 'aprobada'): ?>
                                                <span class="badge completed">Acreditado (<?= Security::e($pctGanadoFmt) ?>%)</span>
                                            <?php elseif ($estGlobal === 'con_correcciones'): ?>
                                                <span class="badge correcciones">Con correcciones</span>
                                            <?php elseif ($estGlobal === 'parcial'): ?>
                                                <span class="badge in-review">Parcial: <?= (int)$h['aprobadas_count'] ?>/<?= (int)$h['esperadas_count'] ?> materias (<?= Security::e($pctGanadoFmt) ?>%)</span>
                                            <?php elseif ($estGlobal === 'en_revision'): ?>
                                                <span class="badge in-review">En revisión</span>
                                            <?php else: ?>
                                                <span class="badge pending">Pendiente</span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!empty($h['descripcion'])): ?>
                                            <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 6px;"><?= Security::e($h['descripcion']) ?></p>
                                        <?php endif; ?>

                                        <!-- Desglose por materia participante en este hito -->
                                        <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 10px;">
                                            <?php foreach ($h['evaluaciones'] as $ev): ?>
                                                <?php
                                                $estEv    = $ev['estado'] ?? 'pendiente';
                                                $sliceFmt = rtrim(rtrim(number_format((float)$ev['peso_slice'], 2), '0'), '.');
                                                ?>
                                                <div style="padding: 10px 12px; border-radius: 12px; background: var(--bg-body); border: 1px solid var(--border);">
                                                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                                                        <div style="font-size: 12.5px;">
                                                            <strong style="color: var(--text-dark);"><?= Security::e($ev['materia_nombre']) ?></strong>
                                                            <span style="color: var(--text-muted);"> · <?= Security::e($ev['docente_nombre']) ?> · Aporta <?= Security::e($sliceFmt) ?>%</span>
                                                            <?php if (!empty($ev['evaluado_fmt'])): ?>
                                                                <span style="color: var(--text-muted);"> · <?= Security::e($ev['evaluado_fmt']) ?></span>
                                                            <?php endif; ?>
                                                        </div>

                                                        <?php if ($estEv === 'aprobada'): ?>
                                                            <span class="badge <?= Security::e($ev['dominio_class']) ?>">
                                                                <?= Security::e($ev['dominio_label']) ?><?= (int)$ev['xp_otorgado'] > 0 ? ' (+' . (int)$ev['xp_otorgado'] . ' XP)' : '' ?>
                                                            </span>
                                                        <?php elseif ($estEv === 'con_correcciones'): ?>
                                                            <span class="badge correcciones">Con correcciones (<?= Security::e($ev['dominio_label']) ?>)</span>
                                                        <?php elseif ($estEv === 'en_revision'): ?>
                                                            <span class="badge in-review">En revisión</span>
                                                        <?php else: ?>
                                                            <span class="badge pending">Pendiente</span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <?php if (!empty($ev['retroalimentacion'])): ?>
                                                        <div class="teacher-feedback-note" style="margin-top: 6px;">
                                                            "<?= Security::e($ev['retroalimentacion']) ?>"
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="card empty-state" id="emptyStateAlumno" style="display: none;">
                No se encontraron proyectos con ese nombre o filtro.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    let filtroEstadoActual = 'todos';
    let todosExpandidos = false;

    function toggleCronogramaIndividual(btn) {
        const card  = btn.closest('.project-card');
        const panel = card.querySelector('.cronograma-collapse');
        const label = btn.querySelector('.btn-label');

        panel.classList.toggle('open');
        btn.classList.toggle('active');
        label.textContent = panel.classList.contains('open') ? 'Ocultar Cronograma' : 'Ver Cronograma y Desglose';
    }

    function alternarTodosCronogramas() {
        todosExpandidos = !todosExpandidos;
        document.querySelectorAll('.project-card').forEach((card) => {
            if (card.style.display === 'none') return;
            const panel = card.querySelector('.cronograma-collapse');
            const btn   = card.querySelector('.btn-action-outline');
            const label = btn.querySelector('.btn-label');

            panel.classList.toggle('open', todosExpandidos);
            btn.classList.toggle('active', todosExpandidos);
            label.textContent = todosExpandidos ? 'Ocultar Cronograma' : 'Ver Cronograma y Desglose';
        });

        const masterBtn = document.getElementById('expandAllBtn');
        masterBtn.innerHTML = todosExpandidos
            ? '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 11 12 6 7 11"></polyline><polyline points="17 18 12 13 7 18"></polyline></svg> Contraer todos los proyectos'
            : '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="7 13 12 18 17 13"></polyline><polyline points="7 6 12 11 17 6"></polyline></svg> Expandir todos los proyectos';
    }

    function filtrarEstadoAlumno(estado, btn) {
        filtroEstadoActual = estado;
        document.querySelectorAll('.filter-tab').forEach((t) => t.classList.remove('active'));
        btn.classList.add('active');
        aplicarFiltrosAlumno();
    }

    function aplicarFiltrosAlumno() {
        const texto = document.getElementById('searchInput').value.toLowerCase().trim();
        const cards = document.querySelectorAll('.project-card');
        let visibles = 0;

        cards.forEach((card) => {
            const est = card.getAttribute('data-estado');
            const okEst = filtroEstadoActual === 'todos' || est === filtroEstadoActual;
            const okTxt = !texto || card.textContent.toLowerCase().includes(texto);

            if (okEst && okTxt) {
                card.style.display = 'block';
                visibles++;
            } else {
                card.style.display = 'none';
            }
        });

        const empty = document.getElementById('emptyStateAlumno');
        if (empty) empty.style.display = visibles === 0 ? 'block' : 'none';
    }
</script>
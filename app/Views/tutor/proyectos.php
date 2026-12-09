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
                <form action="/tutor/proyectos" method="GET" style="margin: 0; width: 100%;">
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

        <div class="controls-bar">
            <div class="filter-tabs">
                <button type="button" class="filter-tab active" onclick="filtrarEstadoTutor('todos', this)">Todos los Proyectos (<?= count($proyectos) ?>)</button>
                <button type="button" class="filter-tab" onclick="filtrarEstadoTutor('en_curso', this)">En Curso (<?= (int)$enCurso ?>)</button>
                <button type="button" class="filter-tab" onclick="filtrarEstadoTutor('concluido', this)">Concluidos (<?= (int)$concluidos ?>)</button>
            </div>

            <div class="controls-right">
                <div class="search-box">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" class="search-input" id="searchInput" placeholder="Buscar por proyecto, materia o docente..." oninput="aplicarFiltrosTutor()">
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
                    <div class="empty-state">Este estudiante aún no tiene proyectos transversales ABP asignados en el ciclo escolar actual.</div>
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
                                <strong><?= (int)$p['hitos_aprobados'] ?> de <?= (int)$p['total_hitos'] ?><?= $esConcluido ? ' (Finalizado)' : '' ?></strong>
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
                            <a href="/tutor/historial?hijo=<?= (int)$hijoActivo['id'] ?>" class="btn-action-primary">
                                Ver en Historial de Evaluación &rarr;
                            </a>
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
                                        'aprobada'               => 'completed',
                                        'con_correcciones'       => 'corrections',
                                        'parcial', 'en_revision' => 'in-progress',
                                        default                  => '',
                                    };
                                    $pesoHitoFmt  = rtrim(rtrim(number_format((float)$h['peso_porcentual'], 2), '0'), '.');
                                    $pctPorMatFmt = rtrim(rtrim(number_format((float)$h['pct_por_materia'], 2), '0'), '.');
                                    $pctGanadoFmt = rtrim(rtrim(number_format((float)$h['pct_ganado_hito'], 2), '0'), '.');
                                    $esCompartido = (int)$h['total_materias_hito'] > 1;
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
                                                    <span class="badge">Próximo Hito</span>
                                                <?php endif; ?>
                                            </div>

                                            <?php if (!empty($h['descripcion'])): ?>
                                                <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 6px;"><?= Security::e($h['descripcion']) ?></p>
                                            <?php endif; ?>

                                            <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 10px;">
                                                <?php foreach ($h['evaluaciones'] as $ev): ?>
                                                    <?php
                                                    $estEv    = $ev['estado'] ?? 'pendiente';
                                                    $sliceFmt = rtrim(rtrim(number_format((float)$ev['peso_slice'], 2), '0'), '.');
                                                    $evalId   = $ev['evaluacion_id'] ?? null;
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

                                                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                                <?php if ($estEv === 'aprobada'): ?>
                                                                    <span class="badge <?= Security::e($ev['dominio_class']) ?>">Nivel: <?= Security::e($ev['dominio_label']) ?></span>
                                                                <?php elseif ($estEv === 'con_correcciones'): ?>
                                                                    <span class="badge correcciones">Con correcciones (<?= Security::e($ev['dominio_label']) ?>)</span>
                                                                <?php elseif ($estEv === 'en_revision'): ?>
                                                                    <span class="badge in-review">En revisión</span>
                                                                <?php else: ?>
                                                                    <span class="badge">Pendiente</span>
                                                                <?php endif; ?>

                                                                <?php if ($evalId !== null && !empty($ev['evaluado_fmt'])): ?>
                                                                    <?php if ((int)($ev['enterado_tutor'] ?? 0) === 1): ?>
                                                                        <span class="badge estrategico" style="font-size: 11px;">Enterado</span>
                                                                    <?php else: ?>
                                                                        <form action="/tutor/confirmar-enterado" method="POST" style="margin: 0;">
                                                                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                                            <input type="hidden" name="evaluacion_id" value="<?= (int)$evalId ?>">
                                                                            <input type="hidden" name="redirect" value="/tutor/proyectos?hijo=<?= (int)$hijoActivo['id'] ?>">
                                                                            <button type="submit" class="btn-action-outline" style="padding: 4px 10px; font-size: 11px;">Confirmar enterado</button>
                                                                        </form>
                                                                    <?php endif; ?>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>

                                                        <?php if (!empty($ev['retroalimentacion'])): ?>
                                                            <div class="teacher-feedback-note" style="margin-top: 8px;">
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

                <div class="card empty-state" id="emptyStateTutor" style="display: none;">
                    No se encontraron proyectos con ese nombre o filtro.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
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

    function filtrarEstadoTutor(estado, btn) {
        filtroEstadoActual = estado;
        document.querySelectorAll('.filter-tab').forEach((t) => t.classList.remove('active'));
        btn.classList.add('active');
        aplicarFiltrosTutor();
    }

    function aplicarFiltrosTutor() {
        const texto = document.getElementById('searchInput').value.toLowerCase().trim();
        const cards = document.querySelectorAll('.project-card');
        let visibles = 0;

        cards.forEach((card) => {
            const est   = card.getAttribute('data-estado');
            const okEst = filtroEstadoActual === 'todos' || est === filtroEstadoActual;
            const okTxt = !texto || card.textContent.toLowerCase().includes(texto);

            if (okEst && okTxt) {
                card.style.display = 'block';
                visibles++;
            } else {
                card.style.display = 'none';
            }
        });

        const empty = document.getElementById('emptyStateTutor');
        if (empty) empty.style.display = visibles === 0 ? 'block' : 'none';
    }
</script>
<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1380px;">
    <div class="page-header">
        <div>
            <h3>Reportes de Desempeño Socioformativo</h3>
            <p>Consulta el rendimiento consolidado por estudiante, materia y proyecto transversal ABP con exportación oficial.</p>
        </div>

        <form action="/directivo/reportes" method="GET" class="report-cycle-bar">
            <input type="hidden" name="tab" id="cicloFormTab" value="<?= Security::e($tabActivo) ?>">
            <label for="selectCicloReporte" style="font-size: 13px; font-weight: 600; color: var(--text-muted);">Ciclo Escolar:</label>
            <select name="ciclo" id="selectCicloReporte" class="form-input" style="width: auto; min-width: 220px;" onchange="this.form.submit()">
                <?php foreach ($ciclos as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$cicloSeleccionado === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= Security::e($c['nombre']) ?><?= (int)$c['es_actual'] === 1 ? ' (Actual)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-header">
                Promedio Institucional
                <div class="kpi-icon" style="background: var(--success-light); color: var(--success);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                </div>
            </div>
            <div class="kpi-value"><?= Security::e($kpis['promedio']) ?> <span style="font-size: 15px; color: var(--text-muted); font-weight: 500;">/ 100</span></div>
            <div class="kpi-footer">
                Nivel dominante: <span class="perf-pill <?= Security::e($kpis['dominio_class']) ?>"><?= Security::e($kpis['dominio_label']) ?></span>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-header">
                Padrón Evaluable
                <div class="kpi-icon" style="background: var(--blue-light); color: var(--blue);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                </div>
            </div>
            <div class="kpi-value"><?= (int)$kpis['total_alumnos'] ?></div>
            <div class="kpi-footer">Alumnos activos en matrícula</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-header">
                Evaluaciones Registradas
                <div class="kpi-icon" style="background: var(--purple-light); color: var(--purple);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                </div>
            </div>
            <div class="kpi-value"><?= (int)$kpis['total_evals'] ?></div>
            <div class="kpi-footer">Hitos calificados en el ciclo</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-header">
                Riesgo Académico
                <div class="kpi-icon" style="background: var(--danger-light); color: var(--danger);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                </div>
            </div>
            <div class="kpi-value" style="color: var(--danger);"><?= (int)$kpis['alumnos_riesgo'] ?></div>
            <div class="kpi-footer negative"><span>Nivel Preformal</span> o calificación &lt; 60</div>
        </div>
    </div>

    <div class="role-tabs primary-tabs">
        <button type="button" class="role-tab-btn <?= $tabActivo === 'alumnos' ? 'active' : '' ?>" id="btnTabAlumnos" onclick="cambiarTabReporte('alumnos')">
            Desempeño por Alumno (<?= count($alumnos) ?>)
        </button>
        <button type="button" class="role-tab-btn <?= $tabActivo === 'materias' ? 'active' : '' ?>" id="btnTabMaterias" onclick="cambiarTabReporte('materias')">
            Desempeño por Materia (<?= count($materias) ?>)
        </button>
        <button type="button" class="role-tab-btn <?= $tabActivo === 'proyectos' ? 'active' : '' ?>" id="btnTabProyectos" onclick="cambiarTabReporte('proyectos')">
            Avance de Proyectos ABP (<?= count($proyectos) ?>)
        </button>
    </div>

    <div class="table-card">
        <div class="filter-panel">
            <div class="search-wrapper">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="form-input search-input" id="searchReport" placeholder="Buscar por nombre, matrícula, clave o docente...">
            </div>

            <select class="form-input" id="filterReportCareer" style="width: auto; min-width: 170px;">
                <option value="todos">Todas las carreras</option>
                <?php foreach ($carreras as $c): ?>
                    <option value="<?= Security::e($c['nombre']) ?>"><?= Security::e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>

            <select class="form-input" id="filterReportSemester" style="width: auto; min-width: 155px;">
                <option value="todos">Todos los semestres</option>
                <option value="1">1° Semestre</option>
                <option value="2">2° Semestre</option>
                <option value="3">3° Semestre</option>
                <option value="4">4° Semestre</option>
                <option value="5">5° Semestre</option>
                <option value="6">6° Semestre</option>
            </select>

            <select class="form-input" id="filterReportDomain" style="width: auto; min-width: 165px;">
                <option value="todos">Todos los niveles</option>
                <option value="estrategico">Estratégico</option>
                <option value="autonomo">Autónomo</option>
                <option value="resolutivo">Resolutivo</option>
                <option value="receptivo">Receptivo</option>
                <option value="preformal">Preformal</option>
                <option value="pendiente">Sin evaluar</option>
            </select>

            <div class="export-group">
                <a href="/directivo/reportes/exportar?tab=<?= Security::e($tabActivo) ?>&ciclo=<?= (int)$cicloSeleccionado ?>" id="btnExportReportExcel" class="btn-export excel">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    Excel
                </a>
                <a href="/directivo/reportes/exportar-pdf?tab=<?= Security::e($tabActivo) ?>&ciclo=<?= (int)$cicloSeleccionado ?>" target="_blank" id="btnExportReportPdf" class="btn-export pdf">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    PDF
                </a>
            </div>
        </div>

        <div class="report-pane <?= $tabActivo === 'alumnos' ? 'active' : '' ?>" id="pane-alumnos">
            <div style="overflow-x: auto;">
                <table class="classes-table report-table">
                <thead>
                    <tr>
                        <th>Matrícula</th>
                        <th>Estudiante</th>
                        <th>Carrera</th>
                        <th>Semestre y Grupo</th>
                        <th>Rango Gamificado</th>
                        <th>Hitos Evaluados</th>
                        <th>Promedio</th>
                        <th>Nivel de Dominio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alumnos)): ?>
                        <tr><td colspan="8" class="empty-box">No hay estudiantes activos para mostrar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($alumnos as $a): ?>
                            <tr data-career="<?= Security::e($a['carrera_nombre']) ?>"
                                data-semester="<?= (int)$a['semestre'] ?>"
                                data-domain="<?= Security::e($a['dominio_class']) ?>">
                                <td><strong><?= Security::e($a['matricula']) ?></strong></td>
                                <td style="font-weight: 600;"><?= Security::e($a['nombre_completo']) ?></td>
                                <td><span class="career-pill"><?= Security::e($a['carrera_nombre']) ?></span></td>
                                <td><span class="group-pill"><?= (int)$a['semestre'] ?>° Sem - Gpo <?= Security::e($a['grupo_codigo']) ?></span></td>
                                <td>
                                    <div style="font-weight: 600;">Nivel <?= (int)$a['numero_nivel'] ?>: <?= Security::e($a['nivel_titulo']) ?></div>
                                    <small style="color: var(--text-muted);"><?= number_format((int)$a['xp_total']) ?> XP</small>
                                </td>
                                <td>
                                    <?= (int)$a['aprobadas'] ?> / <?= (int)$a['total_evals'] ?> aprobados
                                    <?php if ((int)$a['preformales'] > 0): ?>
                                        <div style="font-size: 11px; color: var(--danger); font-weight: 600;"><?= (int)$a['preformales'] ?> en Preformal</div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: 700;"><?= Security::e($a['promedio_fmt']) ?></td>
                                <td><span class="perf-pill <?= Security::e($a['dominio_class']) ?>"><?= Security::e($a['dominio_label']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <div class="report-pane <?= $tabActivo === 'materias' ? 'active' : '' ?>" id="pane-materias">
            <div style="overflow-x: auto;">
                <table class="classes-table report-table">
                <thead>
                    <tr>
                        <th>Clave</th>
                        <th>Materia</th>
                        <th>Carrera</th>
                        <th>Semestre / Grupo</th>
                        <th>Docente Titular</th>
                        <th>Inscritos</th>
                        <th>Evaluaciones</th>
                        <th>Promedio</th>
                        <th>Dominio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($materias)): ?>
                        <tr><td colspan="9" class="empty-box">No hay materias activas registradas en este ciclo.</td></tr>
                    <?php else: ?>
                        <?php foreach ($materias as $m): ?>
                            <tr data-career="<?= Security::e($m['carrera_nombre']) ?>"
                                data-semester="<?= (int)$m['semestre'] ?>"
                                data-domain="<?= Security::e($m['dominio_class']) ?>">
                                <td><strong><?= Security::e($m['clave']) ?></strong></td>
                                <td style="font-weight: 600;"><?= Security::e($m['materia_nombre']) ?></td>
                                <td><span class="career-pill"><?= Security::e($m['carrera_nombre']) ?></span></td>
                                <td><span class="group-pill"><?= (int)$m['semestre'] ?>° Sem - Gpo <?= Security::e($m['grupo_codigo']) ?></span></td>
                                <td><?= Security::e($m['docente_nombre']) ?></td>
                                <td><?= (int)$m['total_alumnos'] ?></td>
                                <td>
                                    <?= (int)$m['total_evals'] ?>
                                    <?php if ((int)$m['preformales'] > 0): ?>
                                        <div style="font-size: 11px; color: var(--danger); font-weight: 600;"><?= (int)$m['preformales'] ?> Preformal</div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: 700;"><?= Security::e($m['promedio_fmt']) ?></td>
                                <td><span class="perf-pill <?= Security::e($m['dominio_class']) ?>"><?= Security::e($m['dominio_label']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <div class="report-pane <?= $tabActivo === 'proyectos' ? 'active' : '' ?>" id="pane-proyectos">
            <div style="overflow-x: auto;">
                <table class="classes-table report-table">
                <thead>
                    <tr>
                        <th>Proyecto Transversal</th>
                        <th>Semestre</th>
                        <th>Docente Líder</th>
                        <th>Carreras</th>
                        <th>Hitos</th>
                        <th>Avance Aprobado</th>
                        <th>Promedio</th>
                        <th>Dominio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($proyectos)): ?>
                        <tr><td colspan="8" class="empty-box">No hay proyectos transversales registrados en este ciclo.</td></tr>
                    <?php else: ?>
                        <?php foreach ($proyectos as $p): ?>
                            <tr data-career="<?= Security::e($p['carreras_txt']) ?>"
                                data-semester="<?= (int)$p['semestre'] ?>"
                                data-domain="<?= Security::e($p['dominio_class']) ?>">
                                <td>
                                    <div style="font-weight: 700;"><?= Security::e($p['proyecto_nombre']) ?></div>
                                    <small style="color: var(--text-muted);"><?= Security::e($p['fecha_inicio']) ?> a <?= Security::e($p['fecha_fin']) ?></small>
                                </td>
                                <td><span class="grade-pill"><?= (int)$p['semestre'] ?>° Semestre</span></td>
                                <td><?= Security::e($p['docente_nombre']) ?></td>
                                <td style="max-width: 220px;"><?= Security::e($p['carreras_txt']) ?></td>
                                <td><?= (int)$p['total_hitos'] ?> fases</td>
                                <td>
                                    <div class="read-meter">
                                        <div class="read-meter-top">
                                            <span><?= (int)$p['avance_pct'] ?>%</span>
                                            <span style="color: var(--text-muted); font-weight: 500;"><?= (int)$p['aprobadas'] ?>/<?= (int)$p['total_evals'] ?></span>
                                        </div>
                                        <div class="read-meter-track">
                                            <div class="read-meter-fill" style="width: <?= (int)$p['avance_pct'] ?>%;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="font-weight: 700;"><?= Security::e($p['promedio_fmt']) ?></td>
                                <td><span class="perf-pill <?= Security::e($p['dominio_class']) ?>"><?= Security::e($p['dominio_label']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>

<script>
    let currentReportTab = <?= json_encode($tabActivo) ?>;
    const cicloActualReporte = <?= (int)$cicloSeleccionado ?>;

    function cambiarTabReporte(tab) {
        currentReportTab = tab;
        document.getElementById('cicloFormTab').value = tab;
        document.getElementById('btnExportReportExcel').href =
            '/directivo/reportes/exportar?tab=' + encodeURIComponent(tab) + '&ciclo=' + encodeURIComponent(cicloActualReporte);
        document.getElementById('btnExportReportPdf').href =
            '/directivo/reportes/exportar-pdf?tab=' + encodeURIComponent(tab) + '&ciclo=' + encodeURIComponent(cicloActualReporte);

        ['alumnos', 'materias', 'proyectos'].forEach((t) => {
            const cap = t.charAt(0).toUpperCase() + t.slice(1);
            document.getElementById('btnTab' + cap).classList.toggle('active', t === tab);
            document.getElementById('pane-' + t).classList.toggle('active', t === tab);
        });

        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url.toString());

        filtrarReporteActivo();
    }

    function filtrarReporteActivo() {
        const query    = document.getElementById('searchReport').value.toLowerCase().trim();
        const career   = document.getElementById('filterReportCareer').value.toLowerCase();
        const semester = document.getElementById('filterReportSemester').value;
        const domain   = document.getElementById('filterReportDomain').value;

        const pane = document.getElementById('pane-' + currentReportTab);
        if (!pane) return;

        pane.querySelectorAll('tbody tr').forEach((row) => {
            if (!row.hasAttribute('data-semester')) return;
            const text       = row.textContent.toLowerCase();
            const rowCareer  = (row.getAttribute('data-career') || '').toLowerCase();
            const rowSem     = row.getAttribute('data-semester') || '';
            const rowDomain  = row.getAttribute('data-domain') || '';

            const okSearch = text.includes(query);
            const okCareer = career === 'todos' || rowCareer.includes(career);
            const okSem    = semester === 'todos' || rowSem === semester;
            const okDomain = domain === 'todos' || rowDomain === domain;

            row.style.display = (okSearch && okCareer && okSem && okDomain) ? '' : 'none';
        });
    }

    document.getElementById('searchReport').addEventListener('input', filtrarReporteActivo);
    document.getElementById('filterReportCareer').addEventListener('change', filtrarReporteActivo);
    document.getElementById('filterReportSemester').addEventListener('change', filtrarReporteActivo);
    document.getElementById('filterReportDomain').addEventListener('change', filtrarReporteActivo);
</script>
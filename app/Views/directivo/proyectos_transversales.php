<?php
declare(strict_types=1);

use App\Core\Security;

$cicloActualNombre = $configColegio['ciclo_nombre'] ?? 'Sin ciclo activo';
?>
<div class="content-pad" style="max-width: 1400px;">
    <div class="page-header">
        <div>
            <h3>Diseño de Proyectos Transversales</h3>
            <p>Configura la metodología ABP, define metas, productos esperados, trabajo colegiado entre docentes y el cronograma de hitos.</p>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status">
            <span><?= Security::e($flashExito) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert">
            <span><?= Security::e($flashError) ?></span>
        </div>
    <?php endif; ?>

    <div class="form-card active">
        <div class="form-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                Estructura del Nuevo Proyecto ABP
            </h4>
        </div>

        <div class="form-card-body">
            <form action="/directivo/proyectos/crear" method="POST" id="formAltaProyecto" autocomplete="off" onsubmit="return validarAltaProyecto()">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                <div class="section-divider-title">1. Enfoque, Planificación y Cobertura Académica</div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="abpNombre">Nombre del Proyecto <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre" id="abpNombre" placeholder="Ej. Desarrollo Sustentable e Innovación" required>
                    </div>
                    <div class="form-group">
                        <label>Ciclo Escolar Institucional</label>
                        <input type="text" class="form-input" value="<?= Security::e($cicloActualNombre) ?>" disabled style="font-weight: 600; color: var(--accent);">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="abpDescripcion">Descripción General del Proyecto</label>
                    <textarea class="form-input" name="descripcion" id="abpDescripcion" rows="2" placeholder="Contexto, problemática a resolver y propósito del proyecto transversal..."></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="abpMetas">Metas de Aprendizaje</label>
                        <textarea class="form-input" name="metas" id="abpMetas" rows="2" placeholder="Objetivos formativos y competencias que desarrollará el estudiante..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="abpProductos">Productos Esperados</label>
                        <textarea class="form-input" name="productos_esperados" id="abpProductos" rows="2" placeholder="Entregables tangibles o demostraciones finales esperadas..."></textarea>
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="abpSemestre">Semestre de Aplicación <span class="req-star">*</span></label>
                        <select class="form-input" name="semestre" id="abpSemestre" onchange="sincronizarGradoAbp()" required>
                            <option value="1">1° Semestre</option>
                            <option value="2">2° Semestre</option>
                            <option value="3">3° Semestre</option>
                            <option value="4" selected>4° Semestre</option>
                            <option value="5">5° Semestre</option>
                            <option value="6">6° Semestre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="abpGrado">Grado Escolar (Auto) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" id="abpGrado" value="2° Grado" disabled style="font-weight: 600; color: var(--accent);">
                    </div>
                    <div class="form-group">
                        <label for="abpTipoAprob">Regla de Aprobación <span class="req-star">*</span></label>
                        <select class="form-input" name="tipo_aprobacion" id="abpTipoAprob" required>
                            <option value="docente_lider">Aprobación por Docente Líder</option>
                            <option value="individual_por_docente">Aprobación Individual por Cada Docente</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="abpFechaInicio">Fecha de Inicio del Proyecto <span class="req-star">*</span></label>
                        <input type="date" class="form-input" name="fecha_inicio" id="abpFechaInicio" required>
                    </div>
                    <div class="form-group">
                        <label for="abpFechaFin">Fecha de Cierre (Entrega Final) <span class="req-star">*</span></label>
                        <input type="date" class="form-input" name="fecha_fin" id="abpFechaFin" required>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 18px;">
                    <label>Carrera(s) / Especialidad(es) de Enfoque <span class="req-star">*</span></label>
                    <span class="input-hint" style="margin-bottom: 6px;">Selecciona las carreras a las que aplica este proyecto.</span>
                    <div class="chk-group" id="abpCarrerasChecks">
                        <?php foreach ($carreras as $c): ?>
                            <label class="chk-label">
                                <input type="checkbox" name="carreras_ids[]" value="<?= (int)$c['id'] ?>" class="career-chk">
                                <span class="chk-span">
                                    <?= Security::e($c['nombre']) ?><?= (int)$c['es_tronco_comun'] === 1 ? ' (Todas)' : '' ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="section-divider-title" style="margin-top: 26px;">2. Trabajo Colegiado (Docente Líder y Colaboradores)</div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="abpDocente">Docente Líder Responsable <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="docente_ref" id="abpDocente" list="listaDocentesAbp" placeholder="Buscar docente por nombre o clave..." autocomplete="off" required>
                        <datalist id="listaDocentesAbp">
                            <?php foreach ($docentes as $doc): ?>
                                <option value="<?= Security::e($doc['nombre_completo'] . ' (' . $doc['clave_empleado'] . ')') ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label for="abpLiderResp">Responsabilidad del Docente Líder</label>
                        <input type="text" class="form-input" name="lider_responsabilidad" id="abpLiderResp" placeholder="Ej. Coordinación general, validación final de hitos...">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 8px; flex-wrap: wrap;">
                        <label style="margin: 0;">Docentes Colaboradores (Opcional)</label>
                        <button type="button" class="btn-secondary" style="padding: 6px 12px; font-size: 12px;" onclick="agregarFilaColaborador('altaColabsContainer')">
                            + Agregar Colaborador
                        </button>
                    </div>
                    <div id="altaColabsContainer" style="display: flex; flex-direction: column; gap: 10px;"></div>
                </div>

                <div class="section-divider-title" style="margin-top: 26px;">3. Configuración de Metodología (Hitos / Fases)</div>
                <div class="form-grid-1" style="max-width: 320px;">
                    <div class="form-group">
                        <label for="abpCantidadHitos">Cantidad de Hitos (Fases de Entrega) <span class="req-star">*</span></label>
                        <select class="form-input" id="abpCantidadHitos" onchange="generarCamposHitos()" required>
                            <option value="0" disabled selected>Selecciona cantidad...</option>
                            <option value="3">3 Fases (Mínimo recomendado)</option>
                            <option value="4">4 Hitos</option>
                            <option value="5">5 Hitos</option>
                            <option value="6">6 Hitos</option>
                            <option value="7">7 Hitos</option>
                            <option value="8">8 Fases (Máximo permitido)</option>
                        </select>
                    </div>
                </div>

                <div class="hitos-container" id="hitosContainer">
                    <label style="font-size: 13px; font-weight: 700; color: var(--blue);">Configura nombre, descripción, fecha límite y XP base de cada Hito:</label>
                    <div class="hitos-grid" id="hitosGrid"></div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                    <button type="button" class="btn-secondary" onclick="limpiarFormProyecto()">Descartar</button>
                    <button type="submit" class="btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                        Guardar Proyecto Transversal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <h4>Listado de Proyectos ABP Registrados</h4>
        </div>

        <div class="filter-panel">
            <div class="search-wrapper">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="form-input search-input" id="searchProjectTable" placeholder="Buscar por proyecto o docente...">
            </div>

            <select class="form-input" id="filterCareerTable" style="width: auto; min-width: 170px;">
                <option value="todos">Todas las carreras</option>
                <?php foreach ($carreras as $c): ?>
                    <option value="<?= Security::e($c['nombre']) ?>"><?= Security::e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>

            <select class="form-input" id="filterSemesterTable" style="width: auto; min-width: 170px;">
                <option value="todos">Todos los semestres</option>
                <option value="1">1° Semestre</option>
                <option value="2">2° Semestre</option>
                <option value="3">3° Semestre</option>
                <option value="4">4° Semestre</option>
                <option value="5">5° Semestre</option>
                <option value="6">6° Semestre</option>
            </select>

            <div class="export-group">
                <a href="/directivo/proyectos/exportar" class="btn-export excel" title="Descargar reporte en Excel">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    Excel
                </a>
                <a href="/directivo/proyectos/exportar-pdf" class="btn-export pdf" target="_blank" title="Descargar reporte en PDF">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                    PDF
                </a>
            </div>
        </div>

        <form action="/directivo/proyectos/baja-masiva" method="POST" id="bulkBajaForm" onsubmit="return confirmarBajaMasivaProyectos()">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
            <div id="bulkProyectosHidden"></div>
            <div class="bulk-actions-bar" id="bulkActionsBar">
                <p>Has seleccionado <span id="selectedCountText">0</span> proyecto(s)</p>
                <button type="submit" class="btn-bulk-danger">Dar de baja seleccionados</button>
            </div>
        </form>

        <div style="overflow-x: auto;">
            <table class="classes-table" id="tablaProyectos">
                <thead>
                    <tr>
                        <th class="checkbox-cell"><input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)"></th>
                        <th>Proyecto</th>
                        <th>Semestre</th>
                        <th>Docente Líder y Colegiado</th>
                        <th>Aprobación</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($proyectos)): ?>
                        <tr>
                            <td colspan="7" class="empty-box">Aún no hay proyectos transversales registrados en el ciclo actual.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($proyectos as $p): ?>
                            <?php
                            $activo          = (int)$p['activo'] === 1;
                            $carrerasNombres = implode(',', array_map(fn($c) => $c['nombre'], $p['carreras']));
                            $carrerasJson    = json_encode($p['carreras'], JSON_UNESCAPED_UNICODE) ?: '[]';
                            $hitosJson       = json_encode($p['hitos'], JSON_UNESCAPED_UNICODE) ?: '[]';
                            $colabsJson      = json_encode($p['colaboradores'], JSON_UNESCAPED_UNICODE) ?: '[]';
                            $docLabel        = $p['docente_nombre'] . ' (' . $p['docente_clave'] . ')';
                            $aprobLabel      = $p['tipo_aprobacion'] === 'individual_por_docente' ? 'Individual' : 'Docente Líder';
                            ?>
                            <tr class="<?= $activo ? '' : 'row-baja' ?>"
                                data-id="<?= (int)$p['id'] ?>"
                                data-nombre="<?= Security::e($p['nombre']) ?>"
                                data-descripcion="<?= Security::e($p['descripcion'] ?? '') ?>"
                                data-metas="<?= Security::e($p['metas'] ?? '') ?>"
                                data-productos="<?= Security::e($p['productos_esperados'] ?? '') ?>"
                                data-tipo-aprobacion="<?= Security::e($p['tipo_aprobacion'] ?? 'docente_lider') ?>"
                                data-career="<?= Security::e($carrerasNombres) ?>"
                                data-careers-json="<?= Security::e($carrerasJson) ?>"
                                data-semester="<?= (int)$p['semestre'] ?>"
                                data-grado="<?= (int)$p['grado'] ?>° Grado"
                                data-docente-label="<?= Security::e($docLabel) ?>"
                                data-lider-resp="<?= Security::e($p['lider_responsabilidad'] ?? '') ?>"
                                data-colabs-json="<?= Security::e($colabsJson) ?>"
                                data-fecha-inicio="<?= Security::e($p['fecha_inicio']) ?>"
                                data-fecha-fin="<?= Security::e($p['fecha_fin']) ?>"
                                data-hitos-json="<?= Security::e($hitosJson) ?>">
                                <td class="checkbox-cell">
                                    <input type="checkbox" class="row-checkbox" value="<?= (int)$p['id'] ?>" onchange="actualizarEstadoBulkBar()">
                                </td>
                                <td class="col-nombre" style="font-weight: 700; color: var(--text-dark);">
                                    <div><?= Security::e($p['nombre']) ?></div>
                                    <small style="font-weight: 500; color: var(--text-muted);"><?= count($p['hitos']) ?> hitos · <?= Security::e($p['fecha_inicio']) ?> a <?= Security::e($p['fecha_fin']) ?></small>
                                </td>
                                <td class="col-semestre">
                                    <span class="grade-pill"><?= (int)$p['semestre'] ?>° Semestre</span>
                                </td>
                                <td class="col-docente">
                                    <div style="font-weight: 600;"><?= Security::e($p['docente_nombre']) ?></div>
                                    <?php if (!empty($p['colaboradores'])): ?>
                                        <small style="color: var(--text-muted);">+<?= count($p['colaboradores']) ?> colaborador(es)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="grade-pill" style="background: var(--blue-light); color: var(--blue-text);"><?= Security::e($aprobLabel) ?></span>
                                </td>
                                <td class="col-status">
                                    <?php if (!$activo): ?>
                                        <span class="status-pill baja">Baja</span>
                                    <?php elseif ($p['estado'] === 'concluido'): ?>
                                        <span class="status-pill" style="background: rgba(124, 58, 237, 0.12); color: var(--purple);">Concluido</span>
                                    <?php else: ?>
                                        <span class="status-pill activo">Activo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button type="button" class="btn-table-action view" onclick="abrirModalDetalles(this)" title="Ver Detalles y Cronograma">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </button>
                                        <button type="button" class="btn-table-action edit" onclick="abrirModalEditarProyecto(this)" title="Editar Proyecto">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </button>
                                        <form action="/directivo/proyectos/estado" method="POST" style="margin: 0;">
                                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                            <input type="hidden" name="proyecto_id" value="<?= (int)$p['id'] ?>">
                                            <button type="submit" class="btn-table-action <?= $activo ? 'baja' : 'reactivar' ?>" title="<?= $activo ? 'Dar de Baja' : 'Reactivar' ?>">
                                                <?php if ($activo): ?>
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                <?php else: ?>
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL DETALLES -->
<div class="modal-overlay" id="viewProjectModal">
    <div class="modal-card" style="max-width: 620px;">
        <div class="modal-header">
            <div>
                <h4 id="detProyectoNombre" style="color: var(--blue);">Nombre del Proyecto</h4>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">Planificación, Trabajo Colegiado y Cronograma</p>
            </div>
            <button type="button" class="icon-btn" onclick="cerrarModalDetalles()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; background: rgba(71, 85, 105, 0.04); padding: 15px; border-radius: 12px; border: 1px solid var(--border); margin-bottom: 14px;">
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Docente Líder</span>
                    <p id="detDocente" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                </div>
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Semestre / Grado</span>
                    <p id="detUbicacion" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                </div>
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Periodo de Ejecución</span>
                    <p id="detFechas" style="font-size: 13px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                </div>
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Regla de Aprobación</span>
                    <p id="detTipoAprob" style="font-size: 13px; font-weight: 600; color: var(--blue); margin-top: 2px;"></p>
                </div>
                <div style="grid-column: span 2;">
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Carreras Vinculadas</span>
                    <div id="detCarreras" style="margin-top: 6px; display: flex; flex-wrap: wrap; gap: 6px;"></div>
                </div>
            </div>

            <div id="detPlanificacionBox" style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 14px; font-size: 13px;">
                <div id="detDescWrap" style="display:none;"><strong>Descripción:</strong> <span id="detDesc" style="color: var(--text-muted);"></span></div>
                <div id="detMetasWrap" style="display:none;"><strong>Metas:</strong> <span id="detMetas" style="color: var(--text-muted);"></span></div>
                <div id="detProdWrap" style="display:none;"><strong>Productos Esperados:</strong> <span id="detProd" style="color: var(--text-muted);"></span></div>
            </div>

            <div id="detColegiadoWrap" style="margin-bottom: 14px; display: none;">
                <div class="section-divider-title" style="margin-top: 4px; margin-bottom: 10px;">Equipo Docente Colegiado</div>
                <div id="detColegiadoList" style="display: flex; flex-direction: column; gap: 6px; font-size: 12.8px;"></div>
            </div>

            <div class="section-divider-title" style="margin-top: 8px; margin-bottom: 14px;">Cronograma de Entregas</div>
            <div class="timeline" id="detTimeline"></div>
        </div>
    </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal-overlay" id="editProjectModal">
    <form class="modal-card" style="max-width: 720px;" action="/directivo/proyectos/editar" method="POST" onsubmit="return validarEdicionProyecto()">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="proyecto_id" id="editAbpId">

        <div class="modal-header">
            <h4>Editar Proyecto Transversal</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalEditarProyecto()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label for="editAbpNombre">Nombre del Proyecto</label>
                <input type="text" class="form-input" name="nombre" id="editAbpNombre" required>
            </div>

            <div class="form-group">
                <label for="editAbpDesc">Descripción General</label>
                <textarea class="form-input" name="descripcion" id="editAbpDesc" rows="2"></textarea>
            </div>

            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="editAbpMetas">Metas de Aprendizaje</label>
                    <textarea class="form-input" name="metas" id="editAbpMetas" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label for="editAbpProductos">Productos Esperados</label>
                    <textarea class="form-input" name="productos_esperados" id="editAbpProductos" rows="2"></textarea>
                </div>
            </div>

            <div class="form-grid-3" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="editAbpSemestre">Semestre</label>
                    <select class="form-input" name="semestre" id="editAbpSemestre" onchange="sincronizarGradoEditarModal()" required>
                        <option value="1">1° Semestre</option>
                        <option value="2">2° Semestre</option>
                        <option value="3">3° Semestre</option>
                        <option value="4">4° Semestre</option>
                        <option value="5">5° Semestre</option>
                        <option value="6">6° Semestre</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editAbpGrado">Grado (Auto)</label>
                    <input type="text" class="form-input" id="editAbpGrado" disabled style="font-weight: 600; color: var(--accent);">
                </div>
                <div class="form-group">
                    <label for="editAbpTipoAprob">Regla de Aprobación</label>
                    <select class="form-input" name="tipo_aprobacion" id="editAbpTipoAprob" required>
                        <option value="docente_lider">Docente Líder</option>
                        <option value="individual_por_docente">Individual por Docente</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Carrera(s) / Especialidad(es) de Enfoque</label>
                <div class="chk-group" id="editAbpCarrerasChecks">
                    <?php foreach ($carreras as $c): ?>
                        <label class="chk-label">
                            <input type="checkbox" name="carreras_ids[]" value="<?= (int)$c['id'] ?>" class="edit-career-chk">
                            <span class="chk-span"><?= Security::e($c['nombre']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="editAbpDocente">Docente Líder</label>
                    <input type="text" class="form-input" name="docente_ref" id="editAbpDocente" list="listaDocentesAbp" placeholder="Buscar docente..." required>
                </div>
                <div class="form-group">
                    <label for="editAbpLiderResp">Responsabilidad del Líder</label>
                    <input type="text" class="form-input" name="lider_responsabilidad" id="editAbpLiderResp" placeholder="Coordinación general...">
                </div>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 6px;">
                    <label style="margin: 0;">Docentes Colaboradores</label>
                    <button type="button" class="btn-secondary" style="padding: 5px 10px; font-size: 12px;" onclick="agregarFilaColaborador('editColabsContainer')">+ Agregar</button>
                </div>
                <div id="editColabsContainer" style="display: flex; flex-direction: column; gap: 8px;"></div>
            </div>

            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="editAbpFechaInicio">Fecha Inicio</label>
                    <input type="date" class="form-input" name="fecha_inicio" id="editAbpFechaInicio" required>
                </div>
                <div class="form-group">
                    <label for="editAbpFechaFin">Fecha Cierre</label>
                    <input type="date" class="form-input" name="fecha_fin" id="editAbpFechaFin" required>
                </div>
            </div>

            <div class="form-group">
                <label>Edición de Hitos (Fases de Entrega)</label>
                <div class="hitos-grid" id="editHitosGrid" style="margin-top: 8px; padding: 15px; background: rgba(2, 132, 199, 0.03); border: 1px dashed rgba(2, 132, 199, 0.3); border-radius: 12px; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEditarProyecto()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
    function formatDateEs(dateStr) {
        if (!dateStr) return 'Sin fecha';
        const meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        const d = new Date(dateStr + 'T00:00:00');
        if (Number.isNaN(d.getTime())) return dateStr;
        return `${String(d.getDate()).padStart(2, '0')} de ${meses[d.getMonth()]}, ${d.getFullYear()}`;
    }

    function obtenerGradoPorSemestre(sem) {
        const n = parseInt(sem, 10) || 1;
        if (n <= 2) return '1° Grado';
        if (n <= 4) return '2° Grado';
        return '3° Grado';
    }

    function sincronizarGradoAbp() {
        document.getElementById('abpGrado').value = obtenerGradoPorSemestre(document.getElementById('abpSemestre').value);
    }

    function sincronizarGradoEditarModal() {
        document.getElementById('editAbpGrado').value = obtenerGradoPorSemestre(document.getElementById('editAbpSemestre').value);
    }

    function agregarFilaColaborador(containerId, docenteLabel = '', responsabilidad = '') {
        const cont = document.getElementById(containerId);
        const row = document.createElement('div');
        row.style.cssText = 'display: grid; grid-template-columns: 1fr 1.2fr auto; gap: 8px; align-items: center;';

        const inpDoc = document.createElement('input');
        inpDoc.type = 'text';
        inpDoc.name = 'colab_docentes[]';
        inpDoc.className = 'form-input';
        inpDoc.setAttribute('list', 'listaDocentesAbp');
        inpDoc.placeholder = 'Buscar docente colaborador...';
        inpDoc.value = docenteLabel;

        const inpResp = document.createElement('input');
        inpResp.type = 'text';
        inpResp.name = 'colab_responsabilidades[]';
        inpResp.className = 'form-input';
        inpResp.placeholder = 'Responsabilidad / materia que aporta...';
        inpResp.value = responsabilidad;

        const btnDel = document.createElement('button');
        btnDel.type = 'button';
        btnDel.className = 'btn-table-action baja';
        btnDel.title = 'Quitar colaborador';
        btnDel.textContent = '×';
        btnDel.onclick = () => row.remove();

        row.appendChild(inpDoc);
        row.appendChild(inpResp);
        row.appendChild(btnDel);
        cont.appendChild(row);
    }

    function crearCajaHito(num, hito = null, incluirHiddenId = false) {
        const box = document.createElement('div');
        box.className = 'hito-box';

        const lbl = document.createElement('label');
        lbl.textContent = `Hito ${num}`;
        box.appendChild(lbl);

        if (incluirHiddenId) {
            const hid = document.createElement('input');
            hid.type = 'hidden';
            hid.name = 'hito_ids[]';
            hid.value = String(hito && hito.id ? hito.id : 0);
            box.appendChild(hid);
        }

        const inpNom = document.createElement('input');
        inpNom.type = 'text';
        inpNom.name = 'hito_nombres[]';
        inpNom.className = 'form-input';
        inpNom.placeholder = 'Nombre de la fase...';
        inpNom.value = hito && hito.nombre ? hito.nombre : '';
        inpNom.required = true;

        const inpDesc = document.createElement('input');
        inpDesc.type = 'text';
        inpDesc.name = 'hito_descripciones[]';
        inpDesc.className = 'form-input';
        inpDesc.placeholder = 'Actividades o entregable esperado...';
        inpDesc.value = hito && hito.descripcion ? hito.descripcion : '';

        const filaFecXp = document.createElement('div');
        filaFecXp.style.cssText = 'display: grid; grid-template-columns: 1.5fr 1fr; gap: 6px;';

        const inpFec = document.createElement('input');
        inpFec.type = 'date';
        inpFec.name = 'hito_fechas[]';
        inpFec.className = 'form-input';
        inpFec.value = hito && hito.fecha ? hito.fecha : '';
        inpFec.required = true;

        const inpXp = document.createElement('input');
        inpXp.type = 'number';
        inpXp.name = 'hito_xps[]';
        inpXp.className = 'form-input';
        inpXp.min = '50';
        inpXp.max = '1000';
        inpXp.step = '10';
        inpXp.title = 'XP base del hito (nivel Autónomo)';
        inpXp.placeholder = 'XP base';
        inpXp.value = String(hito && hito.xp_base ? hito.xp_base : 200);

        filaFecXp.appendChild(inpFec);
        filaFecXp.appendChild(inpXp);

        box.appendChild(inpNom);
        box.appendChild(inpDesc);
        box.appendChild(filaFecXp);
        return box;
    }

    function generarCamposHitos() {
        const cantidad  = parseInt(document.getElementById('abpCantidadHitos').value, 10) || 0;
        const container = document.getElementById('hitosContainer');
        const grid      = document.getElementById('hitosGrid');
        grid.innerHTML  = '';

        if (cantidad > 0) {
            container.classList.add('active');
            for (let i = 1; i <= cantidad; i++) {
                grid.appendChild(crearCajaHito(i, null, false));
            }
        } else {
            container.classList.remove('active');
        }
    }

    function limpiarFormProyecto() {
        document.getElementById('formAltaProyecto').reset();
        document.getElementById('hitosContainer').classList.remove('active');
        document.getElementById('hitosGrid').innerHTML = '';
        document.getElementById('altaColabsContainer').innerHTML = '';
        sincronizarGradoAbp();
    }

    function validarAltaProyecto() {
        const carreras = document.querySelectorAll('.career-chk:checked').length;
        const cantidad = parseInt(document.getElementById('abpCantidadHitos').value, 10) || 0;
        if (carreras === 0) {
            alert('Selecciona al menos una carrera o Tronco Común para este proyecto.');
            return false;
        }
        if (cantidad < 3 || cantidad > 8) {
            alert('Selecciona entre 3 y 8 hitos y completa sus nombres y fechas.');
            return false;
        }
        return true;
    }

    function validarEdicionProyecto() {
        const carreras = document.querySelectorAll('.edit-career-chk:checked').length;
        if (carreras === 0) {
            alert('El proyecto debe conservar al menos una carrera seleccionada.');
            return false;
        }
        return true;
    }

    function abrirModalDetalles(btn) {
        const tr = btn.closest('tr');
        const tipoAprob = tr.getAttribute('data-tipo-aprobacion') === 'individual_por_docente'
            ? 'Individual por cada docente'
            : 'Aprobación por Docente Líder';

        document.getElementById('detProyectoNombre').textContent = tr.getAttribute('data-nombre') || '';
        document.getElementById('detDocente').textContent        = tr.getAttribute('data-docente-label') || '';
        document.getElementById('detUbicacion').textContent      = `${tr.getAttribute('data-grado')} - ${tr.getAttribute('data-semester')}° Semestre`;
        document.getElementById('detTipoAprob').textContent      = tipoAprob;

        const fIni = tr.getAttribute('data-fecha-inicio') || '';
        const fFin = tr.getAttribute('data-fecha-fin') || '';
        document.getElementById('detFechas').textContent = `Del ${formatDateEs(fIni)} al ${formatDateEs(fFin)}`;

        const desc  = tr.getAttribute('data-descripcion') || '';
        const metas = tr.getAttribute('data-metas') || '';
        const prod  = tr.getAttribute('data-productos') || '';

        document.getElementById('detDescWrap').style.display  = desc ? 'block' : 'none';
        document.getElementById('detDesc').textContent        = desc;
        document.getElementById('detMetasWrap').style.display = metas ? 'block' : 'none';
        document.getElementById('detMetas').textContent       = metas;
        document.getElementById('detProdWrap').style.display  = prod ? 'block' : 'none';
        document.getElementById('detProd').textContent        = prod;

        const contCarreras = document.getElementById('detCarreras');
        contCarreras.innerHTML = '';
        let carreras = [];
        try { carreras = JSON.parse(tr.getAttribute('data-careers-json') || '[]'); } catch {}
        carreras.forEach((c) => {
            const pill = document.createElement('span');
            pill.className = 'det-career-pill' + (c.es_tronco ? ' tronco' : '');
            pill.textContent = c.nombre;
            contCarreras.appendChild(pill);
        });

        const colWrap = document.getElementById('detColegiadoWrap');
        const colList = document.getElementById('detColegiadoList');
        colList.innerHTML = '';
        const liderResp = tr.getAttribute('data-lider-resp') || '';
        let colabs = [];
        try { colabs = JSON.parse(tr.getAttribute('data-colabs-json') || '[]'); } catch {}

        if (liderResp || colabs.length > 0) {
            colWrap.style.display = 'block';
            if (liderResp) {
                const divL = document.createElement('div');
                divL.innerHTML = `<strong>Líder:</strong> ${tr.getAttribute('data-docente-label')} — <span style="color:var(--text-muted)"></span>`;
                divL.querySelector('span').textContent = liderResp;
                colList.appendChild(divL);
            }
            colabs.forEach((c) => {
                const divC = document.createElement('div');
                const strong = document.createElement('strong');
                strong.textContent = 'Colaborador: ';
                divC.appendChild(strong);
                divC.appendChild(document.createTextNode(c.label + (c.responsabilidades ? ' — ' + c.responsabilidades : '')));
                colList.appendChild(divC);
            });
        } else {
            colWrap.style.display = 'none';
        }

        const timeline = document.getElementById('detTimeline');
        timeline.innerHTML = '';
        let hitos = [];
        try { hitos = JSON.parse(tr.getAttribute('data-hitos-json') || '[]'); } catch {}

        hitos.forEach((h, idx) => {
            const item = document.createElement('div');
            item.className = 'timeline-item';

            const dt = document.createElement('div');
            dt.className = 'timeline-date';
            dt.textContent = `${formatDateEs(h.fecha)} · ${h.xp_base || 200} XP base`;

            const tt = document.createElement('div');
            tt.className = 'timeline-title';
            tt.textContent = `${idx + 1}. ${h.nombre}`;

            item.appendChild(dt);
            item.appendChild(tt);

            if (h.descripcion) {
                const ds = document.createElement('div');
                ds.style.cssText = 'font-size: 12px; color: var(--text-muted); margin-top: 2px;';
                ds.textContent = h.descripcion;
                item.appendChild(ds);
            }
            timeline.appendChild(item);
        });

        document.getElementById('viewProjectModal').classList.add('active');
    }

    function cerrarModalDetalles() {
        document.getElementById('viewProjectModal').classList.remove('active');
    }

    function abrirModalEditarProyecto(btn) {
        const tr = btn.closest('tr');

        document.getElementById('editAbpId').value          = tr.getAttribute('data-id');
        document.getElementById('editAbpNombre').value      = tr.getAttribute('data-nombre') || '';
        document.getElementById('editAbpDesc').value        = tr.getAttribute('data-descripcion') || '';
        document.getElementById('editAbpMetas').value       = tr.getAttribute('data-metas') || '';
        document.getElementById('editAbpProductos').value   = tr.getAttribute('data-productos') || '';
        document.getElementById('editAbpTipoAprob').value   = tr.getAttribute('data-tipo-aprobacion') || 'docente_lider';
        document.getElementById('editAbpSemestre').value    = tr.getAttribute('data-semester') || '4';
        document.getElementById('editAbpGrado').value       = tr.getAttribute('data-grado') || '2° Grado';
        document.getElementById('editAbpDocente').value     = tr.getAttribute('data-docente-label') || '';
        document.getElementById('editAbpLiderResp').value   = tr.getAttribute('data-lider-resp') || '';
        document.getElementById('editAbpFechaInicio').value = tr.getAttribute('data-fecha-inicio') || '';
        document.getElementById('editAbpFechaFin').value    = tr.getAttribute('data-fecha-fin') || '';

        let carreras = [];
        try { carreras = JSON.parse(tr.getAttribute('data-careers-json') || '[]'); } catch {}
        const idsSeleccionados = carreras.map((c) => Number(c.id));
        document.querySelectorAll('.edit-career-chk').forEach((cb) => {
            cb.checked = idsSeleccionados.includes(Number(cb.value));
        });

        const colCont = document.getElementById('editColabsContainer');
        colCont.innerHTML = '';
        let colabs = [];
        try { colabs = JSON.parse(tr.getAttribute('data-colabs-json') || '[]'); } catch {}
        colabs.forEach((c) => agregarFilaColaborador('editColabsContainer', c.label || '', c.responsabilidades || ''));

        const grid = document.getElementById('editHitosGrid');
        grid.innerHTML = '';
        let hitos = [];
        try { hitos = JSON.parse(tr.getAttribute('data-hitos-json') || '[]'); } catch {}
        hitos.forEach((h, idx) => grid.appendChild(crearCajaHito(idx + 1, h, true)));

        document.getElementById('editProjectModal').classList.add('active');
    }

    function cerrarModalEditarProyecto() {
        document.getElementById('editProjectModal').classList.remove('active');
    }

    function toggleSelectAll(source) {
        const visibleBoxes = document.querySelectorAll('#tablaProyectos tbody tr:not([style*="display: none"]) .row-checkbox');
        visibleBoxes.forEach((cb) => { cb.checked = source.checked; });
        actualizarEstadoBulkBar();
    }

    function actualizarEstadoBulkBar() {
        const selectedBoxes = document.querySelectorAll('#tablaProyectos tbody .row-checkbox:checked');
        const bulkBar = document.getElementById('bulkActionsBar');
        const hiddenContainer = document.getElementById('bulkProyectosHidden');

        document.getElementById('selectedCountText').textContent = selectedBoxes.length;
        bulkBar.style.display = selectedBoxes.length > 0 ? 'flex' : 'none';

        hiddenContainer.innerHTML = '';
        selectedBoxes.forEach((cb) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'proyecto_ids[]';
            inp.value = cb.value;
            hiddenContainer.appendChild(inp);
        });

        if (selectedBoxes.length === 0) {
            document.getElementById('selectAllCheckbox').checked = false;
        }
    }

    function confirmarBajaMasivaProyectos() {
        const count = document.querySelectorAll('#tablaProyectos tbody .row-checkbox:checked').length;
        if (count === 0) return false;
        return confirm(`Estás a punto de desactivar ${count} proyecto(s). ¿Deseas continuar?`);
    }

    const searchInput    = document.getElementById('searchProjectTable');
    const careerFilter   = document.getElementById('filterCareerTable');
    const semesterFilter = document.getElementById('filterSemesterTable');

    function filtrarTablaProyectos() {
        const query    = searchInput.value.toLowerCase().trim();
        const career   = careerFilter.value;
        const semester = semesterFilter.value;
        const rows     = document.querySelectorAll('#tablaProyectos tbody tr');

        rows.forEach((row) => {
            if (!row.hasAttribute('data-career')) return;
            const text        = row.textContent.toLowerCase();
            const rowCareers  = (row.getAttribute('data-career') || '').split(',');
            const rowSemester = row.getAttribute('data-semester');

            const matchesSearch   = text.includes(query);
            const matchesCareer   = career === 'todos' || rowCareers.includes(career);
            const matchesSemester = semester === 'todos' || rowSemester === semester;

            row.style.display = (matchesSearch && matchesCareer && matchesSemester) ? '' : 'none';
            if (row.style.display === 'none') {
                const cb = row.querySelector('.row-checkbox');
                if (cb) cb.checked = false;
            }
        });

        document.getElementById('selectAllCheckbox').checked = false;
        actualizarEstadoBulkBar();
    }

    searchInput.addEventListener('input', filtrarTablaProyectos);
    careerFilter.addEventListener('change', filtrarTablaProyectos);
    semesterFilter.addEventListener('change', filtrarTablaProyectos);

    document.addEventListener('DOMContentLoaded', sincronizarGradoAbp);
</script>
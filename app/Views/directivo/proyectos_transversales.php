<?php
declare(strict_types=1);

use App\Core\Security;

$cicloActualNombre  = $configColegio['ciclo_nombre'] ?? 'Sin ciclo activo';
$maxHitosLimite     = (int)($maxHitos ?? 30);
$materiasCatalogoJs = array_map(fn($m) => [
    'id'             => (int)$m['id'],
    'label'          => $m['nombre'] . ' (Gpo ' . $m['grupo_codigo'] . ')',
    'semestre'       => (int)$m['semestre'],
    'docente_nombre' => $m['docente_nombre'],
], $materiasDisponibles);
?>
<div class="content-pad" style="max-width: 1400px;">
    <div class="page-header">
        <div>
            <h3>Diseño de Proyectos Transversales</h3>
            <p>Configura proyectos transversales entre varias materias, agrega tantos hitos como requiera el semestre y divide automáticamente los porcentajes.</p>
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
                Estructura del Nuevo Proyecto Transversal ABP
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
                            <option value="individual_por_docente" selected>Individual por Cada Docente (Recomendado)</option>
                            <option value="docente_lider">Aprobación Final por Docente Líder</option>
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

                <div class="form-group" style="margin-bottom: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 6px;">
                        <label style="margin: 0;">Materias / Clases Participantes en el Proyecto</label>
                        <label style="font-size: 12px; font-weight: 500; color: var(--text-muted); display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                            <input type="checkbox" id="chkMostrarTodasMatAlta" onchange="filtrarMateriasPorSemestre('alta')">
                            Mostrar materias de todos los semestres
                        </label>
                    </div>
                    <span class="input-hint" style="margin-bottom: 8px;">Marca las clases que trabajarán juntas en este proyecto transversal. Después podrás asignar qué materias revisan cada hito.</span>
                    <?php if (empty($materiasDisponibles)): ?>
                        <div style="font-size: 12.5px; color: var(--text-muted); padding: 10px 12px; border: 1px dashed var(--border); border-radius: 10px;">
                            Aún no hay materias registradas en el ciclo actual. Puedes crearlas en Materias y Grupos y luego editar este proyecto.
                        </div>
                    <?php else: ?>
                        <div class="chk-group" id="abpMateriasChecks">
                            <?php foreach ($materiasDisponibles as $m): ?>
                                <label class="chk-label materia-opt-alta" data-semestre="<?= (int)$m['semestre'] ?>">
                                    <input type="checkbox" name="materias_ids[]" value="<?= (int)$m['id'] ?>" class="alta-materia-chk" onchange="sincronizarMateriasEnHitos('alta')">
                                    <span class="chk-span">
                                        <?= Security::e($m['nombre'] . ' (Gpo ' . $m['grupo_codigo'] . ')') ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="section-divider-title" style="margin-top: 26px;">2. Trabajo Colegiado (Coordinador y Colaboradores)</div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="abpDocente">Docente Coordinador / Responsable <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="docente_ref" id="abpDocente" list="listaDocentesAbp" placeholder="Buscar docente por nombre o clave..." autocomplete="off" required>
                        <datalist id="listaDocentesAbp">
                            <?php foreach ($docentes as $doc): ?>
                                <option value="<?= Security::e($doc['nombre_completo'] . ' (' . $doc['clave_empleado'] . ')') ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label for="abpLiderResp">Responsabilidad del Docente Coordinador</label>
                        <input type="text" class="form-input" name="lider_responsabilidad" id="abpLiderResp" placeholder="Ej. Seguimiento general del cronograma transversal...">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 8px; flex-wrap: wrap;">
                        <label style="margin: 0;">Docentes Colaboradores Adicionales (Opcional — los titulares de las materias marcadas se vinculan automáticamente)</label>
                        <button type="button" class="btn-secondary" style="padding: 6px 12px; font-size: 12px;" onclick="agregarFilaColaborador('altaColabsContainer')">
                            + Agregar Colaborador
                        </button>
                    </div>
                    <div id="altaColabsContainer" style="display: flex; flex-direction: column; gap: 10px;"></div>
                </div>

                <div class="section-divider-title" style="margin-top: 26px;">3. Configuración de Hitos, Porcentajes y Materias Evaluadoras</div>
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <button type="button" class="btn-primary" style="padding: 8px 14px; font-size: 12.5px;" onclick="agregarHitoDinamico('alta')">
                            + Agregar Hito
                        </button>
                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                            <input type="number" class="form-input" id="abpPlantillaCant" min="1" max="<?= $maxHitosLimite ?>" value="4" style="width: 72px; padding: 7px 10px; font-size: 12.5px;" title="Cantidad rápida de hitos">
                            <button type="button" class="btn-secondary" style="padding: 8px 12px; font-size: 12px;" onclick="generarCantidadHitosAlta()">
                                Generar N hitos
                            </button>
                        </div>
                        <button type="button" class="btn-secondary" style="padding: 8px 12px; font-size: 12px;" onclick="repartirPesosEquitativamente('alta')">
                            Repartir 100% equitativamente
                        </button>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="grade-pill" id="altaCountHitosBadge">0 / <?= $maxHitosLimite ?> hitos</span>
                        <span class="status-pill activo" id="altaSumaPesosBadge">Suma de pesos: 100%</span>
                    </div>
                </div>

                <div id="altaErrorHitosBox" class="flash-banner error" style="display: none; margin-bottom: 12px;" role="alert"></div>

                <div class="hitos-container active" id="hitosContainer">
                    <label style="font-size: 13px; font-weight: 700; color: var(--blue);">
                        Configura cada Hito (1 hasta <?= $maxHitosLimite ?>): su peso (%) dentro del proyecto y qué materia(s) lo evalúan. Si marcas varias materias, el porcentaje y el XP se dividen entre ellas:
                    </label>
                    <div class="hitos-grid" id="hitosGrid" style="grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));"></div>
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
                <input type="text" class="form-input search-input" id="searchProjectTable" placeholder="Buscar por proyecto, materia o docente...">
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
                <a href="/directivo/proyectos/exportar" class="btn-export excel" title="Descargar reporte en Excel">Excel</a>
                <a href="/directivo/proyectos/exportar-pdf" class="btn-export pdf" target="_blank" title="Descargar reporte en PDF">PDF</a>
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
                        <th>Materias Participantes</th>
                        <th>Coordinador y Aprobación</th>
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
                            $materiasJson    = json_encode($p['materias'], JSON_UNESCAPED_UNICODE) ?: '[]';
                            $hitosJson       = json_encode($p['hitos'], JSON_UNESCAPED_UNICODE) ?: '[]';
                            $colabsJson      = json_encode($p['colaboradores'], JSON_UNESCAPED_UNICODE) ?: '[]';
                            $docLabel        = $p['docente_nombre'] . ' (' . $p['docente_clave'] . ')';
                            $aprobLabel      = $p['tipo_aprobacion'] === 'docente_lider' ? 'Docente Líder' : 'Individual';
                            ?>
                            <tr class="<?= $activo ? '' : 'row-baja' ?>"
                                data-id="<?= (int)$p['id'] ?>"
                                data-nombre="<?= Security::e($p['nombre']) ?>"
                                data-descripcion="<?= Security::e($p['descripcion'] ?? '') ?>"
                                data-metas="<?= Security::e($p['metas'] ?? '') ?>"
                                data-productos="<?= Security::e($p['productos_esperados'] ?? '') ?>"
                                data-tipo-aprobacion="<?= Security::e($p['tipo_aprobacion'] ?? 'individual_por_docente') ?>"
                                data-career="<?= Security::e($carrerasNombres) ?>"
                                data-careers-json="<?= Security::e($carrerasJson) ?>"
                                data-materias-json="<?= Security::e($materiasJson) ?>"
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
                                <td>
                                    <?php if (empty($p['materias'])): ?>
                                        <span style="font-size: 12px; color: var(--text-muted);">Sin materias vinculadas</span>
                                    <?php else: ?>
                                        <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                            <?php foreach ($p['materias'] as $mat): ?>
                                                <span class="grade-pill" style="font-size: 11px;"><?= Security::e($mat['label']) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="col-docente">
                                    <div style="font-weight: 600;"><?= Security::e($p['docente_nombre']) ?></div>
                                    <small style="color: var(--text-muted);"><?= Security::e($aprobLabel) ?><?= !empty($p['colaboradores']) ? ' · +' . count($p['colaboradores']) . ' colab.' : '' ?></small>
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
                                        <button type="button" class="btn-table-action view" onclick="abrirModalDetalles(this)" title="Ver Detalles y Distribución">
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
    <div class="modal-card" style="max-width: 680px;">
        <div class="modal-header">
            <div>
                <h4 id="detProyectoNombre" style="color: var(--blue);">Nombre del Proyecto</h4>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">Planificación Transversal, Materias y Distribución de Porcentajes</p>
            </div>
            <button type="button" class="icon-btn" onclick="cerrarModalDetalles()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; background: rgba(71, 85, 105, 0.04); padding: 15px; border-radius: 12px; border: 1px solid var(--border); margin-bottom: 14px;">
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Docente Coordinador</span>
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
                <div style="grid-column: span 2;">
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Materias Participantes</span>
                    <div id="detMaterias" style="margin-top: 6px; display: flex; flex-wrap: wrap; gap: 6px;"></div>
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

            <div class="section-divider-title" style="margin-top: 8px; margin-bottom: 14px;">Cronograma de Hitos y Porcentajes por Materia</div>
            <div class="timeline" id="detTimeline"></div>
        </div>
    </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal-overlay" id="editProjectModal">
    <form class="modal-card" style="max-width: 840px;" action="/directivo/proyectos/editar" method="POST" onsubmit="return validarEdicionProyecto()">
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
                        <option value="individual_por_docente">Individual por Docente</option>
                        <option value="docente_lider">Docente Líder</option>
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

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 6px;">
                    <label style="margin: 0;">Materias Participantes del Proyecto</label>
                    <label style="font-size: 12px; font-weight: 500; color: var(--text-muted); display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" id="chkMostrarTodasMatEdit" onchange="filtrarMateriasPorSemestre('edit')">
                        Mostrar todos los semestres
                    </label>
                </div>
                <div class="chk-group" id="editAbpMateriasChecks">
                    <?php foreach ($materiasDisponibles as $m): ?>
                        <label class="chk-label materia-opt-edit" data-semestre="<?= (int)$m['semestre'] ?>">
                            <input type="checkbox" name="materias_ids[]" value="<?= (int)$m['id'] ?>" class="edit-materia-chk" onchange="sincronizarMateriasEnHitos('edit')">
                            <span class="chk-span"><?= Security::e($m['nombre'] . ' (Gpo ' . $m['grupo_codigo'] . ')') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="editAbpDocente">Docente Coordinador</label>
                    <input type="text" class="form-input" name="docente_ref" id="editAbpDocente" list="listaDocentesAbp" placeholder="Buscar docente..." required>
                </div>
                <div class="form-group">
                    <label for="editAbpLiderResp">Responsabilidad del Coordinador</label>
                    <input type="text" class="form-input" name="lider_responsabilidad" id="editAbpLiderResp" placeholder="Coordinación general...">
                </div>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 6px;">
                    <label style="margin: 0;">Docentes Colaboradores Adicionales</label>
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
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <label style="margin: 0;">Edición de Hitos, Porcentajes y Materias</label>
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <span class="grade-pill" id="editCountHitosBadge">0 / <?= $maxHitosLimite ?> hitos</span>
                        <span class="status-pill activo" id="editSumaPesosBadge">Suma: 100%</span>
                        <button type="button" class="btn-secondary" style="padding: 5px 10px; font-size: 11.5px;" onclick="repartirPesosEquitativamente('edit')">Repartir 100%</button>
                        <button type="button" class="btn-primary" style="padding: 5px 11px; font-size: 11.5px;" onclick="agregarHitoDinamico('edit')">+ Agregar Hito</button>
                    </div>
                </div>
                <div id="editErrorHitosBox" class="flash-banner error" style="display: none; margin-top: 8px;" role="alert"></div>
                <div class="hitos-grid" id="editHitosGrid" style="margin-top: 8px; padding: 15px; background: rgba(2, 132, 199, 0.03); border: 1px dashed rgba(2, 132, 199, 0.3); border-radius: 12px; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEditarProyecto()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
    const MAX_HITOS_ABP         = <?= $maxHitosLimite ?>;
    const CATALOGO_MATERIAS_ABP = <?= json_encode($materiasCatalogoJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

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

    function filtrarMateriasPorSemestre(modo) {
        const semSel  = Number(document.getElementById(modo === 'alta' ? 'abpSemestre' : 'editAbpSemestre').value);
        const verTodo = document.getElementById(modo === 'alta' ? 'chkMostrarTodasMatAlta' : 'chkMostrarTodasMatEdit')?.checked;
        document.querySelectorAll(`.materia-opt-${modo}`).forEach((lbl) => {
            const cb     = lbl.querySelector('input[type="checkbox"]');
            const semMat = Number(lbl.getAttribute('data-semestre'));
            const mostrar = verTodo || semMat === semSel || (cb && cb.checked);
            lbl.style.display = mostrar ? '' : 'none';
        });
    }

    function sincronizarGradoAbp() {
        document.getElementById('abpGrado').value = obtenerGradoPorSemestre(document.getElementById('abpSemestre').value);
        filtrarMateriasPorSemestre('alta');
    }

    function sincronizarGradoEditarModal() {
        document.getElementById('editAbpGrado').value = obtenerGradoPorSemestre(document.getElementById('editAbpSemestre').value);
        filtrarMateriasPorSemestre('edit');
    }

    function obtenerMateriasProyectoSeleccionadas(modo) {
        const sel = modo === 'alta' ? '.alta-materia-chk:checked' : '.edit-materia-chk:checked';
        const ids = Array.from(document.querySelectorAll(sel)).map((cb) => Number(cb.value));
        return CATALOGO_MATERIAS_ABP.filter((m) => ids.includes(m.id));
    }

    function agregarFilaColaborador(containerId, docenteLabel = '', responsabilidad = '') {
        const cont = document.getElementById(containerId);
        const row  = document.createElement('div');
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

    function actualizarResumenHitoBox(box, modo) {
        const pesoInput  = box.querySelector('.hito-peso-input');
        const peso       = parseFloat(pesoInput ? pesoInput.value : '0') || 0;
        const matsProy   = obtenerMateriasProyectoSeleccionadas(modo);
        const checkedCbs = box.querySelectorAll('.hito-mat-cb:checked');
        const resumenEl  = box.querySelector('.hito-division-pill');
        if (!resumenEl) return;

        if (matsProy.length === 0) {
            resumenEl.textContent = `Peso del hito: ${peso.toFixed(2).replace(/\.00$/, '')}% · Selecciona materias arriba para asignar`;
            return;
        }

        const n = checkedCbs.length > 0 ? checkedCbs.length : matsProy.length;
        const pctCada = (peso / n).toFixed(2).replace(/\.00$/, '');
        if (checkedCbs.length === 0) {
            resumenEl.textContent = `Sin marcar = aplica a las ${n} materia(s) (${pctCada}% c/u)`;
        } else if (n === 1) {
            resumenEl.textContent = `Hito exclusivo de 1 materia (${pctCada}% del proyecto)`;
        } else {
            resumenEl.textContent = `Hito compartido entre ${n} materias (${pctCada}% c/u)`;
        }
    }

    function renderizarChecksMateriasEnHito(box, idx, modo, preseleccionados = null) {
        const wrap = box.querySelector('.hito-mats-wrap');
        if (!wrap) return;

        let activos = preseleccionados;
        if (activos === null) {
            activos = Array.from(wrap.querySelectorAll('.hito-mat-cb:checked')).map((cb) => Number(cb.value));
        }

        const matsProy = obtenerMateriasProyectoSeleccionadas(modo);
        wrap.innerHTML = '';

        if (matsProy.length === 0) {
            const hint = document.createElement('small');
            hint.style.color = 'var(--text-muted)';
            hint.textContent = 'Marca las materias participantes del proyecto para elegir quién evalúa este hito.';
            wrap.appendChild(hint);
            actualizarResumenHitoBox(box, modo);
            return;
        }

        matsProy.forEach((m) => {
            const lbl = document.createElement('label');
            lbl.style.cssText = 'display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; padding: 4px 8px; border-radius: 8px; background: var(--bg-panel); border: 1px solid var(--border); cursor: pointer;';

            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.className = 'hito-mat-cb';
            cb.name = `hito_materias[${idx}][]`;
            cb.value = String(m.id);
            cb.checked = activos.includes(m.id);
            cb.addEventListener('change', () => actualizarResumenHitoBox(box, modo));

            const sp = document.createElement('span');
            sp.textContent = m.label;

            lbl.appendChild(cb);
            lbl.appendChild(sp);
            wrap.appendChild(lbl);
        });

        actualizarResumenHitoBox(box, modo);
    }

    function sincronizarMateriasEnHitos(modo) {
        const gridId = modo === 'alta' ? 'hitosGrid' : 'editHitosGrid';
        const boxes  = document.querySelectorAll(`#${gridId} .hito-box`);
        boxes.forEach((box, idx) => renderizarChecksMateriasEnHito(box, idx, modo, null));
    }

    function reindexarInputsHitos(modo) {
        const gridId  = modo === 'alta' ? 'hitosGrid' : 'editHitosGrid';
        const countId = modo === 'alta' ? 'altaCountHitosBadge' : 'editCountHitosBadge';
        const boxes   = document.querySelectorAll(`#${gridId} .hito-box`);

        boxes.forEach((box, idx) => {
            const titleEl = box.querySelector('.hito-box-title');
            if (titleEl) titleEl.textContent = `Hito ${idx + 1}`;
            const btnDel = box.querySelector('.btn-quitar-hito');
            if (btnDel) btnDel.style.display = boxes.length > 1 ? 'inline-flex' : 'none';
            box.querySelectorAll('.hito-mat-cb').forEach((cb) => {
                cb.name = `hito_materias[${idx}][]`;
            });
        });

        const badge = document.getElementById(countId);
        if (badge) {
            badge.textContent = `${boxes.length} / ${MAX_HITOS_ABP} hitos`;
        }
    }

    function recalcularSumaPesos(modo) {
        const gridId  = modo === 'alta' ? 'hitosGrid' : 'editHitosGrid';
        const badgeId = modo === 'alta' ? 'altaSumaPesosBadge' : 'editSumaPesosBadge';
        const errId   = modo === 'alta' ? 'altaErrorHitosBox' : 'editErrorHitosBox';
        const boxes   = document.querySelectorAll(`#${gridId} .hito-box`);

        let total = 0;
        boxes.forEach((box) => {
            const inp = box.querySelector('.hito-peso-input');
            total += parseFloat(inp ? inp.value : '0') || 0;
            actualizarResumenHitoBox(box, modo);
        });

        const badge = document.getElementById(badgeId);
        if (badge) {
            badge.textContent = `Suma de pesos: ${total.toFixed(2).replace(/\.00$/, '')}%`;
            const ok = Math.abs(total - 100) <= 0.25;
            badge.className = 'status-pill ' + (ok ? 'activo' : 'baja');
            const errBox = document.getElementById(errId);
            if (errBox && ok) errBox.style.display = 'none';
        }
    }

    function repartirPesosEquitativamente(modo) {
        const gridId = modo === 'alta' ? 'hitosGrid' : 'editHitosGrid';
        const inputs = Array.from(document.querySelectorAll(`#${gridId} .hito-peso-input`));
        if (inputs.length === 0) return;

        const base = Math.floor(10000 / inputs.length) / 100;
        let acumulado = 0;
        inputs.forEach((inp, idx) => {
            if (idx === inputs.length - 1) {
                inp.value = (100 - acumulado).toFixed(2).replace(/\.00$/, '');
            } else {
                inp.value = base.toFixed(2).replace(/\.00$/, '');
                acumulado += base;
            }
        });
        recalcularSumaPesos(modo);
    }

    function crearCajaHito(idx, hito, modo, pesoDefault = 25) {
        const incluirHiddenId = modo === 'edit';
        const box = document.createElement('div');
        box.className = 'hito-box';

        const header = document.createElement('div');
        header.style.cssText = 'display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 4px;';

        const lbl = document.createElement('label');
        lbl.className = 'hito-box-title';
        lbl.style.margin = '0';
        lbl.textContent = `Hito ${idx + 1}`;

        const btnQuitar = document.createElement('button');
        btnQuitar.type = 'button';
        btnQuitar.className = 'btn-table-action baja btn-quitar-hito';
        btnQuitar.style.cssText = 'padding: 3px 8px; font-size: 11px; height: auto; width: auto;';
        btnQuitar.textContent = 'Quitar';
        btnQuitar.title = 'Retirar este hito';
        btnQuitar.addEventListener('click', () => {
            const gridId = modo === 'alta' ? 'hitosGrid' : 'editHitosGrid';
            if (document.querySelectorAll(`#${gridId} .hito-box`).length <= 1) return;
            box.remove();
            reindexarInputsHitos(modo);
            recalcularSumaPesos(modo);
        });

        header.appendChild(lbl);
        header.appendChild(btnQuitar);
        box.appendChild(header);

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
        inpNom.placeholder = 'Nombre de la fase o entrega...';
        inpNom.value = hito && hito.nombre ? hito.nombre : '';
        inpNom.required = true;

        const inpDesc = document.createElement('input');
        inpDesc.type = 'text';
        inpDesc.name = 'hito_descripciones[]';
        inpDesc.className = 'form-input';
        inpDesc.placeholder = 'Actividades o entregable esperado...';
        inpDesc.value = hito && hito.descripcion ? hito.descripcion : '';

        const filaMeta = document.createElement('div');
        filaMeta.style.cssText = 'display: grid; grid-template-columns: 1.4fr 0.9fr 0.9fr; gap: 6px;';

        const inpFec = document.createElement('input');
        inpFec.type = 'date';
        inpFec.name = 'hito_fechas[]';
        inpFec.className = 'form-input';
        inpFec.value = hito && hito.fecha ? hito.fecha : '';
        inpFec.required = true;

        const inpPeso = document.createElement('input');
        inpPeso.type = 'number';
        inpPeso.name = 'hito_pesos[]';
        inpPeso.className = 'form-input hito-peso-input';
        inpPeso.min = '0.5';
        inpPeso.max = '100';
        inpPeso.step = '0.01';
        inpPeso.title = 'Porcentaje (%) de este hito dentro del 100% del proyecto';
        inpPeso.placeholder = 'Peso %';
        inpPeso.value = String(hito && hito.peso_porcentual ? hito.peso_porcentual : pesoDefault);
        inpPeso.required = true;
        inpPeso.addEventListener('input', () => recalcularSumaPesos(modo));

        const inpXp = document.createElement('input');
        inpXp.type = 'number';
        inpXp.name = 'hito_xps[]';
        inpXp.className = 'form-input';
        inpXp.min = '20';
        inpXp.max = '1000';
        inpXp.step = '10';
        inpXp.title = 'XP base del hito (se divide si lo comparten varias materias)';
        inpXp.placeholder = 'XP base';
        inpXp.value = String(hito && hito.xp_base ? hito.xp_base : 100);

        filaMeta.appendChild(inpFec);
        filaMeta.appendChild(inpPeso);
        filaMeta.appendChild(inpXp);

        const matSection = document.createElement('div');
        matSection.style.cssText = 'margin-top: 6px; padding-top: 8px; border-top: 1px dashed var(--border);';

        const matTitle = document.createElement('div');
        matTitle.style.cssText = 'font-size: 11px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;';
        matTitle.textContent = 'Materia(s) que evalúan este hito:';

        const matWrap = document.createElement('div');
        matWrap.className = 'hito-mats-wrap';
        matWrap.style.cssText = 'display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 6px;';

        const divPill = document.createElement('div');
        divPill.className = 'hito-division-pill';
        divPill.style.cssText = 'font-size: 11.5px; font-weight: 700; color: var(--blue);';

        matSection.appendChild(matTitle);
        matSection.appendChild(matWrap);
        matSection.appendChild(divPill);

        box.appendChild(inpNom);
        box.appendChild(inpDesc);
        box.appendChild(filaMeta);
        box.appendChild(matSection);

        const preSel = hito && Array.isArray(hito.materias_ids) ? hito.materias_ids.map(Number) : [];
        renderizarChecksMateriasEnHito(box, idx, modo, preSel);

        return box;
    }

    function agregarHitoDinamico(modo) {
        const gridId   = modo === 'alta' ? 'hitosGrid' : 'editHitosGrid';
        const errId    = modo === 'alta' ? 'altaErrorHitosBox' : 'editErrorHitosBox';
        const grid     = document.getElementById(gridId);
        const actuales = grid.querySelectorAll('.hito-box').length;

        if (actuales >= MAX_HITOS_ABP) {
            const errBox = document.getElementById(errId);
            errBox.textContent = `Se alcanzó el límite máximo de ${MAX_HITOS_ABP} hitos por proyecto.`;
            errBox.style.display = 'flex';
            return;
        }

        grid.appendChild(crearCajaHito(actuales, null, modo, 10));
        reindexarInputsHitos(modo);
        recalcularSumaPesos(modo);
    }

    function generarCantidadHitosAlta(cantidadManual = null) {
        const inp = document.getElementById('abpPlantillaCant');
        const cant = Math.max(1, Math.min(MAX_HITOS_ABP, parseInt(cantidadManual ?? inp.value, 10) || 3));
        inp.value = String(cant);

        const grid = document.getElementById('hitosGrid');
        grid.innerHTML = '';

        for (let i = 0; i < cant; i++) {
            grid.appendChild(crearCajaHito(i, null, 'alta', 10));
        }
        reindexarInputsHitos('alta');
        repartirPesosEquitativamente('alta');
    }

    function limpiarFormProyecto() {
        document.getElementById('formAltaProyecto').reset();
        document.getElementById('altaColabsContainer').innerHTML = '';
        document.getElementById('altaErrorHitosBox').style.display = 'none';
        sincronizarGradoAbp();
        generarCantidadHitosAlta(3);
    }

    function validarPesos(modo) {
        const gridId = modo === 'alta' ? 'hitosGrid' : 'editHitosGrid';
        const errId  = modo === 'alta' ? 'altaErrorHitosBox' : 'editErrorHitosBox';
        const errBox = document.getElementById(errId);
        const boxes  = document.querySelectorAll(`#${gridId} .hito-box`);

        if (boxes.length < 1 || boxes.length > MAX_HITOS_ABP) {
            errBox.textContent = `Debes configurar entre 1 y ${MAX_HITOS_ABP} hitos.`;
            errBox.style.display = 'flex';
            return false;
        }

        let total = 0;
        boxes.forEach((box) => {
            const inp = box.querySelector('.hito-peso-input');
            total += parseFloat(inp ? inp.value : '0') || 0;
        });

        if (Math.abs(total - 100) > 0.25) {
            errBox.textContent = `La suma de porcentajes de los hitos debe ser exactamente 100% (actual: ${total.toFixed(2).replace(/\.00$/, '')}%). Usa "Repartir 100%" o ajusta los valores.`;
            errBox.style.display = 'flex';
            return false;
        }
        errBox.style.display = 'none';
        return true;
    }

    function validarAltaProyecto() {
        const carreras = document.querySelectorAll('.career-chk:checked').length;
        const errBox   = document.getElementById('altaErrorHitosBox');
        if (carreras === 0) {
            errBox.textContent = 'Selecciona al menos una carrera o Tronco Común para este proyecto.';
            errBox.style.display = 'flex';
            return false;
        }
        reindexarInputsHitos('alta');
        return validarPesos('alta');
    }

    function validarEdicionProyecto() {
        const carreras = document.querySelectorAll('.edit-career-chk:checked').length;
        const errBox   = document.getElementById('editErrorHitosBox');
        if (carreras === 0) {
            errBox.textContent = 'El proyecto debe conservar al menos una carrera seleccionada.';
            errBox.style.display = 'flex';
            return false;
        }
        reindexarInputsHitos('edit');
        return validarPesos('edit');
    }

    function abrirModalDetalles(btn) {
        const tr = btn.closest('tr');
        const tipoAprob = tr.getAttribute('data-tipo-aprobacion') === 'docente_lider'
            ? 'Aprobación por Docente Líder'
            : 'Individual por cada docente';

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

        const contMats = document.getElementById('detMaterias');
        contMats.innerHTML = '';
        let materias = [];
        try { materias = JSON.parse(tr.getAttribute('data-materias-json') || '[]'); } catch {}
        if (materias.length === 0) {
            const sp = document.createElement('span');
            sp.style.cssText = 'font-size: 12px; color: var(--text-muted);';
            sp.textContent = 'Sin materias vinculadas todavía.';
            contMats.appendChild(sp);
        } else {
            materias.forEach((m) => {
                const pill = document.createElement('span');
                pill.className = 'det-career-pill';
                pill.textContent = `${m.label} · ${m.docente_nombre}`;
                contMats.appendChild(pill);
            });
        }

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
                const strongL = document.createElement('strong');
                strongL.textContent = 'Coordinador: ';
                const spanL = document.createElement('span');
                spanL.style.color = 'var(--text-muted)';
                spanL.textContent = liderResp;
                divL.appendChild(strongL);
                divL.appendChild(document.createTextNode((tr.getAttribute('data-docente-label') || '') + ' — '));
                divL.appendChild(spanL);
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
            dt.textContent = `${formatDateEs(h.fecha)} · Peso: ${h.peso_porcentual || 0}% · ${h.xp_base || 100} XP base`;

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

            const matsDetalle = Array.isArray(h.materias_detalle) ? h.materias_detalle : [];
            const matInfo = document.createElement('div');
            matInfo.style.cssText = 'font-size: 11.8px; color: var(--blue); font-weight: 600; margin-top: 4px;';
            if (matsDetalle.length === 0) {
                matInfo.textContent = 'Evaluado por todas las materias del proyecto';
            } else if (matsDetalle.length === 1) {
                matInfo.textContent = `Materia: ${matsDetalle[0].label} (${h.pct_por_materia}%)`;
            } else {
                const nombres = matsDetalle.map((m) => m.label).join(' + ');
                matInfo.textContent = `Compartido (${h.pct_por_materia}% c/u): ${nombres}`;
            }
            item.appendChild(matInfo);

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
        document.getElementById('editAbpTipoAprob').value   = tr.getAttribute('data-tipo-aprobacion') || 'individual_por_docente';
        document.getElementById('editAbpSemestre').value    = tr.getAttribute('data-semester') || '4';
        document.getElementById('editAbpGrado').value       = tr.getAttribute('data-grado') || '2° Grado';
        document.getElementById('editAbpDocente').value     = tr.getAttribute('data-docente-label') || '';
        document.getElementById('editAbpLiderResp').value   = tr.getAttribute('data-lider-resp') || '';
        document.getElementById('editAbpFechaInicio').value = tr.getAttribute('data-fecha-inicio') || '';
        document.getElementById('editAbpFechaFin').value    = tr.getAttribute('data-fecha-fin') || '';
        document.getElementById('editErrorHitosBox').style.display = 'none';

        let carreras = [];
        try { carreras = JSON.parse(tr.getAttribute('data-careers-json') || '[]'); } catch {}
        const idsCarreras = carreras.map((c) => Number(c.id));
        document.querySelectorAll('.edit-career-chk').forEach((cb) => {
            cb.checked = idsCarreras.includes(Number(cb.value));
        });

        let materias = [];
        try { materias = JSON.parse(tr.getAttribute('data-materias-json') || '[]'); } catch {}
        const idsMaterias = materias.map((m) => Number(m.id));
        document.querySelectorAll('.edit-materia-chk').forEach((cb) => {
            cb.checked = idsMaterias.includes(Number(cb.value));
        });
        filtrarMateriasPorSemestre('edit');

        const colCont = document.getElementById('editColabsContainer');
        colCont.innerHTML = '';
        let colabs = [];
        try { colabs = JSON.parse(tr.getAttribute('data-colabs-json') || '[]'); } catch {}
        colabs.forEach((c) => agregarFilaColaborador('editColabsContainer', c.label || '', c.responsabilidades || ''));

        const grid = document.getElementById('editHitosGrid');
        grid.innerHTML = '';
        let hitos = [];
        try { hitos = JSON.parse(tr.getAttribute('data-hitos-json') || '[]'); } catch {}
        if (hitos.length === 0) {
            grid.appendChild(crearCajaHito(0, null, 'edit', 100));
        } else {
            hitos.forEach((h, idx) => grid.appendChild(crearCajaHito(idx, h, 'edit', h.peso_porcentual || 25)));
        }
        reindexarInputsHitos('edit');
        recalcularSumaPesos('edit');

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
        const selectedBoxes   = document.querySelectorAll('#tablaProyectos tbody .row-checkbox:checked');
        const bulkBar         = document.getElementById('bulkActionsBar');
        const hiddenContainer = document.getElementById('bulkProyectosHidden');

        document.getElementById('selectedCountText').textContent = selectedBoxes.length;
        bulkBar.style.display = selectedBoxes.length > 0 ? 'flex' : 'none';

        hiddenContainer.innerHTML = '';
        selectedBoxes.forEach((cb) => {
            const inp = document.createElement('input');
            inp.type  = 'hidden';
            inp.name  = 'proyecto_ids[]';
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

    document.addEventListener('DOMContentLoaded', () => {
        sincronizarGradoAbp();
        generarCantidadHitosAlta(3);
    });
</script>
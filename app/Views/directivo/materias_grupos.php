<?php
declare(strict_types=1);

use App\Core\Security;

$cicloActualNombre = $configColegio['ciclo_nombre'] ?? 'Sin ciclo activo';

$proyectosJs = [];
foreach ($proyectos as $p) {
    $proyectosJs[] = [
        'id'         => (int)$p['id'],
        'nombre'     => $p['nombre'] . ' (' . (int)$p['total_hitos'] . ' Hitos)',
        'docente_id' => (int)$p['docente_responsable_id'],
    ];
}

$docentesJs = [];
foreach ($docentes as $d) {
    $docentesJs[] = [
        'id'    => (int)$d['id'],
        'clave' => $d['clave_empleado'],
        'label' => $d['nombre_completo'] . ' (' . $d['clave_empleado'] . ')',
        'name'  => $d['nombre_completo'],
    ];
}
?>
<div class="content-pad">
    <div class="page-header">
        <div>
            <h3>Alta de Carreras, Materias y Grupos</h3>
            <p>Gestiona el catálogo de carreras técnicas o especialidades y asigna materias por semestre y grupo numérico.</p>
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

    <details class="career-details">
        <summary class="career-summary">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--blue);"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
                Catálogo de Carreras Técnicas / Especialidades del Bachillerato
            </h4>
            <span class="group-pill">Administrar Carreras &#9660;</span>
        </summary>
        <div class="career-body">
            <form action="/directivo/materias-grupos/carreras/crear" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <div class="form-grid-3" style="margin-bottom: 0; align-items: end;">
                    <div class="form-group">
                        <label for="nuevaCarreraNombre">Nombre de la Carrera / Especialidad <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre" id="nuevaCarreraNombre" placeholder="Ej. Mecatrónica, Contabilidad, Enfermería" required>
                    </div>
                    <div class="form-group">
                        <label for="nuevaCarreraClave">Clave Corta <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="clave_corta" id="nuevaCarreraClave" maxlength="15" placeholder="Ej. MEC, CONT, ENF" style="text-transform: uppercase;" required>
                    </div>
                    <div>
                        <button type="submit" class="btn-primary" style="width: 100%; justify-content: center;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            Agregar Carrera al Catálogo
                        </button>
                    </div>
                </div>
            </form>

            <div class="career-tags-wrap" id="listaCarrerasTags">
                <small style="font-size: 12px; color: var(--text-muted); font-weight: 600; margin-right: 6px;">Carreras Registradas:</small>
                <?php foreach ($carrerasCatalogo as $car): ?>
                    <?php $activa = (int)$car['activo'] === 1; ?>
                    <div class="career-chip <?= $activa ? '' : 'inactive' ?>">
                        <span><?= Security::e($car['clave_corta']) ?></span> <?= Security::e($car['nombre']) ?>
                        <form action="/directivo/materias-grupos/carreras/estado" method="POST" style="display: inline-flex; margin: 0;">
                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                            <input type="hidden" name="carrera_id" value="<?= (int)$car['id'] ?>">
                            <button type="submit" class="delete-btn" title="<?= $activa ? 'Desactivar carrera' : 'Reactivar carrera' ?>">
                                <?php if ($activa): ?>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                <?php else: ?>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <?php endif; ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </details>

    <div class="form-card active">
        <div class="form-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                Datos de la Materia, Carrera, Semestre y Grupo
            </h4>
        </div>

        <div class="form-card-body">
            <form action="/directivo/materias-grupos/crear" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                <div class="section-divider-title">1. Identificación de la Materia</div>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="matNombre">Nombre de la Materia <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre" id="matNombre" placeholder="Ej. Biología, Tecnología" required>
                    </div>
                    <div class="form-group">
                        <label for="matClave">Clave de Materia <span class="req-star">*</span></label>
                        <div class="input-with-btn">
                            <input type="text" class="form-input" name="clave" id="matClave" placeholder="Ej. BIO-401" style="text-transform: uppercase;" required>
                            <button type="button" class="btn-gen" onclick="generarClaveMateria()">Generar</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Ciclo Escolar Institucional</label>
                        <input type="text" class="form-input" value="<?= Security::e($cicloActualNombre) ?>" disabled title="El ciclo se gestiona desde Ciclos Escolares o Ajustes Institucionales" style="font-weight: 600; color: var(--accent);">
                    </div>
                </div>

                <div class="section-divider-title">2. Ubicación Académica</div>
                <div class="form-grid-4">
                    <div class="form-group">
                        <label for="matCarrera">Carrera / Especialidad <span class="req-star">*</span></label>
                        <select class="form-input" name="carrera_id" id="matCarrera" required>
                            <?php foreach ($carrerasSelect as $cs): ?>
                                <option value="<?= (int)$cs['id'] ?>"><?= Security::e($cs['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="matSemestre">Semestre <span class="req-star">*</span></label>
                        <select class="form-input" name="semestre" id="matSemestre" onchange="sincronizarGradoYGrupo()" required>
                            <option value="1">1° Semestre</option>
                            <option value="2">2° Semestre</option>
                            <option value="3">3° Semestre</option>
                            <option value="4" selected>4° Semestre</option>
                            <option value="5">5° Semestre</option>
                            <option value="6">6° Semestre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="matGrado">Grado Escolar (Auto) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" id="matGrado" value="2° Grado" disabled style="font-weight: 600; color: var(--accent);">
                    </div>
                    <div class="form-group">
                        <label for="matGrupo">Grupo (3 dígitos) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="grupo_codigo" id="matGrupo" maxlength="3" minlength="3" inputmode="numeric" placeholder="Ej. 401, 402" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                        <span class="input-hint" id="hintGrupo">Escribe los 3 dígitos (ej. 401).</span>
                    </div>
                </div>

                <div class="section-divider-title">3. Vinculación Docente y Proyecto ABP</div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="matDocente">Docente Titular Asignado <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="docente_ref" id="matDocente" list="listaDocentes" placeholder="Buscar por nombre o clave..." autocomplete="off" required>
                        <datalist id="listaDocentes">
                            <?php foreach ($docentesJs as $doc): ?>
                                <option value="<?= Security::e($doc['label']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                        <span class="input-hint">Escribe para filtrar docentes activos registrados.</span>
                    </div>
                    <div class="form-group">
                        <label for="matProyecto">Proyecto Transversal ABP Vinculado</label>
                        <select class="form-input" name="proyecto_actual_id" id="matProyecto">
                            <option value="0">Sin proyecto vinculado (asignar después)</option>
                            <?php foreach ($proyectosJs as $pr): ?>
                                <option value="<?= (int)$pr['id'] ?>"><?= Security::e($pr['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="input-hint">Se priorizan los proyectos asignados al docente elegido.</span>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                    <button type="reset" class="btn-secondary">Limpiar campos</button>
                    <button type="submit" class="btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Dar de Alta y Asignar Clase
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <h4>Listado de Materias, Carreras y Grupos</h4>
        </div>

        <div class="filter-panel">
            <div class="search-wrapper">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="form-input search-input" id="searchClassTable" placeholder="Buscar por materia, grupo o docente...">
            </div>

            <select class="form-input" id="filterCareerTable" style="width: auto; min-width: 180px;">
                <option value="todos">Todas las carreras</option>
                <?php foreach ($carrerasSelect as $cs): ?>
                    <option value="<?= Security::e($cs['nombre']) ?>"><?= Security::e($cs['nombre']) ?></option>
                <?php endforeach; ?>
            </select>

            <select class="form-input" id="filterSemesterTable" style="width: auto; min-width: 180px;">
                <option value="todos">Todos los semestres</option>
                <option value="1">1° Semestre</option>
                <option value="2">2° Semestre</option>
                <option value="3">3° Semestre</option>
                <option value="4">4° Semestre</option>
                <option value="5">5° Semestre</option>
                <option value="6">6° Semestre</option>
            </select>

            <div class="export-group">
                <a href="/directivo/materias-grupos/exportar" class="btn-export excel" title="Descargar reporte en Excel (CSV)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    Excel
                </a>
                <a href="/directivo/materias-grupos/exportar-pdf" class="btn-export pdf" target="_blank" title="Imprimir o descargar en PDF">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    PDF
                </a>
            </div>
        </div>

        <form action="/directivo/materias-grupos/baja-masiva" method="POST" id="bulkMateriasForm" onsubmit="return confirmarBajaMasivaMaterias()">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
            <div id="bulkMateriasHidden"></div>

            <div class="bulk-actions-bar" id="bulkActionsBar">
                <p>Has seleccionado <span id="selectedCountText">0</span> materia(s)</p>
                <button type="submit" class="btn-bulk-danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                    Dar de baja seleccionadas
                </button>
            </div>
        </form>

        <div style="overflow-x: auto;">
            <table class="classes-table" id="tablaMaterias">
                <thead>
                    <tr>
                        <th class="checkbox-cell">
                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)">
                        </th>
                        <th>Clave</th>
                        <th>Materia</th>
                        <th>Carrera</th>
                        <th>Semestre</th>
                        <th>Grado</th>
                        <th>Grupo</th>
                        <th>Docente Titular</th>
                        <th>Proyecto ABP Vinculado</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($materias)): ?>
                        <tr>
                            <td colspan="11" class="empty-box">Aún no hay materias asignadas en el ciclo escolar actual.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($materias as $m): ?>
                            <?php
                            $activa = (int)$m['activo'] === 1;
                            $proyTexto = !empty($m['proyecto_nombre'])
                                ? $m['proyecto_nombre'] . ' (' . (int)$m['proyecto_hitos'] . ' Hitos)'
                                : 'Sin proyecto vinculado';
                            $docenteLabel = $m['docente_nombre'] . ' (' . $m['docente_clave'] . ')';
                            ?>
                            <tr class="<?= $activa ? '' : 'row-baja' ?>"
                                data-id="<?= (int)$m['id'] ?>"
                                data-clave="<?= Security::e($m['clave']) ?>"
                                data-nombre="<?= Security::e($m['nombre']) ?>"
                                data-career="<?= Security::e($m['carrera_nombre']) ?>"
                                data-career-id="<?= (int)$m['carrera_id'] ?>"
                                data-semester="<?= (int)$m['semestre'] ?>"
                                data-grade="<?= (int)$m['grado'] ?>° Grado"
                                data-group="<?= Security::e($m['grupo_codigo']) ?>"
                                data-docente-label="<?= Security::e($docenteLabel) ?>"
                                data-proyecto-id="<?= (int)($m['proyecto_actual_id'] ?? 0) ?>">
                                <td class="checkbox-cell">
                                    <input type="checkbox" class="row-checkbox" value="<?= (int)$m['id'] ?>" onchange="actualizarEstadoBulkBar()">
                                </td>
                                <td class="col-clave"><strong><?= Security::e($m['clave']) ?></strong></td>
                                <td class="col-materia">
                                    <span class="color-dot" style="background: <?= Security::e($m['color_hex']) ?>;"></span>
                                    <?= Security::e($m['nombre']) ?>
                                </td>
                                <td class="col-carrera"><span class="career-pill"><?= Security::e($m['carrera_nombre']) ?></span></td>
                                <td class="col-semestre"><span class="grade-pill"><?= (int)$m['semestre'] ?>° Semestre</span></td>
                                <td class="col-grado"><span class="grade-pill"><?= (int)$m['grado'] ?>° Grado</span></td>
                                <td class="col-grupo"><span class="group-pill">Grupo <?= Security::e($m['grupo_codigo']) ?></span></td>
                                <td class="col-docente"><?= Security::e($m['docente_nombre']) ?></td>
                                <td class="col-proyecto"><?= Security::e($proyTexto) ?></td>
                                <td class="col-status">
                                    <span class="status-pill <?= $activa ? 'activo' : 'baja' ?>"><?= $activa ? 'Activa' : 'Baja' ?></span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button type="button" class="btn-table-action pdf" onclick="imprimirFichaMateria(this)" title="Imprimir Ficha de Asignación Docente">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                                        </button>
                                        <button type="button" class="btn-table-action edit" onclick="abrirModalEditarMateria(this)" title="Editar Materia">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </button>
                                        <form action="/directivo/materias-grupos/estado" method="POST" style="margin: 0;">
                                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                            <input type="hidden" name="materia_id" value="<?= (int)$m['id'] ?>">
                                            <button type="submit" class="btn-table-action <?= $activa ? 'baja' : 'reactivar' ?>" title="<?= $activa ? 'Dar de Baja' : 'Reactivar' ?>">
                                                <?php if ($activa): ?>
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

<div class="modal-overlay" id="editClassModal">
    <form class="modal-card" action="/directivo/materias-grupos/editar" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="materia_id" id="editMatId">

        <div class="modal-header">
            <h4>Editar Materia y Asignación</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalEditarMateria()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 12px;">
                <div class="form-group">
                    <label>Clave de Materia</label>
                    <input type="text" class="form-input" id="editMatClave" disabled style="font-weight: 700;">
                </div>
                <div class="form-group">
                    <label>Nombre de la Materia</label>
                    <input type="text" class="form-input" name="nombre" id="editMatNombre" required>
                </div>
            </div>

            <div class="form-group">
                <label>Carrera / Especialidad</label>
                <select class="form-input" name="carrera_id" id="editMatCarrera" required>
                    <?php foreach ($carrerasSelect as $cs): ?>
                        <option value="<?= (int)$cs['id'] ?>"><?= Security::e($cs['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px;">
                <div class="form-group">
                    <label>Semestre</label>
                    <select class="form-input" name="semestre" id="editMatSemestre" onchange="sincronizarGradoEditarModal()" required>
                        <option value="1">1° Semestre</option>
                        <option value="2">2° Semestre</option>
                        <option value="3">3° Semestre</option>
                        <option value="4">4° Semestre</option>
                        <option value="5">5° Semestre</option>
                        <option value="6">6° Semestre</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Grado (Auto)</label>
                    <input type="text" class="form-input" id="editMatGrado" disabled style="font-weight: 600;">
                </div>
                <div class="form-group">
                    <label>Grupo (3 dígitos)</label>
                    <input type="text" class="form-input" name="grupo_codigo" id="editMatGrupo" maxlength="3" minlength="3" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                </div>
            </div>

            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label>Docente Titular</label>
                    <input type="text" class="form-input" name="docente_ref" id="editMatDocente" list="listaDocentes" placeholder="Buscar docente..." autocomplete="off" required>
                </div>
                <div class="form-group">
                    <label>Proyecto Transversal ABP</label>
                    <select class="form-input" name="proyecto_actual_id" id="editMatProyecto">
                        <option value="0">Sin proyecto vinculado</option>
                        <?php foreach ($proyectosJs as $pr): ?>
                            <option value="<?= (int)$pr['id'] ?>"><?= Security::e($pr['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEditarMateria()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
    const PROYECTOS_CATALOGO = <?= json_encode($proyectosJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const DOCENTES_CATALOGO  = <?= json_encode($docentesJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function obtenerGradoPorSemestre(sem) {
        const n = parseInt(sem, 10) || 1;
        if (n <= 2) return '1° Grado';
        if (n <= 4) return '2° Grado';
        return '3° Grado';
    }

    function sincronizarGradoYGrupo() {
        const sem = document.getElementById('matSemestre').value;
        document.getElementById('matGrado').value = obtenerGradoPorSemestre(sem);
        document.getElementById('matGrupo').placeholder = `Ej. ${sem}01, ${sem}02`;
        document.getElementById('hintGrupo').textContent = `Para ${sem}° Semestre se sugiere usar ${sem}01, ${sem}02, ${sem}03...`;
    }

    function sincronizarGradoEditarModal() {
        const sem = document.getElementById('editMatSemestre').value;
        document.getElementById('editMatGrado').value = obtenerGradoPorSemestre(sem);
    }

    function generarClaveMateria() {
        const nombre = document.getElementById('matNombre').value.trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const grupo  = document.getElementById('matGrupo').value.trim() || '101';
        const letras = nombre.replace(/[^a-zA-Z]/g, '');
        const prefix = letras.length >= 3 ? letras.substring(0, 3).toUpperCase() : 'MAT';
        document.getElementById('matClave').value = `${prefix}-${grupo}`;
    }

    function actualizarProyectosPorDocente(inputDocenteId, selectProyectoId, valorActual = 0) {
        const val = document.getElementById(inputDocenteId).value.trim().toLowerCase();
        const select = document.getElementById(selectProyectoId);

        const docenteEncontrado = DOCENTES_CATALOGO.find(
            (d) => d.label.toLowerCase() === val || d.name.toLowerCase() === val || d.clave.toLowerCase() === val
        );

        let lista = PROYECTOS_CATALOGO;
        if (docenteEncontrado) {
            const delDocente = PROYECTOS_CATALOGO.filter((p) => p.docente_id === docenteEncontrado.id);
            if (delDocente.length > 0) {
                lista = delDocente;
            }
        }

        select.innerHTML = '<option value="0">Sin proyecto vinculado</option>';
        lista.forEach((p) => {
            const opt = document.createElement('option');
            opt.value = String(p.id);
            opt.textContent = p.nombre;
            if (valorActual > 0 && p.id === valorActual) {
                opt.selected = true;
            }
            select.appendChild(opt);
        });
    }

    document.getElementById('matDocente').addEventListener('input', () => actualizarProyectosPorDocente('matDocente', 'matProyecto'));
    document.getElementById('editMatDocente').addEventListener('input', () => actualizarProyectosPorDocente('editMatDocente', 'editMatProyecto'));

    function abrirModalEditarMateria(btn) {
        const tr = btn.closest('tr');
        document.getElementById('editMatId').value       = tr.getAttribute('data-id');
        document.getElementById('editMatClave').value    = tr.getAttribute('data-clave');
        document.getElementById('editMatNombre').value   = tr.getAttribute('data-nombre');
        document.getElementById('editMatCarrera').value  = tr.getAttribute('data-career-id');
        document.getElementById('editMatSemestre').value = tr.getAttribute('data-semester');
        document.getElementById('editMatGrado').value    = tr.getAttribute('data-grade');
        document.getElementById('editMatGrupo').value    = tr.getAttribute('data-group');
        document.getElementById('editMatDocente').value  = tr.getAttribute('data-docente-label');

        const proyId = parseInt(tr.getAttribute('data-proyecto-id') || '0', 10);
        actualizarProyectosPorDocente('editMatDocente', 'editMatProyecto', proyId);
        document.getElementById('editMatProyecto').value = String(proyId);

        document.getElementById('editClassModal').classList.add('active');
    }

    function cerrarModalEditarMateria() {
        document.getElementById('editClassModal').classList.remove('active');
    }

    function imprimirFichaMateria(btn) {
        const tr = btn.closest('tr');
        const clave   = tr.getAttribute('data-clave');
        const nombre  = tr.getAttribute('data-nombre');
        const carrera = tr.getAttribute('data-career');
        const sem     = tr.getAttribute('data-semester');
        const grupo   = tr.getAttribute('data-group');
        const docente = tr.querySelector('.col-docente').innerText.trim();
        const proy    = tr.querySelector('.col-proyecto').innerText.trim();

        const win = window.open('', '_blank', 'width=720,height=520');
        if (!win) return;
        win.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Ficha ${clave}</title>
            <style>body{font-family:Inter,Arial,sans-serif;padding:36px;color:#1E293B;}h2{margin:0 0 6px;}p{color:#64748B;margin:0 0 24px;font-size:13px;}
            table{width:100%;border-collapse:collapse;font-size:14px;}td{padding:10px 12px;border:1px solid #CBD5E1;}td:first-child{font-weight:700;background:#F8FAFC;width:35%;}</style>
            </head><body><h2>COLEGIO MARTINIE - Ficha de Asignación Docente</h2><p>Ciclo: <?= Security::e($cicloActualNombre) ?></p>
            <table><tr><td>Clave</td><td>${clave}</td></tr><tr><td>Materia</td><td>${nombre}</td></tr><tr><td>Carrera</td><td>${carrera}</td></tr>
            <tr><td>Semestre y Grupo</td><td>${sem}° Semestre - Grupo ${grupo}</td></tr><tr><td>Docente Titular</td><td>${docente}</td></tr>
            <tr><td>Proyecto ABP</td><td>${proy}</td></tr></table></body></html>`);
        win.document.close();
        win.print();
    }

    function toggleSelectAll(source) {
        const visibleBoxes = document.querySelectorAll('#tablaMaterias tbody tr:not([style*="display: none"]) .row-checkbox');
        visibleBoxes.forEach((cb) => { cb.checked = source.checked; });
        actualizarEstadoBulkBar();
    }

    function actualizarEstadoBulkBar() {
        const selectedBoxes = document.querySelectorAll('#tablaMaterias tbody .row-checkbox:checked');
        const bulkBar = document.getElementById('bulkActionsBar');
        const hiddenContainer = document.getElementById('bulkMateriasHidden');

        document.getElementById('selectedCountText').textContent = selectedBoxes.length;
        bulkBar.style.display = selectedBoxes.length > 0 ? 'flex' : 'none';

        hiddenContainer.innerHTML = '';
        selectedBoxes.forEach((cb) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'materia_ids[]';
            inp.value = cb.value;
            hiddenContainer.appendChild(inp);
        });

        if (selectedBoxes.length === 0) {
            document.getElementById('selectAllCheckbox').checked = false;
        }
    }

    function confirmarBajaMasivaMaterias() {
        const count = document.querySelectorAll('#tablaMaterias tbody .row-checkbox:checked').length;
        if (count === 0) return false;
        return confirm(`Estás a punto de dar de baja a ${count} materia(s). ¿Deseas continuar?`);
    }

    const searchClassInput = document.getElementById('searchClassTable');
    const careerFilter     = document.getElementById('filterCareerTable');
    const semesterFilter   = document.getElementById('filterSemesterTable');

    function filtrarTablaMaterias() {
        const query    = searchClassInput.value.toLowerCase().trim();
        const career   = careerFilter.value;
        const semester = semesterFilter.value;
        const rows     = document.querySelectorAll('#tablaMaterias tbody tr');

        rows.forEach((row) => {
            if (!row.hasAttribute('data-career')) return;
            const text        = row.textContent.toLowerCase();
            const rowCareer   = row.getAttribute('data-career');
            const rowSemester = row.getAttribute('data-semester');

            const matchesSearch   = text.includes(query);
            const matchesCareer   = career === 'todos' || rowCareer === career;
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

    searchClassInput.addEventListener('input', filtrarTablaMaterias);
    careerFilter.addEventListener('change', filtrarTablaMaterias);
    semesterFilter.addEventListener('change', filtrarTablaMaterias);

    document.addEventListener('DOMContentLoaded', sincronizarGradoYGrupo);
</script>
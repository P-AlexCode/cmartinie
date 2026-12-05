<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad">
    <div class="page-header">
        <div>
            <h3>Ciclos Escolares</h3>
            <p>Gestiona y administra los periodos escolares de la institución.</p>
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

    <div class="config-card" style="border-color: var(--blue);">
        <div class="config-card-header" style="background: rgba(2, 132, 199, 0.03);">
            <h4>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                Ciclo Escolar en Curso
            </h4>
            <?php if ($cicloActual !== null): ?>
                <span class="badge-status enabled" style="background: var(--blue); color: #FFFFFF;">Activo</span>
            <?php else: ?>
                <span class="badge-status disabled">Sin ciclo activo</span>
            <?php endif; ?>
        </div>

        <div class="config-card-body">
            <?php if ($cicloActual !== null): ?>
                <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h2 style="font-size: 28px; font-weight: 700; color: var(--text-dark); margin: 0 0 5px 0;">
                            <?= Security::e($cicloActual['nombre']) ?>
                        </h2>
                        <p style="margin: 0; color: var(--text-muted); font-size: 14px;">
                            <?= Security::e($cicloActual['tipo_periodo']) ?> | Código:
                            <strong style="color: var(--text-dark);"><?= Security::e($cicloActual['nombre_corto']) ?></strong>
                            | <?= Security::e($cicloActual['fecha_inicio']) ?> a <?= Security::e($cicloActual['fecha_fin']) ?>
                        </p>
                    </div>
                    <div style="width: 100%; max-width: 300px; text-align: right;">
                        <span style="font-size: 12px; font-weight: 600; color: var(--blue);">Avance del Semestre: <?= (int)$avancePorcentaje ?>%</span>
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" style="width: <?= (int)$avancePorcentaje ?>%;"></div>
                        </div>
                    </div>
                </div>

                <div class="transition-zone">
                    <div class="transition-zone-content">
                        <div style="max-width: 600px;">
                            <h5>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                Asistente de Cierre de Semestre
                            </h5>
                            <p>Revisa el resumen académico del ciclo y confirma que todos los docentes hayan concluido sus evaluaciones para poder generar las actas finales y archivar el periodo.</p>
                        </div>
                        <button type="button" class="btn-primary" onclick="abrirAsistenteCierre()" style="border-radius: 10px; padding: 10px 20px; flex-shrink: 0;">
                            Ver Resumen de Cierre
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <p style="font-size: 14px; color: var(--text-muted); margin: 0;">
                    No hay ningún ciclo escolar marcado como activo en este momento. Da de alta un nuevo periodo abajo o selecciona uno existente en la tabla para activarlo.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="config-card" id="datos-periodo">
        <div class="config-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                Datos del nuevo periodo
            </h4>
            <span class="badge-status enabled" style="background: rgba(2, 132, 199, 0.1); color: var(--blue);">Alta de Ciclo</span>
        </div>

        <div class="config-card-body">
            <p class="period-notice">
                Captura cuidadosamente los siguientes datos. Asegúrate de que las fechas entre periodos no se crucen para evitar problemas en el sistema ABP.
            </p>

            <form action="/directivo/ciclos/crear" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                <div class="period-grid-row">
                    <div class="form-group">
                        <label for="periodoAnio">Año <span class="req-star">*</span></label>
                        <input type="number" class="form-input" name="anio" id="periodoAnio" placeholder="Ej. 2026" min="2000" max="2100" value="<?= (int)date('Y') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="periodoTipo">Tipo de periodo <span class="req-star">*</span></label>
                        <select class="form-input" name="tipo_periodo" id="periodoTipo" required>
                            <option value="Enero - Junio">Enero - Junio</option>
                            <option value="Agosto - Diciembre">Agosto - Diciembre</option>
                            <option value="Anual">Anual</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="periodoNombre">Nombre del Ciclo <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre" id="periodoNombre" placeholder="Ej. Agosto - Diciembre 2026" required>
                    </div>
                    <div class="form-group">
                        <label for="periodoCorto">Nombre corto <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre_corto" id="periodoCorto" placeholder="Ej. Ago-Dic/26" required>
                    </div>
                </div>

                <div class="period-grid-row">
                    <div class="form-group">
                        <label for="periodoInicio">Fecha de Inicio <span class="req-star">*</span></label>
                        <input type="date" class="form-input" name="fecha_inicio" id="periodoInicio" required>
                    </div>
                    <div class="form-group">
                        <label for="periodoFin">Fecha de Término <span class="req-star">*</span></label>
                        <input type="date" class="form-input" name="fecha_fin" id="periodoFin" required>
                    </div>
                    <div class="form-group">
                        <label for="periodoDias">Días de clase efectivos <span class="req-star">*</span></label>
                        <input type="number" class="form-input" name="dias_efectivos" id="periodoDias" placeholder="Ej. 88" min="1" max="365" required>
                    </div>
                    <div class="form-group">
                        <label for="periodoHabilitado">¿Habilitado en búsquedas? <span class="req-star">*</span></label>
                        <select class="form-input" name="habilitado_busquedas" id="periodoHabilitado" required>
                            <option value="1">Habilitado</option>
                            <option value="0">Deshabilitado</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
                    <button type="submit" class="btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        Dar de Alta Periodo
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <h4>Listado de Periodos Escolares Registrados</h4>
        </div>

        <div class="filter-panel">
            <div class="search-wrapper">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="form-input search-input" id="searchPeriodTable" placeholder="Buscar por año o nombre de periodo...">
            </div>

            <select class="form-input" id="filterTipoPeriodo" style="width: auto; min-width: 170px;">
                <option value="todos">Todos los tipos</option>
                <option value="Enero - Junio">Enero - Junio</option>
                <option value="Agosto - Diciembre">Agosto - Diciembre</option>
                <option value="Anual">Anual</option>
            </select>

            <select class="form-input" id="filterStatusPeriodo" style="width: auto; min-width: 170px;">
                <option value="todos">Todos los estados</option>
                <option value="Habilitado">Habilitado</option>
                <option value="Deshabilitado">Deshabilitado</option>
            </select>

            <div class="export-group">
                <a href="/directivo/ciclos/exportar" class="btn-export excel" title="Descargar reporte en Excel (CSV)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    Excel
                </a>
                <a href="/directivo/ciclos/exportar-pdf" class="btn-export PDF" target="_blank" title="Imprimir o descargar en PDF">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    PDF
                </a>
            </div>
        </div>

        <form action="/directivo/ciclos/deshabilitar-masivo" method="POST" id="bulkCiclosForm" onsubmit="return confirmarDeshabilitacionMasiva()">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
            <div id="bulkCiclosHidden"></div>

            <div class="bulk-actions-bar" id="bulkActionsPeriodos">
                <p>Has seleccionado <span id="selectedCountText">0</span> periodo(s)</p>
                <button type="submit" class="btn-bulk-danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                    Deshabilitar seleccionados
                </button>
            </div>
        </form>

        <div style="overflow-x: auto;">
            <table class="periods-table" id="tablaPeriodos">
                <thead>
                    <tr>
                        <th class="checkbox-cell"><input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)"></th>
                        <th>Año</th>
                        <th>Tipo</th>
                        <th>Nombre</th>
                        <th>Nombre corto</th>
                        <th>Inicio - Término</th>
                        <th>Días</th>
                        <th>Búsquedas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ciclos)): ?>
                        <tr>
                            <td colspan="9" class="empty-box">Aún no hay periodos escolares registrados.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ciclos as $c): ?>
                            <?php
                            $hab = (int)$c['habilitado_busquedas'] === 1;
                            $esActual = (int)$c['es_actual'] === 1;
                            $cerrado = (int)$c['cerrado'] === 1;
                            $statusTxt = $hab ? 'Habilitado' : 'Deshabilitado';
                            ?>
                            <tr class="<?= $hab ? '' : 'row-baja' ?>"
                                data-tipo="<?= Security::e($c['tipo_periodo']) ?>"
                                data-status="<?= Security::e($statusTxt) ?>">
                                <td class="checkbox-cell">
                                    <input type="checkbox" class="row-checkbox" value="<?= (int)$c['id'] ?>" <?= $esActual ? 'disabled title="El ciclo en curso no se puede deshabilitar masivamente"' : '' ?> onchange="actualizarEstadoBulkBar()">
                                </td>
                                <td><?= (int)$c['anio'] ?></td>
                                <td><?= Security::e($c['tipo_periodo']) ?></td>
                                <td>
                                    <strong><?= Security::e($c['nombre']) ?></strong>
                                    <?php if ($esActual): ?>
                                        <span class="badge-status enabled" style="margin-left: 6px; background: rgba(2, 132, 199, 0.12); color: var(--blue);">En curso</span>
                                    <?php elseif ($cerrado): ?>
                                        <span class="badge-status closed" style="margin-left: 6px;">Archivado</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= Security::e($c['nombre_corto']) ?></td>
                                <td><?= Security::e($c['fecha_inicio']) ?> a <?= Security::e($c['fecha_fin']) ?></td>
                                <td><?= (int)$c['dias_efectivos'] ?></td>
                                <td class="col-status">
                                    <span class="badge-status <?= $hab ? 'enabled' : 'disabled' ?>"><?= Security::e($statusTxt) ?></span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <?php if (!$esActual && !$cerrado): ?>
                                            <form action="/directivo/ciclos/activar" method="POST" style="margin: 0;">
                                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                <input type="hidden" name="ciclo_id" value="<?= (int)$c['id'] ?>">
                                                <button type="submit" class="btn-table-action view" title="Establecer como Ciclo en Curso">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (!$esActual): ?>
                                            <form action="/directivo/ciclos/estado" method="POST" style="margin: 0;">
                                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                <input type="hidden" name="ciclo_id" value="<?= (int)$c['id'] ?>">
                                                <button type="submit" class="btn-table-action <?= $hab ? 'baja' : 'reactivar' ?>" title="<?= $hab ? 'Deshabilitar Periodo' : 'Habilitar Periodo' ?>">
                                                    <?php if ($hab): ?>
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                    <?php else: ?>
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                    <?php endif; ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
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

<?php if ($cicloActual !== null): ?>
<div class="modal-overlay" id="cierreModal">
    <form class="modal-card" action="/directivo/ciclos/cerrar" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="ciclo_id" value="<?= (int)$cicloActual['id'] ?>">

        <div class="modal-header">
            <h4 style="color: var(--blue);">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                Asistente de Cierre: <?= Security::e($cicloActual['nombre']) ?>
            </h4>
            <button type="button" class="icon-btn" onclick="cerrarCierreModal()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="summary-grid">
                <div class="summary-box">
                    <h3><?= (int)$resumenCierre['alumnos_inscritos'] ?></h3>
                    <p>Alumnos Inscritos</p>
                </div>
                <div class="summary-box">
                    <h3 style="color: var(--success);"><?= (int)$resumenCierre['promedio_general'] ?></h3>
                    <p>Promedio General</p>
                </div>
                <div class="summary-box">
                    <h3 style="color: var(--danger);"><?= (int)$resumenCierre['alumnos_riesgo'] ?></h3>
                    <p>Alumnos en Riesgo</p>
                </div>
            </div>

            <p style="font-size: 13px; color: var(--text-dark); margin: 0 0 5px 0;">Estado de validación del sistema:</p>
            <div class="validation-list">
                <?php $okCalif = (int)$resumenCierre['pct_calificaciones'] === 100; ?>
                <div class="validation-item <?= $okCalif ? 'success' : 'pending' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    <p><?= (int)$resumenCierre['pct_calificaciones'] ?>% de Calificaciones Docentes capturadas</p>
                </div>

                <?php $okHitos = (int)$resumenCierre['pct_hitos_evaluados'] === 100; ?>
                <div class="validation-item <?= $okHitos ? 'success' : 'pending' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    <p><?= (int)$resumenCierre['pct_hitos_evaluados'] ?>% de Hitos de Proyectos ABP evaluados</p>
                </div>
            </div>

            <div class="confirmation-box">
                <input type="checkbox" name="confirmar_cierre" value="1" id="checkConfirmoCierre" onchange="validarCheckboxCierre()">
                <label for="checkConfirmoCierre">
                    <strong>Confirmo que las evaluaciones son definitivas.</strong> Entiendo que al concluir el semestre se archivarán los proyectos del periodo actual y se bloqueará la edición para los docentes.
                </label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarCierreModal()">Cancelar</button>
            <button type="submit" class="btn-primary" id="btnFinalizarCierre" disabled>
                Concluir Semestre y Archivar
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<script>
    function toggleSelectAll(source) {
        const visibleBoxes = document.querySelectorAll('#tablaPeriodos tbody tr:not([style*="display: none"]) .row-checkbox:not(:disabled)');
        visibleBoxes.forEach((cb) => { cb.checked = source.checked; });
        actualizarEstadoBulkBar();
    }

    function actualizarEstadoBulkBar() {
        const selectedBoxes = document.querySelectorAll('#tablaPeriodos tbody .row-checkbox:checked');
        const bulkBar = document.getElementById('bulkActionsPeriodos');
        const hiddenContainer = document.getElementById('bulkCiclosHidden');

        document.getElementById('selectedCountText').textContent = selectedBoxes.length;
        bulkBar.style.display = selectedBoxes.length > 0 ? 'flex' : 'none';

        hiddenContainer.innerHTML = '';
        selectedBoxes.forEach((cb) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ciclo_ids[]';
            inp.value = cb.value;
            hiddenContainer.appendChild(inp);
        });

        if (selectedBoxes.length === 0) {
            document.getElementById('selectAllCheckbox').checked = false;
        }
    }

    function confirmarDeshabilitacionMasiva() {
        const count = document.querySelectorAll('#tablaPeriodos tbody .row-checkbox:checked').length;
        if (count === 0) return false;
        return confirm(`Estás a punto de deshabilitar ${count} periodo(s). ¿Deseas continuar?`);
    }

    const searchPeriodInput  = document.getElementById('searchPeriodTable');
    const tipoPeriodoFilter  = document.getElementById('filterTipoPeriodo');
    const statusPeriodoFilter = document.getElementById('filterStatusPeriodo');

    function filtrarTablaPeriodos() {
        const query  = searchPeriodInput.value.toLowerCase().trim();
        const tipo   = tipoPeriodoFilter.value;
        const status = statusPeriodoFilter.value;
        const rows   = document.querySelectorAll('#tablaPeriodos tbody tr');

        rows.forEach((row) => {
            if (!row.hasAttribute('data-tipo')) return;
            const text      = row.textContent.toLowerCase();
            const rowTipo   = row.getAttribute('data-tipo');
            const rowStatus = row.getAttribute('data-status');

            const matchesSearch = text.includes(query);
            const matchesTipo   = tipo === 'todos' || rowTipo === tipo;
            const matchesStatus = status === 'todos' || rowStatus === status;

            row.style.display = (matchesSearch && matchesTipo && matchesStatus) ? '' : 'none';
            if (row.style.display === 'none') {
                const cb = row.querySelector('.row-checkbox');
                if (cb) cb.checked = false;
            }
        });

        document.getElementById('selectAllCheckbox').checked = false;
        actualizarEstadoBulkBar();
    }

    searchPeriodInput.addEventListener('input', filtrarTablaPeriodos);
    tipoPeriodoFilter.addEventListener('change', filtrarTablaPeriodos);
    statusPeriodoFilter.addEventListener('change', filtrarTablaPeriodos);

    function abrirAsistenteCierre() {
        const modal = document.getElementById('cierreModal');
        if (!modal) return;
        document.getElementById('checkConfirmoCierre').checked = false;
        validarCheckboxCierre();
        modal.classList.add('active');
    }

    function cerrarCierreModal() {
        const modal = document.getElementById('cierreModal');
        if (modal) modal.classList.remove('active');
    }

    function validarCheckboxCierre() {
        const checkbox = document.getElementById('checkConfirmoCierre');
        const btn = document.getElementById('btnFinalizarCierre');
        if (checkbox && btn) {
            btn.disabled = !checkbox.checked;
        }
    }
</script>
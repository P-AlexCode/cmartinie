<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad">
    <div class="page-header">
        <div>
            <h3>Fila de Revisión en Aula</h3>
            <p>Hitos pendientes de evaluar, en revisión y entregas con correcciones en seguimiento en todas tus materias activas.</p>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <div class="controls-bar">
        <div class="filter-tabs">
            <button type="button" class="filter-tab active" onclick="filtrarCola('todos', this)">Todos (<?= count($items) ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarCola('correcciones', this)">Con correcciones (<?= (int)$totalCorr ?>)</button>
            <button type="button" class="filter-tab" onclick="filtrarCola('vencidos', this)">Vencidos (<?= (int)$totalVenc ?>)</button>
        </div>

        <div class="controls-right">
            <select class="form-input" id="filtroClaseCola" style="width: auto; min-width: 210px;" onchange="aplicarFiltrosCola()">
                <option value="todas">Todas mis clases</option>
                <?php foreach ($clasesUnicas as $cid => $clabel): ?>
                    <option value="<?= (int)$cid ?>"><?= Security::e($clabel) ?></option>
                <?php endforeach; ?>
            </select>

            <div class="search-bar">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="form-input" id="buscarCola" placeholder="Buscar alumno, matrícula o hito..." oninput="aplicarFiltrosCola()">
            </div>
        </div>
    </div>

    <div class="card">
        <div style="overflow-x: auto;">
            <table class="doc-table" id="tablaColaRevision">
                <thead>
                    <tr>
                        <th>Estudiante</th>
                        <th>Materia y Grupo</th>
                        <th>Proyecto / Hito</th>
                        <th>Fecha Límite</th>
                        <th>Estado</th>
                        <th style="text-align: right;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="6" class="empty-box">No tienes evaluaciones pendientes en este momento.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $it): ?>
                            <?php
                            $esCorr     = $it['estado'] === 'con_correcciones';
                            $esRev      = $it['estado'] === 'en_revision';
                            $esVenc     = (bool)$it['es_vencido'];
                            $estadoAttr = match ($it['estado']) {
                                'con_correcciones' => 'con_correcciones',
                                'en_revision'      => 'en_revision',
                                default            => 'aprobada',
                            };
                            ?>
                            <tr data-clase-id="<?= (int)$it['materia_grupo_id'] ?>"
                                data-correccion="<?= $esCorr ? '1' : '0' ?>"
                                data-vencido="<?= $esVenc ? '1' : '0' ?>"
                                data-materia-id="<?= (int)$it['materia_grupo_id'] ?>"
                                data-proyecto-id="<?= (int)$it['proyecto_id'] ?>"
                                data-hito-id="<?= (int)$it['hito_id'] ?>"
                                data-alumno-id="<?= (int)$it['alumno_id'] ?>"
                                data-alumno-label="<?= Security::e($it['alumno_nombre'] . ' (' . $it['matricula'] . ')') ?>"
                                data-hito-label="<?= Security::e('Hito ' . (int)$it['hito_orden'] . ': ' . $it['hito_nombre'] . ' — ' . $it['proyecto_nombre']) ?>"
                                data-nivel="<?= Security::e($it['nivel_dominio'] ?: 'Resolutivo') ?>"
                                data-estado="<?= Security::e($estadoAttr) ?>"
                                data-tiempo="<?= $esVenc ? '0' : '1' ?>"
                                data-retro="<?= Security::e($it['retroalimentacion'] ?? '') ?>">
                                <td>
                                    <div style="font-weight: 700;"><?= Security::e($it['alumno_nombre']) ?></div>
                                    <small style="color: var(--text-muted);"><?= Security::e($it['matricula']) ?></small>
                                </td>
                                <td>
                                    <div style="font-weight: 600;"><?= Security::e($it['materia_nombre']) ?></div>
                                    <small style="color: var(--text-muted);">Grupo <?= Security::e($it['grupo_codigo']) ?></small>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">Hito <?= (int)$it['hito_orden'] ?>: <?= Security::e($it['hito_nombre']) ?></div>
                                    <small style="color: var(--text-muted);"><?= Security::e($it['proyecto_nombre']) ?></small>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: <?= $esVenc ? 'var(--danger)' : 'var(--text-dark)' ?>;">
                                        <?= Security::e($it['fecha_limite']) ?>
                                    </span>
                                    <?php if ($esVenc): ?>
                                        <small style="display: block; color: var(--danger); font-weight: 600;">Vencido</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($esCorr): ?>
                                        <span class="badge correcciones">Con correcciones</span>
                                    <?php elseif ($esRev): ?>
                                        <span class="badge autonomo">En revisión</span>
                                    <?php else: ?>
                                        <span class="badge pendiente">Pendiente en aula</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" class="btn-primary" onclick="abrirModalCola(this)">
                                        Evaluar ahora
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="evalColaModal">
    <form class="modal-card" action="/docente/evaluar" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="redirect" value="/docente/revision">
        <input type="hidden" name="materia_grupo_id" id="colaMateriaId">
        <input type="hidden" name="proyecto_id" id="colaProyectoId">
        <input type="hidden" name="hito_id" id="colaHitoId">
        <input type="hidden" name="alumno_id" id="colaAlumnoId">

        <div class="modal-header">
            <div>
                <h4>Evaluación Socioformativa en Aula</h4>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 3px;" id="colaAlumnoSub"></p>
            </div>
            <button type="button" class="icon-btn" onclick="cerrarModalCola()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="modal-body">
            <div style="background: var(--bg-body); border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; font-size: 13px;" id="colaHitoBox"></div>

            <div class="form-group">
                <label for="colaNivel">Nivel de Dominio Socioformativo *</label>
                <select class="form-input" name="nivel_dominio" id="colaNivel" onchange="ajustarEstadoCola()" required>
                    <option value="Estrategico">Estratégico (100 pts · +250 XP)</option>
                    <option value="Autonomo">Autónomo (90 pts · +200 XP)</option>
                    <option value="Resolutivo">Resolutivo (80 pts · +150 XP)</option>
                    <option value="Receptivo">Receptivo (70 pts · +100 XP)</option>
                    <option value="Preformal">Preformal (50 pts · Requiere corrección / Alerta)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="colaEstado">Dictamen de Revisión *</label>
                <select class="form-input" name="estado" id="colaEstado" required>
                    <option value="aprobada">Aprobada (Acredita el hito y otorga XP)</option>
                    <option value="en_revision">En revisión (Seguimiento parcial en aula)</option>
                    <option value="con_correcciones">Con correcciones (Solicita mejoras en aula)</option>
                </select>
            </div>

            <div class="form-group">
                <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 500;">
                    <input type="checkbox" name="entregado_a_tiempo" id="colaATiempo" value="1">
                    Presentado a tiempo en la fecha programada
                </label>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="colaRetro">Retroalimentación Docente *</label>
                <textarea class="form-textarea" name="retroalimentacion" id="colaRetro" placeholder="Escribe observaciones concretas sobre el avance presentado en clase..." required></textarea>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalCola()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Evaluación</button>
        </div>
    </form>
</div>

<script>
    let filtroColaActual = 'todos';

    function filtrarCola(tipo, btn) {
        filtroColaActual = tipo;
        document.querySelectorAll('.filter-tab').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        aplicarFiltrosCola();
    }

    function aplicarFiltrosCola() {
        const claseSel = document.getElementById('filtroClaseCola').value;
        const q        = document.getElementById('buscarCola').value.toLowerCase().trim();

        document.querySelectorAll('#tablaColaRevision tbody tr').forEach((tr) => {
            if (!tr.hasAttribute('data-clase-id')) return;

            const okClase = claseSel === 'todas' || tr.getAttribute('data-clase-id') === claseSel;
            const okTexto = !q || tr.textContent.toLowerCase().includes(q);
            let okTab = true;
            if (filtroColaActual === 'correcciones') okTab = tr.getAttribute('data-correccion') === '1';
            if (filtroColaActual === 'vencidos') okTab = tr.getAttribute('data-vencido') === '1';

            tr.style.display = (okClase && okTexto && okTab) ? '' : 'none';
        });
    }

    function abrirModalCola(btn) {
        const tr = btn.closest('tr');
        document.getElementById('colaMateriaId').value  = tr.getAttribute('data-materia-id');
        document.getElementById('colaProyectoId').value = tr.getAttribute('data-proyecto-id');
        document.getElementById('colaHitoId').value     = tr.getAttribute('data-hito-id');
        document.getElementById('colaAlumnoId').value   = tr.getAttribute('data-alumno-id');
        document.getElementById('colaAlumnoSub').textContent = tr.getAttribute('data-alumno-label');
        document.getElementById('colaHitoBox').textContent   = tr.getAttribute('data-hito-label');
        document.getElementById('colaNivel').value      = tr.getAttribute('data-nivel') || 'Resolutivo';
        document.getElementById('colaEstado').value     = tr.getAttribute('data-estado') || 'aprobada';
        document.getElementById('colaATiempo').checked  = tr.getAttribute('data-tiempo') === '1';
        document.getElementById('colaRetro').value      = tr.getAttribute('data-retro') || '';

        ajustarEstadoCola();
        document.getElementById('evalColaModal').classList.add('active');
    }

    function cerrarModalCola() {
        document.getElementById('evalColaModal').classList.remove('active');
    }

    function ajustarEstadoCola() {
        if (document.getElementById('colaNivel').value === 'Preformal') {
            document.getElementById('colaEstado').value = 'con_correcciones';
        }
    }
</script>
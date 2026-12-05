<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1220px;">
    <div class="page-header">
        <div>
            <h3>Participación y Colaboración en Salón</h3>
            <p>Evalúa el desempeño individual diario en el aula; los registros suman experiencia (XP) y alimentan los indicadores directivos.</p>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <?php if (empty($clases)): ?>
        <div class="card">
            <div class="empty-box">No tienes clases asignadas en el ciclo escolar actual.</div>
        </div>
    <?php else: ?>
        <div class="selector-bar" style="flex-wrap: wrap;">
            <form action="/docente/participacion" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: end; margin: 0; width: 100%;">
                <div style="flex: 1.4; min-width: 240px;">
                    <label style="display: block; font-size: 11.5px; font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">Clase / Grupo</label>
                    <select name="clase" class="form-input" onchange="this.form.submit()">
                        <?php foreach ($clases as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ($claseActiva && (int)$claseActiva['id'] === (int)$c['id']) ? 'selected' : '' ?>>
                                <?= Security::e($c['nombre'] . ' — Grupo ' . $c['grupo_codigo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="flex: 0.7; min-width: 180px;">
                    <label style="display: block; font-size: 11.5px; font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">Fecha de Sesión</label>
                    <input type="date" name="fecha" class="form-input" value="<?= Security::e($fechaSel) ?>" onchange="this.form.submit()">
                </div>
            </form>
        </div>

        <div class="card" style="margin-bottom: 24px;">
            <div class="card-header">
                <div>
                    <h3>Registro de Sesión — <?= Security::e($fechaSel) ?></h3>
                    <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">
                        Haz clic en Calificar para registrar el nivel de colaboración del estudiante en la fecha seleccionada.
                    </p>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="doc-table">
                    <thead>
                        <tr>
                            <th>Matrícula</th>
                            <th>Estudiante</th>
                            <th>Promedio Acumulado</th>
                            <th>Sesión (<?= Security::e($fechaSel) ?>)</th>
                            <th>Observaciones</th>
                            <th style="text-align: right;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($alumnos)): ?>
                            <tr><td colspan="6" class="empty-box">No hay alumnos inscritos en esta clase.</td></tr>
                        <?php else: ?>
                            <?php foreach ($alumnos as $al): ?>
                                <?php $tieneHoy = $al['part_hoy_id'] !== null; ?>
                                <tr data-alumno-id="<?= (int)$al['alumno_id'] ?>"
                                    data-nombre="<?= Security::e($al['nombre_completo'] . ' (' . $al['matricula'] . ')') ?>"
                                    data-nivel="<?= Security::e($al['nivel_hoy'] ?: 'Autonomo') ?>"
                                    data-calif="<?= Security::e($al['calif_hoy'] !== null ? (string)$al['calif_hoy'] : '90') ?>"
                                    data-obs="<?= Security::e($al['obs_hoy'] ?? '') ?>">
                                    <td><strong><?= Security::e($al['matricula']) ?></strong></td>
                                    <td style="font-weight: 600;"><?= Security::e($al['nombre_completo']) ?></td>
                                    <td>
                                        <?php if ((int)$al['total_registros'] > 0): ?>
                                            <strong><?= number_format((float)$al['promedio_part'], 1) ?></strong>
                                            <small style="color: var(--text-muted);"> (<?= (int)$al['total_registros'] ?> reg.)</small>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted);">Sin registros</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($tieneHoy): ?>
                                            <span class="badge autonomo"><?= Security::e($al['nivel_hoy']) ?> (<?= number_format((float)$al['calif_hoy'], 0) ?>)</span>
                                        <?php else: ?>
                                            <span class="badge pendiente">Sin evaluar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 12.5px; color: var(--text-muted); max-width: 240px;">
                                        <?= Security::e($al['obs_hoy'] ?: '—') ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <button type="button" class="btn-primary" onclick="abrirModalParticipacion(this)">
                                            <?= $tieneHoy ? 'Editar' : 'Calificar' ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Historial Reciente de Participación en esta Clase</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="doc-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Estudiante</th>
                            <th>Nivel Colaboración</th>
                            <th>Calificación</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recientes)): ?>
                            <tr><td colspan="5" class="empty-box">Todavía no hay participaciones registradas en esta clase.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recientes as $r): ?>
                                <tr>
                                    <td style="font-weight: 600;"><?= Security::e($r['fecha']) ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?= Security::e($r['alumno_nombre']) ?></div>
                                        <small style="color: var(--text-muted);"><?= Security::e($r['matricula']) ?></small>
                                    </td>
                                    <td><span class="badge autonomo"><?= Security::e($r['nivel_colaboracion']) ?></span></td>
                                    <td style="font-weight: 700;"><?= number_format((float)$r['calificacion'], 1) ?></td>
                                    <td style="font-size: 12.5px; color: var(--text-muted);"><?= Security::e($r['observaciones'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($claseActiva !== null): ?>
<div class="modal-overlay" id="partModal">
    <form class="modal-card" action="/docente/participacion/registrar" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="materia_grupo_id" value="<?= (int)$claseActiva['id'] ?>">
        <input type="hidden" name="fecha" value="<?= Security::e($fechaSel) ?>">
        <input type="hidden" name="alumno_id" id="partAlumnoId">

        <div class="modal-header">
            <div>
                <h4>Calificar Participación en Aula</h4>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 3px;" id="partSubtitulo"></p>
            </div>
            <button type="button" class="icon-btn" onclick="cerrarModalParticipacion()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label for="partNivel">Nivel de Colaboración *</label>
                    <select class="form-input" name="nivel_colaboracion" id="partNivel" onchange="sincronizarCalifPart()" required>
                        <option value="Estrategico">Estratégico (100 · +40 XP)</option>
                        <option value="Autonomo">Autónomo (90 · +30 XP)</option>
                        <option value="Resolutivo">Resolutivo (80 · +20 XP)</option>
                        <option value="Receptivo">Receptivo (70 · +10 XP)</option>
                        <option value="Preformal">Preformal (50 · 0 XP)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="partCalif">Calificación (0–100) *</label>
                    <input type="number" class="form-input" name="calificacion" id="partCalif" min="0" max="100" step="0.5" required>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="partObs">Observaciones en Salón (Opcional)</label>
                <textarea class="form-textarea" name="observaciones" id="partObs" placeholder="Ej. Lideró la exposición del equipo y aportó ideas clave..."></textarea>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalParticipacion()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Participación</button>
        </div>
    </form>
</div>
<?php endif; ?>

<script>
    const MAPA_CALIF_PART = { Estrategico: 100, Autonomo: 90, Resolutivo: 80, Receptivo: 70, Preformal: 50 };

    function sincronizarCalifPart() {
        const niv = document.getElementById('partNivel').value;
        document.getElementById('partCalif').value = MAPA_CALIF_PART[niv] ?? 80;
    }

    function abrirModalParticipacion(btn) {
        const tr = btn.closest('tr');
        document.getElementById('partAlumnoId').value        = tr.getAttribute('data-alumno-id');
        document.getElementById('partSubtitulo').textContent = tr.getAttribute('data-nombre');
        document.getElementById('partNivel').value           = tr.getAttribute('data-nivel') || 'Autonomo';
        document.getElementById('partCalif').value           = tr.getAttribute('data-calif') || '90';
        document.getElementById('partObs').value             = tr.getAttribute('data-obs') || '';
        document.getElementById('partModal').classList.add('active');
    }

    function cerrarModalParticipacion() {
        document.getElementById('partModal').classList.remove('active');
    }
</script>
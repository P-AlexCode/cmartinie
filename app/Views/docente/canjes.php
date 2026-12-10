<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad">
    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <div class="kpi-grid" style="margin-bottom: 22px;">
        <div class="kpi-card">
            <span class="kpi-label">Pendientes de Aprobación</span>
            <strong class="kpi-value" style="color: <?= (int)$pendientes > 0 ? 'var(--warning-text)' : 'var(--text-dark)' ?>;"><?= (int)$pendientes ?></strong>
            <span class="kpi-sub">Solicitudes enviadas a tus materias</span>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Beneficios Aplicados</span>
            <strong class="kpi-value" style="color: var(--success-text);"><?= (int)$aplicados ?></strong>
            <span class="kpi-sub">Canjes autorizados en tu clase</span>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Solicitudes Rechazadas</span>
            <strong class="kpi-value"><?= (int)$rechazados ?></strong>
            <span class="kpi-sub">Rechazadas o no procedentes</span>
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="flex-wrap: wrap; gap: 12px;">
            <div>
                <h3>Solicitudes de Beneficios Académicos</h3>
                <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">
                    Cuando un estudiante desbloquea una insignia y elige aplicar su recompensa en una de tus materias (ej. exento de examen, puntos extra o prórroga), puedes aprobarla o rechazarla aquí.
                </p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <select class="form-input" id="filtroEstadoCanje" style="width: auto; min-width: 155px;" onchange="filtrarCanjesDocente()">
                    <option value="todos">Todos los estados</option>
                    <option value="solicitado" selected>Pendientes</option>
                    <option value="aplicado">Aplicados</option>
                    <option value="rechazado">Rechazados</option>
                </select>
                <select class="form-input" id="filtroClaseCanje" style="width: auto; min-width: 185px;" onchange="filtrarCanjesDocente()">
                    <option value="todas">Todas mis clases</option>
                    <?php foreach ($clasesMenu as $cm): ?>
                        <option value="<?= (int)$cm['id'] ?>"><?= Security::e($cm['nombre'] . ' (' . $cm['grupo_codigo'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" class="form-input" id="buscarCanjeDocente" placeholder="Buscar alumno o beneficio..." style="width: 210px;" oninput="filtrarCanjesDocente()">
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="doc-table" id="tablaCanjesDocente">
                <thead>
                    <tr>
                        <th>Estudiante</th>
                        <th>Materia Destino</th>
                        <th>Insignia y Beneficio Solicitado</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th style="text-align: right;">Decisión Docente</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($canjes)): ?>
                        <tr>
                            <td colspan="6" class="empty-box">Todavía no has recibido solicitudes de canje en tus materias.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($canjes as $c): ?>
                            <?php
                            $est = (string)$c['estado'];
                            $estNorm = ($est === 'disponible') ? 'solicitado' : $est;
                            $badgeCls = match ($estNorm) {
                                'aplicado'   => 'estrategico',
                                'rechazado'  => 'preformal',
                                default      => 'resolutivo',
                            };
                            $estLabel = match ($estNorm) {
                                'aplicado'   => 'Aplicado',
                                'rechazado'  => 'Rechazado',
                                default      => 'Pendiente',
                            };
                            ?>
                            <tr data-estado="<?= Security::e($estNorm) ?>" data-materia="<?= (int)$c['materia_grupo_id'] ?>">
                                <td>
                                    <div style="font-weight: 700;"><?= Security::e($c['alumno_nombre']) ?></div>
                                    <small style="color: var(--text-muted);"><?= Security::e($c['matricula'] . ' · Gpo ' . $c['grupo_codigo']) ?></small>
                                </td>
                                <td>
                                    <span class="badge autonomo"><?= Security::e($c['materia_nombre'] . ' (' . $c['materia_grupo'] . ')') ?></span>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--blue);"><?= Security::e($c['beneficio_texto']) ?></div>
                                    <small style="color: var(--text-muted);">Insignia: <?= Security::e($c['insignia_nombre']) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= $badgeCls ?>"><?= Security::e($estLabel) ?></span>
                                </td>
                                <td style="font-size: 12.5px; color: var(--text-muted); white-space: nowrap;">
                                    <?= Security::e(substr((string)$c['actualizado_en'], 0, 16)) ?>
                                </td>
                                <td style="text-align: right;">
                                    <?php if ($estNorm === 'solicitado'): ?>
                                        <div style="display: inline-flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap;">
                                            <form action="/docente/canjes/resolver" method="POST" style="margin: 0;" onsubmit="return confirm('¿Confirmas aprobar y aplicar este beneficio al estudiante en tu materia?');">
                                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                <input type="hidden" name="canje_id" value="<?= (int)$c['id'] ?>">
                                                <input type="hidden" name="estado" value="aplicado">
                                                <button type="submit" class="btn-primary" style="padding: 6px 12px; font-size: 12px;">Aprobar</button>
                                            </form>
                                            <form action="/docente/canjes/resolver" method="POST" style="margin: 0;" onsubmit="return confirm('¿Deseas rechazar esta solicitud de canje?');">
                                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                <input type="hidden" name="canje_id" value="<?= (int)$c['id'] ?>">
                                                <input type="hidden" name="estado" value="rechazado">
                                                <button type="submit" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; color: var(--danger);">Rechazar</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--text-muted);">Atendida</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="filaVaciaCanjesDocente" style="display: none;">
                            <td colspan="6" class="empty-box">No hay solicitudes que coincidan con el filtro seleccionado.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function filtrarCanjesDocente() {
        const est = document.getElementById('filtroEstadoCanje').value;
        const mat = document.getElementById('filtroClaseCanje').value;
        const q   = document.getElementById('buscarCanjeDocente').value.toLowerCase().trim();

        let visibles = 0;
        document.querySelectorAll('#tablaCanjesDocente tbody tr[data-estado]').forEach((tr) => {
            const okEst = est === 'todos' || tr.getAttribute('data-estado') === est;
            const okMat = mat === 'todas' || tr.getAttribute('data-materia') === mat;
            const okTxt = !q || tr.textContent.toLowerCase().includes(q);
            const show  = okEst && okMat && okTxt;
            tr.style.display = show ? '' : 'none';
            if (show) visibles++;
        });

        const empty = document.getElementById('filaVaciaCanjesDocente');
        if (empty) empty.style.display = visibles === 0 ? '' : 'none';
    }

    document.addEventListener('DOMContentLoaded', () => {
        const hayPend = document.querySelectorAll('#tablaCanjesDocente tbody tr[data-estado="solicitado"]').length > 0;
        if (!hayPend) {
            document.getElementById('filtroEstadoCanje').value = 'todos';
        }
        filtrarCanjesDocente();
    });
</script>
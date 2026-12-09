<?php
declare(strict_types=1);

use App\Core\Security;

$qsExp = $queryExp !== '' ? ('?' . $queryExp) : '';
?>
<div class="content-pad" style="max-width: 1400px;">
    <div class="page-header">
        <div>
            <h3>Bitácora de Auditoría y Seguridad</h3>
            <p>Trazabilidad completa de accesos, modificaciones administrativas, respaldos e intentos fallidos de inicio de sesión.</p>
        </div>
    </div>

    <div class="kpi-grid" style="margin-bottom: 24px;">
        <div class="kpi-card">
            <div class="kpi-header">Total de Eventos Auditados</div>
            <div class="kpi-value"><?= number_format((int)$resumen['total_eventos']) ?></div>
            <div class="kpi-footer positive">Registro histórico inmutable</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-header">Actividad de Hoy</div>
            <div class="kpi-value"><?= number_format((int)$resumen['eventos_hoy']) ?></div>
            <div class="kpi-footer positive">Acciones registradas en la jornada</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-header">Inicios de Sesión (7 días)</div>
            <div class="kpi-value"><?= number_format((int)$resumen['accesos_semana']) ?></div>
            <div class="kpi-footer positive">Accesos válidos recientes</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-header">Intentos Fallidos (7 días)</div>
            <div class="kpi-value" style="color: <?= (int)$resumen['fallos_semana'] > 0 ? 'var(--danger)' : 'var(--text-dark)' ?>;">
                <?= number_format((int)$resumen['fallos_semana']) ?>
            </div>
            <div class="kpi-footer <?= (int)$resumen['fallos_semana'] > 0 ? 'negative' : 'positive' ?>">
                Monitoreo anti fuerza bruta
            </div>
        </div>
    </div>

    <div class="role-tabs primary-tabs">
        <a href="/directivo/bitacora?tab=actividad" class="role-tab-btn <?= $tabActivo === 'actividad' ? 'active' : '' ?>" style="text-decoration: none;">
            Bitácora de Actividad (<?= count($registros) ?>)
        </a>
        <a href="/directivo/bitacora?tab=intentos" class="role-tab-btn <?= $tabActivo === 'intentos' ? 'active' : '' ?>" style="text-decoration: none;">
            Intentos Fallidos de Acceso (<?= count($intentos) ?>)
        </a>
    </div>

    <?php if ($tabActivo === 'actividad'): ?>
        <div class="table-card">
            <div class="table-toolbar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <h4>Registro de Eventos (últimos 400 coincidentes)</h4>
                <div class="export-group">
                    <a href="/directivo/bitacora/exportar<?= Security::e($qsExp) ?>" class="btn-export excel">Excel</a>
                    <a href="/directivo/bitacora/exportar-pdf<?= Security::e($qsExp) ?>" target="_blank" class="btn-export pdf">PDF</a>
                </div>
            </div>

            <form action="/directivo/bitacora" method="GET" class="filter-panel" style="flex-wrap: wrap; gap: 10px;">
                <input type="hidden" name="tab" value="actividad">

                <div class="search-wrapper" style="min-width: 220px; flex: 1.3;">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" class="form-input search-input" name="q" value="<?= Security::e($filtros['q']) ?>" placeholder="Buscar usuario, correo, evento o IP...">
                </div>

                <select class="form-input" name="rol" style="width: auto; min-width: 150px;">
                    <option value="todos">Todos los roles</option>
                    <option value="directivo" <?= $filtros['rol'] === 'directivo' ? 'selected' : '' ?>>Directivo</option>
                    <option value="coordinacion_academica" <?= $filtros['rol'] === 'coordinacion_academica' ? 'selected' : '' ?>>Coordinación</option>
                    <option value="docente" <?= $filtros['rol'] === 'docente' ? 'selected' : '' ?>>Docente</option>
                    <option value="alumno" <?= $filtros['rol'] === 'alumno' ? 'selected' : '' ?>>Alumno</option>
                    <option value="tutor" <?= $filtros['rol'] === 'tutor' ? 'selected' : '' ?>>Padre / Tutor</option>
                </select>

                <select class="form-input" name="evento" style="width: auto; min-width: 175px;">
                    <option value="todos">Todos los eventos</option>
                    <?php foreach ($catalogos['eventos'] as $ev): ?>
                        <option value="<?= Security::e($ev) ?>" <?= $filtros['evento'] === $ev ? 'selected' : '' ?>>
                            <?= Security::e($ev) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select class="form-input" name="entidad" style="width: auto; min-width: 155px;">
                    <option value="todos">Todas las entidades</option>
                    <?php foreach ($catalogos['entidades'] as $ent): ?>
                        <option value="<?= Security::e($ent) ?>" <?= $filtros['entidad'] === $ent ? 'selected' : '' ?>>
                            <?= Security::e($ent) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <input type="date" class="form-input" name="fecha_inicio" value="<?= Security::e($filtros['fecha_inicio']) ?>" style="width: auto;" title="Fecha inicio">
                <input type="date" class="form-input" name="fecha_fin" value="<?= Security::e($filtros['fecha_fin']) ?>" style="width: auto;" title="Fecha fin">

                <button type="submit" class="btn-primary" style="padding: 9px 16px;">Filtrar</button>
                <a href="/directivo/bitacora" class="btn-secondary" style="padding: 9px 14px; text-decoration: none;">Limpiar</a>
            </form>

            <div style="overflow-x: auto;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Evento</th>
                            <th>Entidad / ID</th>
                            <th>Dirección IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($registros)): ?>
                            <tr><td colspan="6" class="empty-box">No se encontraron eventos de auditoría con los filtros seleccionados.</td></tr>
                        <?php else: ?>
                            <?php foreach ($registros as $r): ?>
                                <tr>
                                    <td style="font-size: 12.5px; white-space: nowrap;"><?= Security::e(substr((string)$r['creado_en'], 0, 19)) ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?= Security::e($r['usuario_nombre']) ?></div>
                                        <small style="color: var(--text-muted);"><?= Security::e($r['usuario_correo']) ?></small>
                                    </td>
                                    <td><span class="grade-pill"><?= Security::e($r['rol_nombre']) ?></span></td>
                                    <td style="font-weight: 700; color: var(--blue);"><?= Security::e($r['evento']) ?></td>
                                    <td style="font-size: 12.5px;">
                                        <?= !empty($r['entidad'])
                                            ? Security::e($r['entidad'] . ($r['entidad_id'] !== null ? ' #' . (int)$r['entidad_id'] : ''))
                                            : '—' ?>
                                    </td>
                                    <td style="font-size: 12px; color: var(--text-muted); font-family: monospace;"><?= Security::e($r['ip_address'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-toolbar">
                <h4>Últimos 100 Intentos de Inicio de Sesión Fallidos</h4>
            </div>

            <div style="overflow-x: auto;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Pestaña / Rol Intentado</th>
                            <th>Identificador Ingresado</th>
                            <th>Dirección IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($intentos)): ?>
                            <tr><td colspan="4" class="empty-box">No se registran intentos fallidos recientes.</td></tr>
                        <?php else: ?>
                            <?php foreach ($intentos as $it): ?>
                                <tr>
                                    <td style="font-size: 12.5px; white-space: nowrap;"><?= Security::e(substr((string)$it['creado_en'], 0, 19)) ?></td>
                                    <td><span class="status-pill baja"><?= Security::e(ucfirst((string)$it['rol_intentado'])) ?></span></td>
                                    <td style="font-weight: 600;"><?= Security::e($it['identificador']) ?></td>
                                    <td style="font-size: 12px; color: var(--text-muted); font-family: monospace;"><?= Security::e($it['ip_address']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
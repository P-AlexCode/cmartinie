<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1400px;">
    <div class="page-header">
        <div>
            <h3>Administración de Gamificación y Beneficios</h3>
            <p>Aprueba solicitudes de canje de beneficios estudiantiles, ajusta criterios de insignias, festividades de temporada y niveles de XP.</p>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><span><?= Security::e($flashExito) ?></span></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><span><?= Security::e($flashError) ?></span></div>
    <?php endif; ?>

    <div class="role-tabs primary-tabs">
        <a href="/directivo/gamificacion?tab=canjes" class="role-tab-btn <?= $tabActivo === 'canjes' ? 'active' : '' ?>" style="text-decoration: none;">
            Canjes de Beneficios (<?= (int)$pendientesCanje ?> pendientes)
        </a>
        <a href="/directivo/gamificacion?tab=insignias" class="role-tab-btn <?= $tabActivo === 'insignias' ? 'active' : '' ?>" style="text-decoration: none;">
            Reglas de Insignias (<?= count($insignias) ?>)
        </a>
        <a href="/directivo/gamificacion?tab=eventos" class="role-tab-btn <?= $tabActivo === 'eventos' ? 'active' : '' ?>" style="text-decoration: none;">
            Eventos de Temporada (<?= count($eventos) ?>)
        </a>
        <a href="/directivo/gamificacion?tab=niveles" class="role-tab-btn <?= $tabActivo === 'niveles' ? 'active' : '' ?>" style="text-decoration: none;">
            Niveles de XP (<?= count($niveles) ?>)
        </a>
    </div>

    <!-- PESTAÑA 1: CANJES DE BENEFICIOS -->
    <?php if ($tabActivo === 'canjes'): ?>
        <div class="table-card">
            <div class="table-toolbar">
                <h4>Solicitudes de Canje de Beneficios Reales</h4>
            </div>

            <div style="overflow-x: auto;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Insignia y Beneficio</th>
                            <th>Clase Destino</th>
                            <th>Estado</th>
                            <th>Actualizado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($canjes)): ?>
                            <tr><td colspan="6" class="empty-box">Todavía no hay solicitudes de canje registradas.</td></tr>
                        <?php else: ?>
                            <?php foreach ($canjes as $c): ?>
                                <?php
                                $est = (string)$c['estado'];
                                $pillClass = match ($est) {
                                    'aplicado'   => 'activo',
                                    'rechazado'  => 'baja',
                                    default      => 'grado',
                                };
                                $estLabel = match ($est) {
                                    'aplicado'   => 'Aplicado',
                                    'rechazado'  => 'Rechazado',
                                    'solicitado' => 'Pendiente de aprobación',
                                    default      => 'Disponible',
                                };
                                ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 700;"><?= Security::e($c['alumno_nombre']) ?></div>
                                        <small style="color: var(--text-muted);"><?= Security::e($c['matricula'] . ' · Gpo ' . $c['grupo_codigo']) ?></small>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--blue);"><?= Security::e($c['beneficio_texto']) ?></div>
                                        <small style="color: var(--text-muted);">Insignia: <?= Security::e($c['insignia_nombre']) ?></small>
                                    </td>
                                    <td>
                                        <?= !empty($c['materia_nombre'])
                                            ? Security::e($c['materia_nombre'] . ' (Gpo ' . $c['materia_grupo'] . ')')
                                            : '<span style="color: var(--text-muted);">Aplicación general</span>' ?>
                                    </td>
                                    <td>
                                        <span class="status-pill <?= $pillClass ?>"><?= Security::e($estLabel) ?></span>
                                        <?php if (!empty(trim((string)$c['aprobado_por_nombre']))): ?>
                                            <small style="display: block; color: var(--text-muted); margin-top: 3px;">Por: <?= Security::e(trim($c['aprobado_por_nombre'])) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 12.5px; color: var(--text-muted);"><?= Security::e(substr((string)$c['actualizado_en'], 0, 16)) ?></td>
                                    <td>
                                        <?php if ($est === 'solicitado' || $est === 'disponible'): ?>
                                            <div class="table-actions">
                                                <form action="/directivo/gamificacion/canjes/resolver" method="POST" style="margin: 0;">
                                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                    <input type="hidden" name="canje_id" value="<?= (int)$c['id'] ?>">
                                                    <input type="hidden" name="estado" value="aplicado">
                                                    <button type="submit" class="btn-table-action reactivar" title="Aprobar y aplicar beneficio">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                    </button>
                                                </form>
                                                <form action="/directivo/gamificacion/canjes/resolver" method="POST" style="margin: 0;">
                                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                    <input type="hidden" name="canje_id" value="<?= (int)$c['id'] ?>">
                                                    <input type="hidden" name="estado" value="rechazado">
                                                    <button type="submit" class="btn-table-action baja" title="Rechazar solicitud">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span style="font-size: 12px; color: var(--text-muted);">Resuelto</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- PESTAÑA 2: REGLAS DE INSIGNIAS -->
    <?php elseif ($tabActivo === 'insignias'): ?>
        <div class="table-card">
            <div class="table-toolbar">
                <h4>Catálogo Configurable de Insignias y Metas</h4>
            </div>

            <div style="overflow-x: auto;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Insignia</th>
                            <th>Beneficio Asociado</th>
                            <th>Meta</th>
                            <th>XP Extra</th>
                            <th>Otorgadas</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($insignias as $ins): ?>
                            <?php $act = (int)$ins['activo'] === 1; ?>
                            <tr class="<?= $act ? '' : 'row-baja' ?>"
                                data-id="<?= (int)$ins['id'] ?>"
                                data-nombre="<?= Security::e($ins['nombre']) ?>"
                                data-desc="<?= Security::e($ins['descripcion']) ?>"
                                data-ben="<?= Security::e($ins['beneficio_texto']) ?>"
                                data-regla="<?= Security::e($ins['regla_texto']) ?>"
                                data-meta="<?= (int)$ins['valor_meta'] ?>"
                                data-xp="<?= (int)$ins['xp_extra'] ?>">
                                <td>
                                    <div style="font-weight: 700;"><?= Security::e($ins['nombre']) ?></div>
                                    <small style="color: var(--text-muted);"><?= Security::e($ins['clave']) ?></small>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--blue);"><?= Security::e($ins['beneficio_texto']) ?></div>
                                    <small style="color: var(--text-muted);"><?= Security::e($ins['regla_texto']) ?></small>
                                </td>
                                <td><strong><?= (int)$ins['valor_meta'] ?></strong></td>
                                <td>+<?= (int)$ins['xp_extra'] ?> XP</td>
                                <td><?= (int)$ins['total_otorgadas'] ?> alumno(s)</td>
                                <td><span class="status-pill <?= $act ? 'activo' : 'baja' ?>"><?= $act ? 'Activa' : 'Inactiva' ?></span></td>
                                <td>
                                    <div class="table-actions">
                                        <button type="button" class="btn-table-action edit" onclick="abrirModalInsigniaDir(this)" title="Editar regla y beneficio">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </button>
                                        <form action="/directivo/gamificacion/insignias/estado" method="POST" style="margin: 0;">
                                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                            <input type="hidden" name="insignia_id" value="<?= (int)$ins['id'] ?>">
                                            <button type="submit" class="btn-table-action <?= $act ? 'baja' : 'reactivar' ?>" title="<?= $act ? 'Desactivar' : 'Reactivar' ?>">
                                                <?php if ($act): ?>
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
                    </tbody>
                </table>
            </div>
        </div>

    <!-- PESTAÑA 3: EVENTOS DE TEMPORADA -->
    <?php elseif ($tabActivo === 'eventos'): ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 18px;">
            <?php foreach ($eventos as $ev): ?>
                <form class="form-card active" action="/directivo/gamificacion/eventos/editar" method="POST" style="margin-bottom: 0;">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                    <input type="hidden" name="evento_id" value="<?= (int)$ev['id'] ?>">

                    <div class="form-card-header" style="border-left: 4px solid <?= Security::e($ev['color_hex']) ?>;">
                        <h4><?= Security::e($ev['nombre']) ?></h4>
                        <span class="status-pill <?= (int)$ev['activo'] === 1 ? 'activo' : 'baja' ?>"><?= (int)$ev['activo'] === 1 ? 'Activo' : 'Inactivo' ?></span>
                    </div>

                    <div class="form-card-body">
                        <div class="form-group">
                            <label>Nombre del Evento</label>
                            <input type="text" class="form-input" name="nombre" value="<?= Security::e($ev['nombre']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Descripción</label>
                            <input type="text" class="form-input" name="descripcion" value="<?= Security::e($ev['descripcion']) ?>" required>
                        </div>
                        <div class="form-grid-4">
                            <div class="form-group">
                                <label>Mes Ini</label>
                                <input type="number" class="form-input" name="mes_inicio" min="1" max="12" value="<?= (int)$ev['mes_inicio'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Día Ini</label>
                                <input type="number" class="form-input" name="dia_inicio" min="1" max="31" value="<?= (int)$ev['dia_inicio'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Mes Fin</label>
                                <input type="number" class="form-input" name="mes_fin" min="1" max="12" value="<?= (int)$ev['mes_fin'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Día Fin</label>
                                <input type="number" class="form-input" name="dia_fin" min="1" max="31" value="<?= (int)$ev['dia_fin'] ?>" required>
                            </div>
                        </div>
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label>Meta (días activos)</label>
                                <input type="number" class="form-input" name="criterio_meta" min="1" max="30" value="<?= (int)$ev['criterio_meta'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Color Distintivo</label>
                                <input type="color" class="form-input" name="color_hex" value="<?= Security::e($ev['color_hex']) ?>" style="height: 42px; padding: 4px;">
                            </div>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px;">
                            <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                                <input type="checkbox" name="activo" value="1" <?= (int)$ev['activo'] === 1 ? 'checked' : '' ?>>
                                Evento habilitado
                            </label>
                            <button type="submit" class="btn-primary" style="padding: 8px 16px; font-size: 13px;">Guardar</button>
                        </div>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>

    <!-- PESTAÑA 4: NIVELES DE XP -->
    <?php else: ?>
        <div class="table-card">
            <div class="table-toolbar">
                <h4>Escala de Niveles de Experiencia (XP)</h4>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px; padding: 8px 0;">
                <?php foreach ($niveles as $n): ?>
                    <form action="/directivo/gamificacion/niveles/editar" method="POST" style="display: grid; grid-template-columns: 110px 1.6fr 1fr auto; gap: 12px; align-items: end; padding: 14px; border-radius: 14px; background: var(--bg-body); border: 1px solid var(--border);">
                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                        <input type="hidden" name="nivel_id" value="<?= (int)$n['id'] ?>">

                        <div>
                            <span class="grade-pill">Nivel <?= (int)$n['numero_nivel'] ?></span>
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label>Título del Rango</label>
                            <input type="text" class="form-input" name="titulo" value="<?= Security::e($n['titulo']) ?>" required>
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label>XP Mínimo Requerido</label>
                            <input type="number" class="form-input" name="xp_minimo" min="0" step="50" value="<?= (int)$n['xp_minimo'] ?>" required>
                        </div>
                        <button type="submit" class="btn-primary" style="padding: 10px 16px;">Actualizar</button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL EDITAR INSIGNIA -->
<div class="modal-overlay" id="editInsigniaModal">
    <form class="modal-card" action="/directivo/gamificacion/insignias/editar" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="insignia_id" id="editInsId">

        <div class="modal-header">
            <h4>Configurar Insignia y Regla</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalInsigniaDir()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label for="editInsNombre">Nombre de la Insignia</label>
                <input type="text" class="form-input" name="nombre" id="editInsNombre" required>
            </div>
            <div class="form-group">
                <label for="editInsDesc">Descripción</label>
                <textarea class="form-input" name="descripcion" id="editInsDesc" rows="2" required></textarea>
            </div>
            <div class="form-group">
                <label for="editInsBen">Beneficio Real Canjeable</label>
                <input type="text" class="form-input" name="beneficio_texto" id="editInsBen" required>
            </div>
            <div class="form-group">
                <label for="editInsRegla">Regla Visible para el Estudiante</label>
                <input type="text" class="form-input" name="regla_texto" id="editInsRegla" required>
            </div>
            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="editInsMeta">Valor Meta (Criterio Automático)</label>
                    <input type="number" class="form-input" name="valor_meta" id="editInsMeta" min="1" max="10000" required>
                </div>
                <div class="form-group">
                    <label for="editInsXp">XP Extra al Desbloquear</label>
                    <input type="number" class="form-input" name="xp_extra" id="editInsXp" min="0" max="5000" step="10" required>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalInsigniaDir()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
    function abrirModalInsigniaDir(btn) {
        const tr = btn.closest('tr');
        document.getElementById('editInsId').value     = tr.getAttribute('data-id') || '';
        document.getElementById('editInsNombre').value = tr.getAttribute('data-nombre') || '';
        document.getElementById('editInsDesc').value   = tr.getAttribute('data-desc') || '';
        document.getElementById('editInsBen').value    = tr.getAttribute('data-ben') || '';
        document.getElementById('editInsRegla').value  = tr.getAttribute('data-regla') || '';
        document.getElementById('editInsMeta').value   = tr.getAttribute('data-meta') || '1';
        document.getElementById('editInsXp').value     = tr.getAttribute('data-xp') || '0';
        document.getElementById('editInsigniaModal').classList.add('active');
    }

    function cerrarModalInsigniaDir() {
        document.getElementById('editInsigniaModal').classList.remove('active');
    }
</script>
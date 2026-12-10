<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1220px;">
    <div class="page-header">
        <div>
            <h3>Conformación y Gestión de Equipos ABP</h3>
            <p>Organiza a tus estudiantes en equipos de trabajo, designa al líder de cada equipo y monitorea el avance global colaborativo.</p>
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
            <div class="empty-box">Aún no tienes clases asignadas en el ciclo escolar actual.</div>
        </div>
    <?php else: ?>
        <div class="selector-bar" style="flex-wrap: wrap; gap: 14px;">
            <form action="/docente/equipos" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center; margin: 0; width: 100%;">
                <div style="flex: 1; min-width: 240px;">
                    <label style="display: block; font-size: 11.5px; font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">Clase / Grupo</label>
                    <select name="clase" class="form-input" onchange="this.form.submit()">
                        <?php foreach ($clases as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ($claseActiva && (int)$claseActiva['id'] === (int)$c['id']) ? 'selected' : '' ?>>
                                <?= Security::e($c['nombre'] . ' — Grupo ' . $c['grupo_codigo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!empty($proyectos)): ?>
                    <div style="flex: 1; min-width: 240px;">
                        <label style="display: block; font-size: 11.5px; font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">Proyecto Transversal ABP</label>
                        <select name="proyecto" class="form-input" onchange="this.form.submit()">
                            <?php foreach ($proyectos as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" <?= ($proyectoActivo && (int)$proyectoActivo['id'] === (int)$p['id']) ? 'selected' : '' ?>>
                                    <?= Security::e($p['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($proyectoActivo === null): ?>
            <div class="card">
                <div class="empty-box">Esta clase aún no tiene un proyecto transversal ABP vinculado.</div>
            </div>
        <?php else: ?>
            <div class="card" style="margin-bottom: 24px;">
                <div class="card-header">
                    <div>
                        <h3>Crear Nuevo Equipo</h3>
                        <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">
                            Estudiantes disponibles sin equipo en esta clase: <strong><?= count($sinEquipo) ?></strong>
                        </p>
                    </div>
                </div>

                <?php if (empty($sinEquipo)): ?>
                    <div class="empty-box" style="padding: 18px;">
                        Todos los estudiantes inscritos en esta clase ya forman parte de un equipo activo.
                    </div>
                <?php else: ?>
                    <form action="/docente/equipos/crear" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                        <input type="hidden" name="materia_grupo_id" value="<?= (int)$claseActiva['id'] ?>">
                        <input type="hidden" name="proyecto_id" value="<?= (int)$proyectoActivo['id'] ?>">

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                            <div class="form-group" style="margin: 0;">
                                <label for="eqNombre">Nombre del Equipo *</label>
                                <input type="text" class="form-input" name="nombre" id="eqNombre" placeholder="Ej. Equipo Innovación A" required>
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label for="eqLider">Líder del Equipo (desbloquea insignia de liderazgo)</label>
                                <select class="form-input" name="lider_id" id="eqLider">
                                    <option value="0">Asignar automáticamente al primero seleccionado</option>
                                    <?php foreach ($sinEquipo as $al): ?>
                                        <option value="<?= (int)$al['alumno_id'] ?>"><?= Security::e($al['nombre_completo'] . ' (' . $al['matricula'] . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Selecciona Integrantes *</label>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px; margin-top: 8px;">
                                <?php foreach ($sinEquipo as $al): ?>
                                    <label style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 12px; border: 1px solid var(--border); background: var(--bg-body); cursor: pointer; font-size: 13px;">
                                        <input type="checkbox" name="miembros_ids[]" value="<?= (int)$al['alumno_id'] ?>">
                                        <span>
                                            <strong><?= Security::e($al['nombre_completo']) ?></strong>
                                            <small style="display: block; color: var(--text-muted);"><?= Security::e($al['matricula']) ?></small>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn-primary">Crear Equipo</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 20px;">
                <?php if (empty($equipos)): ?>
                    <div class="card" style="grid-column: 1 / -1;">
                        <div class="empty-box">Aún no se han conformado equipos para este proyecto.</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($equipos as $eq): ?>
                        <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column; gap: 14px;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px;">
                                <div>
                                    <h4 style="font-size: 16px; color: var(--text-dark);"><?= Security::e($eq['nombre']) ?></h4>
                                    <small style="color: var(--text-muted);"><?= (int)$eq['total_miembros'] ?> integrante(s)</small>
                                </div>
                                <span class="badge <?= (int)$eq['avance_global'] >= 80 ? 'estrategico' : 'autonomo' ?>">
                                    Avance: <?= (int)$eq['avance_global'] ?>%
                                </span>
                            </div>

                            <div style="height: 8px; border-radius: 99px; background: var(--bg-body); overflow: hidden; border: 1px solid var(--border);">
                                <div style="width: <?= (int)$eq['avance_global'] ?>%; height: 100%; background: var(--blue);"></div>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                <?php foreach ($eq['miembros'] as $m): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 9px 11px; border-radius: 10px; background: var(--bg-body); border: 1px solid var(--border);">
                                        <div style="min-width: 0;">
                                            <div style="font-size: 13px; font-weight: 600; color: var(--text-dark);">
                                                <a href="/perfil/alumno/<?= (int)$m['alumno_id'] ?>" style="color: inherit; text-decoration: none;" title="Ver perfil público del estudiante">
                                                    <?= Security::e($m['nombre_completo']) ?>
                                                </a>
                                                <?php if ((int)$m['es_lider'] === 1): ?>
                                                    <span class="badge resolutivo" style="margin-left: 4px; font-size: 10.5px;">Líder</span>
                                                <?php endif; ?>
                                            </div>
                                            <small style="color: var(--text-muted);"><?= Security::e($m['matricula']) ?> · Avance: <?= (int)$m['avance_personal'] ?>%</small>
                                        </div>

                                        <div style="display: flex; gap: 6px; flex-shrink: 0;">
                                            <?php if ((int)$m['es_lider'] !== 1): ?>
                                                <form action="/docente/equipos/lider" method="POST" style="margin: 0;">
                                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                    <input type="hidden" name="materia_grupo_id" value="<?= (int)$claseActiva['id'] ?>">
                                                    <input type="hidden" name="proyecto_id" value="<?= (int)$proyectoActivo['id'] ?>">
                                                    <input type="hidden" name="equipo_id" value="<?= (int)$eq['id'] ?>">
                                                    <input type="hidden" name="alumno_id" value="<?= (int)$m['alumno_id'] ?>">
                                                    <button type="submit" class="btn-secondary" style="padding: 4px 8px; font-size: 11px;" title="Nombrar líder">Hacer líder</button>
                                                </form>
                                            <?php endif; ?>

                                            <form action="/docente/equipos/quitar-miembro" method="POST" style="margin: 0;">
                                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                <input type="hidden" name="materia_grupo_id" value="<?= (int)$claseActiva['id'] ?>">
                                                <input type="hidden" name="proyecto_id" value="<?= (int)$proyectoActivo['id'] ?>">
                                                <input type="hidden" name="equipo_id" value="<?= (int)$eq['id'] ?>">
                                                <input type="hidden" name="alumno_id" value="<?= (int)$m['alumno_id'] ?>">
                                                <button type="submit" class="btn-secondary" style="padding: 4px 8px; font-size: 11px; color: var(--danger);" title="Quitar integrante">Quitar</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if (!empty($sinEquipo)): ?>
                                <form action="/docente/equipos/agregar-miembro" method="POST" style="display: flex; gap: 8px; margin-top: auto;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="materia_grupo_id" value="<?= (int)$claseActiva['id'] ?>">
                                    <input type="hidden" name="proyecto_id" value="<?= (int)$proyectoActivo['id'] ?>">
                                    <input type="hidden" name="equipo_id" value="<?= (int)$eq['id'] ?>">
                                    <select name="alumno_id" class="form-input" style="font-size: 12.5px; padding: 7px 10px;" required>
                                        <option value="">Agregar integrante...</option>
                                        <?php foreach ($sinEquipo as $al): ?>
                                            <option value="<?= (int)$al['alumno_id'] ?>"><?= Security::e($al['nombre_completo']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn-primary" style="padding: 7px 12px; font-size: 12px;">Agregar</button>
                                </form>
                            <?php endif; ?>

                            <form action="/docente/equipos/desactivar" method="POST" style="margin: 0; border-top: 1px dashed var(--border); padding-top: 10px; text-align: right;">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                <input type="hidden" name="materia_grupo_id" value="<?= (int)$claseActiva['id'] ?>">
                                <input type="hidden" name="proyecto_id" value="<?= (int)$proyectoActivo['id'] ?>">
                                <input type="hidden" name="equipo_id" value="<?= (int)$eq['id'] ?>">
                                <button type="submit" style="background: none; border: none; color: var(--danger); font-size: 12px; font-weight: 600; cursor: pointer;">
                                    Desactivar equipo
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
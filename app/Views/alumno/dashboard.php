<?php
declare(strict_types=1);

use App\Core\Security;

$sig = $perfil['siguiente_nivel'] ?? null;
?>
<div class="content-pad">

    <div class="grid">
        <div class="card">
            <div class="card-header">
                <h3>Nivel y Puntos Acumulados</h3>
                <span class="badge" style="background: var(--warning-light); color: var(--warning-text);">
                    Nivel <?= (int)$perfil['numero_nivel'] ?>: <?= Security::e($perfil['nivel_titulo']) ?>
                </span>
            </div>
            <div class="stat">
                <?= number_format((int)$perfil['xp_total']) ?> <span style="font-size: 14px; color: var(--text-muted);">XP</span>
            </div>
            <p style="font-size: 13px; color: var(--text-muted);">
                <?php if ($sig !== null): ?>
                    Faltan <?= number_format((int)$perfil['xp_faltante']) ?> XP para alcanzar el Nivel <?= (int)$sig['numero_nivel'] ?>: <?= Security::e($sig['titulo']) ?>.
                <?php else: ?>
                    Has alcanzado el rango máximo de experiencia estudiantil.
                <?php endif; ?>
            </p>
            <div class="progress-bg">
                <div class="progress-fill" style="width: <?= (int)$perfil['pct_nivel'] ?>%; background: var(--warning);"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Progreso General</h3>
                <span class="badge" style="background: var(--blue-light); color: var(--blue-text);">
                    <?= (int)$proyectosAct ?> Proyecto(s) Activo(s)
                </span>
            </div>
            <div class="stat"><?= (int)$progresoGeneral ?>%</div>
            <p style="font-size: 13px; color: var(--text-muted);">
                <?= (int)$hitosAprobados ?> de <?= (int)$totalHitos ?> hitos totales acreditados en el semestre (Grupo <?= Security::e($perfil['grupo_codigo']) ?>).
            </p>
            <div class="progress-bg">
                <div class="progress-fill" style="width: <?= (int)$progresoGeneral ?>%; background: var(--success);"></div>
            </div>
        </div>
    </div>

    <h3 class="section-title">CLASES ASIGNADAS</h3>

    <?php if (empty($clases)): ?>
        <div class="card">
            <div class="empty-state">Aún no tienes clases inscritas en el ciclo escolar actual.</div>
        </div>
    <?php else: ?>
        <div class="classes-grid">
            <?php foreach ($clases as $cl): ?>
                <?php $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$cl['color_hex']) ? $cl['color_hex'] : '#0284C7'; ?>
                <a href="/alumno/clase/<?= (int)$cl['id'] ?>" class="class-card">
                    <div class="class-header" style="background: linear-gradient(135deg, <?= Security::e($color) ?>, #1E293B);">
                        <h3><?= Security::e($cl['nombre']) ?></h3>
                        <span class="group-badge">Grupo <?= Security::e($cl['grupo_codigo']) ?></span>
                    </div>
                    <div class="class-body">
                        <div class="course-info">
                            <h4>Docente Titular</h4>
                            <p><?= Security::e($cl['docente_nombre']) ?></p>
                        </div>
                        <div class="course-info">
                            <h4>Proyecto ABP Vinculado</h4>
                            <p>
                                <?php if (!empty($cl['proyecto_nombre'])): ?>
                                    <?= Security::e($cl['proyecto_nombre']) ?> (<?= (int)$cl['total_hitos'] ?> Hitos)
                                <?php else: ?>
                                    Sin proyecto vinculado
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="class-footer">
                        <div class="stat-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            Avance: <?= (int)$cl['avance_pct'] ?>%
                        </div>
                        <div class="stat-icon highlight">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                            <?= Security::e($cl['dominio_label']) ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="grid-uneven">
        <div class="card">
            <div class="card-header">
                <h3>Proyectos ABP</h3>
                <a href="/alumno/proyectos" style="font-size: 13px; color: var(--blue); font-weight: 600; text-decoration: none;">Ver hitos detallados &rarr;</a>
            </div>

            <?php
            $clasesConProyecto = array_filter($clases, fn($c) => !empty($c['proyecto_nombre']));
            ?>
            <?php if (empty($clasesConProyecto)): ?>
                <div class="empty-state" style="padding: 24px 10px;">Aún no tienes proyectos transversales activos.</div>
            <?php else: ?>
                <?php foreach ($clasesConProyecto as $cl): ?>
                    <div class="list-item">
                        <div>
                            <h4 style="font-size: 14px; color: var(--text-dark);"><?= Security::e($cl['proyecto_nombre']) ?></h4>
                            <small style="color: var(--text-muted);">
                                <?= Security::e($cl['nombre']) ?> (Gpo <?= Security::e($cl['grupo_codigo']) ?>) |
                                <?php if (!empty($cl['hito_siguiente_nombre'])): ?>
                                    En curso: Fase <?= (int)$cl['hito_siguiente_orden'] ?> de <?= (int)$cl['total_hitos'] ?> (<?= Security::e($cl['hito_siguiente_nombre']) ?>)
                                <?php else: ?>
                                    Proyecto completado (<?= (int)$cl['hitos_aprobados'] ?>/<?= (int)$cl['total_hitos'] ?> hitos)
                                <?php endif; ?>
                            </small>
                        </div>
                        <span class="badge" style="background: <?= (int)$cl['avance_pct'] >= 100 ? 'var(--success-light)' : 'var(--blue-light)' ?>; color: <?= (int)$cl['avance_pct'] >= 100 ? 'var(--success-text)' : 'var(--blue-text)' ?>;">
                            Avance: <?= (int)$cl['avance_pct'] ?>%
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Retroalimentación Reciente</h3>
            </div>
            <?php if ($retroReciente === null): ?>
                <div class="empty-state" style="padding: 20px 10px;">
                    Cuando tus docentes evalúen tus hitos en aula, aquí aparecerá el comentario más reciente.
                </div>
            <?php else: ?>
                <div style="background: var(--bg-body); padding: 16px; border-radius: 16px; font-size: 13px; color: var(--text-muted); border: 1px solid var(--border); line-height: 1.5;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; gap: 8px;">
                        <strong style="color: var(--text-dark);"><?= Security::e($retroReciente['docente_nombre']) ?></strong>
                        <span class="badge <?= Security::e($retroReciente['dominio_class']) ?>"><?= Security::e($retroReciente['dominio_label']) ?></span>
                    </div>
                    <div style="font-size: 11.5px; color: var(--text-muted); margin-bottom: 8px;">
                        <?= Security::e($retroReciente['materia_nombre'] . ' · ' . $retroReciente['hito_nombre']) ?>
                    </div>
                    "<?= Security::e($retroReciente['retroalimentacion']) ?>"
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
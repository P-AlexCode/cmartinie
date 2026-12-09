<?php
declare(strict_types=1);

use App\Core\Security;

$cicloNombre = $configColegio['ciclo_nombre'] ?? 'Ciclo Escolar Actual';
?>
<div class="content-pad">
    <div class="page-header">
        <div>
            <h3>Resumen de Gestión Docente</h3>
            <p><?= Security::e($cicloNombre) ?> · Seguimiento de grupos y evaluación socioformativa ABP</p>
        </div>
        <a href="/docente/revision" class="btn-primary">
            Ir a Fila de Revisión &rarr;
        </a>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-top">
                Clases Asignadas
                <div class="kpi-icon" style="background: var(--blue-light); color: var(--blue);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                </div>
            </div>
            <div class="kpi-value"><?= count($clases) ?></div>
            <div class="kpi-sub">Grupos activos en el semestre</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                Total Estudiantes
                <div class="kpi-icon" style="background: var(--purple-light); color: var(--purple);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                </div>
            </div>
            <div class="kpi-value"><?= (int)$totalAlumnos ?></div>
            <div class="kpi-sub">Inscripciones en tus materias</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                Hitos por Evaluar
                <div class="kpi-icon" style="background: var(--warning-light); color: var(--warning-text);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
            </div>
            <div class="kpi-value"><?= (int)$totalPendientes ?></div>
            <div class="kpi-sub"><?= (int)$totalCorrec ?> con correcciones en seguimiento</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                Hitos Acreditados
                <div class="kpi-icon" style="background: var(--success-light); color: var(--success);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                </div>
            </div>
            <div class="kpi-value"><?= (int)$totalAprobadas ?></div>
            <div class="kpi-sub">Evaluaciones aprobadas en aula</div>
        </div>
    </div>

    <div class="section-title">
        <span>Mis Clases Asignadas</span>
    </div>

    <?php if (empty($clases)): ?>
        <div class="card">
            <div class="empty-box">
                Aún no tienes materias ni grupos asignados en el ciclo escolar actual.
            </div>
        </div>
    <?php else: ?>
        <div class="classes-grid">
            <?php foreach ($clases as $cl): ?>
                <?php $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$cl['color_hex']) ? $cl['color_hex'] : '#0284C7'; ?>
                <a href="/docente/clase/<?= (int)$cl['id'] ?>" class="class-card">
                    <div class="class-header" style="background: linear-gradient(135deg, <?= Security::e($color) ?>, #1E293B);">
                        <h3><?= Security::e($cl['nombre']) ?></h3>
                        <span class="group-badge">Grupo <?= Security::e($cl['grupo_codigo']) ?></span>
                    </div>
                    <div class="class-body">
                        <div class="course-info">
                            <h4>Carrera y Semestre</h4>
                            <p><?= Security::e($cl['carrera_nombre']) ?> · <?= (int)$cl['semestre'] ?>° Semestre</p>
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
                        <span><?= (int)$cl['total_alumnos'] ?> alumno(s)</span>
                        <span style="color: <?= (int)$cl['pendientes_evaluar'] > 0 ? 'var(--warning-text)' : 'var(--success-text)' ?>;">
                            Avance: <?= (int)$cl['porcentaje_avance'] ?>%
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="grid-uneven">
        <div class="card">
            <div class="card-header">
                <h3>Evaluaciones Recientes Registradas</h3>
                <a href="/docente/historial" style="font-size: 13px; color: var(--blue); font-weight: 600; text-decoration: none;">Ver historial &rarr;</a>
            </div>
            <?php if (empty($recientes)): ?>
                <div class="empty-box">Todavía no has registrado evaluaciones en el sistema. Entra a una de tus clases para iniciar.</div>
            <?php else: ?>
                <?php foreach ($recientes as $r): ?>
                    <div class="list-item">
                        <div>
                            <div style="font-size: 14px; font-weight: 700; color: var(--text-dark);">
                                <?= Security::e($r['alumno_nombre']) ?> <span style="font-weight: 500; color: var(--text-muted);">(<?= Security::e($r['matricula']) ?>)</span>
                            </div>
                            <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 3px;">
                                <?= Security::e($r['materia_nombre'] . ' · Gpo ' . $r['grupo_codigo'] . ' · ' . $r['hito_nombre']) ?>
                            </div>
                            <small style="font-size: 11.5px; color: var(--text-muted);"><?= Security::e($r['fecha_legible']) ?></small>
                        </div>
                        <span class="badge <?= Security::e($r['dominio_class']) ?>"><?= Security::e($r['dominio_label']) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Avisos Institucionales Vigentes</h3>
            </div>
            <?php if (empty($avisos)): ?>
                <div class="empty-box">No hay comunicados vigentes de Coordinación.</div>
            <?php else: ?>
                <?php foreach ($avisos as $av): ?>
                    <?php
                    $adjUrl = (string)($av['archivo_adjunto_url'] ?? '');
                    $esImg  = $adjUrl !== '' && preg_match('/\.(png|jpe?g|webp|gif)$/i', $adjUrl) === 1;
                    ?>
                    <div class="list-item" style="flex-direction: column; align-items: flex-start; gap: 8px;"
                         data-com-id="<?= (int)$av['id'] ?>"
                         data-com-titulo="<?= Security::e($av['titulo']) ?>"
                         data-com-mensaje="<?= Security::e($av['mensaje']) ?>"
                         data-com-prioridad="<?= Security::e($av['prioridad']) ?>"
                         data-com-expira="<?= Security::e($av['fecha_expiracion']) ?>"
                         data-com-adjunto="<?= Security::e($adjUrl) ?>">
                        <div style="display: flex; justify-content: space-between; width: 100%; align-items: center; gap: 8px;">
                            <strong style="font-size: 13.5px; color: var(--text-dark);"><?= Security::e($av['titulo']) ?></strong>
                            <span class="badge <?= $av['prioridad'] === 'Alta' ? 'preformal' : 'autonomo' ?>"><?= Security::e($av['prioridad']) ?></span>
                        </div>
                        <p style="font-size: 12.5px; color: var(--text-muted); line-height: 1.45; margin: 0;"><?= Security::e($av['mensaje']) ?></p>

                        <?php if ($esImg): ?>
                            <img src="/comunicados/adjunto/<?= (int)$av['id'] ?>?inline=1"
                                 alt="<?= Security::e($av['titulo']) ?>"
                                 onclick="abrirModalComunicadoGeneral(this)"
                                 style="width: 100%; max-height: 180px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border); cursor: pointer;">
                        <?php endif; ?>

                        <div style="display: flex; justify-content: space-between; align-items: center; width: 100%; gap: 8px; flex-wrap: wrap;">
                            <small style="font-size: 11px; color: var(--text-muted);">Vigente hasta <?= Security::e($av['fecha_expiracion']) ?></small>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <?php if ($adjUrl !== '' && !$esImg): ?>
                                    <a href="/comunicados/adjunto/<?= (int)$av['id'] ?>" style="font-size: 12px; font-weight: 600; color: var(--blue); text-decoration: none;">Descargar adjunto</a>
                                <?php endif; ?>
                                <button type="button" class="btn-secondary" style="padding: 4px 10px; font-size: 11.5px;" onclick="abrirModalComunicadoGeneral(this)">Ver detalles</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require dirname(__DIR__) . '/partials/comunicado_modal.php'; ?>
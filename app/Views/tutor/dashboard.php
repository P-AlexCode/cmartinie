<?php
declare(strict_types=1);

use App\Core\Security;

$cicloNombre = $configColegio['ciclo_nombre'] ?? 'Ciclo Actual';
?>
<div class="content-pad">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <?php if ($hijoActivo === null): ?>
        <div class="card">
            <div class="empty-state">
                Tu cuenta familiar aún no tiene estudiantes vinculados. Acude a Coordinación Académica para vincular la matrícula de tu hijo(a).
            </div>
        </div>
    <?php else: ?>

        <div class="student-hero">
            <div class="student-hero-left">
                <div class="student-avatar">
                    <?php if (!empty($hijoActivo['foto_url'])): ?>
                        <img src="<?= Security::e($hijoActivo['foto_url']) ?>" alt="Foto del estudiante">
                    <?php else: ?>
                        <?= Security::e($hijoActivo['iniciales']) ?>
                    <?php endif; ?>
                </div>
                <div class="student-hero-info">
                    <h3>Estudiante: <?= Security::e($hijoActivo['nombre_completo']) ?></h3>
                    <p>
                        Matrícula: <?= Security::e($hijoActivo['matricula']) ?>
                        | <?= (int)$hijoActivo['semestre'] ?>° Semestre · Grupo <?= Security::e($hijoActivo['grupo_codigo']) ?>
                        | <?= number_format((int)$hijoActivo['xp_total']) ?> XP Acumulados
                    </p>
                    <div class="student-badges-row">
                        <span class="badge <?= $hijoActivo['al_corriente'] ? 'estrategico' : 'correcciones' ?>">
                            <?= $hijoActivo['al_corriente'] ? 'Al Corriente' : 'Requiere Seguimiento' ?>
                        </span>
                        <span class="badge resolutivo">
                            Nivel <?= (int)$hijoActivo['numero_nivel'] ?>: <?= Security::e($hijoActivo['nivel_titulo']) ?>
                        </span>
                        <span class="badge autonomo">
                            Ciclo Escolar: <?= Security::e($cicloNombre) ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="student-hero-right">
                <span class="switcher-label">Estudiante Supervisado</span>
                <form action="/tutor/dashboard" method="GET" style="margin: 0; width: 100%;">
                    <select class="student-switcher" name="hijo" onchange="this.form.submit()">
                        <?php foreach ($hijos as $h): ?>
                            <option value="<?= (int)$h['id'] ?>" <?= (int)$hijoActivo['id'] === (int)$h['id'] ? 'selected' : '' ?>>
                                Hijo(a): <?= Security::e($h['nombre_completo'] . ' (' . $h['matricula'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-top">Avance de Hitos ABP</div>
                <div class="kpi-value"><?= (int)$resumen['avance_pct'] ?>%</div>
                <div class="kpi-sub"><?= (int)$resumen['hitos_aprobados'] ?> de <?= (int)$resumen['total_hitos'] ?> fases acreditadas</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">Dominio Promedio</div>
                <div class="kpi-value" style="font-size: 24px;">
                    <?= $resumen['promedio'] !== null ? number_format((float)$resumen['promedio'], 1) . ' / 100' : 'Sin evaluar' ?>
                </div>
                <div><span class="badge <?= Security::e($domProm['class']) ?>"><?= Security::e($domProm['label']) ?></span></div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">Insignias y Constancia</div>
                <div class="kpi-value"><?= (int)$resumen['total_insignias'] ?></div>
                <div class="kpi-sub">Racha actual: <?= (int)$hijoActivo['racha_entregas_tiempo'] ?> entregas a tiempo</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">Por Confirmar de Enterado</div>
                <div class="kpi-value" style="color: <?= (int)$resumen['pendientes_confirmar'] > 0 ? 'var(--blue)' : 'var(--success)' ?>;">
                    <?= (int)$resumen['pendientes_confirmar'] ?>
                </div>
                <div class="kpi-sub">Evaluaciones docentes sin acuse familiar</div>
            </div>
        </div>

        <div class="grid-uneven">
            <div class="card">
                <div class="card-header">
                    <h3>Evaluaciones Recientes en Aula</h3>
                    <a href="/tutor/historial?hijo=<?= (int)$hijoActivo['id'] ?>" style="font-size: 13px; color: var(--blue); font-weight: 600; text-decoration: none;">
                        Ver historial completo &rarr;
                    </a>
                </div>

                <?php if (empty($recientes)): ?>
                    <div class="empty-state">Aún no se han registrado evaluaciones para este estudiante.</div>
                <?php else: ?>
                    <?php foreach ($recientes as $ev): ?>
                        <div class="eval-summary-item">
                            <div class="eval-summary-top">
                                <div>
                                    <h4>Fase <?= (int)$ev['hito_orden'] ?>: <?= Security::e($ev['hito_nombre']) ?></h4>
                                    <p>
                                        <?= Security::e($ev['proyecto_nombre']) ?> · <?= Security::e($ev['materia_nombre']) ?> (Gpo <?= Security::e($ev['grupo_codigo']) ?>)
                                        · <?= Security::e($ev['docente_nombre']) ?> · <?= Security::e($ev['fecha_legible']) ?>
                                    </p>
                                </div>
                                <span class="badge <?= Security::e($ev['dominio_class']) ?>">
                                    <?= Security::e($ev['dominio_label']) ?><?= (int)$ev['xp_otorgado'] > 0 ? ' (+' . (int)$ev['xp_otorgado'] . ' XP)' : '' ?>
                                </span>
                            </div>

                            <?php if (!empty($ev['retroalimentacion'])): ?>
                                <div class="teacher-feedback-note">"<?= Security::e($ev['retroalimentacion']) ?>"</div>
                            <?php endif; ?>

                            <div>
                                <?php if ((int)$ev['enterado_tutor'] === 1): ?>
                                    <span class="btn-action-outline confirmed">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        Enterado confirmado
                                    </span>
                                <?php else: ?>
                                    <form action="/tutor/confirmar-enterado" method="POST" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                        <input type="hidden" name="evaluacion_id" value="<?= (int)$ev['id'] ?>">
                                        <input type="hidden" name="redirect" value="/tutor/dashboard?hijo=<?= (int)$hijoActivo['id'] ?>">
                                        <button type="submit" class="btn-action-outline" style="color: var(--blue);">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            Confirmar de enterado al docente
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Avisos de Coordinación</h3>
                </div>

                <?php if (empty($avisos)): ?>
                    <div class="empty-state">No hay comunicados institucionales vigentes para este grupo.</div>
                <?php else: ?>
                    <?php foreach ($avisos as $av): ?>
                        <?php
                        $adjUrl = (string)($av['archivo_adjunto_url'] ?? '');
                        $esImg  = $adjUrl !== '' && preg_match('/\.(png|jpe?g|webp|gif)$/i', $adjUrl) === 1;
                        ?>
                        <div class="eval-summary-item"
                             data-com-id="<?= (int)$av['id'] ?>"
                             data-com-titulo="<?= Security::e($av['titulo']) ?>"
                             data-com-mensaje="<?= Security::e($av['mensaje']) ?>"
                             data-com-prioridad="<?= Security::e($av['prioridad']) ?>"
                             data-com-expira="<?= Security::e($av['fecha_expiracion']) ?>"
                             data-com-adjunto="<?= Security::e($adjUrl) ?>">
                            <div class="eval-summary-top">
                                <h4><?= Security::e($av['titulo']) ?></h4>
                                <span class="badge <?= $av['prioridad'] === 'Alta' ? 'preformal' : 'autonomo' ?>">
                                    <?= Security::e($av['prioridad']) ?>
                                </span>
                            </div>
                            <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5;"><?= Security::e($av['mensaje']) ?></p>

                            <?php if ($esImg): ?>
                                <img src="/comunicados/adjunto/<?= (int)$av['id'] ?>?inline=1"
                                     alt="<?= Security::e($av['titulo']) ?>"
                                     onclick="abrirModalComunicadoGeneral(this)"
                                     style="width: 100%; max-height: 190px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border); cursor: pointer; margin: 8px 0;">
                            <?php endif; ?>

                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 6px;">
                                <small style="font-size: 11.5px; color: var(--text-muted);">Vigente hasta <?= Security::e($av['fecha_expiracion']) ?></small>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <?php if ($adjUrl !== '' && !$esImg): ?>
                                        <a href="/comunicados/adjunto/<?= (int)$av['id'] ?>" style="font-size: 12px; font-weight: 600; color: var(--blue); text-decoration: none;">Descargar adjunto</a>
                                    <?php endif; ?>
                                    <button type="button" class="btn-action-outline" style="padding: 4px 10px; font-size: 11.5px;" onclick="abrirModalComunicadoGeneral(this)">Ver detalles</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/partials/comunicado_modal.php'; ?>
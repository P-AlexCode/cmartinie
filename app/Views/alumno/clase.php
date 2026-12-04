<?php
declare(strict_types=1);

use App\Core\Security;

$colorHero = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$clase['color_hex']) ? $clase['color_hex'] : '#0284C7';
$cicloNombre = $configColegio['ciclo_nombre'] ?? 'Ciclo Actual';
?>
<div class="content-pad" style="max-width: 1100px;">

    <div class="class-hero" style="background: linear-gradient(135deg, <?= Security::e($colorHero) ?>, #1E293B);">
        <div class="class-hero-info">
            <span class="hero-pill">Clave: <?= Security::e($clase['clave']) ?> | <?= (int)$clase['semestre'] ?>° Semestre - <?= Security::e($clase['carrera_nombre']) ?></span>
            <h3><?= Security::e($clase['nombre']) ?></h3>
            <p>Docente Titular: <?= Security::e($clase['docente_nombre']) ?> (<?= Security::e($clase['docente_correo']) ?>)</p>
        </div>
        <div class="class-hero-stats">
            <div class="hero-stat-box">
                <span>Último Dominio</span>
                <strong><?= Security::e($proyectoActivo ? $proyectoActivo['ultimo_dominio_label'] : 'Sin evaluar') ?></strong>
            </div>
            <div class="hero-stat-box">
                <span>Avance Hitos</span>
                <strong>
                    <?php if ($proyectoActivo): ?>
                        <?= (int)$proyectoActivo['avance_pct'] ?>% (<?= (int)$proyectoActivo['hitos_aprobados'] ?>/<?= (int)$proyectoActivo['total_hitos'] ?>)
                    <?php else: ?>
                        0% (0/0)
                    <?php endif; ?>
                </strong>
            </div>
            <div class="hero-stat-box">
                <span>XP en Proyecto</span>
                <strong>+<?= (int)($proyectoActivo['xp_ganado'] ?? 0) ?> XP</strong>
            </div>
        </div>
    </div>

    <?php if ($avisoClase !== null): ?>
        <div class="class-notice">
            <div class="class-notice-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            </div>
            <div class="class-notice-text">
                <h4>Aviso de Clase: <?= Security::e($avisoClase['titulo']) ?></h4>
                <p><?= Security::e($avisoClase['mensaje']) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($proyectos)): ?>
        <div class="card">
            <div class="empty-state">Esta clase todavía no tiene un proyecto transversal ABP vinculado.</div>
        </div>
    <?php else: ?>
        <div class="project-switcher-bar">
            <div class="switcher-label">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                Seleccionar Proyecto Transversal de la Materia:
            </div>
            <form action="/alumno/clase/<?= (int)$clase['id'] ?>" method="GET" style="margin: 0;">
                <select class="switcher-select" name="proyecto" onchange="this.form.submit()">
                    <?php foreach ($proyectos as $idx => $p): ?>
                        <?php
                        $sufijo = $p['estado'] === 'concluido'
                            ? ' (Concluido - ' . (int)$p['avance_pct'] . '%)'
                            : ' (En curso - ' . (int)$p['avance_pct'] . '%)';
                        ?>
                        <option value="<?= (int)$p['id'] ?>" <?= ($proyectoActivo && (int)$proyectoActivo['id'] === (int)$p['id']) ? 'selected' : '' ?>>
                            <?= Security::e($p['nombre'] . $sufijo) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($proyectoActivo !== null): ?>
            <?php $esConcluido = $proyectoActivo['estado'] === 'concluido'; ?>
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid var(--border); padding-bottom: 15px;">
                    <h3>Proyecto ABP: <?= Security::e($proyectoActivo['nombre']) ?></h3>
                    <span class="badge <?= $esConcluido ? 'completed' : 'in-review' ?>">
                        <?= $esConcluido ? 'Proyecto Concluido' : 'En curso' ?> · <?= Security::e($cicloNombre) ?>
                    </span>
                </div>

                <?php if (!empty($proyectoActivo['descripcion'])): ?>
                    <p style="font-size: 14px; color: var(--text-muted); line-height: 1.6;">
                        <?= Security::e($proyectoActivo['descripcion']) ?>
                    </p>
                <?php endif; ?>

                <div class="project-meta">
                    <div class="meta-item">
                        <span>Docente Evaluador</span>
                        <strong><?= Security::e($clase['docente_nombre']) ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Fecha de Inicio</span>
                        <strong><?= Security::e($proyectoActivo['fecha_inicio']) ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Entrega Final</span>
                        <strong><?= Security::e($proyectoActivo['fecha_fin']) ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Estado en Clase</span>
                        <strong style="color: <?= $proyectoActivo['tiene_corr'] ? 'var(--danger)' : 'var(--success-text)' ?>;">
                            <?= $proyectoActivo['tiene_corr'] ? 'Con observaciones por atender' : 'Al Corriente' ?>
                        </strong>
                    </div>
                </div>

                <div style="margin-top: 25px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-bottom: 5px;">
                        <span>Avance General</span>
                        <span><?= (int)$proyectoActivo['avance_pct'] ?>%</span>
                    </div>
                    <div class="progress-bg">
                        <div class="progress-fill" style="width: <?= (int)$proyectoActivo['avance_pct'] ?>%;"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="margin-bottom: 8px;">
                    <h3>Plan de Trabajo y Hitos<?= $esConcluido ? ' (Concluidos)' : '' ?></h3>
                </div>

                <?php if (empty($proyectoActivo['hitos'])): ?>
                    <div class="empty-state">Este proyecto aún no tiene hitos configurados.</div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($proyectoActivo['hitos'] as $h): ?>
                            <?php
                            $est = $h['estado'] ?? 'pendiente';
                            $dotClass = match ($est) {
                                'aprobada'         => 'completed',
                                'con_correcciones' => 'corrections',
                                'en_revision'      => 'in-progress',
                                default            => '',
                            };
                            ?>
                            <div class="timeline-item <?= $dotClass ?>">
                                <div class="timeline-dot"></div>
                                <div class="timeline-content">
                                    <div class="timeline-header">
                                        <div>
                                            <h4>Fase <?= (int)$h['orden'] ?>: <?= Security::e($h['nombre']) ?></h4>
                                            <div class="timeline-date">
                                                <?php if (!empty($h['evaluado_fmt'])): ?>
                                                    Evaluado en sesión: <?= Security::e($h['evaluado_fmt']) ?>
                                                <?php else: ?>
                                                    Fecha programada: <?= Security::e($h['fecha_limite']) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if ($est === 'aprobada'): ?>
                                            <span class="badge <?= Security::e($h['dominio_class']) ?>">
                                                <?= Security::e($h['dominio_label']) ?><?= (int)$h['xp_otorgado'] > 0 ? ' (+' . (int)$h['xp_otorgado'] . ' XP)' : '' ?>
                                            </span>
                                        <?php elseif ($est === 'con_correcciones'): ?>
                                            <span class="badge correcciones">Con correcciones (<?= Security::e($h['dominio_label']) ?>)</span>
                                        <?php else: ?>
                                            <span class="badge pending">Pendiente</span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($h['descripcion'])): ?>
                                        <p style="font-size: 13px; color: var(--text-muted); margin-top: 6px;"><?= Security::e($h['descripcion']) ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($h['retroalimentacion'])): ?>
                                        <div class="feedback-box" style="<?= $est === 'con_correcciones' ? 'border-left-color: var(--danger);' : '' ?>">
                                            <strong>Retroalimentación de <?= Security::e($clase['docente_nombre']) ?>:</strong>
                                            "<?= Security::e($h['retroalimentacion']) ?>"
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php
declare(strict_types=1);

use App\Core\Security;

$colorHero   = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$clase['color_hex']) ? $clase['color_hex'] : '#0284C7';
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
                <span>Avance en Clase</span>
                <strong>
                    <?php if ($proyectoActivo): ?>
                        <?= (int)$proyectoActivo['avance_pct'] ?>% (<?= (int)$proyectoActivo['hitos_aprobados'] ?>/<?= (int)$proyectoActivo['total_hitos'] ?>)
                    <?php else: ?>
                        0% (0/0)
                    <?php endif; ?>
                </strong>
            </div>
            <div class="hero-stat-box">
                <span>XP en Clase</span>
                <strong>+<?= (int)($proyectoActivo['xp_ganado'] ?? 0) ?> XP</strong>
            </div>
        </div>
    </div>

    <?php if ($avisoClase !== null): ?>
        <?php
        $adjAvisoUrl = (string)($avisoClase['archivo_adjunto_url'] ?? '');
        $esImgAviso  = $adjAvisoUrl !== '' && preg_match('/\.(png|jpe?g|webp|gif)$/i', $adjAvisoUrl) === 1;
        ?>
        <div class="class-notice"
             data-com-id="<?= (int)$avisoClase['id'] ?>"
             data-com-titulo="<?= Security::e($avisoClase['titulo']) ?>"
             data-com-mensaje="<?= Security::e($avisoClase['mensaje']) ?>"
             data-com-prioridad="<?= Security::e($avisoClase['prioridad'] ?? 'Normal') ?>"
             data-com-expira="<?= Security::e($avisoClase['fecha_expiracion'] ?? '') ?>"
             data-com-adjunto="<?= Security::e($adjAvisoUrl) ?>">
            <div class="class-notice-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            </div>
            <div class="class-notice-text" style="flex: 1;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; flex-wrap: wrap;">
                    <h4>Aviso de Clase: <?= Security::e($avisoClase['titulo']) ?></h4>
                    <button type="button" class="btn-action-outline" style="padding: 4px 10px; font-size: 11.5px;" onclick="abrirModalComunicadoGeneral(this)">Ver detalles</button>
                </div>
                <p><?= Security::e($avisoClase['mensaje']) ?></p>

                <?php if ($esImgAviso): ?>
                    <div style="margin-top: 10px;">
                        <img src="/comunicados/adjunto/<?= (int)$avisoClase['id'] ?>?inline=1"
                             alt="<?= Security::e($avisoClase['titulo']) ?>"
                             onclick="abrirModalComunicadoGeneral(this)"
                             style="max-width: 100%; max-height: 220px; border-radius: 10px; border: 1px solid var(--border); object-fit: cover; cursor: pointer; display: block;">
                    </div>
                <?php elseif ($adjAvisoUrl !== ''): ?>
                    <a href="/comunicados/adjunto/<?= (int)$avisoClase['id'] ?>" style="display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: var(--blue); text-decoration: none; margin-top: 6px;">
                        Descargar archivo adjunto
                    </a>
                <?php endif; ?>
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
                    <?php foreach ($proyectos as $p): ?>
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
            <?php
            $esConcluido  = $proyectoActivo['estado'] === 'concluido';
            $pesoTotClase = rtrim(rtrim(number_format((float)($proyectoActivo['peso_total_materia'] ?? 0), 2), '0'), '.');
            ?>
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid var(--border); padding-bottom: 15px;">
                    <h3>Proyecto ABP: <?= Security::e($proyectoActivo['nombre']) ?></h3>
                    <span class="badge <?= $esConcluido ? 'completed' : 'in-review' ?>">
                        <?= $esConcluido ? 'Proyecto Concluido' : 'En curso' ?> · <?= Security::e($cicloNombre) ?>
                    </span>
                </div>

                <?php if (!empty($proyectoActivo['descripcion'])): ?>
                    <p style="font-size: 14px; color: var(--text-muted); line-height: 1.6; margin-bottom: 8px;">
                        <?= Security::e($proyectoActivo['descripcion']) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($proyectoActivo['metas'])): ?>
                    <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin-bottom: 4px;">
                        <strong style="color: var(--text-dark);">Metas:</strong> <?= Security::e($proyectoActivo['metas']) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($proyectoActivo['productos_esperados'])): ?>
                    <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5;">
                        <strong style="color: var(--text-dark);">Productos esperados:</strong> <?= Security::e($proyectoActivo['productos_esperados']) ?>
                    </p>
                <?php endif; ?>

                <div class="project-meta">
                    <div class="meta-item">
                        <span>Docente Evaluador</span>
                        <strong><?= Security::e($clase['docente_nombre']) ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Aporte de esta Materia</span>
                        <strong><?= Security::e($pesoTotClase) ?>% del proyecto</strong>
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
                        <span>Avance Ponderado en esta Materia</span>
                        <span><?= (int)$proyectoActivo['avance_pct'] ?>%</span>
                    </div>
                    <div class="progress-bg">
                        <div class="progress-fill" style="width: <?= (int)$proyectoActivo['avance_pct'] ?>%;"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="margin-bottom: 8px;">
                    <h3>Hitos Evaluados en esta Materia<?= $esConcluido ? ' (Concluidos)' : '' ?></h3>
                    <a href="/alumno/proyectos" style="font-size: 13px; color: var(--blue); font-weight: 600; text-decoration: none;">Ver proyecto completo &rarr;</a>
                </div>

                <?php if (empty($proyectoActivo['hitos'])): ?>
                    <div class="empty-state">Esta materia no tiene hitos asignados en el proyecto seleccionado.</div>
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
                            $pesoEnMatFmt = rtrim(rtrim(number_format((float)($h['peso_en_materia'] ?? $h['peso_porcentual'] ?? 0), 2), '0'), '.');
                            $pesoTotHFmt  = rtrim(rtrim(number_format((float)($h['peso_porcentual'] ?? 0), 2), '0'), '.');
                            $compCon      = $h['compartido_con'] ?? [];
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
                                                · Valor en esta materia: <strong><?= Security::e($pesoEnMatFmt) ?>%</strong>
                                                <?php if (!empty($compCon)): ?>
                                                    (de <?= Security::e($pesoTotHFmt) ?>% total, compartido con <?= Security::e(implode(', ', $compCon)) ?>)
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if ($est === 'aprobada'): ?>
                                            <span class="badge <?= Security::e($h['dominio_class']) ?>">
                                                <?= Security::e($h['dominio_label']) ?><?= (int)$h['xp_otorgado'] > 0 ? ' (+' . (int)$h['xp_otorgado'] . ' XP)' : '' ?>
                                            </span>
                                        <?php elseif ($est === 'con_correcciones'): ?>
                                            <span class="badge correcciones">Con correcciones (<?= Security::e($h['dominio_label']) ?>)</span>
                                        <?php elseif ($est === 'en_revision'): ?>
                                            <span class="badge in-review">En revisión</span>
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

<?php require dirname(__DIR__) . '/partials/comunicado_modal.php'; ?>
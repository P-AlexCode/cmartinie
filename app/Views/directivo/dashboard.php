<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad">
    <div class="page-header">
        <div>
            <h3>¡Bienvenido de Nuevo!</h3>
            <p style="color: var(--blue); font-weight: 600;"><?= Security::e($fechaHoy) ?></p>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-header">
                Total Alumnos Inscritos
                <div class="kpi-icon" style="background: var(--blue-light); color: var(--blue);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
            </div>
            <div class="kpi-value"><?= (int)$resumen['total_alumnos'] ?></div>
            <div class="kpi-footer positive">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg>
                <span>+<?= (int)$resumen['alumnos_nuevos'] ?></span> matrículas en los últimos 30 días
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-header">
                Dominio Institucional Medio
                <div class="kpi-icon" style="background: var(--success-light); color: var(--success);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                </div>
            </div>
            <div class="kpi-value text-kpi">
                <?= Security::e($dominioMedio['label']) ?>
                <span style="font-size: 16px; color: var(--text-muted); font-weight: 500;">(<?= (int)$resumen['promedio_institucional'] ?>/100)</span>
            </div>
            <div class="kpi-footer positive">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg>
                <span><?= Security::e($configColegio['ciclo_nombre'] ?? 'Ciclo actual') ?></span>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-header">
                Proyectos ABP Activos
                <div class="kpi-icon" style="background: var(--purple-light); color: var(--purple);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                </div>
            </div>
            <div class="kpi-value"><?= (int)$resumen['proyectos_activos'] ?></div>
            <div class="kpi-footer">
                En curso en <?= (int)$resumen['total_carreras'] ?> carreras técnicas
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-header">
                Alerta Académica
                <div class="kpi-icon" style="background: var(--danger-light); color: var(--danger);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                </div>
            </div>
            <div class="kpi-value" style="color: var(--danger);"><?= (int)$resumen['alumnos_preformal'] ?></div>
            <div class="kpi-footer negative">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"></polyline><polyline points="17 18 23 18 23 12"></polyline></svg>
                <span>Alumnos Nivel Preformal</span>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-header">
                Participación en Salón
                <div class="kpi-icon" style="background: var(--blue-light); color: var(--blue);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                </div>
            </div>
            <div class="kpi-value">
                <?= (int)$resumen['participacion_total'] > 0 ? number_format((float)$resumen['participacion_promedio'], 1) . '/100' : 'Sin datos' ?>
            </div>
            <div class="kpi-footer positive">
                <span><?= (int)$resumen['participacion_total'] ?></span> evaluación(es) de colaboración en aula
            </div>
        </div>
    </div>

    <div class="dashboard-layout">

        <div style="display: flex; flex-direction: column; gap: 24px;">

            <div class="dash-card">
                <div class="dash-card-header">
                    <h4>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                        Progreso Global de Proyectos ABP (Semestre Actual)
                    </h4>
                </div>

                <div class="global-progress-section">
                    <div class="progress-header">
                        <span>Avance Promedio de Hitos</span>
                        <span style="color: var(--blue);"><?= (int)$resumen['porcentaje_avance'] ?>%</span>
                    </div>
                    <div class="main-progress-track">
                        <div class="main-progress-fill" style="width: 0%;" id="abpProgressBar" data-target="<?= (int)$resumen['porcentaje_avance'] ?>"></div>
                    </div>

                    <div class="progress-stats">
                        <div class="progress-stat-box">
                            <strong><?= (int)$resumen['hitos_completados'] ?></strong>
                            Hitos Completados
                        </div>
                        <div class="progress-stat-box">
                            <strong><?= (int)$resumen['hitos_pendientes'] ?></strong>
                            Hitos Pendientes
                        </div>
                        <div class="progress-stat-box">
                            <strong style="color: var(--danger);"><?= (int)$resumen['hitos_retrasados'] ?></strong>
                            Hitos Retrasados
                        </div>
                    </div>
                </div>
            </div>

            <div class="dash-card">
                <div class="dash-card-header">
                    <h4>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        Centro de Alertas y Tareas Pendientes
                    </h4>
                    <a href="/directivo/comunicados" style="font-size: 13px; color: var(--blue); font-weight: 600; text-decoration: none;">Crear Aviso</a>
                </div>

                <div class="alert-list">
                    <?php if (empty($resumen['alertas_dashboard'])): ?>
                        <div class="alert-item info">
                            <div class="alert-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                            </div>
                            <div class="alert-content">
                                <h5>Sin alertas activas</h5>
                                <p>No se han detectado hitos vencidos ni focos rojos estudiantiles en este momento.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($resumen['alertas_dashboard'] as $alerta): ?>
                            <?php $sev = in_array($alerta['severidad'], ['critical', 'warning', 'info'], true) ? $alerta['severidad'] : 'warning'; ?>
                            <div class="alert-item <?= Security::e($sev) ?>">
                                <div class="alert-icon">
                                    <?php if ($sev === 'critical'): ?>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                                    <?php else: ?>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                    <?php endif; ?>
                                </div>
                                <div class="alert-content">
                                    <h5><?= Security::e($alerta['titulo']) ?></h5>
                                    <p><?= Security::e($alerta['descripcion']) ?></p>
                                    <a href="<?= Security::e($alerta['url_accion'] ?: '/directivo/alertas') ?>" class="alert-action">
                                        Revisar detalle &rarr;
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div style="display: flex; flex-direction: column; gap: 24px;">
            <div class="dash-card">
                <div class="dash-card-header">
                    <h4>Mejor Desempeño por Materia</h4>
                </div>
                <table class="mini-table">
                    <thead>
                        <tr>
                            <th>Materia / Carrera</th>
                            <th style="text-align: right;">Dominio Promedio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topMaterias)): ?>
                            <tr>
                                <td colspan="2" class="empty-box" style="padding: 24px 0;">
                                    Aún no hay materias registradas en el ciclo actual.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topMaterias as $mat): ?>
                                <tr>
                                    <td>
                                        <div style="color: var(--text-dark); font-weight: 600; margin-bottom: 3px;"><?= Security::e($mat['nombre']) ?></div>
                                        <span class="career-pill" <?= $mat['es_tronco'] ? 'style="background: rgba(71, 85, 105, 0.1); color: var(--accent);"' : '' ?>>
                                            <?= Security::e($mat['carrera']) ?>
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <span class="perf-pill <?= Security::e($mat['dominio_class']) ?>"><?= Security::e($mat['dominio_label']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                <a href="/directivo/reportes?tab=materias" style="font-size: 13px; color: var(--blue); font-weight: 600; text-align: center; text-decoration: none; margin-top: 5px;">Ver reporte completo</a>
            </div>
        </div>
    </div>
</div>

<script>
    window.addEventListener('load', () => {
        const bar = document.getElementById('abpProgressBar');
        if (bar) {
            const target = bar.getAttribute('data-target') || '0';
            setTimeout(() => {
                bar.style.width = target + '%';
            }, 250);
        }
    });
</script>
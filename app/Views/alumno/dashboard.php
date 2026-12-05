<?php
declare(strict_types=1);

use App\Core\AguilaAvatar;
use App\Core\Security;

$sig         = $perfil['siguiente_nivel'] ?? null;
$etapaAg     = $estadoAguila['etapa'];
$eclosionado = (bool)$etapaAg['eclosionado'];
$nombreCorto = trim(explode(' ', (string)($_SESSION['usuario']['nombre_completo'] ?? 'Estudiante'))[0]);

$hora = (int)date('G');
$saludoHora = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

if (!$eclosionado) {
    $faltanEcl = max(0, 300 - (int)$estadoAguila['xp_total']);
    $mensajeAguila = "{$saludoHora}, {$nombreCorto}. Tu huevo de águila está tomando fuerza: te faltan {$faltanEcl} XP para que eclosione.";
} elseif (!empty($tareasUrgentes)) {
    $primera = $tareasUrgentes[0];
    $mensajeAguila = $primera['estado'] === 'con_correcciones'
        ? "{$saludoHora}, {$nombreCorto}. Tienes correcciones pendientes en {$primera['hito_nombre']} ({$primera['materia_nombre']}). ¡Vamos a superarlas!"
        : "{$saludoHora}, {$nombreCorto}. Tu próxima entrega es {$primera['hito_nombre']} en {$primera['materia_nombre']}. ¡Mucho éxito hoy!";
} else {
    $mensajeAguila = "{$saludoHora}, {$nombreCorto}. ¡Excelente ritmo! Estás al día con tus proyectos transversales ABP.";
}
?>
<div class="content-pad">

    <!-- BIENVENIDA CON EL AGUILA ANIMADA -->
    <div class="card eagle-welcome-card">
        <div class="eagle-dash-visual" id="dashEagleStage" tabindex="-1">
            <?= AguilaAvatar::renderSvg($estadoAguila['especie'], (int)$estadoAguila['xp_total'], $estadoAguila['equipo'], 136, true) ?>
        </div>
        <div class="eagle-welcome-body">
            <div class="eagle-speech-bubble" id="dashEagleBubble">
                <?= Security::e($mensajeAguila) ?>
            </div>
            <div class="eagle-welcome-footer">
                <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                    <span class="badge <?= $eclosionado ? 'completed' : 'resolutivo' ?>">
                        <?= Security::e($etapaAg['nombre']) ?>
                    </span>
                    <span class="badge" style="background: var(--warning-light); color: var(--warning-text);">
                        Nivel <?= (int)$perfil['numero_nivel'] ?>: <?= Security::e($perfil['nivel_titulo']) ?>
                    </span>
                    <?php if ((int)$pendientesTraje > 0): ?>
                        <span class="badge in-review"><?= (int)$pendientesTraje ?> traje(s) por elegir</span>
                    <?php endif; ?>
                </div>
                <a href="/alumno/personaje" class="btn-action-outline" style="padding: 8px 14px; font-size: 12.5px;">
                    Personalizar mi Águila &rarr;
                </a>
            </div>
        </div>
    </div>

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

    <!-- TAREAS Y HITOS MAS URGENTES -->
    <div class="card">
        <div class="card-header">
            <h3>Hitos y Entregas Prioritarias</h3>
            <a href="/alumno/proyectos" style="font-size: 13px; color: var(--blue); font-weight: 600; text-decoration: none;">Ver cronograma completo &rarr;</a>
        </div>

        <?php if (empty($tareasUrgentes)): ?>
            <div class="empty-state" style="padding: 20px 10px;">
                No tienes hitos pendientes ni correcciones abiertas en este momento.
            </div>
        <?php else: ?>
            <?php foreach ($tareasUrgentes as $t): ?>
                <?php
                $dias = (int)$t['dias_restantes'];
                if ($t['estado'] === 'con_correcciones') {
                    $tagTexto = 'Con correcciones';
                    $tagStyle = 'background: var(--danger-light); color: var(--danger-text);';
                } elseif ($dias < 0) {
                    $tagTexto = 'Vencido hace ' . abs($dias) . ' día(s)';
                    $tagStyle = 'background: var(--danger-light); color: var(--danger-text);';
                } elseif ($dias === 0) {
                    $tagTexto = 'Vence hoy';
                    $tagStyle = 'background: var(--warning-light); color: var(--warning-text);';
                } elseif ($dias <= 3) {
                    $tagTexto = 'Vence en ' . $dias . ' día(s)';
                    $tagStyle = 'background: var(--warning-light); color: var(--warning-text);';
                } else {
                    $tagTexto = 'Límite: ' . $t['fecha_limite'];
                    $tagStyle = 'background: var(--blue-light); color: var(--blue-text);';
                }
                ?>
                <div class="list-item">
                    <div>
                        <h4 style="font-size: 14px; color: var(--text-dark);">
                            <a href="/alumno/clase/<?= (int)$t['materia_grupo_id'] ?>?proyecto=<?= (int)$t['proyecto_id'] ?>" style="color: inherit; text-decoration: none;">
                                Fase <?= (int)$t['hito_orden'] ?>: <?= Security::e($t['hito_nombre']) ?>
                            </a>
                        </h4>
                        <small style="color: var(--text-muted);">
                            <?= Security::e($t['materia_nombre']) ?> (Gpo <?= Security::e($t['grupo_codigo']) ?>) · <?= Security::e($t['proyecto_nombre']) ?>
                        </small>
                    </div>
                    <span class="badge" style="<?= $tagStyle ?>"><?= Security::e($tagTexto) ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($equiposAlumno)): ?>
        <div class="card">
            <div class="card-header">
                <h3>Mis Equipos de Trabajo (Progreso Personal vs. Equipo)</h3>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px;">
                <?php foreach ($equiposAlumno as $eq): ?>
                    <div style="padding: 16px; border-radius: 16px; background: var(--bg-body); border: 1px solid var(--border);">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px;">
                            <strong style="font-size: 14.5px; color: var(--text-dark);"><?= Security::e($eq['equipo_nombre']) ?></strong>
                            <?php if ((int)$eq['es_lider'] === 1): ?>
                                <span class="badge resolutivo">Líder de equipo</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px;">
                            <?= Security::e($eq['materia_nombre'] . ' (Gpo ' . $eq['grupo_codigo'] . ') · ' . $eq['proyecto_nombre']) ?>
                        </div>

                        <div style="font-size: 12px; font-weight: 600; display: flex; justify-content: space-between; margin-bottom: 4px;">
                            <span>Tu avance personal</span>
                            <span><?= (int)$eq['avance_personal'] ?>%</span>
                        </div>
                        <div class="progress-bg" style="margin: 0 0 10px 0; height: 7px;">
                            <div class="progress-fill" style="width: <?= (int)$eq['avance_personal'] ?>%; background: var(--blue);"></div>
                        </div>

                        <div style="font-size: 12px; font-weight: 600; display: flex; justify-content: space-between; margin-bottom: 4px;">
                            <span>Avance global del equipo</span>
                            <span><?= (int)$eq['avance_equipo'] ?>%</span>
                        </div>
                        <div class="progress-bg" style="margin: 0 0 12px 0; height: 7px;">
                            <div class="progress-fill" style="width: <?= (int)$eq['avance_equipo'] ?>%; background: var(--success);"></div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                            <?php foreach ($eq['miembros'] as $m): ?>
                                <span class="badge" style="font-size: 11px;">
                                    <?= Security::e($m['nombre_completo']) ?><?= (int)$m['es_lider'] === 1 ? ' (Líder)' : '' ?> · <?= (int)$m['avance_pct'] ?>%
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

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

            <?php $clasesConProyecto = array_filter($clases, fn($c) => !empty($c['proyecto_nombre'])); ?>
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

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const dashEagle = document.getElementById('dashEagleStage');
        if (!dashEagle) return;

        const saludar = () => {
            dashEagle.classList.remove('is-happy');
            void dashEagle.offsetWidth;
            dashEagle.classList.add('is-happy');
        };

        const bubble = document.getElementById('dashEagleBubble');
        if (bubble) {
            const h = new Date().getHours();
            const saludoLocal = h < 12 ? 'Buenos días' : (h < 19 ? 'Buenas tardes' : 'Buenas noches');
            bubble.textContent = bubble.textContent.replace(/^(Buenos días|Buenas tardes|Buenas noches)/, saludoLocal);
        }

        // Saludo automatico cada vez que entra al dashboard
        setTimeout(saludar, 350);
        dashEagle.addEventListener('click', saludar);
    });
</script>
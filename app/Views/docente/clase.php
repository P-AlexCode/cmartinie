<?php
declare(strict_types=1);

use App\Core\Security;

$colorHero = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$clase['color_hex']) ? $clase['color_hex'] : '#0284C7';
?>
<div class="content-pad">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <div class="class-hero" style="background: linear-gradient(135deg, <?= Security::e($colorHero) ?>, #1E293B);">
        <div>
            <span class="hero-pill">Clave: <?= Security::e($clase['clave']) ?> | <?= (int)$clase['semestre'] ?>° Semestre - <?= Security::e($clase['carrera_nombre']) ?></span>
            <h3><?= Security::e($clase['nombre']) ?> · Grupo <?= Security::e($clase['grupo_codigo']) ?></h3>
            <p>Evaluación socioformativa presencial en aula y seguimiento de hitos ABP</p>
        </div>
        <div class="class-hero-stats">
            <div class="hero-stat-box">
                <span>Inscritos</span>
                <strong><?= (int)$totalInscritos ?> alumnos</strong>
            </div>
            <div class="hero-stat-box">
                <span>Aprobados (Hito)</span>
                <strong><?= (int)$aprobados ?> / <?= (int)$totalInscritos ?> (<?= (int)$avanceHito ?>%)</strong>
            </div>
            <div class="hero-stat-box">
                <span>Pendientes</span>
                <strong><?= (int)$pendientes ?></strong>
            </div>
        </div>
    </div>

    <?php if (!empty($avisoClase)): ?>
        <div class="class-notice">
            <div class="class-notice-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            </div>
            <div class="class-notice-text">
                <h4><?= Security::e($avisoClase['titulo']) ?></h4>
                <p><?= Security::e($avisoClase['mensaje']) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($proyectos)): ?>
        <div class="card">
            <div class="empty-box">
                Esta materia aún no tiene un proyecto transversal ABP vinculado. Solicita a Coordinación Académica vincular uno desde Materias y Grupos.
            </div>
        </div>
    <?php else: ?>
        <div class="selector-bar">
            <div style="font-size: 14px; font-weight: 700; color: var(--text-dark);">
                Proyecto Transversal ABP:
                <?php if ($proyectoActivo !== null): ?>
                    <span style="color: var(--blue);"><?= Security::e($proyectoActivo['nombre']) ?></span>
                <?php endif; ?>
            </div>
            <form action="/docente/clase/<?= (int)$clase['id'] ?>" method="GET" style="margin: 0; min-width: 280px;">
                <select name="proyecto" class="form-input" onchange="this.form.submit()">
                    <?php foreach ($proyectos as $pr): ?>
                        <option value="<?= (int)$pr['id'] ?>" <?= ($proyectoActivo && (int)$proyectoActivo['id'] === (int)$pr['id']) ? 'selected' : '' ?>>
                            <?= Security::e($pr['nombre'] . ' (' . ($pr['estado'] === 'concluido' ? 'Concluido' : 'En curso') . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if (empty($hitos)): ?>
            <div class="card">
                <div class="empty-box">El proyecto seleccionado no tiene hitos configurados.</div>
            </div>
        <?php else: ?>
            <div class="hito-tabs">
                <?php foreach ($hitos as $h): ?>
                    <?php $activoH = $hitoActivo && (int)$hitoActivo['id'] === (int)$h['id']; ?>
                    <a href="/docente/clase/<?= (int)$clase['id'] ?>?proyecto=<?= (int)$proyectoActivo['id'] ?>&hito=<?= (int)$h['id'] ?>"
                       class="hito-tab <?= $activoH ? 'active' : '' ?>">
                        <span>Hito <?= (int)$h['orden'] ?>: <?= Security::e($h['nombre']) ?></span>
                        <small>Límite: <?= Security::e($h['fecha_limite']) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Lista de Evaluación: <?= Security::e($hitoActivo['nombre']) ?></h3>
                        <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">
                            Fecha límite: <?= Security::e($hitoActivo['fecha_limite']) ?> · Haz clic en Evaluar para registrar nivel socioformativo y retroalimentación.
                        </p>
                    </div>
                    <div class="search-bar">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="text" class="form-input" id="buscarAlumnoClase" placeholder="Buscar alumno o matrícula...">
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table class="doc-table" id="tablaAlumnosClase">
                        <thead>
                            <tr>
                                <th>Matrícula</th>
                                <th>Estudiante</th>
                                <th>Estado</th>
                                <th>Nivel de Dominio</th>
                                <th>Última Revisión</th>
                                <th>Tutor</th>
                                <th style="text-align: right;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($alumnos)): ?>
                                <tr>
                                    <td colspan="7" class="empty-box">No hay alumnos inscritos en este grupo todavía.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($alumnos as $al): ?>
                                    <?php
                                    $estadoLabel = match ($al['estado']) {
                                        'aprobada'         => 'Aprobada',
                                        'con_correcciones' => 'Con correcciones',
                                        'en_revision'      => 'En revisión',
                                        default            => 'Pendiente',
                                    };
                                    $estadoClass = match ($al['estado']) {
                                        'aprobada'         => 'estrategico',
                                        'con_correcciones' => 'correcciones',
                                        'en_revision'      => 'autonomo',
                                        default            => 'pendiente',
                                    };
                                    ?>
                                    <tr data-alumno-id="<?= (int)$al['alumno_id'] ?>"
                                        data-nombre="<?= Security::e($al['nombre_completo']) ?>"
                                        data-matricula="<?= Security::e($al['matricula']) ?>"
                                        data-nivel="<?= Security::e($al['nivel_dominio'] ?? 'Resolutivo') ?>"
                                        data-estado="<?= Security::e($al['estado'] === 'con_correcciones' ? 'con_correcciones' : 'aprobada') ?>"
                                        data-tiempo="<?= $al['entregado_a_tiempo'] !== null ? (int)$al['entregado_a_tiempo'] : 1 ?>"
                                        data-retro="<?= Security::e($al['retroalimentacion'] ?? '') ?>">
                                        <td><strong><?= Security::e($al['matricula']) ?></strong></td>
                                        <td>
                                            <div style="font-weight: 600;"><?= Security::e($al['nombre_completo']) ?></div>
                                            <small style="color: var(--text-muted);">Nivel <?= (int)$al['numero_nivel'] ?> (<?= number_format((int)$al['xp_total']) ?> XP)</small>
                                        </td>
                                        <td><span class="badge <?= $estadoClass ?>"><?= Security::e($estadoLabel) ?></span></td>
                                        <td>
                                            <span class="badge <?= Security::e($al['dominio_class']) ?>"><?= Security::e($al['dominio_label']) ?></span>
                                            <?php if ((int)$al['xp_otorgado'] > 0): ?>
                                                <small style="display: block; font-size: 11px; color: var(--text-muted); margin-top: 3px;">+<?= (int)$al['xp_otorgado'] ?> XP</small>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size: 12.5px; color: var(--text-muted);"><?= Security::e($al['fecha_legible']) ?></td>
                                        <td>
                                            <?php if ($al['evaluacion_id'] === null): ?>
                                                <span style="font-size: 12px; color: var(--text-muted);">—</span>
                                            <?php elseif ((int)$al['enterado_tutor'] === 1): ?>
                                                <span class="tutor-ack">Enterado</span>
                                            <?php else: ?>
                                                <span class="tutor-ack pending">Sin confirmar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right;">
                                            <button type="button" class="btn-primary" onclick="abrirModalEvaluacion(this)">
                                                <?= $al['evaluacion_id'] !== null ? 'Editar evaluación' : 'Evaluar en aula' ?>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if (!empty($proyectoActivo) && !empty($hitoActivo)): ?>
<div class="modal-overlay" id="evalModal">
    <form class="modal-card" action="/docente/evaluar" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="materia_grupo_id" value="<?= (int)$clase['id'] ?>">
        <input type="hidden" name="proyecto_id" value="<?= (int)$proyectoActivo['id'] ?>">
        <input type="hidden" name="hito_id" value="<?= (int)$hitoActivo['id'] ?>">
        <input type="hidden" name="alumno_id" id="evalAlumnoId">

        <div class="modal-header">
            <div>
                <h4>Evaluación Socioformativa en Aula</h4>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 3px;" id="evalSubtitulo"></p>
            </div>
            <button type="button" class="icon-btn" onclick="cerrarModalEvaluacion()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="modal-body">
            <div style="background: var(--bg-body); border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; font-size: 13px;">
                <strong>Hito:</strong> <?= Security::e($hitoActivo['nombre']) ?>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Proyecto: <?= Security::e($proyectoActivo['nombre']) ?></div>
            </div>

            <div class="form-group">
                <label for="evalNivel">Nivel de Dominio Socioformativo *</label>
                <select class="form-input" name="nivel_dominio" id="evalNivel" onchange="ajustarEstadoPorNivel()" required>
                    <option value="Estrategico">Estratégico (100 pts · +250 XP)</option>
                    <option value="Autonomo">Autónomo (90 pts · +200 XP)</option>
                    <option value="Resolutivo" selected>Resolutivo (80 pts · +150 XP)</option>
                    <option value="Receptivo">Receptivo (70 pts · +100 XP)</option>
                    <option value="Preformal">Preformal (50 pts · Requiere corrección / Alerta)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="evalEstado">Dictamen de Revisión *</label>
                <select class="form-input" name="estado" id="evalEstado" required>
                    <option value="aprobada">Aprobada (Acredita el hito y otorga XP)</option>
                    <option value="con_correcciones">Con correcciones (Solicita mejoras en aula)</option>
                </select>
            </div>

            <div class="form-group">
                <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 500;">
                    <input type="checkbox" name="entregado_a_tiempo" id="evalATiempo" value="1" checked>
                    Presentado a tiempo en la fecha programada (cuenta para racha e insignias)
                </label>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="evalRetro">Retroalimentación Docente *</label>
                <textarea class="form-textarea" name="retroalimentacion" id="evalRetro" placeholder="Escribe observaciones concretas sobre el desempeño del estudiante durante la revisión en aula..." required></textarea>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEvaluacion()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Evaluación</button>
        </div>
    </form>
</div>
<?php endif; ?>

<script>
    const buscarInput = document.getElementById('buscarAlumnoClase');
    if (buscarInput) {
        buscarInput.addEventListener('input', () => {
            const q = buscarInput.value.toLowerCase().trim();
            document.querySelectorAll('#tablaAlumnosClase tbody tr').forEach((tr) => {
                if (!tr.hasAttribute('data-alumno-id')) return;
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }

    function abrirModalEvaluacion(btn) {
        const tr = btn.closest('tr');
        document.getElementById('evalAlumnoId').value = tr.getAttribute('data-alumno-id');
        document.getElementById('evalSubtitulo').textContent =
            `${tr.getAttribute('data-nombre')} (${tr.getAttribute('data-matricula')})`;
        document.getElementById('evalNivel').value    = tr.getAttribute('data-nivel') || 'Resolutivo';
        document.getElementById('evalEstado').value   = tr.getAttribute('data-estado') || 'aprobada';
        document.getElementById('evalATiempo').checked = tr.getAttribute('data-tiempo') === '1';
        document.getElementById('evalRetro').value    = tr.getAttribute('data-retro') || '';

        ajustarEstadoPorNivel();
        document.getElementById('evalModal').classList.add('active');
    }

    function cerrarModalEvaluacion() {
        document.getElementById('evalModal').classList.remove('active');
    }

    function ajustarEstadoPorNivel() {
        const nivel  = document.getElementById('evalNivel').value;
        const estado = document.getElementById('evalEstado');
        if (nivel === 'Preformal') {
            estado.value = 'con_correcciones';
        }
    }
</script>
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
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            </div>
            <div class="class-notice-text" style="flex: 1;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; flex-wrap: wrap;">
                    <h4><?= Security::e($avisoClase['titulo']) ?></h4>
                    <button type="button" class="btn-secondary" style="padding: 4px 10px; font-size: 11.5px;" onclick="abrirModalComunicadoGeneral(this)">Ver detalles</button>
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
            <div class="empty-box">
                Esta materia aún no tiene un proyecto transversal ABP vinculado. Solicita a Coordinación Académica vincular uno desde Proyectos Transversales o Materias y Grupos.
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

        <?php
        $docenteSesionId = (int)($_SESSION['usuario']['id'] ?? 0);
        $tipoAprobAct    = $proyectoActivo['tipo_aprobacion'] ?? 'individual_por_docente';
        $puedeAprobar    = $proyectoActivo === null
            || $tipoAprobAct !== 'docente_lider'
            || (int)($proyectoActivo['docente_responsable_id'] ?? 0) === $docenteSesionId;
        ?>
        <?php if ($proyectoActivo !== null && (!empty($proyectoActivo['metas']) || !empty($proyectoActivo['productos_esperados']) || !$puedeAprobar)): ?>
            <div class="card" style="padding: 18px 22px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px;">
                    <strong style="font-size: 13.5px; color: var(--text-dark);">Planificación del Proyecto Transversal</strong>
                    <span class="badge <?= $puedeAprobar ? 'autonomo' : 'resolutivo' ?>">
                        <?= $tipoAprobAct === 'individual_por_docente'
                            ? 'Aprobación individual por docente'
                            : 'Aprobación final por Líder: ' . Security::e($proyectoActivo['lider_nombre'] ?? '') ?>
                    </span>
                </div>
                <?php if (!empty($proyectoActivo['metas'])): ?>
                    <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 6px;"><strong>Metas:</strong> <?= Security::e($proyectoActivo['metas']) ?></p>
                <?php endif; ?>
                <?php if (!empty($proyectoActivo['productos_esperados'])): ?>
                    <p style="font-size: 13px; color: var(--text-muted);"><strong>Productos esperados:</strong> <?= Security::e($proyectoActivo['productos_esperados']) ?></p>
                <?php endif; ?>
                <?php if (!$puedeAprobar): ?>
                    <p style="font-size: 12.5px; color: var(--warning-text); margin-top: 8px; font-weight: 600;">
                        Tu rol en este proyecto es colaborador: puedes registrar seguimiento en estado "En revisión" o "Con correcciones"; la aprobación final la emite el docente líder.
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($hitos)): ?>
            <div class="card">
                <div class="empty-box">Esta materia no tiene hitos asignados en el proyecto transversal seleccionado.</div>
            </div>
        <?php else: ?>
            <div class="hito-tabs">
                <?php foreach ($hitos as $h): ?>
                    <?php
                    $activoH   = $hitoActivo && (int)$hitoActivo['id'] === (int)$h['id'];
                    $pesoMat   = (float)($h['peso_en_materia'] ?? $h['peso_porcentual'] ?? 0);
                    $numMats   = (int)($h['total_materias_hito'] ?? 1);
                    $pesoLabel = rtrim(rtrim(number_format($pesoMat, 2), '0'), '.') . '%';
                    ?>
                    <a href="/docente/clase/<?= (int)$clase['id'] ?>?proyecto=<?= (int)$proyectoActivo['id'] ?>&hito=<?= (int)$h['id'] ?>"
                       class="hito-tab <?= $activoH ? 'active' : '' ?>">
                        <span>Hito <?= (int)$h['orden'] ?>: <?= Security::e($h['nombre']) ?></span>
                        <small>
                            Límite: <?= Security::e($h['fecha_limite']) ?> · Valor en tu materia: <?= Security::e($pesoLabel) ?><?= $numMats > 1 ? " (compartido entre {$numMats})" : '' ?>
                        </small>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php
            $pesoActivo = (float)($hitoActivo['peso_en_materia'] ?? $hitoActivo['peso_porcentual'] ?? 0);
            $pesoTotalH = (float)($hitoActivo['peso_porcentual'] ?? $pesoActivo);
            $compCon    = $hitoActivo['compartido_con'] ?? [];
            $xpEnMat    = (int)($hitoActivo['xp_en_materia'] ?? $hitoActivo['xp_base'] ?? 100);
            $xpEst      = (int)round($xpEnMat * 1.25);
            $xpAut      = (int)round($xpEnMat * 1.00);
            $xpRes      = (int)round($xpEnMat * 0.75);
            $xpRec      = (int)round($xpEnMat * 0.50);
            ?>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Lista de Evaluación: <?= Security::e($hitoActivo['nombre']) ?></h3>
                        <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">
                            Fecha límite: <?= Security::e($hitoActivo['fecha_limite']) ?>
                            · Tu materia evalúa <strong><?= Security::e(rtrim(rtrim(number_format($pesoActivo, 2), '0'), '.')) ?>%</strong>
                            <?php if (!empty($compCon)): ?>
                                (de <?= Security::e(rtrim(rtrim(number_format($pesoTotalH, 2), '0'), '.')) ?>% total, compartido con: <?= Security::e(implode(', ', $compCon)) ?>)
                            <?php endif; ?>
                            · XP base de esta parte: <?= $xpEnMat ?> XP.
                        </p>
                        <?php if (!empty($hitoActivo['descripcion'])): ?>
                            <p style="font-size: 12.5px; color: var(--text-dark); margin-top: 6px;">
                                <strong>Entregable / Descripción:</strong> <?= Security::e($hitoActivo['descripcion']) ?>
                            </p>
                        <?php endif; ?>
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
                                        data-estado="<?= Security::e(in_array($al['estado'], ['aprobada', 'con_correcciones', 'en_revision'], true) ? $al['estado'] : ($puedeAprobar ? 'aprobada' : 'en_revision')) ?>"
                                        data-tiempo="<?= $al['entregado_a_tiempo'] !== null ? (int)$al['entregado_a_tiempo'] : 1 ?>"
                                        data-retro="<?= Security::e($al['retroalimentacion'] ?? '') ?>">
                                        <td><strong><?= Security::e($al['matricula']) ?></strong></td>
                                        <td>
                                            <a href="/perfil/alumno/<?= (int)$al['alumno_id'] ?>"
                                               style="font-weight: 600; color: var(--text-dark); text-decoration: none;"
                                               title="Ver perfil público del estudiante">
                                                <?= Security::e($al['nombre_completo']) ?>
                                            </a>
                                            <small style="display: block; color: var(--text-muted);">Nivel <?= (int)$al['numero_nivel'] ?> (<?= number_format((int)$al['xp_total']) ?> XP)</small>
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
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                    Proyecto: <?= Security::e($proyectoActivo['nombre']) ?>
                    · Peso en tu materia: <?= Security::e(rtrim(rtrim(number_format($pesoActivo, 2), '0'), '.')) ?>%
                </div>
            </div>

            <?php if (!empty($rubricasActivas)): ?>
                <div class="form-group">
                    <label for="evalRubricaSelect">Aplicar Rúbrica Analítica (Opcional)</label>
                    <select class="form-input" id="evalRubricaSelect" onchange="renderizarCriteriosRubricaModal()">
                        <option value="">Evaluación directa por nivel socioformativo</option>
                        <?php foreach ($rubricasActivas as $r): ?>
                            <option value="<?= (int)$r['id'] ?>"><?= Security::e($r['titulo']) ?> (<?= count($r['criterios']) ?> criterios)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="evalRubricaBox" style="display: none; padding: 12px; border-radius: 12px; background: var(--bg-body); border: 1px solid var(--border); margin-bottom: 14px;">
                    <div id="evalRubricaCriterios" style="display: flex; flex-direction: column; gap: 10px;"></div>
                    <div id="evalRubricaResumen" style="margin-top: 10px; padding-top: 8px; border-top: 1px dashed var(--border); font-size: 12.5px; font-weight: 700; color: var(--blue);"></div>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="evalNivel">Nivel de Dominio Socioformativo *</label>
                <select class="form-input" name="nivel_dominio" id="evalNivel" onchange="ajustarEstadoPorNivel()" required>
                    <option value="Estrategico">Estratégico (100 pts · +<?= $xpEst ?> XP)</option>
                    <option value="Autonomo">Autónomo (90 pts · +<?= $xpAut ?> XP)</option>
                    <option value="Resolutivo" selected>Resolutivo (80 pts · +<?= $xpRes ?> XP)</option>
                    <option value="Receptivo">Receptivo (70 pts · +<?= $xpRec ?> XP)</option>
                    <option value="Preformal">Preformal (50 pts · Requiere corrección / Alerta)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="evalEstado">Dictamen de Revisión *</label>
                <select class="form-input" name="estado" id="evalEstado" required>
                    <?php if ($puedeAprobar): ?>
                        <option value="aprobada">Aprobada (Acredita el hito y otorga XP)</option>
                    <?php endif; ?>
                    <option value="en_revision">En revisión (Seguimiento parcial en aula)</option>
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

<?php require dirname(__DIR__) . '/partials/comunicado_modal.php'; ?>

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
        const rs = document.getElementById('evalRubricaSelect');
        if (rs) {
            rs.value = '';
            renderizarCriteriosRubricaModal();
        }
        document.getElementById('evalAlumnoId').value        = tr.getAttribute('data-alumno-id');
        document.getElementById('evalSubtitulo').textContent = `${tr.getAttribute('data-nombre')} (${tr.getAttribute('data-matricula')})`;
        document.getElementById('evalNivel').value           = tr.getAttribute('data-nivel') || 'Resolutivo';
        document.getElementById('evalEstado').value          = tr.getAttribute('data-estado') || 'aprobada';
        document.getElementById('evalATiempo').checked       = tr.getAttribute('data-tiempo') === '1';
        document.getElementById('evalRetro').value           = tr.getAttribute('data-retro') || '';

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

    const RUBRICAS_ACT = <?= json_encode($rubricasActivas ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function renderizarCriteriosRubricaModal() {
        const sel  = document.getElementById('evalRubricaSelect');
        const box  = document.getElementById('evalRubricaBox');
        const cont = document.getElementById('evalRubricaCriterios');
        if (!sel || !box || !cont) return;

        const rid = parseInt(sel.value, 10) || 0;
        cont.innerHTML = '';
        if (rid === 0) {
            box.style.display = 'none';
            return;
        }

        const rub = RUBRICAS_ACT.find((r) => Number(r.id) === rid);
        if (!rub || !rub.criterios.length) {
            box.style.display = 'none';
            return;
        }

        rub.criterios.forEach((c) => {
            const wrap = document.createElement('div');
            const lbl  = document.createElement('label');
            lbl.style.cssText = 'display:block;font-size:12px;font-weight:700;margin-bottom:4px;';
            lbl.textContent = `${c.nombre} (${c.peso_porcentual}%)`;

            const s = document.createElement('select');
            s.name = `criterios_niveles[${c.id}]`;
            s.className = 'form-input rubrica-modal-select';
            s.dataset.peso = String(c.peso_porcentual);
            s.style.cssText = 'font-size:12.5px;padding:7px 10px;';

            c.niveles.forEach((nv) => {
                const opt = document.createElement('option');
                opt.value = String(nv.id);
                opt.dataset.pts = String(nv.puntaje_base);
                opt.textContent = `${nv.nivel_dominio} (${nv.puntaje_base} pts) — ${nv.descriptor}`;
                if (nv.nivel_dominio === 'Resolutivo') opt.selected = true;
                s.appendChild(opt);
            });

            s.addEventListener('change', calcularResultadoRubricaModal);
            wrap.appendChild(lbl);
            wrap.appendChild(s);
            cont.appendChild(wrap);
        });

        box.style.display = 'block';
        calcularResultadoRubricaModal();
    }

    function calcularResultadoRubricaModal() {
        let suma  = 0;
        let pesos = 0;
        document.querySelectorAll('.rubrica-modal-select').forEach((s) => {
            const opt  = s.options[s.selectedIndex];
            const pts  = parseFloat(opt ? opt.dataset.pts : '0') || 0;
            const peso = parseFloat(s.dataset.peso || '0') || 0;
            suma  += (pts * peso) / 100;
            pesos += peso;
        });
        if (pesos <= 0) return;

        const calif = (suma / pesos) * 100;
        let nivel = 'Preformal';
        if (calif >= 95) nivel = 'Estrategico';
        else if (calif >= 85) nivel = 'Autonomo';
        else if (calif >= 75) nivel = 'Resolutivo';
        else if (calif >= 60) nivel = 'Receptivo';

        document.getElementById('evalNivel').value = nivel;
        ajustarEstadoPorNivel();
        document.getElementById('evalRubricaResumen').textContent =
            `Calificación ponderada: ${calif.toFixed(1)} / 100 · Nivel resultante: ${nivel}`;
    }
</script>
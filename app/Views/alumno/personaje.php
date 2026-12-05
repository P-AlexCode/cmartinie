<?php
declare(strict_types=1);

use App\Core\AguilaAvatar;
use App\Core\Security;

$etapa       = $estado['etapa'];
$eclosionado = (bool)$etapa['eclosionado'];
$xpActual    = (int)$estado['xp_total'];
$xpSig       = $etapa['xp_siguiente'];
$xpBase      = (int)$etapa['xp_base'];
$pctEtapa    = $xpSig !== null ? min(100, (int)round((max(0, $xpActual - $xpBase) / max(1, $xpSig - $xpBase)) * 100)) : 100;
$equipo      = $estado['equipo'];
$especieAct  = $estado['especie'];
$especieInfo = $especies[$especieAct] ?? reset($especies);

$ranurasLabels = [
    'cabeza'    => 'Cabeza',
    'atuendo'   => 'Atuendo',
    'accesorio' => 'Accesorio',
];
?>
<div class="content-pad" style="max-width: 1220px;">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <!-- BANNER DE EVENTOS DE TEMPORADA ACTIVOS -->
    <?php foreach ($eventosActivos as $ev): ?>
        <div class="season-banner" style="border-left: 5px solid <?= Security::e($ev['color_hex']) ?>;">
            <div class="season-banner-info">
                <span class="badge" style="background: <?= Security::e($ev['color_hex']) ?>22; color: <?= Security::e($ev['color_hex']) ?>;">
                    Evento Activo · <?= Security::e($ev['rango_legible']) ?> (Quedan <?= (int)$ev['dias_restantes'] ?> día(s))
                </span>
                <h3><?= Security::e($ev['nombre']) ?> — Insignia: <?= Security::e($ev['insignia_nombre']) ?></h3>
                <p><?= Security::e($ev['descripcion']) ?> <strong>Cómo obtenerla:</strong> <?= Security::e($ev['regla_texto']) ?></p>
                <small style="color: var(--text-muted); font-weight: 600;">Tu progreso actual: <?= Security::e($ev['progreso_texto']) ?></small>
            </div>
            <div class="season-banner-actions">
                <div class="season-previews">
                    <?php foreach ($ev['trajes_preview'] as $tp): ?>
                        <div class="mini-preview-chip" title="<?= Security::e($tp['nombre']) ?>">
                            <?= AguilaAvatar::renderMiniPrenda($tp, 44) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($ev['obtenida']): ?>
                    <span class="badge completed">Insignia Obtenida</span>
                <?php elseif ($ev['cumple_criterio']): ?>
                    <form action="/alumno/personaje/reclamar-evento" method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                        <input type="hidden" name="evento_id" value="<?= (int)$ev['id'] ?>">
                        <button type="submit" class="btn-action-primary">Reclamar Insignia (+<?= (int)$ev['xp_extra'] ?> XP)</button>
                    </form>
                <?php else: ?>
                    <span class="badge pending">Reto en curso</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- ESCENARIO PRINCIPAL DEL AGUILA + SELECTOR DE ESPECIE -->
    <div class="eagle-stage-grid">
        <div class="card eagle-stage-card">
            <div class="eagle-stage-visual" id="eagleMainStage" tabindex="-1">
                <?= AguilaAvatar::renderSvg($especieAct, $xpActual, $equipo, 220, true) ?>
            </div>

            <div class="eagle-stage-meta">
                <span class="badge <?= $eclosionado ? 'completed' : 'resolutivo' ?>">
                    Etapa <?= (int)$etapa['numero'] ?> de 6: <?= Security::e($etapa['nombre']) ?>
                </span>
                <h3 style="margin-top: 10px; font-size: 22px;"><?= Security::e($especieInfo['nombre']) ?></h3>
                <p style="font-size: 13.5px; color: var(--text-muted); margin-top: 4px;"><?= Security::e($especieInfo['descripcion']) ?></p>

                <div class="eagle-evo-box">
                    <div style="display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 700; margin-bottom: 6px;">
                        <span>
                            <?php if (!$eclosionado): ?>
                                Progreso para eclosionar el huevo (300 XP)
                            <?php elseif ($xpSig !== null): ?>
                                Siguiente evolución de tu Águila
                            <?php else: ?>
                                Evolución máxima alcanzada
                            <?php endif; ?>
                        </span>
                        <span><?= number_format($xpActual) ?><?= $xpSig !== null ? ' / ' . number_format($xpSig) : '' ?> XP</span>
                    </div>
                    <div class="progress-bg" style="margin-top: 0;">
                        <div class="progress-fill" style="width: <?= (int)$pctEtapa ?>%; background: var(--blue);"></div>
                    </div>
                </div>

                <?php if (!$eclosionado): ?>
                    <div class="eagle-lock-notice">
                        Tu huevo eclosionará al alcanzar <strong>300 XP</strong> (faltan <?= number_format(max(0, 300 - $xpActual)) ?> XP). Ya puedes ganar y elegir tus prendas, pero solo podrás vestir a tu águila una vez nacida.
                    </div>
                <?php else: ?>
                    <div class="equipped-slots">
                        <?php foreach ($ranurasLabels as $rKey => $rNom): ?>
                            <?php $itemEq = $equipo[$rKey] ?? null; ?>
                            <div class="equipped-slot-pill">
                                <span><?= Security::e($rNom) ?>:</span>
                                <strong><?= $itemEq ? Security::e($itemEq['nombre']) : 'Sin equipar' ?></strong>
                                <?php if ($itemEq): ?>
                                    <form action="/alumno/personaje/equipar" method="POST" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                        <input type="hidden" name="ranura" value="<?= Security::e($rKey) ?>">
                                        <input type="hidden" name="traje_id" value="0">
                                        <button type="submit" class="slot-remove-btn" title="Quitar prenda">Quitar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SELECTOR DE VARIANTES DE AGUILA -->
        <div class="card">
            <div class="card-header">
                <h3>Elige tu Águila</h3>
                <span class="badge">5 Variantes</span>
            </div>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 16px;">
                Puedes cambiar la especie de tu águila en cualquier momento. Su huevo y plumaje reflejarán la variedad elegida.
            </p>
            <div class="species-grid">
                <?php foreach ($especies as $spClave => $sp): ?>
                    <?php $esActual = $spClave === $especieAct; ?>
                    <form action="/alumno/personaje/especie" method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                        <input type="hidden" name="especie" value="<?= Security::e($spClave) ?>">
                        <button type="submit" class="species-card <?= $esActual ? 'selected' : '' ?>">
                            <div class="species-thumb">
                                <?= AguilaAvatar::renderSvg($spClave, $xpActual, [], 72, false) ?>
                            </div>
                            <div class="species-name"><?= Security::e($sp['nombre']) ?></div>
                            <span class="species-tag"><?= $esActual ? 'Seleccionada' : 'Elegir' ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ELECCION UNICA DE TRAJES POR INSIGNIA -->
    <?php if (!empty($pendientesElegir)): ?>
        <div class="card" style="border-color: var(--blue);">
            <div class="card-header">
                <div>
                    <h3>Recompensas Pendientes de Elegir (<?= count($pendientesElegir) ?>)</h3>
                    <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">
                        Por cada insignia desbloqueada puedes elegir <strong>una sola prenda</strong> entre las 3 opciones disponibles. Una vez confirmada, las otras dos se bloquean.
                    </p>
                </div>
            </div>

            <div class="choice-groups">
                <?php foreach ($pendientesElegir as $ins): ?>
                    <div class="choice-group-box">
                        <div class="choice-group-head">
                            <div>
                                <h4 style="font-size: 15.5px; color: var(--text-dark);"><?= Security::e($ins['nombre']) ?></h4>
                                <small style="color: var(--text-muted);"><?= Security::e($ins['descripcion']) ?></small>
                            </div>
                            <span class="badge in-review">Elige 1 de <?= count($ins['opciones']) ?></span>
                        </div>

                        <div class="outfit-options-grid">
                            <?php foreach ($ins['opciones'] as $op): ?>
                                <?php $ranuraLbl = $ranurasLabels[$op['ranura']] ?? $op['ranura']; ?>
                                <div class="outfit-option-card">
                                    <div class="outfit-preview">
                                        <?= AguilaAvatar::renderMiniPrenda($op, 76) ?>
                                    </div>
                                    <span class="badge" style="margin-bottom: 6px;"><?= Security::e($ranuraLbl) ?></span>
                                    <h5><?= Security::e($op['nombre']) ?></h5>
                                    <p><?= Security::e($op['descripcion']) ?></p>
                                    <button type="button"
                                            class="btn-action-primary"
                                            style="width: 100%; justify-content: center; margin-top: auto;"
                                            data-insignia-id="<?= (int)$ins['insignia_id'] ?>"
                                            data-insignia-nombre="<?= Security::e($ins['nombre']) ?>"
                                            data-traje-id="<?= (int)$op['id'] ?>"
                                            data-traje-nombre="<?= Security::e($op['nombre']) ?>"
                                            data-traje-ranura="<?= Security::e($ranuraLbl) ?>"
                                            onclick="abrirModalConfirmarTraje(this)">
                                        Elegir este traje
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- GUARDARROPA DEL ESTUDIANTE -->
    <div class="card">
        <div class="card-header">
            <div>
                <h3>Mi Guardarropa (<?= count($guardarropa) ?> prenda(s))</h3>
                <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">
                    <?php if ($eclosionado): ?>
                        Equipa y combina los trajes que has ganado con tus insignias académicas y de temporada.
                    <?php else: ?>
                        Tus prendas ya están guardadas aquí. Al eclosionar tu huevo (300 XP) se habilitará el botón para equiparlas.
                    <?php endif; ?>
                </p>
            </div>
            <a href="/alumno/insignias" class="btn-action-outline">Ver mis insignias &rarr;</a>
        </div>

        <?php if (empty($guardarropa)): ?>
            <div class="empty-state">
                Aún no tienes prendas en tu guardarropa. Desbloquea insignias acreditando tus hitos o participando en eventos de temporada y elige tu traje arriba.
            </div>
        <?php else: ?>
            <div class="wardrobe-grid">
                <?php foreach ($guardarropa as $g): ?>
                    <?php
                    $ranura   = $g['ranura'];
                    $equipado = $eclosionado && isset($equipo[$ranura]) && (int)($equipo[$ranura]['id'] ?? 0) === (int)$g['id'];
                    ?>
                    <div class="outfit-option-card <?= $equipado ? 'equipped' : '' ?>">
                        <div class="outfit-preview">
                            <?= AguilaAvatar::renderMiniPrenda($g, 76) ?>
                        </div>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap; justify-content: center; margin-bottom: 6px;">
                            <span class="badge"><?= Security::e($ranurasLabels[$ranura] ?? $ranura) ?></span>
                            <?php if ((int)$g['es_temporada'] === 1): ?>
                                <span class="badge resolutivo">Especial</span>
                            <?php endif; ?>
                        </div>
                        <h5><?= Security::e($g['nombre']) ?></h5>
                        <p>Obtenida por: <?= Security::e($g['insignia_nombre']) ?></p>

                        <?php if (!$eclosionado): ?>
                            <button type="button" class="btn-action-outline" style="width: 100%; justify-content: center; margin-top: auto; opacity: 0.55; cursor: not-allowed;" disabled>
                                Disponible al eclosionar (300 XP)
                            </button>
                        <?php else: ?>
                            <form action="/alumno/personaje/equipar" method="POST" style="width: 100%; margin-top: auto;">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                <input type="hidden" name="ranura" value="<?= Security::e($ranura) ?>">
                                <input type="hidden" name="traje_id" value="<?= $equipado ? 0 : (int)$g['id'] ?>">
                                <button type="submit" class="<?= $equipado ? 'btn-action-outline' : 'btn-action-primary' ?>" style="width: 100%; justify-content: center;">
                                    <?= $equipado ? 'Quitar prenda' : 'Equipar en Águila' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- CALENDARIO DE EVENTOS ESPECIALES -->
    <div class="card">
        <div class="card-header">
            <div>
                <h3>Calendario de Festividades y Trajes Especiales</h3>
                <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">
                    Durante cada festividad se activa una insignia especial de edición limitada por 2 a 4 semanas.
                </p>
            </div>
        </div>

        <div class="events-calendar-grid">
            <?php foreach (array_merge($eventosActivos, $eventosProximos) as $ev): ?>
                <div class="event-cal-card <?= $ev['esta_activo'] ? 'active-now' : '' ?>">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px;">
                        <span class="badge" style="background: <?= Security::e($ev['color_hex']) ?>20; color: <?= Security::e($ev['color_hex']) ?>;">
                            <?= Security::e($ev['rango_legible']) ?>
                        </span>
                        <?php if ($ev['obtenida']): ?>
                            <span class="badge completed">Obtenida</span>
                        <?php elseif ($ev['esta_activo']): ?>
                            <span class="badge in-review">Activo ahora</span>
                        <?php else: ?>
                            <span class="badge pending">Próximamente</span>
                        <?php endif; ?>
                    </div>
                    <h4 style="font-size: 15px; color: var(--text-dark); margin-bottom: 4px;"><?= Security::e($ev['nombre']) ?></h4>
                    <p style="font-size: 12.5px; color: var(--text-muted); line-height: 1.45; margin-bottom: 8px;">
                        <strong>Insignia:</strong> <?= Security::e($ev['insignia_nombre']) ?> (+<?= (int)$ev['xp_extra'] ?> XP)<br>
                        <strong>Requisito:</strong> <?= Security::e($ev['regla_texto']) ?>
                    </p>
                    <div class="season-previews">
                        <?php foreach ($ev['trajes_preview'] as $tp): ?>
                            <div class="mini-preview-chip" title="<?= Security::e($tp['nombre']) ?>">
                                <?= AguilaAvatar::renderMiniPrenda($tp, 38) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- MODAL PERSONALIZADO PARA CONFIRMAR ELECCION DE TRAJE -->
<div class="modal-overlay" id="confirmTrajeModal">
    <form class="modal-card" action="/alumno/personaje/elegir-traje" method="POST" style="max-width: 440px; text-align: center;">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="insignia_id" id="modalTrajeInsigniaId">
        <input type="hidden" name="traje_id" id="modalTrajeId">

        <button type="button" class="modal-close" onclick="cerrarModalConfirmarTraje()" aria-label="Cerrar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>

        <div class="outfit-preview" id="modalTrajePreview" style="margin: 4px auto 12px; width: 92px; height: 92px;"></div>
        <span class="badge" id="modalTrajeRanura" style="margin-bottom: 8px;"></span>
        <h3 id="modalTrajeNombre" style="font-size: 19px; font-weight: 800; color: var(--text-dark); margin-bottom: 8px;"></h3>
        <p style="font-size: 13.5px; color: var(--text-muted); line-height: 1.5; margin-bottom: 14px;">
            Esta elección es permanente para la insignia <strong id="modalTrajeInsigniaNombre"></strong>. Solo puedes quedarte con una de las 3 opciones disponibles.
        </p>

        <?php if (!$eclosionado): ?>
            <div class="modal-info-box" style="text-align: left; margin-bottom: 18px;">
                <span>Nota sobre tu huevo</span>
                <div>La prenda se guardará en tu guardarropa y podrás equiparla cuando tu águila eclosione al llegar a 300 XP.</div>
            </div>
        <?php endif; ?>

        <div style="display: flex; gap: 10px; justify-content: center; margin-top: 18px;">
            <button type="button" class="btn-action-outline" style="flex: 1; justify-content: center;" onclick="cerrarModalConfirmarTraje()">Cancelar</button>
            <button type="submit" class="btn-action-primary" style="flex: 1; justify-content: center;">Confirmar elección</button>
        </div>
    </form>
</div>

<script>
    (function () {
        const stage = document.getElementById('eagleMainStage');
        if (stage) {
            stage.addEventListener('click', () => {
                stage.classList.remove('is-happy');
                void stage.offsetWidth;
                stage.classList.add('is-happy');
            });
        }
    })();

    function abrirModalConfirmarTraje(btn) {
        const card = btn.closest('.outfit-option-card');
        document.getElementById('modalTrajeInsigniaId').value            = btn.getAttribute('data-insignia-id') || '';
        document.getElementById('modalTrajeId').value                    = btn.getAttribute('data-traje-id') || '';
        document.getElementById('modalTrajeNombre').textContent          = btn.getAttribute('data-traje-nombre') || '';
        document.getElementById('modalTrajeRanura').textContent          = btn.getAttribute('data-traje-ranura') || '';
        document.getElementById('modalTrajeInsigniaNombre').textContent  = btn.getAttribute('data-insignia-nombre') || '';

        const prevSrc  = card ? card.querySelector('.outfit-preview') : null;
        const prevDest = document.getElementById('modalTrajePreview');
        prevDest.innerHTML = prevSrc ? prevSrc.innerHTML : '';

        document.getElementById('confirmTrajeModal').classList.add('active');
    }

    function cerrarModalConfirmarTraje() {
        document.getElementById('confirmTrajeModal').classList.remove('active');
    }

    window.addEventListener('click', (e) => {
        const modal = document.getElementById('confirmTrajeModal');
        if (e.target === modal) cerrarModalConfirmarTraje();
    });
</script>
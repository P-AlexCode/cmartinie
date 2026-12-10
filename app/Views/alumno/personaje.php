<?php
declare(strict_types=1);

use App\Core\AguilaAvatar;
use App\Core\Security;

$usuarioId   = (int)($_SESSION['usuario']['id'] ?? 0);
$nombreAl    = (string)($_SESSION['usuario']['nombre_completo'] ?? 'Estudiante');
$etapa       = $estado['etapa'];
$equipo      = $estado['equipo'];
$especieAct  = (string)$estado['especie'];
$especieInfo = $especies[$especieAct] ?? ['nombre' => 'Águila Real', 'descripcion' => '', 'aura' => '#F59E0B', 'rareza' => 'comun'];
$nivelNum    = (int)$estado['numero_nivel'];
$xpTotal     = (int)$estado['xp_total'];
$plumas      = (int)$estado['plumas_doradas'];
$escudos     = (int)$estado['escudos_racha'];
$energia     = (int)$estado['energia_juegos'];
$racha       = (int)$estado['racha_entregas_tiempo'];
$tituloPerf  = (string)($estado['titulo_perfil'] ?? '');
$sigNivel    = $estado['siguiente_nivel'] ?? null;

$escenarioEq = $equipo['escenario'] ?? null;
$animacionEq = $equipo['animacion'] ?? null;
$stageBgA    = is_array($escenarioEq) && !empty($escenarioEq['color_a']) ? (string)$escenarioEq['color_a'] : '#0F172A';
$stageBgB    = is_array($escenarioEq) && !empty($escenarioEq['color_b']) ? (string)$escenarioEq['color_b'] : '#1E293B';

$ranurasMeta = [
    'cabeza'    => 'Cabeza',
    'atuendo'   => 'Atuendo',
    'accesorio' => 'Accesorio',
    'escenario' => 'Escenario',
    'animacion' => 'Animación',
];

$totalPendientes = count($pendientesElegir);
$totalEvActivos  = count($eventosActivos);

$invPorRanura = [
    'cabeza'    => [],
    'atuendo'   => [],
    'accesorio' => [],
    'escenario' => [],
    'animacion' => [],
];
foreach ($guardarropa as $g) {
    $ran = (string)($g['ranura'] ?? 'atuendo');
    if (isset($invPorRanura[$ran])) {
        $invPorRanura[$ran][] = $g;
    }
}

$rarezaEstilo = static function (?string $rar): array {
    return AguilaAvatar::obtenerRarezaMeta($rar);
};
?>
<?= AguilaAvatar::renderCssAnimaciones() ?>

<div class="content-pad santuario-root" style="max-width: 1360px;">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <!-- HUD SUPERIOR TIPO VIDEOJUEGO -->
    <div class="sant-hud">
        <div class="sant-hud-identity">
            <div class="sant-lvl-badge">
                <span>NV</span>
                <strong><?= $nivelNum ?></strong>
            </div>
            <div style="min-width: 0;">
                <div class="sant-hud-title">
                    <?= Security::e($estado['nivel_titulo']) ?>
                    <?php if ($tituloPerf !== ''): ?>
                        <span class="sant-title-tag"><?= Security::e($tituloPerf) ?></span>
                    <?php endif; ?>
                </div>
                <div class="sant-xp-track-wrap">
                    <div class="sant-xp-bar">
                        <div class="sant-xp-fill" style="width: <?= (int)$estado['pct_nivel'] ?>%;"></div>
                    </div>
                    <small>
                        <?= number_format($xpTotal) ?> XP
                        <?php if ($sigNivel !== null): ?>
                            / <?= number_format((int)$sigNivel['xp_minimo']) ?> XP (Faltan <?= number_format((int)$estado['xp_faltante']) ?>)
                        <?php else: ?>
                            · Nivel Máximo
                        <?php endif; ?>
                    </small>
                </div>
            </div>
        </div>

        <div class="sant-hud-resources">
            <div class="sant-res-chip gold" title="Plumas Doradas disponibles para la Tienda">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.24 12.24a6 6 0 0 0-8.49-8.49L5 10.5V19h8.5z"></path><line x1="16" y1="8" x2="2" y2="22"></line><line x1="17.5" y1="15" x2="9" y2="15"></line></svg>
                <div>
                    <span>Plumas</span>
                    <strong><?= number_format($plumas) ?></strong>
                </div>
            </div>

            <div class="sant-res-chip blue" title="Racha de entregas puntuales">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path></svg>
                <div>
                    <span>Racha</span>
                    <strong><?= $racha ?></strong>
                </div>
            </div>

            <div class="sant-res-chip green" title="Escudos que protegen tu racha ante una entrega tardía">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                <div>
                    <span>Escudos</span>
                    <strong><?= $escudos ?> / <?= (int)$maxEscudos ?></strong>
                </div>
            </div>

            <div class="sant-res-chip purple" title="Energía diaria para minijuegos del Águila">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                <div>
                    <span>Energía</span>
                    <strong><?= $energia ?> / 5</strong>
                </div>
            </div>

            <a href="/perfil/alumno/<?= $usuarioId ?>" class="btn-action-outline" style="padding: 8px 12px; font-size: 12px; text-decoration: none; white-space: nowrap;">
                Ver mi perfil
            </a>
        </div>
    </div>

    <!-- LAYOUT PRINCIPAL: ESCENARIO IZQUIERDA + PANEL INTERACTIVO DERECHA -->
    <div class="sant-layout">
        <!-- COLUMNA IZQUIERDA: PEDESTAL Y EQUIPO ACTUAL -->
        <div class="sant-stage-col">
            <div class="sant-stage-card" style="background: linear-gradient(155deg, <?= Security::e($stageBgA) ?>, <?= Security::e($stageBgB) ?>);">
                <div class="sant-stage-top">
                    <span class="sant-stage-pill"><?= Security::e($etapa['nombre']) ?></span>
                    <span class="sant-stage-pill"><?= Security::e($especieInfo['nombre']) ?></span>
                </div>

                <div class="sant-pedestal">
                    <?= AguilaAvatar::renderSvg($especieAct, $xpTotal, $equipo, 240, true) ?>
                </div>

                <div class="sant-stage-evo">
                    <?php if ($etapa['xp_siguiente'] !== null): ?>
                        <?php
                        $baseEt = (int)$etapa['xp_base'];
                        $sigEt  = (int)$etapa['xp_siguiente'];
                        $pctEt  = min(100, (int)round((max(0, $xpTotal - $baseEt) / max(1, $sigEt - $baseEt)) * 100));
                        ?>
                        <div style="display: flex; justify-content: space-between; font-size: 11.5px; font-weight: 700; margin-bottom: 5px;">
                            <span>Evolución (Etapa <?= (int)$etapa['numero'] ?> / 6)</span>
                            <span><?= number_format($xpTotal) ?> / <?= number_format($sigEt) ?> XP</span>
                        </div>
                        <div class="sant-evo-bar">
                            <div class="sant-evo-fill" style="width: <?= $pctEt ?>%;"></div>
                        </div>
                    <?php else: ?>
                        <div style="font-size: 12px; font-weight: 700; text-align: center; color: #FEF08A;">
                            Evolución Máxima Alcanzada · Etapa 6 de 6
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RESUMEN DE LAS 5 RANURAS EQUIPADAS -->
            <div class="card" style="margin-bottom: 0; padding: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h4 style="margin: 0; font-size: 14px; color: var(--text-dark);">Equipamiento Activo (5 Ranuras)</h4>
                    <small style="color: var(--text-muted);"><?= count($guardarropa) ?> en inventario</small>
                </div>

                <div class="sant-slots-list">
                    <?php foreach ($ranurasMeta as $rKey => $rLabel): ?>
                        <?php $eq = $equipo[$rKey] ?? null; ?>
                        <div class="sant-slot-row">
                            <div class="sant-slot-mini">
                                <?php if (is_array($eq)): ?>
                                    <?= AguilaAvatar::renderMiniPrenda($eq, 36) ?>
                                <?php else: ?>
                                    <span style="font-size: 10px; font-weight: 700; color: var(--text-muted);">VACÍO</span>
                                <?php endif; ?>
                            </div>
                            <div style="min-width: 0; flex: 1;">
                                <small style="display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-muted); font-weight: 700;"><?= Security::e($rLabel) ?></small>
                                <strong style="display: block; font-size: 12.5px; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= is_array($eq) ? Security::e($eq['nombre']) : 'Sin equipar' ?>
                                </strong>
                            </div>
                            <?php if (is_array($eq)): ?>
                                <form action="/alumno/personaje/equipar" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                    <input type="hidden" name="ranura" value="<?= Security::e($rKey) ?>">
                                    <input type="hidden" name="traje_id" value="0">
                                    <input type="hidden" name="tab" value="<?= Security::e($tabActivo) ?>">
                                    <button type="submit" class="btn-action-outline" style="padding: 4px 8px; font-size: 11px;">Quitar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- SELECTOR DE TITULO DE PERFIL -->
            <div class="card" style="margin-bottom: 0; padding: 16px;">
                <h4 style="margin: 0 0 8px; font-size: 14px; color: var(--text-dark);">Título de Perfil Público</h4>
                <form action="/alumno/personaje/titulo" method="POST" style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                    <select name="titulo_perfil" class="form-control" style="flex: 1; min-width: 170px; font-size: 12.5px; padding: 8px 10px;">
                        <option value="">Sin título personalizado</option>
                        <?php foreach ($titulos as $t): ?>
                            <option value="<?= Security::e($t['titulo']) ?>"
                                    <?= $tituloPerf === $t['titulo'] ? 'selected' : '' ?>
                                    <?= !$t['desbloqueado'] ? 'disabled' : '' ?>>
                                <?= Security::e($t['titulo']) ?><?= !$t['desbloqueado'] ? ' — (' . Security::e($t['requisito']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-action-primary" style="padding: 8px 14px; font-size: 12.5px;">Aplicar</button>
                </form>
            </div>
        </div>

        <!-- COLUMNA DERECHA: PESTANAS DEL SANTUARIO -->
        <div class="sant-panel-col">
            <div class="sant-tabs-bar">
                <a href="/alumno/personaje?tab=vestidor" class="sant-tab <?= $tabActivo === 'vestidor' ? 'active' : '' ?>">
                    Vestidor (<?= count($guardarropa) ?>)
                </a>
                <a href="/alumno/personaje?tab=tienda" class="sant-tab <?= $tabActivo === 'tienda' ? 'active' : '' ?>">
                    Tienda de Plumas
                </a>
                <a href="/alumno/personaje?tab=especies" class="sant-tab <?= $tabActivo === 'especies' ? 'active' : '' ?>">
                    Especies (<?= count($especies) ?>)
                </a>
                <a href="/alumno/personaje?tab=recompensas" class="sant-tab <?= $tabActivo === 'recompensas' ? 'active' : '' ?>">
                    Recompensas
                    <?php if ($totalPendientes > 0): ?>
                        <span class="sant-tab-badge"><?= $totalPendientes ?></span>
                    <?php endif; ?>
                </a>
                <a href="/alumno/personaje?tab=eventos" class="sant-tab <?= $tabActivo === 'eventos' ? 'active' : '' ?>">
                    Eventos
                    <?php if ($totalEvActivos > 0): ?>
                        <span class="sant-tab-badge active-ev"><?= $totalEvActivos ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- TAB 1: VESTIDOR / INVENTARIO -->
            <?php if ($tabActivo === 'vestidor'): ?>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-header" style="margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <h3>Mi Inventario de Personalización</h3>
                            <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                                Combina prendas, accesorios, escenarios de fondo y animaciones desbloqueables.
                            </p>
                        </div>
                        <div class="sant-subfilters" id="vestidorFiltros">
                            <button type="button" class="sant-chip-btn active" onclick="filtrarColeccion('vestidorGrid', 'todas', this)">Todas (<?= count($guardarropa) ?>)</button>
                            <?php foreach ($ranurasMeta as $rk => $rl): ?>
                                <button type="button" class="sant-chip-btn" onclick="filtrarColeccion('vestidorGrid', '<?= Security::e($rk) ?>', this)">
                                    <?= Security::e($rl) ?> (<?= count($invPorRanura[$rk]) ?>)
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if (empty($guardarropa)): ?>
                        <div class="empty-state" style="padding: 36px 20px;">
                            Tu inventario todavía está vacío. Visita la <strong>Tienda de Plumas</strong> (ya tienes <?= number_format($plumas) ?> Plumas) o reclama tus cofres en <strong>Recompensas</strong>.
                        </div>
                    <?php else: ?>
                        <div class="sant-items-grid" id="vestidorGrid">
                            <?php foreach ($guardarropa as $item): ?>
                                <?php
                                $ran       = (string)$item['ranura'];
                                $rar       = $rarezaEstilo($item['rareza'] ?? 'comun');
                                $equipado  = isset($equipo[$ran]) && is_array($equipo[$ran]) && (int)$equipo[$ran]['id'] === (int)$item['id'];
                                ?>
                                <div class="sant-item-card <?= $equipado ? 'equipped' : '' ?>" data-ranura="<?= Security::e($ran) ?>">
                                    <div class="sant-item-head">
                                        <span class="sant-rarity-pill" style="color: <?= Security::e($rar['color']) ?>; background: <?= Security::e($rar['bg']) ?>;">
                                            <?= Security::e($rar['label']) ?>
                                        </span>
                                        <span class="sant-slot-tag"><?= Security::e($ranurasMeta[$ran] ?? $ran) ?></span>
                                    </div>

                                    <div class="sant-item-preview">
                                        <?= AguilaAvatar::renderMiniPrenda($item, 74) ?>
                                    </div>

                                    <div class="sant-item-body">
                                        <strong><?= Security::e($item['nombre']) ?></strong>
                                        <small><?= Security::e($item['origen_nombre'] ?? 'Inventario') ?></small>
                                    </div>

                                    <form action="/alumno/personaje/equipar" method="POST" style="margin: 0; width: 100%;">
                                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                        <input type="hidden" name="ranura" value="<?= Security::e($ran) ?>">
                                        <input type="hidden" name="traje_id" value="<?= $equipado ? 0 : (int)$item['id'] ?>">
                                        <input type="hidden" name="tab" value="vestidor">
                                        <button type="submit" class="<?= $equipado ? 'btn-action-outline' : 'btn-action-primary' ?>" style="width: 100%; justify-content: center; padding: 7px 10px; font-size: 12px;">
                                            <?= $equipado ? 'Equipado (Quitar)' : 'Equipar' ?>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <!-- TAB 2: TIENDA DE PLUMAS DORADAS -->
            <?php elseif ($tabActivo === 'tienda'): ?>
                <div class="card" style="margin-bottom: 18px; border-left: 4px solid #10B981;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 14px; min-width: 240px; flex: 1;">
                            <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(16, 185, 129, 0.14); color: #10B981; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg>
                            </div>
                            <div>
                                <h4 style="margin: 0; font-size: 15px; color: var(--text-dark);">Escudo Protector de Racha</h4>
                                <p style="margin: 3px 0 0; font-size: 12.5px; color: var(--text-muted);">
                                    Evita automáticamente que tu racha de entregas puntuales se reinicie si alguna vez entregas un hito fuera de fecha.
                                    Tienes <strong><?= $escudos ?> / <?= (int)$maxEscudos ?></strong>.
                                </p>
                            </div>
                        </div>
                        <form action="/alumno/personaje/comprar-escudo" method="POST" style="margin: 0;">
                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                            <button type="submit"
                                    class="btn-action-primary"
                                    style="padding: 9px 16px; font-size: 12.5px;"
                                    <?= ($escudos >= (int)$maxEscudos || $plumas < (int)$precioEscudo) ? 'disabled' : '' ?>>
                                <?php if ($escudos >= (int)$maxEscudos): ?>
                                    Inventario lleno
                                <?php else: ?>
                                    Comprar por <?= (int)$precioEscudo ?> Plumas
                                <?php endif; ?>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card" style="margin-bottom: 0;">
                    <div class="card-header" style="margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <h3>Tienda de Plumas Doradas</h3>
                            <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                                Gana Plumas acreditando hitos, participando en aula, desbloqueando insignias o jugando en los minijuegos.
                            </p>
                        </div>
                        <div class="sant-subfilters">
                            <button type="button" class="sant-chip-btn active" onclick="filtrarColeccion('tiendaGrid', 'todas', this)">Todo (<?= count($tienda) ?>)</button>
                            <?php foreach ($ranurasMeta as $rk => $rl): ?>
                                <button type="button" class="sant-chip-btn" onclick="filtrarColeccion('tiendaGrid', '<?= Security::e($rk) ?>', this)">
                                    <?= Security::e($rl) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if (empty($tienda)): ?>
                        <div class="empty-state">No hay artículos disponibles en la tienda por el momento.</div>
                    <?php else: ?>
                        <div class="sant-items-grid" id="tiendaGrid">
                            <?php foreach ($tienda as $t): ?>
                                <?php
                                $ran      = (string)$t['ranura'];
                                $rar      = $rarezaEstilo($t['rareza'] ?? 'comun');
                                $precio   = (int)$t['precio_plumas'];
                                $yaTiene  = !empty($t['ya_lo_tiene']);
                                $alcanza  = $plumas >= $precio;
                                ?>
                                <div class="sant-item-card <?= $yaTiene ? 'owned' : '' ?>" data-ranura="<?= Security::e($ran) ?>">
                                    <div class="sant-item-head">
                                        <span class="sant-rarity-pill" style="color: <?= Security::e($rar['color']) ?>; background: <?= Security::e($rar['bg']) ?>;">
                                            <?= Security::e($rar['label']) ?>
                                        </span>
                                        <span class="sant-slot-tag"><?= Security::e($ranurasMeta[$ran] ?? $ran) ?></span>
                                    </div>

                                    <div class="sant-item-preview">
                                        <?= AguilaAvatar::renderMiniPrenda($t, 74) ?>
                                    </div>

                                    <div class="sant-item-body">
                                        <strong><?= Security::e($t['nombre']) ?></strong>
                                        <small><?= Security::e($t['descripcion']) ?></small>
                                    </div>

                                    <?php if ($yaTiene): ?>
                                        <form action="/alumno/personaje/equipar" method="POST" style="margin: 0; width: 100%;">
                                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                            <input type="hidden" name="ranura" value="<?= Security::e($ran) ?>">
                                            <input type="hidden" name="traje_id" value="<?= (int)$t['id'] ?>">
                                            <input type="hidden" name="tab" value="tienda">
                                            <button type="submit" class="btn-action-outline" style="width: 100%; justify-content: center; padding: 7px 10px; font-size: 12px;">
                                                En inventario (Equipar)
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="/alumno/personaje/comprar" method="POST" style="margin: 0; width: 100%;" onsubmit="return confirm('¿Deseas comprar «<?= Security::e($t['nombre']) ?>» por <?= $precio ?> Plumas Doradas?');">
                                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                            <input type="hidden" name="traje_id" value="<?= (int)$t['id'] ?>">
                                            <button type="submit"
                                                    class="btn-action-primary"
                                                    style="width: 100%; justify-content: center; padding: 7px 10px; font-size: 12px;"
                                                    <?= !$alcanza ? 'disabled' : '' ?>>
                                                <?= $alcanza ? "Comprar · {$precio} Plumas" : "Faltan " . ($precio - $plumas) . " Plumas" ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <!-- TAB 3: GALERIA DE 12 ESPECIES -->
            <?php elseif ($tabActivo === 'especies'): ?>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-header" style="margin-bottom: 14px;">
                        <div>
                            <h3>Especies de Águila (12 Linajes)</h3>
                            <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                                Sube de nivel acumulando XP en tus proyectos ABP para desbloquear especies épicas y legendarias.
                            </p>
                        </div>
                    </div>

                    <div class="sant-species-grid">
                        <?php foreach ($especies as $eKey => $eData): ?>
                            <?php
                            $req      = (int)($eData['nivel_req'] ?? 1);
                            $desbl    = $nivelNum >= $req;
                            $esActiva = $especieAct === $eKey;
                            $rar      = $rarezaEstilo($eData['rareza'] ?? 'comun');
                            ?>
                            <div class="sant-item-card <?= $esActiva ? 'equipped' : '' ?> <?= !$desbl ? 'locked-card' : '' ?>">
                                <div class="sant-item-head">
                                    <span class="sant-rarity-pill" style="color: <?= Security::e($rar['color']) ?>; background: <?= Security::e($rar['bg']) ?>;">
                                        <?= Security::e($rar['label']) ?>
                                    </span>
                                    <span class="sant-slot-tag">Nivel <?= $req ?>+</span>
                                </div>

                                <div class="sant-item-preview" style="height: 112px;">
                                    <?= AguilaAvatar::renderSvg($eKey, max($xpTotal, 1800), [], 104, false) ?>
                                </div>

                                <div class="sant-item-body">
                                    <strong><?= Security::e($eData['nombre']) ?></strong>
                                    <small><?= Security::e($eData['descripcion']) ?></small>
                                </div>

                                <?php if ($esActiva): ?>
                                    <button type="button" class="btn-action-outline" style="width: 100%; justify-content: center; padding: 7px 10px; font-size: 12px;" disabled>
                                        Especie Seleccionada
                                    </button>
                                <?php elseif ($desbl): ?>
                                    <form action="/alumno/personaje/especie" method="POST" style="margin: 0; width: 100%;">
                                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                        <input type="hidden" name="especie" value="<?= Security::e($eKey) ?>">
                                        <button type="submit" class="btn-action-primary" style="width: 100%; justify-content: center; padding: 7px 10px; font-size: 12px;">
                                            Seleccionar
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn-action-outline" style="width: 100%; justify-content: center; padding: 7px 10px; font-size: 12px; opacity: 0.7;" disabled>
                                        Bloqueada (Nivel <?= $req ?>)
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <!-- TAB 4: COFRES DE RECOMPENSAS POR INSIGNIA -->
            <?php elseif ($tabActivo === 'recompensas'): ?>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-header" style="margin-bottom: 14px;">
                        <div>
                            <h3>Cofres de Recompensa por Insignias</h3>
                            <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                                Cada insignia que desbloqueas incluye opciones exclusivas para tu Águila. Puedes reclamar una recompensa por insignia.
                            </p>
                        </div>
                    </div>

                    <?php if (empty($insigniasOp)): ?>
                        <div class="empty-state" style="padding: 32px 16px;">
                            Todavía no tienes insignias con recompensas de vestuario desbloqueadas. Acredita hitos en tus proyectos o participa en eventos especiales.
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 16px;">
                            <?php foreach ($insigniasOp as $ins): ?>
                                <?php $yaEligio = $ins['traje_elegido_id'] !== null; ?>
                                <div class="sant-chest-card <?= $yaEligio ? 'claimed' : 'pending' ?>">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; flex-wrap: wrap; margin-bottom: 12px;">
                                        <div>
                                            <h4 style="margin: 0; font-size: 15px; color: var(--text-dark);"><?= Security::e($ins['nombre']) ?></h4>
                                            <small style="color: var(--text-muted);"><?= Security::e($ins['descripcion']) ?></small>
                                        </div>
                                        <span class="badge <?= $yaEligio ? 'completed' : 'in-review' ?>">
                                            <?= $yaEligio ? 'Recompensa reclamada' : 'Pendiente de elegir' ?>
                                        </span>
                                    </div>

                                    <div class="sant-items-grid" style="grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));">
                                        <?php foreach ($ins['opciones'] as $op): ?>
                                            <?php
                                            $elegida = $yaEligio && (int)$ins['traje_elegido_id'] === (int)$op['id'];
                                            $rar     = $rarezaEstilo($op['rareza'] ?? 'comun');
                                            ?>
                                            <div class="sant-item-card <?= $elegida ? 'equipped' : ($yaEligio ? 'locked-card' : '') ?>">
                                                <div class="sant-item-head">
                                                    <span class="sant-rarity-pill" style="color: <?= Security::e($rar['color']) ?>; background: <?= Security::e($rar['bg']) ?>;">
                                                        <?= Security::e($rar['label']) ?>
                                                    </span>
                                                    <span class="sant-slot-tag"><?= Security::e($ranurasMeta[$op['ranura']] ?? $op['ranura']) ?></span>
                                                </div>
                                                <div class="sant-item-preview">
                                                    <?= AguilaAvatar::renderMiniPrenda($op, 68) ?>
                                                </div>
                                                <div class="sant-item-body">
                                                    <strong><?= Security::e($op['nombre']) ?></strong>
                                                    <small><?= Security::e($op['descripcion']) ?></small>
                                                </div>
                                                <?php if ($elegida): ?>
                                                    <span class="badge completed" style="width: 100%; justify-content: center;">Elegida</span>
                                                <?php elseif (!$yaEligio): ?>
                                                    <form action="/alumno/personaje/elegir-traje" method="POST" style="margin: 0; width: 100%;" onsubmit="return confirm('Solo podrás elegir 1 recompensa para esta insignia. ¿Confirmas elegir «<?= Security::e($op['nombre']) ?>»?');">
                                                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                        <input type="hidden" name="insignia_id" value="<?= (int)$ins['insignia_id'] ?>">
                                                        <input type="hidden" name="traje_id" value="<?= (int)$op['id'] ?>">
                                                        <button type="submit" class="btn-action-primary" style="width: 100%; justify-content: center; padding: 7px 10px; font-size: 12px;">
                                                            Elegir esta
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span style="font-size: 11px; color: var(--text-muted); text-align: center; width: 100%;">No seleccionada</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <!-- TAB 5: EVENTOS ESPECIALES Y TEMPORADAS -->
            <?php else: ?>
                <div class="card" style="margin-bottom: 18px;">
                    <div class="card-header" style="margin-bottom: 14px;">
                        <div>
                            <h3>Eventos Activos Ahora</h3>
                            <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                                Cumple el reto durante las fechas del evento para desbloquear su insignia, +30 Plumas Doradas y recompensas limitadas.
                            </p>
                        </div>
                    </div>

                    <?php if (empty($eventosActivos)): ?>
                        <div class="empty-state" style="padding: 24px 16px;">No hay eventos especiales activos hoy. Revisa el calendario próximo abajo.</div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            <?php foreach ($eventosActivos as $ev): ?>
                                <div class="sant-event-card" style="border-left: 4px solid <?= Security::e($ev['color_hex']) ?>;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
                                        <div>
                                            <span class="badge in-review" style="margin-bottom: 6px;">Activo · Quedan <?= (int)$ev['dias_restantes'] ?> día(s) · <?= Security::e($ev['rango_legible']) ?></span>
                                            <h4 style="margin: 0; font-size: 16px; color: var(--text-dark);"><?= Security::e($ev['nombre']) ?></h4>
                                            <p style="margin: 4px 0 6px; font-size: 12.8px; color: var(--text-muted);"><?= Security::e($ev['descripcion']) ?></p>
                                            <small style="color: var(--blue); font-weight: 700;">Progreso: <?= Security::e($ev['progreso_texto']) ?> · +<?= (int)$ev['xp_extra'] ?> XP y +30 Plumas</small>
                                        </div>
                                        <div>
                                            <?php if ($ev['obtenida']): ?>
                                                <span class="badge completed">Insignia reclamada</span>
                                            <?php elseif ($ev['cumple_criterio']): ?>
                                                <form action="/alumno/personaje/reclamar-evento" method="POST" style="margin: 0;">
                                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                    <input type="hidden" name="evento_id" value="<?= (int)$ev['id'] ?>">
                                                    <button type="submit" class="btn-action-primary">Reclamar Insignia</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge pending">En progreso</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($ev['trajes_preview'])): ?>
                                        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px; padding-top: 10px; border-top: 1px dashed var(--border);">
                                            <?php foreach ($ev['trajes_preview'] as $tp): ?>
                                                <div style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 10px; border-radius: 10px; background: var(--bg-panel); border: 1px solid var(--border); font-size: 12px;">
                                                    <?= AguilaAvatar::renderMiniPrenda($tp, 32) ?>
                                                    <div>
                                                        <strong style="display: block; font-size: 12px;"><?= Security::e($tp['nombre']) ?></strong>
                                                        <small style="color: var(--text-muted); font-size: 10.5px;"><?= Security::e($ranurasMeta[$tp['ranura']] ?? $tp['ranura']) ?></small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($eventosProximos)): ?>
                    <div class="card" style="margin-bottom: 0;">
                        <div class="card-header" style="margin-bottom: 12px;">
                            <h3>Calendario de Próximas Temporadas</h3>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px;">
                            <?php foreach ($eventosProximos as $ev): ?>
                                <div class="sant-event-card" style="border-left: 4px solid <?= Security::e($ev['color_hex']) ?>;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px;">
                                        <small style="font-weight: 700; color: var(--blue);"><?= Security::e($ev['rango_legible']) ?></small>
                                        <?php if ($ev['obtenida']): ?>
                                            <span class="badge completed" style="font-size: 10.5px;">Obtenida</span>
                                        <?php endif; ?>
                                    </div>
                                    <strong style="display: block; font-size: 14px; color: var(--text-dark); margin-bottom: 4px;"><?= Security::e($ev['nombre']) ?></strong>
                                    <p style="margin: 0; font-size: 12px; color: var(--text-muted); line-height: 1.45;"><?= Security::e($ev['descripcion']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .sant-hud {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        padding: 16px 20px;
        border-radius: 18px;
        background: var(--bg-panel);
        border: 1px solid var(--border);
        margin-bottom: 20px;
    }
    .sant-hud-identity {
        display: flex;
        align-items: center;
        gap: 14px;
        flex: 1;
        min-width: 240px;
    }
    .sant-lvl-badge {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: linear-gradient(135deg, #0284C7, #1E3A8A);
        color: #FFFFFF;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        line-height: 1;
    }
    .sant-lvl-badge span { font-size: 9.5px; font-weight: 700; letter-spacing: 0.08em; opacity: 0.85; }
    .sant-lvl-badge strong { font-size: 21px; font-weight: 800; margin-top: 2px; }
    .sant-hud-title {
        font-size: 15px;
        font-weight: 800;
        color: var(--text-dark);
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .sant-title-tag {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 9px;
        border-radius: 999px;
        background: rgba(2, 132, 199, 0.12);
        color: var(--blue);
    }
    .sant-xp-track-wrap { margin-top: 6px; max-width: 340px; }
    .sant-xp-bar { height: 8px; border-radius: 999px; background: var(--bg-body); border: 1px solid var(--border); overflow: hidden; margin-bottom: 4px; }
    .sant-xp-fill { height: 100%; background: linear-gradient(90deg, #0284C7, #38BDF8); border-radius: 999px; }
    .sant-xp-track-wrap small { font-size: 11.5px; color: var(--text-muted); font-weight: 600; }

    .sant-hud-resources {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .sant-res-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--bg-body);
    }
    .sant-res-chip span { display: block; font-size: 10px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); line-height: 1.1; }
    .sant-res-chip strong { display: block; font-size: 14px; font-weight: 800; color: var(--text-dark); line-height: 1.2; }
    .sant-res-chip.gold svg { color: #D97706; }
    .sant-res-chip.blue svg { color: #0284C7; }
    .sant-res-chip.green svg { color: #10B981; }
    .sant-res-chip.purple svg { color: #7C3AED; }

    .sant-layout {
        display: grid;
        grid-template-columns: 330px 1fr;
        gap: 20px;
        align-items: start;
    }
    .sant-stage-col {
        display: flex;
        flex-direction: column;
        gap: 16px;
        position: sticky;
        top: 18px;
    }
    .sant-stage-card {
        border-radius: 20px;
        padding: 18px;
        color: #FFFFFF;
        border: 1px solid var(--border);
        box-shadow: 0 14px 30px -18px rgba(15, 23, 42, 0.55);
    }
    .sant-stage-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .sant-stage-pill {
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.48);
        border: 1px solid rgba(255, 255, 255, 0.18);
        color: #F8FAFC;
    }
    .sant-pedestal {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 248px;
        padding: 8px 0;
    }
    .sant-stage-evo {
        background: rgba(15, 23, 42, 0.45);
        border-radius: 12px;
        padding: 10px 12px;
        margin-top: 8px;
    }
    .sant-evo-bar { height: 7px; border-radius: 999px; background: rgba(255, 255, 255, 0.2); overflow: hidden; }
    .sant-evo-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #38BDF8, #FACC15); }

    .sant-slots-list { display: flex; flex-direction: column; gap: 8px; }
    .sant-slot-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        border-radius: 12px;
        background: var(--bg-body);
        border: 1px solid var(--border);
    }
    .sant-slot-mini {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: var(--bg-panel);
        border: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sant-tabs-bar {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .sant-tab {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 16px;
        border-radius: 12px;
        background: var(--bg-panel);
        border: 1px solid var(--border);
        color: var(--text-muted);
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .sant-tab.active, .sant-tab:hover {
        border-color: var(--blue);
        color: var(--blue);
    }
    .sant-tab.active {
        background: rgba(2, 132, 199, 0.10);
    }
    .sant-tab-badge {
        background: #EF4444;
        color: #FFFFFF;
        font-size: 10.5px;
        font-weight: 800;
        padding: 1px 7px;
        border-radius: 999px;
    }
    .sant-tab-badge.active-ev { background: #10B981; }

    .sant-subfilters { display: flex; gap: 6px; flex-wrap: wrap; }
    .sant-chip-btn {
        padding: 6px 11px;
        border-radius: 999px;
        border: 1px solid var(--border);
        background: var(--bg-body);
        color: var(--text-muted);
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .sant-chip-btn.active {
        background: var(--blue);
        border-color: var(--blue);
        color: #FFFFFF;
    }

    .sant-items-grid, .sant-species-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
        gap: 14px;
    }
    .sant-item-card {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 12px;
        border-radius: 16px;
        background: var(--bg-body);
        border: 1px solid var(--border);
        transition: border-color 0.15s ease, transform 0.15s ease;
    }
    .sant-item-card:hover { border-color: var(--blue); }
    .sant-item-card.equipped {
        border-color: var(--blue);
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.16);
    }
    .sant-item-card.locked-card { opacity: 0.65; }
    .sant-item-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
    }
    .sant-rarity-pill {
        font-size: 10.5px;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 999px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .sant-slot-tag {
        font-size: 10.5px;
        font-weight: 700;
        color: var(--text-muted);
    }
    .sant-item-preview {
        height: 86px;
        border-radius: 12px;
        background: var(--bg-panel);
        border: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .sant-item-body { flex: 1; }
    .sant-item-body strong {
        display: block;
        font-size: 13px;
        color: var(--text-dark);
        margin-bottom: 3px;
    }
    .sant-item-body small {
        display: block;
        font-size: 11.5px;
        color: var(--text-muted);
        line-height: 1.38;
    }

    .sant-chest-card {
        padding: 16px;
        border-radius: 16px;
        background: var(--bg-body);
        border: 1px solid var(--border);
    }
    .sant-chest-card.pending { border-left: 4px solid var(--blue); }
    .sant-chest-card.claimed { border-left: 4px solid #10B981; }

    .sant-event-card {
        padding: 15px 16px;
        border-radius: 14px;
        background: var(--bg-body);
        border: 1px solid var(--border);
    }

    @media (max-width: 980px) {
        .sant-layout { grid-template-columns: 1fr; }
        .sant-stage-col { position: static; }
    }
</style>

<script>
    function filtrarColeccion(gridId, ranura, btn) {
        const contBtns = btn.parentElement;
        if (contBtns) {
            contBtns.querySelectorAll('.sant-chip-btn').forEach((b) => b.classList.remove('active'));
        }
        btn.classList.add('active');

        const grid = document.getElementById(gridId);
        if (!grid) return;

        grid.querySelectorAll('.sant-item-card').forEach((card) => {
            const cRan = card.getAttribute('data-ranura') || '';
            card.style.display = (ranura === 'todas' || cRan === ranura) ? '' : 'none';
        });
    }
</script>
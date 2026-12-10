<?php
declare(strict_types=1);

use App\Core\Security;

$plumas       = (int)($estadoArcade['plumas_doradas'] ?? 0);
$energia      = (int)($estadoArcade['energia_juegos'] ?? 0);
$plumasHoy    = (int)($estadoArcade['plumas_ganadas_hoy'] ?? 0);
$topeDiario   = (int)($estadoArcade['tope_plumas_diario'] ?? 120);

$misRecords   = $stats['mis_records'] ?? [];
$topPorJuego  = $stats['top_por_juego'] ?? ['vuelo_aguila' => [], 'memoria_rapida' => []];

$recVuelo     = $misRecords['vuelo_aguila'] ?? ['mejor_puntaje' => 0, 'partidas' => 0, 'plumas_totales' => 0];
$recMemoria   = $misRecords['memoria_rapida'] ?? ['mejor_puntaje' => 0, 'partidas' => 0, 'plumas_totales' => 0];

$paletaJs = [
    'nombre' => (string)($paletaAguila['nombre'] ?? 'Águila Real'),
    'cuerpo' => (string)($paletaAguila['cuerpo'] ?? '#6B4423'),
    'alas'   => (string)($paletaAguila['alas'] ?? '#4A2E16'),
    'cabeza' => (string)($paletaAguila['cabeza'] ?? '#85582C'),
    'pecho'  => (string)($paletaAguila['pecho'] ?? '#D6B07A'),
    'aura'   => (string)($paletaAguila['aura'] ?? '#F59E0B'),
];
?>
<div class="content-pad" style="max-width: 1320px;">

    <div id="arcadeToast" class="flash-banner" style="display: none;" role="status"></div>

    <!-- HUD SUPERIOR DEL ARCADE -->
    <div class="arc-hud">
        <div>
            <h3 style="margin: 0; font-size: 20px; font-weight: 800; color: var(--text-dark);">Arcade del Águila</h3>
            <p style="margin: 3px 0 0; font-size: 12.8px; color: var(--text-muted);">
                Entrena tu agilidad y memoria ABP para ganar <strong>Plumas Doradas</strong> y escalar en el Salón de la Fama.
            </p>
        </div>

        <div class="arc-hud-stats">
            <div class="arc-stat-chip purple" title="Recargas 3 diarias y +1 al acreditar un hito o participar en aula">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                <div>
                    <span>Energía</span>
                    <strong id="hudEnergia"><?= $energia ?> / 5</strong>
                </div>
            </div>

            <div class="arc-stat-chip gold">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.24 12.24a6 6 0 0 0-8.49-8.49L5 10.5V19h8.5z"></path><line x1="16" y1="8" x2="2" y2="22"></line><line x1="17.5" y1="15" x2="9" y2="15"></line></svg>
                <div>
                    <span>Plumas</span>
                    <strong id="hudPlumas"><?= number_format($plumas) ?></strong>
                </div>
            </div>

            <div class="arc-stat-chip blue" title="Límite diario de Plumas obtenibles en minijuegos">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                <div>
                    <span>Ganadas Hoy</span>
                    <strong id="hudPlumasHoy"><?= $plumasHoy ?> / <?= $topeDiario ?></strong>
                </div>
            </div>

            <a href="/alumno/personaje?tab=tienda" class="btn-action-outline" style="padding: 8px 12px; font-size: 12px; text-decoration: none;">
                Tienda de Plumas
            </a>
        </div>
    </div>

    <!-- SELECTOR DE MINIJUEGO -->
    <div class="arc-tabs">
        <button type="button" class="arc-tab active" data-juego="vuelo_aguila" onclick="cambiarJuegoArcade('vuelo_aguila', this)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 11 13"></path><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
            Vuelo del Águila
        </button>
        <button type="button" class="arc-tab" data-juego="memoria_rapida" onclick="cambiarJuegoArcade('memoria_rapida', this)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect></svg>
            Memoria ABP
        </button>
    </div>

    <div class="arc-layout">
        <!-- COLUMNA PRINCIPAL: AREA DE JUEGO -->
        <div class="arc-main-col">

            <!-- JUEGO 1: VUELO DEL AGUILA -->
            <div class="card arc-game-panel" id="panelVuelo" style="margin-bottom: 0;">
                <div class="card-header" style="margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h3>Vuelo del Águila · <?= Security::e($paletaJs['nombre']) ?></h3>
                        <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                            Presiona <strong>Espacio</strong>, <strong>Flecha Arriba</strong> o toca la pantalla para aletear. Esquiva columnas y atrapa Plumas doradas.
                        </p>
                    </div>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <span class="badge autonomo">Puntaje: <strong id="vueloScoreLive" style="margin-left: 4px;">0</strong></span>
                        <span class="badge estrategico">Mi récord: <strong id="vueloBestLive" style="margin-left: 4px;"><?= (int)$recVuelo['mejor_puntaje'] ?></strong></span>
                    </div>
                </div>

                <div class="arc-canvas-stage" id="vueloStage">
                    <canvas id="vueloCanvas" width="640" height="360"></canvas>

                    <div class="arc-overlay" id="vueloOverlay">
                        <div class="arc-overlay-box">
                            <span class="arc-overlay-pill" id="vueloOverlayPill">Listo para despegar</span>
                            <h4 id="vueloOverlayTitulo">Vuelo del Águila</h4>
                            <p id="vueloOverlayTexto">
                                Cada partida consume <strong>1 de Energía</strong>. Ganas +5 puntos por columna superada y +10 puntos por cada Pluma atrapada.
                            </p>
                            <div class="arc-overlay-result" id="vueloOverlayResult" style="display: none;"></div>
                            <button type="button" class="btn-action-primary" id="btnIniciarVuelo" onclick="iniciarVueloAguila()" style="padding: 10px 22px; font-size: 13.5px;">
                                Iniciar Vuelo (1 Energía)
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- JUEGO 2: MEMORIA ABP -->
            <div class="card arc-game-panel" id="panelMemoria" style="display: none; margin-bottom: 0;">
                <div class="card-header" style="margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h3>Memoria ABP · Desafío Cronometrado</h3>
                        <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                            Encuentra los 8 pares de conceptos ABP antes de que termine el tiempo (75 segundos). Menos intentos y más tiempo restante dan mayor puntaje.
                        </p>
                    </div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        <span class="badge resolutivo">Tiempo: <strong id="memTiempoLive" style="margin-left: 4px;">75s</strong></span>
                        <span class="badge autonomo">Pares: <strong id="memParesLive" style="margin-left: 4px;">0 / 8</strong></span>
                        <span class="badge estrategico">Intentos: <strong id="memMovsLive" style="margin-left: 4px;">0</strong></span>
                    </div>
                </div>

                <div class="arc-memoria-wrap">
                    <div class="arc-memoria-grid" id="memoriaGrid"></div>

                    <div class="arc-overlay" id="memoriaOverlay">
                        <div class="arc-overlay-box">
                            <span class="arc-overlay-pill" id="memOverlayPill">Reto de Concentración</span>
                            <h4 id="memOverlayTitulo">Memoria ABP (8 Pares)</h4>
                            <p id="memOverlayTexto">
                                Cada partida consume <strong>1 de Energía</strong>. Completa el tablero rápido y con pocos movimientos para obtener hasta 28 Plumas Doradas.
                            </p>
                            <div class="arc-overlay-result" id="memOverlayResult" style="display: none;"></div>
                            <button type="button" class="btn-action-primary" id="btnIniciarMemoria" onclick="iniciarMemoriaAbp()" style="padding: 10px 22px; font-size: 13.5px;">
                                Iniciar Desafío (1 Energía)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- COLUMNA LATERAL: MIS MARCAS + RANKING DEL PLANTEL -->
        <div class="arc-side-col">
            <div class="card" style="margin-bottom: 18px;">
                <div class="card-header" style="margin-bottom: 10px;">
                    <h3>Mis Estadísticas</h3>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <div class="arc-my-row">
                        <div>
                            <strong style="display: block; font-size: 13px; color: var(--text-dark);">Vuelo del Águila</strong>
                            <small style="color: var(--text-muted);"><?= (int)$recVuelo['partidas'] ?> partida(s) · <?= (int)$recVuelo['plumas_totales'] ?> Plumas ganadas</small>
                        </div>
                        <span class="badge estrategico" id="sideBestVuelo"><?= number_format((int)$recVuelo['mejor_puntaje']) ?> pts</span>
                    </div>
                    <div class="arc-my-row">
                        <div>
                            <strong style="display: block; font-size: 13px; color: var(--text-dark);">Memoria ABP</strong>
                            <small style="color: var(--text-muted);"><?= (int)$recMemoria['partidas'] ?> partida(s) · <?= (int)$recMemoria['plumas_totales'] ?> Plumas ganadas</small>
                        </div>
                        <span class="badge autonomo" id="sideBestMemoria"><?= number_format((int)$recMemoria['mejor_puntaje']) ?> pts</span>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-bottom: 18px;">
                <div class="card-header" style="margin-bottom: 10px;">
                    <h3 id="tituloRankingLateral">Top Vuelo del Águila</h3>
                </div>

                <div id="rankingVueloWrap">
                    <?php if (empty($topPorJuego['vuelo_aguila'])): ?>
                        <div class="empty-state" style="padding: 16px;">Aún no hay puntajes registrados. Sé el primero en marcar récord.</div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <?php foreach ($topPorJuego['vuelo_aguila'] as $idx => $r): ?>
                                <a href="/perfil/alumno/<?= (int)$r['id'] ?>" class="arc-rank-row <?= (int)$r['id'] === (int)$alumnoId ? 'me' : '' ?>">
                                    <span class="arc-rank-pos">#<?= $idx + 1 ?></span>
                                    <div style="min-width: 0; flex: 1;">
                                        <strong style="display: block; font-size: 12.5px; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?= Security::e($r['nombre_completo']) ?>
                                        </strong>
                                        <small style="font-size: 11px; color: var(--text-muted);">Grupo <?= Security::e($r['grupo_codigo']) ?></small>
                                    </div>
                                    <span class="badge estrategico"><?= number_format((int)$r['mejor_puntaje']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="rankingMemoriaWrap" style="display: none;">
                    <?php if (empty($topPorJuego['memoria_rapida'])): ?>
                        <div class="empty-state" style="padding: 16px;">Aún no hay puntajes registrados en Memoria ABP.</div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <?php foreach ($topPorJuego['memoria_rapida'] as $idx => $r): ?>
                                <a href="/perfil/alumno/<?= (int)$r['id'] ?>" class="arc-rank-row <?= (int)$r['id'] === (int)$alumnoId ? 'me' : '' ?>">
                                    <span class="arc-rank-pos">#<?= $idx + 1 ?></span>
                                    <div style="min-width: 0; flex: 1;">
                                        <strong style="display: block; font-size: 12.5px; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?= Security::e($r['nombre_completo']) ?>
                                        </strong>
                                        <small style="font-size: 11px; color: var(--text-muted);">Grupo <?= Security::e($r['grupo_codigo']) ?></small>
                                    </div>
                                    <span class="badge autonomo"><?= number_format((int)$r['mejor_puntaje']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-bottom: 0;">
                <h4 style="margin: 0 0 8px; font-size: 14px; color: var(--text-dark);">¿Cómo recargo Energía?</h4>
                <ul style="margin: 0; padding-left: 18px; font-size: 12.5px; color: var(--text-muted); line-height: 1.55;">
                    <li>Cada día recibes automáticamente <strong>3 cargas</strong> de Energía de Vuelo.</li>
                    <li>Obtienes <strong>+1 Energía extra</strong> (hasta 5) cada vez que acreditas un hito ABP o recibes participación destacada en clase.</li>
                    <li>Las Plumas Doradas se canjean en la <strong>Tienda de Plumas</strong> por escenarios, animaciones, prendas y Escudos de Racha.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
    .arc-hud {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        padding: 16px 20px;
        border-radius: 18px;
        background: var(--bg-panel);
        border: 1px solid var(--border);
        margin-bottom: 18px;
    }
    .arc-hud-stats {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .arc-stat-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--bg-body);
    }
    .arc-stat-chip span { display: block; font-size: 10px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); line-height: 1.1; }
    .arc-stat-chip strong { display: block; font-size: 14px; font-weight: 800; color: var(--text-dark); line-height: 1.2; }
    .arc-stat-chip.purple svg { color: #7C3AED; }
    .arc-stat-chip.gold svg { color: #D97706; }
    .arc-stat-chip.blue svg { color: #0284C7; }

    .arc-tabs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .arc-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--bg-panel);
        color: var(--text-muted);
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
    }
    .arc-tab.active {
        border-color: var(--blue);
        background: rgba(2, 132, 199, 0.10);
        color: var(--blue);
    }

    .arc-layout {
        display: grid;
        grid-template-columns: 1fr 330px;
        gap: 20px;
        align-items: start;
    }

    .arc-canvas-stage {
        position: relative;
        width: 100%;
        border-radius: 16px;
        overflow: hidden;
        background: #0F172A;
        border: 1px solid var(--border);
        aspect-ratio: 16 / 9;
        user-select: none;
        touch-action: manipulation;
    }
    #vueloCanvas {
        width: 100%;
        height: 100%;
        display: block;
    }

    .arc-memoria-wrap {
        position: relative;
        min-height: 390px;
        border-radius: 16px;
        background: var(--bg-body);
        border: 1px solid var(--border);
        padding: 14px;
    }
    .arc-memoria-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }
    .mem-card {
        height: 86px;
        border-radius: 14px;
        border: 1.5px solid var(--border);
        background: linear-gradient(135deg, #1E293B, #0F172A);
        color: #FFFFFF;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        cursor: pointer;
        transition: transform 0.15s ease, border-color 0.15s ease, background 0.15s ease;
        padding: 6px;
        text-align: center;
    }
    .mem-card:hover:not(.revealed):not(.matched) {
        transform: translateY(-2px);
        border-color: var(--blue);
    }
    .mem-card .mem-back {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.08em;
        color: rgba(255, 255, 255, 0.55);
    }
    .mem-card .mem-front {
        display: none;
        flex-direction: column;
        align-items: center;
        gap: 4px;
    }
    .mem-card.revealed,
    .mem-card.matched {
        background: var(--bg-panel);
        color: var(--text-dark);
        border-color: var(--blue);
    }
    .mem-card.matched {
        border-color: #10B981;
        background: rgba(16, 185, 129, 0.10);
        cursor: default;
    }
    .mem-card.revealed .mem-back,
    .mem-card.matched .mem-back {
        display: none;
    }
    .mem-card.revealed .mem-front,
    .mem-card.matched .mem-front {
        display: flex;
    }
    .mem-card-label {
        font-size: 11px;
        font-weight: 800;
        color: var(--text-dark);
    }

    .arc-overlay {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.78);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
        z-index: 10;
        border-radius: 16px;
    }
    .arc-overlay-box {
        max-width: 390px;
        width: 100%;
        text-align: center;
        background: var(--bg-panel);
        color: var(--text-dark);
        border: 1px solid var(--border);
        border-radius: 18px;
        padding: 22px 20px;
        box-shadow: 0 20px 40px -20px rgba(0, 0, 0, 0.6);
    }
    .arc-overlay-pill {
        display: inline-block;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 3px 10px;
        border-radius: 999px;
        background: rgba(2, 132, 199, 0.14);
        color: var(--blue);
        margin-bottom: 8px;
    }
    .arc-overlay-box h4 {
        margin: 0 0 6px;
        font-size: 19px;
        font-weight: 800;
        color: var(--text-dark);
    }
    .arc-overlay-box p {
        margin: 0 0 14px;
        font-size: 12.8px;
        color: var(--text-muted);
        line-height: 1.5;
    }
    .arc-overlay-result {
        margin-bottom: 14px;
        padding: 10px 12px;
        border-radius: 12px;
        background: var(--bg-body);
        border: 1px solid var(--border);
        font-size: 12.5px;
        line-height: 1.5;
    }

    .arc-my-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 12px;
        background: var(--bg-body);
        border: 1px solid var(--border);
    }
    .arc-rank-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 11px;
        border-radius: 12px;
        background: var(--bg-body);
        border: 1px solid var(--border);
        text-decoration: none;
        color: inherit;
    }
    .arc-rank-row.me {
        border-color: var(--blue);
        background: rgba(2, 132, 199, 0.08);
    }
    .arc-rank-pos {
        width: 26px;
        font-size: 12px;
        font-weight: 800;
        color: var(--blue);
        text-align: center;
        flex-shrink: 0;
    }

    @media (max-width: 980px) {
        .arc-layout {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 520px) {
        .arc-memoria-grid {
            gap: 7px;
        }
        .mem-card {
            height: 76px;
        }
    }
</style>

<script>
    const ARCADE_CSRF = <?= json_encode($csrf_token) ?>;
    const AGUILA_PAL  = <?= json_encode($paletaJs, JSON_UNESCAPED_UNICODE) ?>;
    const TOPE_DIARIO = <?= (int)$topeDiario ?>;

    let energiaActual    = <?= $energia ?>;
    let plumasActuales   = <?= $plumas ?>;
    let plumasHoyActual  = <?= $plumasHoy ?>;
    let juegoTabActivo   = 'vuelo_aguila';
    let peticionEnCurso  = false;
    let toastArcTimer    = null;

    function mostrarToastArcade(texto, tipo = 'error') {
        const el = document.getElementById('arcadeToast');
        if (!el) return;
        el.className = 'flash-banner ' + (tipo === 'success' ? 'success' : 'error');
        el.textContent = texto;
        el.style.display = 'block';
        clearTimeout(toastArcTimer);
        toastArcTimer = setTimeout(() => { el.style.display = 'none'; }, 4200);
    }

    function actualizarHudArcade() {
        document.getElementById('hudEnergia').textContent   = `${energiaActual} / 5`;
        document.getElementById('hudPlumas').textContent    = plumasActuales.toLocaleString('es-MX');
        document.getElementById('hudPlumasHoy').textContent = `${plumasHoyActual} / ${TOPE_DIARIO}`;
    }

    async function apiIniciarPartida(juego) {
        const resp = await fetch('/alumno/minijuegos/iniciar', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': ARCADE_CSRF,
            },
            body: JSON.stringify({ csrf_token: ARCADE_CSRF, juego }),
        });
        const data = await resp.json();
        if (!resp.ok || !data.ok) {
            throw new Error(data.error || 'No se pudo iniciar la partida.');
        }
        energiaActual = Number(data.energia_restante ?? energiaActual);
        actualizarHudArcade();
        return data.partida_token;
    }

    async function apiFinalizarPartida(juego, partidaToken, puntaje) {
        const resp = await fetch('/alumno/minijuegos/finalizar', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': ARCADE_CSRF,
            },
            body: JSON.stringify({
                csrf_token: ARCADE_CSRF,
                juego,
                partida_token: partidaToken,
                puntaje: Math.max(0, Math.round(puntaje)),
            }),
        });
        const data = await resp.json();
        if (!resp.ok || !data.ok) {
            throw new Error(data.error || 'No se pudo guardar el resultado.');
        }
        plumasActuales  = Number(data.plumas_totales ?? plumasActuales);
        plumasHoyActual = Number(data.plumas_hoy ?? plumasHoyActual);
        energiaActual   = Number(data.energia_restante ?? energiaActual);
        actualizarHudArcade();
        return data;
    }

    function cambiarJuegoArcade(clave, btn) {
        if (vueloState.running || memState.running) {
            mostrarToastArcade('Termina tu partida actual antes de cambiar de minijuego.');
            return;
        }
        juegoTabActivo = clave;
        document.querySelectorAll('.arc-tab').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');

        document.getElementById('panelVuelo').style.display         = clave === 'vuelo_aguila' ? 'block' : 'none';
        document.getElementById('panelMemoria').style.display       = clave === 'memoria_rapida' ? 'block' : 'none';
        document.getElementById('rankingVueloWrap').style.display   = clave === 'vuelo_aguila' ? 'block' : 'none';
        document.getElementById('rankingMemoriaWrap').style.display = clave === 'memoria_rapida' ? 'block' : 'none';
        document.getElementById('tituloRankingLateral').textContent = clave === 'vuelo_aguila' ? 'Top Vuelo del Águila' : 'Top Memoria ABP';
    }

    // =========================================================================
    // MINIJUEGO 1: VUELO DEL AGUILA (HTML5 CANVAS)
    // =========================================================================
    const canvas = document.getElementById('vueloCanvas');
    const ctx    = canvas.getContext('2d');

    const vueloState = {
        running: false,
        token: null,
        rafId: null,
        lastTs: 0,
        score: 0,
        bird: { x: 145, y: 170, vy: 0, r: 16, wingPhase: 0 },
        pipes: [],
        feathers: [],
        spawnTimer: 0,
        bgOffset: 0,
    };

    function dibujarFondoVuelo() {
        const g = ctx.createLinearGradient(0, 0, 0, canvas.height);
        g.addColorStop(0, '#0F172A');
        g.addColorStop(0.65, '#1E3A8A');
        g.addColorStop(1, '#0284C7');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // Nubes suaves paralaje
        ctx.fillStyle = 'rgba(255, 255, 255, 0.12)';
        for (let i = 0; i < 4; i++) {
            const cx = ((i * 210) - (vueloState.bgOffset * 0.4)) % (canvas.width + 160);
            const px = cx < -80 ? cx + canvas.width + 160 : cx;
            const py = 58 + (i % 2) * 44;
            ctx.beginPath();
            ctx.arc(px, py, 22, 0, Math.PI * 2);
            ctx.arc(px + 20, py - 6, 26, 0, Math.PI * 2);
            ctx.arc(px + 42, py, 19, 0, Math.PI * 2);
            ctx.fill();
        }

        // Suelo estilizado
        ctx.fillStyle = '#0B1120';
        ctx.fillRect(0, canvas.height - 24, canvas.width, 24);
        ctx.fillStyle = '#38BDF8';
        ctx.fillRect(0, canvas.height - 24, canvas.width, 3);
    }

    function dibujarAguilaCanvas(b) {
        ctx.save();
        ctx.translate(b.x, b.y);
        const tilt = Math.max(-0.45, Math.min(0.65, b.vy * 0.0018));
        ctx.rotate(tilt);

        // Aura suave
        ctx.beginPath();
        ctx.arc(0, 0, b.r + 7, 0, Math.PI * 2);
        ctx.fillStyle = AGUILA_PAL.aura + '33';
        ctx.fill();

        // Ala batiente
        const wingY = Math.sin(b.wingPhase) * 9;
        ctx.fillStyle = AGUILA_PAL.alas;
        ctx.beginPath();
        ctx.moveTo(-4, -2);
        ctx.quadraticCurveTo(-22, -16 + wingY, -14, 8 + wingY * 0.4);
        ctx.closePath();
        ctx.fill();

        // Cuerpo
        ctx.fillStyle = AGUILA_PAL.cuerpo;
        ctx.beginPath();
        ctx.ellipse(-2, 2, 16, 12, 0, 0, Math.PI * 2);
        ctx.fill();

        // Pecho
        ctx.fillStyle = AGUILA_PAL.pecho;
        ctx.beginPath();
        ctx.ellipse(2, 6, 10, 6, 0, 0, Math.PI * 2);
        ctx.fill();

        // Cabeza
        ctx.fillStyle = AGUILA_PAL.cabeza;
        ctx.beginPath();
        ctx.arc(10, -5, 10, 0, Math.PI * 2);
        ctx.fill();

        // Pico
        ctx.fillStyle = '#F59E0B';
        ctx.beginPath();
        ctx.moveTo(18, -7);
        ctx.lineTo(27, -3);
        ctx.lineTo(18, 1);
        ctx.closePath();
        ctx.fill();

        // Ojo
        ctx.fillStyle = '#0F172A';
        ctx.beginPath();
        ctx.arc(13, -7, 2.5, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#FFFFFF';
        ctx.beginPath();
        ctx.arc(13.8, -7.8, 0.9, 0, Math.PI * 2);
        ctx.fill();

        ctx.restore();
    }

    function dibujarVuelo() {
        dibujarFondoVuelo();

        // Columnas
        vueloState.pipes.forEach((p) => {
            const topH = p.gapY - p.gapH / 2;
            const botY = p.gapY + p.gapH / 2;
            const botH = canvas.height - 24 - botY;

            ctx.fillStyle = '#334155';
            ctx.strokeStyle = '#38BDF8';
            ctx.lineWidth = 2;

            ctx.fillRect(p.x, 0, p.w, topH);
            ctx.strokeRect(p.x, -2, p.w, topH + 2);
            ctx.fillStyle = '#0284C7';
            ctx.fillRect(p.x - 4, topH - 14, p.w + 8, 14);

            ctx.fillStyle = '#334155';
            ctx.fillRect(p.x, botY, p.w, botH);
            ctx.strokeRect(p.x, botY, p.w, botH + 2);
            ctx.fillStyle = '#0284C7';
            ctx.fillRect(p.x - 4, botY, p.w + 8, 14);
        });

        // Plumas coleccionables
        vueloState.feathers.forEach((f) => {
            if (f.taken) return;
            ctx.save();
            ctx.translate(f.x, f.y);
            ctx.rotate(-0.45);
            ctx.fillStyle = '#FACC15';
            ctx.beginPath();
            ctx.ellipse(0, 0, 12, 5.5, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.strokeStyle = '#FEF9C3';
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(-11, 0);
            ctx.lineTo(11, 0);
            ctx.stroke();
            ctx.restore();
        });

        dibujarAguilaCanvas(vueloState.bird);
    }

    function aletearVuelo() {
        if (!vueloState.running) return;
        vueloState.bird.vy = -275;
    }

    function pasoVuelo(ts) {
        if (!vueloState.running) return;
        if (!vueloState.lastTs) vueloState.lastTs = ts;
        const dt = Math.min(0.04, (ts - vueloState.lastTs) / 1000);
        vueloState.lastTs = ts;

        const b = vueloState.bird;
        b.vy += 760 * dt;
        b.y  += b.vy * dt;
        b.wingPhase += dt * 16;

        const speed = 175 + Math.min(95, vueloState.score * 0.45);
        vueloState.bgOffset += speed * dt;
        vueloState.spawnTimer += dt;

        if (vueloState.spawnTimer >= 1.55) {
            vueloState.spawnTimer = 0;
            const gapH = Math.max(104, 134 - Math.floor(vueloState.score / 40) * 3);
            const gapY = 82 + Math.random() * (canvas.height - 190);
            const pipeX = canvas.width + 20;
            vueloState.pipes.push({ x: pipeX, w: 54, gapY, gapH, passed: false });

            if (Math.random() < 0.72) {
                vueloState.feathers.push({
                    x: pipeX + 27,
                    y: gapY + (Math.random() * 44 - 22),
                    r: 12,
                    taken: false,
                });
            }
        }

        // Actualizar columnas y colisiones
        for (let i = vueloState.pipes.length - 1; i >= 0; i--) {
            const p = vueloState.pipes[i];
            p.x -= speed * dt;

            if (!p.passed && p.x + p.w < b.x) {
                p.passed = true;
                vueloState.score += 5;
                document.getElementById('vueloScoreLive').textContent = String(vueloState.score);
            }

            const topH = p.gapY - p.gapH / 2;
            const botY = p.gapY + p.gapH / 2;
            if (b.x + 12 > p.x && b.x - 12 < p.x + p.w) {
                if (b.y - 11 < topH || b.y + 11 > botY) {
                    terminarVueloAguila();
                    return;
                }
            }

            if (p.x + p.w < -20) {
                vueloState.pipes.splice(i, 1);
            }
        }

        // Actualizar plumas coleccionables
        for (let i = vueloState.feathers.length - 1; i >= 0; i--) {
            const f = vueloState.feathers[i];
            f.x -= speed * dt;
            if (!f.taken) {
                const dx = f.x - b.x;
                const dy = f.y - b.y;
                if ((dx * dx + dy * dy) <= 28 * 28) {
                    f.taken = true;
                    vueloState.score += 10;
                    document.getElementById('vueloScoreLive').textContent = String(vueloState.score);
                }
            }
            if (f.x < -30) {
                vueloState.feathers.splice(i, 1);
            }
        }

        // Limites techo / suelo
        if (b.y - 12 < 0 || b.y + 12 > canvas.height - 24) {
            terminarVueloAguila();
            return;
        }

        dibujarVuelo();
        vueloState.rafId = requestAnimationFrame(pasoVuelo);
    }

    async function iniciarVueloAguila() {
        if (peticionEnCurso || vueloState.running) return;
        const btn = document.getElementById('btnIniciarVuelo');
        peticionEnCurso = true;
        btn.disabled = true;
        btn.textContent = 'Preparando vuelo...';

        try {
            const token = await apiIniciarPartida('vuelo_aguila');
            vueloState.token      = token;
            vueloState.running    = true;
            vueloState.lastTs     = 0;
            vueloState.score      = 0;
            vueloState.pipes      = [];
            vueloState.feathers   = [];
            vueloState.spawnTimer = 0.8;
            vueloState.bird       = { x: 145, y: 170, vy: -120, r: 16, wingPhase: 0 };

            document.getElementById('vueloScoreLive').textContent = '0';
            document.getElementById('vueloOverlay').style.display = 'none';
            vueloState.rafId = requestAnimationFrame(pasoVuelo);
        } catch (err) {
            mostrarToastArcade(err.message || 'No tienes suficiente Energía.');
        } finally {
            peticionEnCurso = false;
            btn.disabled = false;
            btn.textContent = 'Iniciar Vuelo (1 Energía)';
        }
    }

    async function terminarVueloAguila() {
        if (!vueloState.running) return;
        vueloState.running = false;
        if (vueloState.rafId) cancelAnimationFrame(vueloState.rafId);
        dibujarVuelo();

        const overlay   = document.getElementById('vueloOverlay');
        const resBox    = document.getElementById('vueloOverlayResult');
        const pill      = document.getElementById('vueloOverlayPill');
        const titulo    = document.getElementById('vueloOverlayTitulo');
        const texto     = document.getElementById('vueloOverlayTexto');
        const btn       = document.getElementById('btnIniciarVuelo');

        pill.textContent   = 'Vuelo finalizado';
        titulo.textContent = `Puntaje: ${vueloState.score} pts`;
        texto.textContent  = 'Guardando tu resultado y calculando tus Plumas Doradas...';
        resBox.style.display = 'none';
        btn.disabled       = true;
        overlay.style.display = 'flex';

        try {
            const data = await apiFinalizarPartida('vuelo_aguila', vueloState.token, vueloState.score);
            const recordTxt = data.es_nuevo_record ? ' · Nuevo récord personal' : '';
            pill.textContent = data.es_nuevo_record ? 'Nuevo Récord Personal' : 'Partida Registrada';
            texto.textContent = data.tope_alcanzado
                ? 'Alcanzaste el tope diario de Plumas en minijuegos, pero tu puntaje quedó guardado en el ranking.'
                : 'Tus Plumas Doradas ya fueron acreditadas en tu cuenta.';

            resBox.innerHTML = `<strong>+${data.plumas_ganadas} Plumas Doradas</strong>${recordTxt}<br>Mejor marca personal: <strong>${Number(data.mejor_puntaje).toLocaleString('es-MX')} pts</strong>`;
            resBox.style.display = 'block';

            document.getElementById('vueloBestLive').textContent = String(data.mejor_puntaje);
            document.getElementById('sideBestVuelo').textContent = `${Number(data.mejor_puntaje).toLocaleString('es-MX')} pts`;
        } catch (err) {
            texto.textContent = err.message || 'No se pudo registrar el puntaje.';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Jugar de nuevo (1 Energía)';
        }
    }

    document.getElementById('vueloStage').addEventListener('pointerdown', (e) => {
        if (e.target.closest('button')) return;
        aletearVuelo();
    });

    window.addEventListener('keydown', (e) => {
        if (juegoTabActivo === 'vuelo_aguila' && vueloState.running && (e.code === 'Space' || e.code === 'ArrowUp')) {
            e.preventDefault();
            aletearVuelo();
        }
    });

    // Render inicial del canvas en reposo
    dibujarVuelo();

    // =========================================================================
    // MINIJUEGO 2: MEMORIA ABP (8 PARES VECTORIALES SIN EMOJIS)
    // =========================================================================
    const MEMORIA_PARES = [
        {
            clave: 'hito',
            label: 'Hito ABP',
            color: '#0284C7',
            svg: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path><line x1="4" y1="22" x2="4" y2="15"></line></svg>',
        },
        {
            clave: 'rubrica',
            label: 'Rúbrica',
            color: '#10B981',
            svg: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>',
        },
        {
            clave: 'equipo',
            label: 'Equipo',
            color: '#7C3AED',
            svg: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',
        },
        {
            clave: 'insignia',
            label: 'Insignia',
            color: '#D97706',
            svg: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>',
        },
        {
            clave: 'meta',
            label: 'Meta',
            color: '#EF4444',
            svg: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg>',
        },
        {
            clave: 'sinergia',
            label: 'Sinergia',
            color: '#0EA5E9',
            svg: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>',
        },
        {
            clave: 'racha',
            label: 'Racha',
            color: '#F97316',
            svg: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path></svg>',
        },
        {
            clave: 'lider',
            label: 'Liderazgo',
            color: '#EC4899',
            svg: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"></path></svg>',
        },
    ];

    const memState = {
        running: false,
        token: null,
        timerId: null,
        tiempo: 75,
        movs: 0,
        pares: 0,
        bloqueado: false,
        abiertas: [],
    };

    function construirTableroMemoria() {
        const grid = document.getElementById('memoriaGrid');
        grid.innerHTML = '';

        const mazo = [...MEMORIA_PARES, ...MEMORIA_PARES]
            .map((c) => ({ ...c, orden: Math.random() }))
            .sort((a, b) => a.orden - b.orden);

        mazo.forEach((carta) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mem-card';
            btn.dataset.clave = carta.clave;
            btn.innerHTML = `
                <span class="mem-back">ABP</span>
                <span class="mem-front">
                    <span style="color: ${carta.color}; display: flex;">${carta.svg}</span>
                    <span class="mem-card-label">${carta.label}</span>
                </span>
            `;
            btn.addEventListener('click', () => voltearCartaMemoria(btn));
            grid.appendChild(btn);
        });
    }

    function voltearCartaMemoria(card) {
        if (!memState.running || memState.bloqueado) return;
        if (card.classList.contains('revealed') || card.classList.contains('matched')) return;

        card.classList.add('revealed');
        memState.abiertas.push(card);

        if (memState.abiertas.length < 2) return;

        memState.movs += 1;
        document.getElementById('memMovsLive').textContent = String(memState.movs);

        const [c1, c2] = memState.abiertas;
        if (c1.dataset.clave === c2.dataset.clave) {
            c1.classList.add('matched');
            c2.classList.add('matched');
            memState.abiertas = [];
            memState.pares += 1;
            document.getElementById('memParesLive').textContent = `${memState.pares} / 8`;

            if (memState.pares === 8) {
                terminarMemoriaAbp(true);
            }
        } else {
            memState.bloqueado = true;
            setTimeout(() => {
                c1.classList.remove('revealed');
                c2.classList.remove('revealed');
                memState.abiertas = [];
                memState.bloqueado = false;
            }, 650);
        }
    }

    async function iniciarMemoriaAbp() {
        if (peticionEnCurso || memState.running) return;
        const btn = document.getElementById('btnIniciarMemoria');
        peticionEnCurso = true;
        btn.disabled = true;
        btn.textContent = 'Barajando tarjetas...';

        try {
            const token = await apiIniciarPartida('memoria_rapida');
            memState.token     = token;
            memState.running   = true;
            memState.tiempo    = 75;
            memState.movs      = 0;
            memState.pares     = 0;
            memState.bloqueado = false;
            memState.abiertas  = [];

            document.getElementById('memTiempoLive').textContent = '75s';
            document.getElementById('memParesLive').textContent  = '0 / 8';
            document.getElementById('memMovsLive').textContent   = '0';

            construirTableroMemoria();
            document.getElementById('memoriaOverlay').style.display = 'none';

            clearInterval(memState.timerId);
            memState.timerId = setInterval(() => {
                memState.tiempo -= 1;
                document.getElementById('memTiempoLive').textContent = `${Math.max(0, memState.tiempo)}s`;
                if (memState.tiempo <= 0) {
                    terminarMemoriaAbp(false);
                }
            }, 1000);
        } catch (err) {
            mostrarToastArcade(err.message || 'No tienes suficiente Energía.');
        } finally {
            peticionEnCurso = false;
            btn.disabled = false;
            btn.textContent = 'Iniciar Desafío (1 Energía)';
        }
    }

    async function terminarMemoriaAbp(completo) {
        if (!memState.running) return;
        memState.running = false;
        clearInterval(memState.timerId);

        const basePares  = memState.pares * 80;
        const bonoTiempo = completo ? memState.tiempo * 7 : 0;
        const bonoEfic   = completo ? Math.max(0, (24 - memState.movs) * 18) : 0;
        const puntaje    = basePares + bonoTiempo + bonoEfic;

        const overlay = document.getElementById('memoriaOverlay');
        const resBox  = document.getElementById('memOverlayResult');
        const pill    = document.getElementById('memOverlayPill');
        const titulo  = document.getElementById('memOverlayTitulo');
        const texto   = document.getElementById('memOverlayTexto');
        const btn     = document.getElementById('btnIniciarMemoria');

        pill.textContent   = completo ? 'Tablero completado' : 'Tiempo agotado';
        titulo.textContent = `Puntaje: ${puntaje} pts`;
        texto.textContent  = 'Registrando tu desempeño y sumando Plumas Doradas...';
        resBox.style.display = 'none';
        btn.disabled       = true;
        overlay.style.display = 'flex';

        try {
            const data = await apiFinalizarPartida('memoria_rapida', memState.token, puntaje);
            const recordTxt = data.es_nuevo_record ? ' · Nuevo récord personal' : '';
            pill.textContent = data.es_nuevo_record ? 'Nuevo Récord Personal' : (completo ? 'Desafío Superado' : 'Partida Registrada');
            texto.textContent = data.tope_alcanzado
                ? 'Llegaste al límite diario de Plumas en minijuegos, pero tu marca se guardó en el ranking.'
                : `Encontraste ${memState.pares} de 8 pares en ${memState.movs} intentos.`;

            resBox.innerHTML = `<strong>+${data.plumas_ganadas} Plumas Doradas</strong>${recordTxt}<br>Mejor marca personal: <strong>${Number(data.mejor_puntaje).toLocaleString('es-MX')} pts</strong>`;
            resBox.style.display = 'block';

            document.getElementById('sideBestMemoria').textContent = `${Number(data.mejor_puntaje).toLocaleString('es-MX')} pts`;
        } catch (err) {
            texto.textContent = err.message || 'No se pudo guardar el resultado.';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Jugar de nuevo (1 Energía)';
        }
    }

    construirTableroMemoria();
</script>
<?php
declare(strict_types=1);

use App\Core\AguilaAvatar;
use App\Core\Security;

$escenario = $perfil['equipo']['escenario'] ?? null;
$animacion = $perfil['equipo']['animacion'] ?? null;
$bgHeroA   = is_array($escenario) && !empty($escenario['color_a']) ? (string)$escenario['color_a'] : '#0F172A';
$bgHeroB   = is_array($escenario) && !empty($escenario['color_b']) ? (string)$escenario['color_b'] : '#0284C7';

$especieInfo = AguilaAvatar::ESPECIES[$perfil['especie']] ?? ['nombre' => 'Águila Real'];
$sig         = $perfil['siguiente_nivel'] ?? null;

$svgEmblemas = [
    'emblem-bronze'  => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"></circle><path d="M12 9v4l2 2"></path></svg>',
    'emblem-target'  => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg>',
    'emblem-pioneer' => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path><line x1="4" y1="22" x2="4" y2="15"></line></svg>',
    'emblem-fire'    => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path></svg>',
    'emblem-diamond' => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12l4 6-10 13L2 9Z"></path><path d="M2 9h20"></path></svg>',
    'emblem-owl'     => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>',
    'emblem-math'    => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"></rect><line x1="8" y1="6" x2="16" y2="6"></line></svg>',
    'emblem-globe'   => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line></svg>',
    'emblem-synergy' => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline></svg>',
    'emblem-shield'  => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg>',
    'emblem-rocket'  => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"></path><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"></path></svg>',
    'emblem-crown'   => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"></path></svg>',
];

$pastasColores = [
    'azul_marino' => 'linear-gradient(135deg, #0F172A, #1E3A8A)',
    'esmeralda'   => 'linear-gradient(135deg, #064E3B, #059669)',
    'carmesi'     => 'linear-gradient(135deg, #7F1D1D, #DC2626)',
    'amatista'    => 'linear-gradient(135deg, #4C1D95, #7C3AED)',
    'dorado'      => 'linear-gradient(135deg, #78350F, #D97706)',
    'grafito'     => 'linear-gradient(135deg, #111827, #374151)',
];
$pastaCss = $pastasColores[$perfil['cuaderno']['tema_pasta'] ?? 'azul_marino'] ?? $pastasColores['azul_marino'];
?>
<?= AguilaAvatar::renderCssAnimaciones() ?>

<div class="content-pad" style="max-width: 1180px;">

    <?php if ($esPropio): ?>
        <div class="flash-banner success" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
            <span>Así ven tu perfil público tus compañeros, docentes y familia.</span>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="/alumno/personaje" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Personalizar Águila</a>
                <a href="/alumno/insignias" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Gestionar Insignias</a>
                <a href="/alumno/configuracion" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Privacidad</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- HERO DEL PERFIL -->
    <div style="border-radius: 22px; overflow: hidden; border: 1px solid var(--border); background: linear-gradient(135deg, <?= Security::e($bgHeroA) ?>, <?= Security::e($bgHeroB) ?>); color: #FFFFFF; padding: 28px; margin-bottom: 22px; position: relative; box-shadow: 0 18px 40px -20px rgba(15, 23, 42, 0.45);">
        <div class="perfil-hero-grid" style="display: grid; grid-template-columns: minmax(220px, 260px) 1fr; gap: 26px; align-items: center;">
            <!-- PEDESTAL DEL AGUILA -->
            <div style="background: rgba(15, 23, 42, 0.48); border: 1px solid rgba(255, 255, 255, 0.18); border-radius: 20px; padding: 18px; text-align: center;">
                <div style="display: flex; justify-content: center; align-items: center; min-height: 204px;">
                    <?= AguilaAvatar::renderSvg($perfil['especie'], (int)$perfil['xp_total'], $perfil['equipo'], 200, true) ?>
                </div>
                <div style="margin-top: 8px; font-size: 12.5px; font-weight: 700; color: #F8FAFC;">
                    <?= Security::e($especieInfo['nombre']) ?> · <?= Security::e($perfil['etapa']['nombre']) ?>
                </div>
                <?php if (is_array($animacion)): ?>
                    <small style="display: inline-block; margin-top: 4px; padding: 3px 10px; border-radius: 999px; background: rgba(255,255,255,0.16); font-size: 11px;">
                        Animación: <?= Security::e($animacion['nombre']) ?>
                    </small>
                <?php endif; ?>
            </div>

            <!-- IDENTIDAD Y ESTADISTICAS PUBLICAS -->
            <div>
                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 12px;">
                    <div style="width: 58px; height: 58px; border-radius: 16px; background: rgba(255,255,255,0.18); border: 2px solid rgba(255,255,255,0.45); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; overflow: hidden; flex-shrink: 0;">
                        <?php if (!empty($perfil['foto_url'])): ?>
                            <img src="<?= Security::e($perfil['foto_url']) ?>" alt="Foto" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <?= Security::e($perfil['iniciales']) ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span style="display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; padding: 4px 10px; border-radius: 999px; background: rgba(255,255,255,0.2); margin-bottom: 4px;">
                            Nivel <?= (int)$perfil['numero_nivel'] ?> · <?= Security::e($perfil['nivel_titulo']) ?>
                        </span>
                        <h2 style="margin: 0; font-size: 26px; font-weight: 800; color: #FFFFFF; line-height: 1.15;">
                            <?= Security::e($perfil['nombre_completo']) ?>
                        </h2>
                        <p style="margin: 4px 0 0; font-size: 13px; color: rgba(255,255,255,0.88);">
                            <?= (int)$perfil['semestre'] ?>° Semestre · Grupo <?= Security::e($perfil['grupo_codigo']) ?> · <?= Security::e($perfil['carrera_nombre']) ?>
                            <?php if (!empty($perfil['titulo_perfil'])): ?>
                                · <strong><?= Security::e($perfil['titulo_perfil']) ?></strong>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <!-- BARRA DE NIVEL -->
                <div style="background: rgba(15, 23, 42, 0.42); border-radius: 14px; padding: 12px 14px; margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 700; margin-bottom: 6px;">
                        <span>
                            <?php if ($sig !== null): ?>
                                Rumbo a Nivel <?= (int)$sig['numero_nivel'] ?>: <?= Security::e($sig['titulo']) ?>
                            <?php else: ?>
                                Rango Máximo Alcanzado
                            <?php endif; ?>
                        </span>
                        <span><?= number_format((int)$perfil['xp_total']) ?> XP<?= $sig !== null ? ' / ' . number_format((int)$sig['xp_minimo']) . ' XP' : '' ?></span>
                    </div>
                    <div style="height: 10px; border-radius: 999px; background: rgba(255,255,255,0.18); overflow: hidden;">
                        <div style="height: 100%; width: <?= (int)$perfil['pct_nivel'] ?>%; border-radius: 999px; background: linear-gradient(90deg, #38BDF8, #FACC15);"></div>
                    </div>
                </div>

                <!-- TARJETAS KPI PUBLICAS -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 10px;">
                    <div style="background: rgba(15, 23, 42, 0.38); border: 1px solid rgba(255,255,255,0.15); border-radius: 14px; padding: 12px;">
                        <span style="display: block; font-size: 11px; color: rgba(255,255,255,0.78);">Experiencia Total</span>
                        <strong style="font-size: 19px; font-weight: 800;"><?= number_format((int)$perfil['xp_total']) ?> XP</strong>
                    </div>
                    <div style="background: rgba(15, 23, 42, 0.38); border: 1px solid rgba(255,255,255,0.15); border-radius: 14px; padding: 12px;">
                        <span style="display: block; font-size: 11px; color: rgba(255,255,255,0.78);">Racha Puntual</span>
                        <strong style="font-size: 19px; font-weight: 800;"><?= (int)$perfil['racha_entregas_tiempo'] ?> hitos</strong>
                    </div>
                    <div style="background: rgba(15, 23, 42, 0.38); border: 1px solid rgba(255,255,255,0.15); border-radius: 14px; padding: 12px;">
                        <span style="display: block; font-size: 11px; color: rgba(255,255,255,0.78);">Insignias Ganadas</span>
                        <strong style="font-size: 19px; font-weight: 800;"><?= (int)$perfil['total_insignias_obtenidas'] ?></strong>
                    </div>
                    <?php if ($esPropio): ?>
                        <div style="background: rgba(250, 204, 21, 0.22); border: 1px solid rgba(250, 204, 21, 0.45); border-radius: 14px; padding: 12px;">
                            <span style="display: block; font-size: 11px; color: #FEF08A;">Mis Plumas Doradas</span>
                            <strong style="font-size: 19px; font-weight: 800; color: #FEF08A;"><?= number_format((int)$perfil['plumas_doradas']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="perfil-body-grid" style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 20px; align-items: start;">
        <!-- VITRINA PUBLICA DE INSIGNIAS -->
        <div class="card">
            <div class="card-header" style="margin-bottom: 14px;">
                <div>
                    <h3>Vitrina Pública de Insignias</h3>
                    <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 3px;">
                        Medallas que el estudiante eligió exhibir en su perfil.
                    </p>
                </div>
            </div>

            <?php if (!$perfil['mostrar_insignias']): ?>
                <div class="empty-state" style="padding: 28px 16px;">
                    Este estudiante configuró su vitrina de insignias en modo privado.
                </div>
            <?php elseif (empty($perfil['insignias_visibles'])): ?>
                <div class="empty-state" style="padding: 28px 16px;">
                    Todavía no hay insignias públicas en esta vitrina.
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(185px, 1fr)); gap: 12px;">
                    <?php foreach ($perfil['insignias_visibles'] as $ins): ?>
                        <?php
                        $css = $ins['emblema_css'] ?: 'emblem-bronze';
                        $svg = $svgEmblemas[$css] ?? $svgEmblemas['emblem-bronze'];
                        ?>
                        <div style="padding: 14px; border-radius: 16px; background: var(--bg-body); border: 1px solid var(--border); text-align: center;">
                            <div class="emblem-badge <?= Security::e($css) ?>" style="width: 52px; height: 52px; margin: 0 auto 10px; border-radius: 14px; display: flex; align-items: center; justify-content: center;">
                                <?= $svg ?>
                            </div>
                            <div style="font-weight: 700; font-size: 13.5px; color: var(--text-dark); margin-bottom: 4px;">
                                <?= Security::e($ins['nombre']) ?>
                            </div>
                            <p style="font-size: 11.5px; color: var(--text-muted); line-height: 1.4; margin: 0;">
                                <?= Security::e($ins['descripcion']) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- CUADERNO DE STICKERS + RECORDS DE MINIJUEGOS -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div class="card">
                <div class="card-header" style="margin-bottom: 12px;">
                    <div>
                        <h3><?= Security::e($perfil['cuaderno']['titulo'] ?? 'Cuaderno ABP') ?></h3>
                        <p style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Portada personalizada con stickers</p>
                    </div>
                </div>

                <div style="position: relative; height: 220px; border-radius: 16px; background: <?= Security::e($pastaCss) ?>; border-left: 14px solid rgba(0, 0, 0, 0.25); box-shadow: inset 0 0 0 1px rgba(255,255,255,0.16); overflow: hidden; padding: 16px;">
                    <div style="position: absolute; top: 14px; left: 16px; right: 16px; background: rgba(255,255,255,0.92); color: #0F172A; border-radius: 10px; padding: 8px 12px; font-weight: 800; font-size: 13px; text-align: center; pointer-events: none;">
                        <?= Security::e($perfil['cuaderno']['titulo'] ?? 'Mi Cuaderno ABP') ?>
                    </div>

                    <?php if (empty($perfil['cuaderno']['stickers'])): ?>
                        <div style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; padding: 64px 20px 16px; text-align: center; color: rgba(255,255,255,0.75); font-size: 12.5px;">
                            Cuaderno listo para pegar stickers desbloqueados.
                        </div>
                    <?php else: ?>
                        <?php foreach ($perfil['cuaderno']['stickers'] as $st): ?>
                            <?php
                            $sx  = max(5, min(88, (float)($st['x'] ?? 50)));
                            $sy  = max(25, min(86, (float)($st['y'] ?? 55)));
                            $rot = max(-45, min(45, (int)($st['rot'] ?? 0)));
                            $col = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($st['color'] ?? '')) ? $st['color'] : '#FACC15';
                            $lbl = mb_substr((string)($st['label'] ?? 'ABP'), 0, 16);
                            ?>
                            <span style="position: absolute; left: <?= $sx ?>%; top: <?= $sy ?>%; transform: translate(-50%, -50%) rotate(<?= $rot ?>deg); background: <?= Security::e($col) ?>; color: #0F172A; font-weight: 800; font-size: 11px; padding: 5px 10px; border-radius: 999px; border: 2px solid #FFFFFF; box-shadow: 0 4px 10px rgba(0,0,0,0.28); white-space: nowrap;">
                                <?= Security::e($lbl) ?>
                            </span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="margin-bottom: 10px;">
                    <h3>Récords del Águila</h3>
                </div>
                <?php if (empty($perfil['records_juegos'])): ?>
                    <p style="font-size: 12.5px; color: var(--text-muted); margin: 0;">Aún no registra marcas en los minijuegos del Águila.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ($perfil['records_juegos'] as $rec): ?>
                            <?php
                            $jNombre = match ($rec['juego_clave']) {
                                'vuelo_aguila'   => 'Vuelo del Águila',
                                'memoria_rapida' => 'Memoria ABP',
                                default          => ucfirst(str_replace('_', ' ', (string)$rec['juego_clave'])),
                            };
                            ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; border-radius: 12px; background: var(--bg-body); border: 1px solid var(--border);">
                                <div>
                                    <strong style="font-size: 13px; color: var(--text-dark);"><?= Security::e($jNombre) ?></strong>
                                    <small style="display: block; color: var(--text-muted);"><?= (int)$rec['partidas'] ?> partida(s)</small>
                                </div>
                                <span class="badge estrategico"><?= number_format((int)$rec['mejor_puntaje']) ?> pts</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    @media (max-width: 900px) {
        .perfil-hero-grid,
        .perfil-body-grid {
            grid-template-columns: 1fr !important;
        }
    }
</style>
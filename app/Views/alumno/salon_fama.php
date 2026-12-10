<?php
declare(strict_types=1);

use App\Core\AguilaAvatar;
use App\Core\Security;

$topXp      = $datosFama['top_xp'] ?? [];
$topRacha   = $datosFama['top_racha'] ?? [];
$topJuegos  = $datosFama['top_juegos'] ?? [];
$miSemestre = (int)($datosFama['mi_semestre'] ?? 1);
$miGrupo    = (string)($datosFama['mi_grupo'] ?? '101');
?>
<div class="content-pad" style="max-width: 1220px;">

    <div class="level-hero" style="margin-bottom: 22px;">
        <div class="level-hero-left">
            <div class="rank-shield">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                    <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                    <path d="M4 22h16"></path>
                    <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                </svg>
            </div>
            <div class="level-hero-text">
                <span class="level-pill">Reconocimiento Estudiantil ABP</span>
                <h3>Salón de la Fama — <?= $alcance === 'plantel' ? 'Todo el Plantel' : ($miSemestre . '° Semestre · Grupo ' . Security::e($miGrupo)) ?></h3>
                <p>Reconoce a los estudiantes con mayor constancia, experiencia acumulada y récords del Águila. Haz clic en cualquier compañero para visitar su perfil público.</p>
            </div>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/perfil/alumno/<?= (int)$miId ?>" class="btn-action-primary" style="background: #FFFFFF; color: #0F172A;">
                Ver mi perfil público &rarr;
            </a>
        </div>
    </div>

    <div class="controls-bar" style="margin-bottom: 20px;">
        <div class="filter-tabs">
            <a href="/alumno/salon-fama?alcance=grupo" class="filter-tab <?= $alcance === 'grupo' ? 'active' : '' ?>" style="text-decoration: none;">
                Mi Grupo (<?= $miSemestre ?>° · <?= Security::e($miGrupo) ?>)
            </a>
            <a href="/alumno/salon-fama?alcance=plantel" class="filter-tab <?= $alcance === 'plantel' ? 'active' : '' ?>" style="text-decoration: none;">
                Top del Plantel
            </a>
        </div>
    </div>

    <div class="salon-fama-grid" style="display: grid; grid-template-columns: 1.45fr 1fr; gap: 20px; align-items: start;">
        <!-- RANKING PRINCIPAL DE XP Y NIVEL -->
        <div class="card">
            <div class="card-header" style="margin-bottom: 14px;">
                <div>
                    <h3>Top Experiencia y Nivel ABP</h3>
                    <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">Clasificación positiva basada en XP e insignias obtenidas.</p>
                </div>
            </div>

            <?php if (empty($topXp)): ?>
                <div class="empty-state">Todavía no hay estudiantes activos registrados en este filtro.</div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($topXp as $idx => $al): ?>
                        <?php
                        $pos    = $idx + 1;
                        $esYo   = (int)$al['id'] === (int)$miId;
                        $medBg  = match ($pos) {
                            1       => 'linear-gradient(135deg, #F59E0B, #FACC15)',
                            2       => 'linear-gradient(135deg, #64748B, #CBD5E1)',
                            3       => 'linear-gradient(135deg, #B45309, #F59E0B)',
                            default => 'var(--bg-panel)',
                        };
                        $medTxt = $pos <= 3 ? '#0F172A' : 'var(--text-muted)';
                        ?>
                        <a href="/perfil/alumno/<?= (int)$al['id'] ?>"
                           style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; border-radius: 14px; text-decoration: none; color: inherit; background: <?= $esYo ? 'rgba(2, 132, 199, 0.08)' : 'var(--bg-body)' ?>; border: 1px solid <?= $esYo ? 'var(--blue)' : 'var(--border)' ?>; transition: transform 0.15s ease;">
                            <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                                <div style="width: 32px; height: 32px; border-radius: 10px; background: <?= $medBg ?>; color: <?= $medTxt ?>; font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid var(--border);">
                                    #<?= $pos ?>
                                </div>

                                <div style="width: 46px; height: 46px; border-radius: 12px; background: var(--bg-panel); border: 1px solid var(--border); display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0;">
                                    <?= AguilaAvatar::renderSvg($al['avatar_clave'] ?? null, (int)$al['xp_total'], [], 44, false) ?>
                                </div>

                                <div style="min-width: 0;">
                                    <div style="font-weight: 700; font-size: 14px; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= Security::e($al['nombre_completo']) ?><?= $esYo ? ' (Tú)' : '' ?>
                                    </div>
                                    <small style="color: var(--text-muted); font-size: 12px;">
                                        Nivel <?= (int)$al['numero_nivel'] ?>: <?= Security::e($al['nivel_titulo']) ?>
                                        · Gpo <?= Security::e($al['grupo_codigo']) ?>
                                        · <?= (int)$al['total_insignias'] ?> insignia(s)
                                    </small>
                                </div>
                            </div>

                            <div style="text-align: right; flex-shrink: 0;">
                                <strong style="display: block; font-size: 15px; color: var(--blue);"><?= number_format((int)$al['xp_total']) ?> XP</strong>
                                <small style="font-size: 11px; color: var(--text-muted);">Ver perfil &rarr;</small>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- COLUMNA SECUNDARIA: RACHAS + MINIJUEGOS -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div class="card">
                <div class="card-header" style="margin-bottom: 12px;">
                    <h3>Rachas Más Constantes</h3>
                </div>

                <?php if (empty($topRacha)): ?>
                    <div class="empty-state" style="padding: 18px;">Aún no hay rachas de entregas puntuales registradas.</div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ($topRacha as $idx => $r): ?>
                            <a href="/perfil/alumno/<?= (int)$r['id'] ?>"
                               style="display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 12px; background: var(--bg-body); border: 1px solid var(--border); text-decoration: none; color: inherit;">
                                <div style="min-width: 0;">
                                    <strong style="display: block; font-size: 13px; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= ($idx + 1) ?>. <?= Security::e($r['nombre_completo']) ?>
                                    </strong>
                                    <small style="color: var(--text-muted); font-size: 11.5px;">Grupo <?= Security::e($r['grupo_codigo']) ?> · Nivel <?= (int)$r['numero_nivel'] ?></small>
                                </div>
                                <span class="badge estrategico" style="flex-shrink: 0;"><?= (int)$r['racha_entregas_tiempo'] ?> seguidos</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header" style="margin-bottom: 12px;">
                    <h3>Récords de Minijuegos</h3>
                </div>

                <?php if (empty($topJuegos)): ?>
                    <div class="empty-state" style="padding: 18px;">Todavía no hay marcas registradas en los minijuegos del Águila.</div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ($topJuegos as $idx => $j): ?>
                            <a href="/perfil/alumno/<?= (int)$j['id'] ?>"
                               style="display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 12px; background: var(--bg-body); border: 1px solid var(--border); text-decoration: none; color: inherit;">
                                <div style="min-width: 0;">
                                    <strong style="display: block; font-size: 13px; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= ($idx + 1) ?>. <?= Security::e($j['nombre_completo']) ?>
                                    </strong>
                                    <small style="color: var(--text-muted); font-size: 11.5px;">Grupo <?= Security::e($j['grupo_codigo']) ?></small>
                                </div>
                                <span class="badge autonomo" style="flex-shrink: 0;"><?= number_format((int)$j['mejor_puntaje']) ?> pts</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    @media (max-width: 920px) {
        .salon-fama-grid {
            grid-template-columns: 1fr !important;
        }
    }
</style>
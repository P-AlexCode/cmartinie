<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1220px;">
    <div class="page-header">
        <div>
            <h3>Constructor de Rúbricas Analíticas Socioformativas</h3>
            <p>Define criterios ponderados (total 100%) con descriptores para los 5 niveles de dominio y aplícalos al evaluar hitos en tus clases.</p>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <div>
                <h3>Nueva Rúbrica Analítica</h3>
                <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">
                    La escala de conversión automática aplica: Estratégico (100), Autónomo (90), Resolutivo (80), Receptivo (70) y Preformal (50).
                </p>
            </div>
            <span class="badge autonomo" id="rubricaTotalPeso">Suma de pesos: 100%</span>
        </div>

        <form action="/docente/rubricas/crear" method="POST" onsubmit="return validarSumaRubrica()">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

            <div style="display: grid; grid-template-columns: 1fr 1.4fr; gap: 14px; margin-bottom: 16px;">
                <div class="form-group" style="margin: 0;">
                    <label for="rubTitulo">Título de la Rúbrica *</label>
                    <input type="text" class="form-input" name="titulo" id="rubTitulo" placeholder="Ej. Rúbrica Prototipo Funcional ABP" required>
                </div>
                <div class="form-group" style="margin: 0;">
                    <label for="rubDesc">Descripción / Alcance</label>
                    <input type="text" class="form-input" name="descripcion" id="rubDesc" placeholder="Breve descripción de cuándo utilizar esta rúbrica...">
                </div>
            </div>

            <div id="criteriosContainer" style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 16px;"></div>

            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <button type="button" class="btn-secondary" onclick="agregarCriterioRubrica()">+ Agregar Criterio</button>
                <button type="submit" class="btn-primary">Guardar Rúbrica Analítica</button>
            </div>
        </form>
    </div>

    <!-- LISTADO DE RUBRICAS ACTIVAS -->
    <div style="display: flex; flex-direction: column; gap: 18px;">
        <?php if (empty($rubricas)): ?>
            <div class="card">
                <div class="empty-box">Aún no hay rúbricas analíticas registradas. Crea la primera arriba.</div>
            </div>
        <?php else: ?>
            <?php foreach ($rubricas as $rub): ?>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-header" style="align-items: flex-start;">
                        <div>
                            <h3><?= Security::e($rub['titulo']) ?></h3>
                            <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">
                                <?= Security::e($rub['descripcion'] ?: 'Sin descripción adicional.') ?> · Creada por <?= Security::e($rub['autor_nombre']) ?>
                            </p>
                        </div>
                        <?php if ((int)$rub['creado_por'] === (int)$docenteId): ?>
                            <form action="/docente/rubricas/desactivar" method="POST" style="margin: 0;">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                <input type="hidden" name="rubrica_id" value="<?= (int)$rub['id'] ?>">
                                <button type="submit" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; color: var(--danger);">Desactivar</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="doc-table">
                            <thead>
                                <tr>
                                    <th>Criterio</th>
                                    <th>Peso</th>
                                    <th>Estratégico (100)</th>
                                    <th>Autónomo (90)</th>
                                    <th>Resolutivo (80)</th>
                                    <th>Receptivo (70)</th>
                                    <th>Preformal (50)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rub['criterios'] as $c): ?>
                                    <?php
                                    $mapNiv = [];
                                    foreach ($c['niveles'] as $nv) {
                                        $mapNiv[$nv['nivel_dominio']] = $nv['descriptor'];
                                    }
                                    ?>
                                    <tr>
                                        <td style="font-weight: 700;"><?= Security::e($c['nombre']) ?></td>
                                        <td><span class="badge autonomo"><?= number_format((float)$c['peso_porcentual'], 0) ?>%</span></td>
                                        <td style="font-size: 12px; color: var(--text-muted);"><?= Security::e($mapNiv['Estrategico'] ?? '—') ?></td>
                                        <td style="font-size: 12px; color: var(--text-muted);"><?= Security::e($mapNiv['Autonomo'] ?? '—') ?></td>
                                        <td style="font-size: 12px; color: var(--text-muted);"><?= Security::e($mapNiv['Resolutivo'] ?? '—') ?></td>
                                        <td style="font-size: 12px; color: var(--text-muted);"><?= Security::e($mapNiv['Receptivo'] ?? '—') ?></td>
                                        <td style="font-size: 12px; color: var(--text-muted);"><?= Security::e($mapNiv['Preformal'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    let idxCrit = 0;

    function agregarCriterioRubrica(nombre = '', peso = '') {
        idxCrit++;
        const cont = document.getElementById('criteriosContainer');
        const box  = document.createElement('div');
        box.className = 'rubrica-crit-box';
        box.style.cssText = 'padding: 16px; border-radius: 14px; background: var(--bg-body); border: 1px solid var(--border);';

        box.innerHTML = `
            <div style="display: grid; grid-template-columns: 2fr 140px auto; gap: 10px; align-items: end; margin-bottom: 12px;">
                <div class="form-group" style="margin: 0;">
                    <label>Nombre del Criterio *</label>
                    <input type="text" class="form-input" name="crit_nombre[]" value="${nombre}" placeholder="Ej. Análisis del problema y fundamentación" required>
                </div>
                <div class="form-group" style="margin: 0;">
                    <label>Peso (%) *</label>
                    <input type="number" class="form-input crit-peso-input" name="crit_peso[]" min="1" max="100" step="0.5" value="${peso}" oninput="recalcularSumaRubrica()" required>
                </div>
                <button type="button" class="btn-secondary" style="padding: 9px 12px; color: var(--danger);" onclick="this.closest('.rubrica-crit-box').remove(); recalcularSumaRubrica();">Quitar</button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 8px;">
                <div><label style="font-size: 11px; color: var(--text-muted); font-weight: 700;">Estratégico (100)</label><input type="text" class="form-input" name="desc_estrategico[]" placeholder="Descriptor sobresaliente..." style="font-size: 12px; padding: 8px 10px;"></div>
                <div><label style="font-size: 11px; color: var(--text-muted); font-weight: 700;">Autónomo (90)</label><input type="text" class="form-input" name="desc_autonomo[]" placeholder="Descriptor autónomo..." style="font-size: 12px; padding: 8px 10px;"></div>
                <div><label style="font-size: 11px; color: var(--text-muted); font-weight: 700;">Resolutivo (80)</label><input type="text" class="form-input" name="desc_resolutivo[]" placeholder="Descriptor adecuado..." style="font-size: 12px; padding: 8px 10px;"></div>
                <div><label style="font-size: 11px; color: var(--text-muted); font-weight: 700;">Receptivo (70)</label><input type="text" class="form-input" name="desc_receptivo[]" placeholder="Descriptor básico..." style="font-size: 12px; padding: 8px 10px;"></div>
                <div><label style="font-size: 11px; color: var(--text-muted); font-weight: 700;">Preformal (50)</label><input type="text" class="form-input" name="desc_preformal[]" placeholder="Descriptor insuficiente..." style="font-size: 12px; padding: 8px 10px;"></div>
            </div>
        `;
        cont.appendChild(box);
        recalcularSumaRubrica();
    }

    function recalcularSumaRubrica() {
        let total = 0;
        document.querySelectorAll('.crit-peso-input').forEach((inp) => {
            total += parseFloat(inp.value) || 0;
        });
        const badge = document.getElementById('rubricaTotalPeso');
        badge.textContent = `Suma de pesos: ${total.toFixed(1).replace(/\.0$/, '')}%`;
        badge.className = 'badge ' + (Math.abs(total - 100) < 0.01 ? 'estrategico' : 'correcciones');
    }

    function validarSumaRubrica() {
        let total = 0;
        document.querySelectorAll('.crit-peso-input').forEach((inp) => {
            total += parseFloat(inp.value) || 0;
        });
        if (Math.abs(total - 100) > 0.01) {
            alert(`La suma de pesos de los criterios debe ser exactamente 100% (actual: ${total}%).`);
            return false;
        }
        return true;
    }

    document.addEventListener('DOMContentLoaded', () => {
        agregarCriterioRubrica('Dominio Técnico y Contenido', 40);
        agregarCriterioRubrica('Aplicación Práctica ABP', 35);
        agregarCriterioRubrica('Presentación y Colaboración', 25);
    });
</script>
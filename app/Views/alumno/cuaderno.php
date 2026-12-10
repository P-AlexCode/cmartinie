<?php
declare(strict_types=1);

use App\Core\Security;

$tituloActual = (string)($cuaderno['titulo'] ?? 'Mi Cuaderno ABP');
$temaActual   = (string)($cuaderno['tema_pasta'] ?? 'azul_marino');
$pastaCssAct  = $temasPasta[$temaActual]['css'] ?? 'linear-gradient(135deg, #0F172A, #1E3A8A)';
$stickersIni  = is_array($cuaderno['stickers'] ?? null) ? $cuaderno['stickers'] : [];

$totalDesbl   = count(array_filter($stickers, fn($s) => !empty($s['desbloqueado'])));
$totalCatalog = count($stickers);

$categorias = [];
foreach ($stickers as $st) {
    $cat = (string)($st['categoria'] ?? 'Base');
    $categorias[$cat] = ($categorias[$cat] ?? 0) + 1;
}
?>
<div class="content-pad" style="max-width: 1320px;">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <div id="cuadernoToast" class="flash-banner" style="display: none;" role="status"></div>

    <div class="cuad-header">
        <div>
            <h3>Editor de Cuaderno ABP</h3>
            <p>Personaliza la pasta, el título y acomoda tus stickers desbloqueados. Al guardar, tu portada se actualizará automáticamente en tu perfil público.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/perfil/alumno/<?= (int)$alumnoId ?>" class="btn-action-outline" style="text-decoration: none;">
                Ver en mi perfil público
            </a>
            <a href="/alumno/minijuegos" class="btn-action-primary" style="text-decoration: none;">
                Ir al Arcade del Águila
            </a>
        </div>
    </div>

    <div class="cuad-layout">
        <!-- COLUMNA IZQUIERDA: LIENZO + CONTROLES + FORMULARIO -->
        <div class="cuad-editor-col">
            <div class="card" style="margin-bottom: 0;">
                <div class="card-header" style="margin-bottom: 14px;">
                    <div>
                        <h3>Portada Interactiva</h3>
                        <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                            Arrastra cualquier sticker para moverlo o haz clic en uno para rotarlo o quitarlo.
                        </p>
                    </div>
                    <span class="badge autonomo" id="cuadContadorBadge">
                        <?= count($stickersIni) ?> / <?= (int)$maxStickers ?> stickers
                    </span>
                </div>

                <!-- PORTADA DEL CUADERNO -->
                <div class="cuad-cover-frame">
                    <div class="cuad-cover" id="cuadernoCanvas" style="background: <?= Security::e($pastaCssAct) ?>;">
                        <div class="cuad-spine" aria-hidden="true"></div>
                        <div class="cuad-label-plate" id="cuadTituloPreview">
                            <?= Security::e($tituloActual) ?>
                        </div>
                        <div class="cuad-stickers-layer" id="cuadStickersLayer"></div>
                        <div class="cuad-empty-hint" id="cuadEmptyHint" style="display: <?= empty($stickersIni) ? 'flex' : 'none' ?>;">
                            Haz clic en cualquier sticker desbloqueado del panel derecho para pegarlo en tu portada.
                        </div>
                    </div>
                </div>

                <!-- BARRA DE CONTROL DEL STICKER SELECCIONADO -->
                <div class="cuad-selected-bar" id="cuadSelectedBar">
                    <div class="cuad-selected-empty" id="cuadSelectedEmpty">
                        Selecciona un sticker sobre la portada para girar su ángulo o retirarlo.
                    </div>

                    <div class="cuad-selected-controls" id="cuadSelectedControls" style="display: none;">
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <span style="font-size: 12px; font-weight: 700; color: var(--text-muted);">Seleccionado:</span>
                            <strong id="selStickerNombre" style="font-size: 13px; color: var(--text-dark);"></strong>
                        </div>

                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <label for="selStickerRot" style="font-size: 12px; font-weight: 600; color: var(--text-muted); margin: 0;">
                                Ángulo (<span id="selStickerRotVal">0</span>&deg;)
                            </label>
                            <input type="range" id="selStickerRot" min="-35" max="35" step="1" value="0" style="width: 130px; accent-color: var(--blue);">
                            <button type="button" class="btn-action-outline" style="padding: 5px 9px; font-size: 11.5px;" onclick="ajustarRotacion(0)">Centrar</button>
                            <button type="button" class="btn-action-outline" style="padding: 5px 9px; font-size: 11.5px; color: var(--danger); border-color: var(--danger);" onclick="eliminarStickerSeleccionado()">Quitar</button>
                        </div>
                    </div>
                </div>

                <!-- FORMULARIO DE GUARDADO -->
                <form action="/alumno/cuaderno/guardar" method="POST" id="formGuardarCuaderno" style="margin-top: 18px;">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                    <input type="hidden" name="tema_pasta" id="inputTemaPasta" value="<?= Security::e($temaActual) ?>">
                    <input type="hidden" name="stickers_json" id="inputStickersJson" value="[]">

                    <div class="form-group">
                        <label for="inputTituloCuaderno">Título en la etiqueta de portada</label>
                        <input type="text"
                               class="form-control"
                               name="titulo"
                               id="inputTituloCuaderno"
                               maxlength="80"
                               value="<?= Security::e($tituloActual) ?>"
                               placeholder="Ej. Mi Cuaderno ABP - Semestre 2026"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Color de pasta del cuaderno</label>
                        <div class="cuad-themes-grid">
                            <?php foreach ($temasPasta as $tKey => $tData): ?>
                                <button type="button"
                                        class="cuad-theme-swatch <?= $temaActual === $tKey ? 'active' : '' ?>"
                                        data-tema="<?= Security::e($tKey) ?>"
                                        data-css="<?= Security::e($tData['css']) ?>"
                                        onclick="seleccionarTemaPasta(this)"
                                        title="<?= Security::e($tData['nombre']) ?>">
                                    <span class="cuad-swatch-preview" style="background: <?= Security::e($tData['css']) ?>;"></span>
                                    <span class="cuad-swatch-name"><?= Security::e($tData['nombre']) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 16px; padding-top: 14px; border-top: 1px dashed var(--border);">
                        <button type="button" class="btn-action-outline" id="btnLimpiarPortada" style="color: var(--danger);" onclick="solicitarLimpiarPortada()">
                            Limpiar stickers
                        </button>
                        <button type="submit" class="btn-action-primary" style="padding: 10px 20px;">
                            Guardar Cuaderno ABP
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- COLUMNA DERECHA: BANCO DE STICKERS -->
        <div class="cuad-bank-col">
            <div class="card" style="margin-bottom: 0;">
                <div class="card-header" style="margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h3>Colección de Stickers</h3>
                        <p style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                            <?= (int)$totalDesbl ?> de <?= (int)$totalCatalog ?> desbloqueados. Sube de nivel, consigue insignias o juega en el Arcade para obtener más.
                        </p>
                    </div>
                </div>

                <div class="cuad-cat-filters">
                    <button type="button" class="cuad-cat-btn active" onclick="filtrarStickersBanco('todas', this)">
                        Todos (<?= (int)$totalCatalog ?>)
                    </button>
                    <?php foreach ($categorias as $catNombre => $catTotal): ?>
                        <button type="button" class="cuad-cat-btn" onclick="filtrarStickersBanco('<?= Security::e($catNombre) ?>', this)">
                            <?= Security::e($catNombre) ?> (<?= (int)$catTotal ?>)
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="cuad-bank-grid" id="cuadBankGrid">
                    <?php foreach ($stickers as $st): ?>
                        <?php $desbl = !empty($st['desbloqueado']); ?>
                        <div class="cuad-bank-item <?= $desbl ? 'unlocked' : 'locked' ?>" data-categoria="<?= Security::e($st['categoria']) ?>">
                            <div class="cuad-bank-preview">
                                <span class="cuad-sticker-pill" style="background: <?= Security::e($st['color']) ?>;">
                                    <?= Security::e($st['label']) ?>
                                </span>
                            </div>

                            <div class="cuad-bank-meta">
                                <small class="cuad-bank-cat"><?= Security::e($st['categoria']) ?></small>
                                <span class="cuad-bank-req"><?= Security::e($st['requisito']) ?></span>
                            </div>

                            <?php if ($desbl): ?>
                                <button type="button"
                                        class="btn-action-primary"
                                        style="width: 100%; justify-content: center; padding: 6px 10px; font-size: 11.5px;"
                                        data-clave="<?= Security::e($st['clave']) ?>"
                                        data-label="<?= Security::e($st['label']) ?>"
                                        data-color="<?= Security::e($st['color']) ?>"
                                        onclick="agregarStickerDesdeBanco(this)">
                                    + Pegar en portada
                                </button>
                            <?php else: ?>
                                <div class="cuad-locked-tag">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    Bloqueado
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .cuad-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    .cuad-header h3 {
        margin: 0;
        font-size: 21px;
        font-weight: 800;
        color: var(--text-dark);
    }
    .cuad-header p {
        margin: 4px 0 0;
        font-size: 13px;
        color: var(--text-muted);
    }
    .cuad-layout {
        display: grid;
        grid-template-columns: minmax(320px, 500px) 1fr;
        gap: 20px;
        align-items: start;
    }
    .cuad-cover-frame {
        display: flex;
        justify-content: center;
        padding: 12px;
        border-radius: 16px;
        background: var(--bg-body);
        border: 1px solid var(--border);
    }
    .cuad-cover {
        position: relative;
        width: 100%;
        max-width: 440px;
        height: 360px;
        border-radius: 10px 20px 20px 10px;
        box-shadow: 0 16px 32px -18px rgba(15, 23, 42, 0.6), inset 0 0 0 1px rgba(255, 255, 255, 0.18);
        overflow: hidden;
        user-select: none;
        touch-action: none;
    }
    .cuad-spine {
        position: absolute;
        top: 0;
        bottom: 0;
        left: 0;
        width: 22px;
        background: rgba(0, 0, 0, 0.28);
        border-right: 1px solid rgba(255, 255, 255, 0.14);
        pointer-events: none;
    }
    .cuad-label-plate {
        position: absolute;
        top: 22px;
        left: 40px;
        right: 22px;
        background: rgba(255, 255, 255, 0.94);
        color: #0F172A;
        border-radius: 10px;
        padding: 10px 14px;
        font-weight: 800;
        font-size: 14px;
        text-align: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
        pointer-events: none;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cuad-stickers-layer {
        position: absolute;
        inset: 0;
    }
    .cuad-empty-hint {
        position: absolute;
        inset: 0;
        padding: 90px 36px 24px 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: rgba(255, 255, 255, 0.78);
        font-size: 13px;
        line-height: 1.5;
        pointer-events: none;
    }
    .cuad-placed-sticker {
        position: absolute;
        transform: translate(-50%, -50%);
        color: #0F172A;
        font-weight: 800;
        font-size: 11.5px;
        letter-spacing: 0.03em;
        padding: 6px 12px;
        border-radius: 999px;
        border: 2.5px solid #FFFFFF;
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.30);
        white-space: nowrap;
        cursor: grab;
        touch-action: none;
        transition: box-shadow 0.12s ease;
    }
    .cuad-placed-sticker:active {
        cursor: grabbing;
    }
    .cuad-placed-sticker.selected {
        outline: 2.5px dashed #FFFFFF;
        outline-offset: 3px;
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.45);
        z-index: 20;
    }

    .cuad-selected-bar {
        margin-top: 12px;
        padding: 12px 14px;
        border-radius: 12px;
        background: var(--bg-body);
        border: 1px solid var(--border);
    }
    .cuad-selected-empty {
        font-size: 12.5px;
        color: var(--text-muted);
    }
    .cuad-selected-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .cuad-themes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(135px, 1fr));
        gap: 8px;
    }
    .cuad-theme-swatch {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 7px 9px;
        border-radius: 10px;
        background: var(--bg-body);
        border: 1.5px solid var(--border);
        cursor: pointer;
        text-align: left;
        color: var(--text-dark);
        font-size: 11.5px;
        font-weight: 600;
    }
    .cuad-theme-swatch.active {
        border-color: var(--blue);
        background: rgba(2, 132, 199, 0.08);
    }
    .cuad-swatch-preview {
        width: 22px;
        height: 22px;
        border-radius: 6px;
        flex-shrink: 0;
        border: 1px solid rgba(255, 255, 255, 0.25);
    }
    .cuad-swatch-name {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .cuad-cat-filters {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }
    .cuad-cat-btn {
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid var(--border);
        background: var(--bg-body);
        color: var(--text-muted);
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .cuad-cat-btn.active {
        background: var(--blue);
        border-color: var(--blue);
        color: #FFFFFF;
    }

    .cuad-bank-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
        gap: 12px;
    }
    .cuad-bank-item {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 12px;
        border-radius: 14px;
        background: var(--bg-body);
        border: 1px solid var(--border);
    }
    .cuad-bank-item.locked {
        opacity: 0.62;
    }
    .cuad-bank-preview {
        height: 58px;
        border-radius: 10px;
        background: var(--bg-panel);
        border: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 6px;
    }
    .cuad-sticker-pill {
        color: #0F172A;
        font-weight: 800;
        font-size: 11px;
        letter-spacing: 0.03em;
        padding: 5px 11px;
        border-radius: 999px;
        border: 2px solid #FFFFFF;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.16);
        white-space: nowrap;
    }
    .cuad-bank-meta {
        flex: 1;
    }
    .cuad-bank-cat {
        display: block;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        color: var(--blue);
        margin-bottom: 2px;
    }
    .cuad-bank-req {
        display: block;
        font-size: 11.5px;
        color: var(--text-muted);
        line-height: 1.35;
    }
    .cuad-locked-tag {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 6px 10px;
        border-radius: 8px;
        background: var(--bg-panel);
        border: 1px solid var(--border);
        font-size: 11.5px;
        font-weight: 700;
        color: var(--text-muted);
    }

    @media (max-width: 960px) {
        .cuad-layout {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
    const MAX_STICKERS = <?= (int)$maxStickers ?>;
    let stickersColocados = <?= json_encode($stickersIni, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    if (!Array.isArray(stickersColocados)) {
        stickersColocados = [];
    }

    let selectedIdx = -1;
    let confirmarLimpiar = false;
    let toastTimer = null;

    const canvasEl       = document.getElementById('cuadernoCanvas');
    const layerEl        = document.getElementById('cuadStickersLayer');
    const emptyHintEl    = document.getElementById('cuadEmptyHint');
    const contadorBadge  = document.getElementById('cuadContadorBadge');
    const selEmptyEl     = document.getElementById('cuadSelectedEmpty');
    const selControlsEl  = document.getElementById('cuadSelectedControls');
    const selNombreEl    = document.getElementById('selStickerNombre');
    const selRotInput    = document.getElementById('selStickerRot');
    const selRotValEl    = document.getElementById('selStickerRotVal');
    const inputTitulo    = document.getElementById('inputTituloCuaderno');
    const previewTitulo  = document.getElementById('cuadTituloPreview');
    const inputTema      = document.getElementById('inputTemaPasta');
    const inputJson      = document.getElementById('inputStickersJson');
    const btnLimpiar     = document.getElementById('btnLimpiarPortada');

    function mostrarAvisoCuaderno(texto, tipo = 'error') {
        const el = document.getElementById('cuadernoToast');
        if (!el) return;
        el.className = 'flash-banner ' + (tipo === 'success' ? 'success' : 'error');
        el.textContent = texto;
        el.style.display = 'block';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { el.style.display = 'none'; }, 3500);
    }

    function clamp(val, min, max) {
        return Math.max(min, Math.min(max, val));
    }

    function sincronizarJson() {
        inputJson.value = JSON.stringify(stickersColocados);
        contadorBadge.textContent = `${stickersColocados.length} / ${MAX_STICKERS} stickers`;
        emptyHintEl.style.display = stickersColocados.length === 0 ? 'flex' : 'none';
    }

    function actualizarBarraSeleccion() {
        if (selectedIdx < 0 || selectedIdx >= stickersColocados.length) {
            selEmptyEl.style.display = 'block';
            selControlsEl.style.display = 'none';
            return;
        }
        const st = stickersColocados[selectedIdx];
        selEmptyEl.style.display = 'none';
        selControlsEl.style.display = 'flex';
        selNombreEl.textContent = st.label;
        selRotInput.value = String(st.rot || 0);
        selRotValEl.textContent = String(st.rot || 0);
    }

    function renderCanvas() {
        layerEl.innerHTML = '';

        stickersColocados.forEach((st, idx) => {
            const node = document.createElement('div');
            node.className = 'cuad-placed-sticker' + (idx === selectedIdx ? ' selected' : '');
            node.textContent = st.label;
            node.style.background = st.color || '#FACC15';
            node.style.left = `${st.x}%`;
            node.style.top = `${st.y}%`;
            node.style.transform = `translate(-50%, -50%) rotate(${st.rot || 0}deg)`;
            node.dataset.index = String(idx);

            node.addEventListener('pointerdown', (e) => {
                e.preventDefault();
                e.stopPropagation();

                selectedIdx = idx;
                document.querySelectorAll('.cuad-placed-sticker').forEach((n) => n.classList.remove('selected'));
                node.classList.add('selected');
                actualizarBarraSeleccion();

                node.setPointerCapture(e.pointerId);

                const onMove = (ev) => {
                    const rect = canvasEl.getBoundingClientRect();
                    if (rect.width <= 0 || rect.height <= 0) return;

                    const nx = clamp(((ev.clientX - rect.left) / rect.width) * 100, 12, 90);
                    const ny = clamp(((ev.clientY - rect.top) / rect.height) * 100, 28, 88);

                    st.x = Math.round(nx * 10) / 10;
                    st.y = Math.round(ny * 10) / 10;
                    node.style.left = `${st.x}%`;
                    node.style.top = `${st.y}%`;
                };

                const onUp = () => {
                    node.removeEventListener('pointermove', onMove);
                    node.removeEventListener('pointerup', onUp);
                    node.removeEventListener('pointercancel', onUp);
                    sincronizarJson();
                };

                node.addEventListener('pointermove', onMove);
                node.addEventListener('pointerup', onUp);
                node.addEventListener('pointercancel', onUp);
            });

            layerEl.appendChild(node);
        });

        sincronizarJson();
        actualizarBarraSeleccion();
    }

    canvasEl.addEventListener('pointerdown', (e) => {
        if (e.target === canvasEl || e.target === layerEl) {
            selectedIdx = -1;
            document.querySelectorAll('.cuad-placed-sticker').forEach((n) => n.classList.remove('selected'));
            actualizarBarraSeleccion();
        }
    });

    function agregarStickerDesdeBanco(btn) {
        if (stickersColocados.length >= MAX_STICKERS) {
            mostrarAvisoCuaderno(`Alcanzaste el límite de ${MAX_STICKERS} stickers en la portada. Quita uno para agregar otro.`);
            return;
        }

        const clave = btn.getAttribute('data-clave') || '';
        const label = btn.getAttribute('data-label') || 'ABP';
        const color = btn.getAttribute('data-color') || '#FACC15';

        const offset = (stickersColocados.length % 5) * 6;
        const x   = clamp(32 + offset + Math.round(Math.random() * 24), 18, 84);
        const y   = clamp(38 + (stickersColocados.length % 4) * 11, 32, 82);
        const rot = Math.round((Math.random() * 18) - 9);

        stickersColocados.push({ clave, label, color, x, y, rot });
        selectedIdx = stickersColocados.length - 1;
        renderCanvas();
    }

    function ajustarRotacion(grados) {
        if (selectedIdx < 0 || selectedIdx >= stickersColocados.length) return;
        const val = clamp(parseInt(grados, 10) || 0, -35, 35);
        stickersColocados[selectedIdx].rot = val;
        selRotInput.value = String(val);
        selRotValEl.textContent = String(val);

        const node = layerEl.querySelector(`.cuad-placed-sticker[data-index="${selectedIdx}"]`);
        if (node) {
            node.style.transform = `translate(-50%, -50%) rotate(${val}deg)`;
        }
        sincronizarJson();
    }

    selRotInput.addEventListener('input', () => {
        ajustarRotacion(selRotInput.value);
    });

    function eliminarStickerSeleccionado() {
        if (selectedIdx < 0 || selectedIdx >= stickersColocados.length) return;
        stickersColocados.splice(selectedIdx, 1);
        selectedIdx = -1;
        renderCanvas();
    }

    function solicitarLimpiarPortada() {
        if (stickersColocados.length === 0) return;

        if (!confirmarLimpiar) {
            confirmarLimpiar = true;
            btnLimpiar.textContent = 'Confirmar limpiar portada';
            setTimeout(() => {
                confirmarLimpiar = false;
                btnLimpiar.textContent = 'Limpiar stickers';
            }, 4000);
            return;
        }

        confirmarLimpiar = false;
        btnLimpiar.textContent = 'Limpiar stickers';
        stickersColocados = [];
        selectedIdx = -1;
        renderCanvas();
        mostrarAvisoCuaderno('Portada limpiada. Recuerda presionar "Guardar Cuaderno ABP" para aplicar los cambios.', 'success');
    }

    function seleccionarTemaPasta(btn) {
        const tema = btn.getAttribute('data-tema') || 'azul_marino';
        const css  = btn.getAttribute('data-css') || '';
        inputTema.value = tema;
        if (css) {
            canvasEl.style.background = css;
        }
        document.querySelectorAll('.cuad-theme-swatch').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
    }

    function filtrarStickersBanco(categoria, btn) {
        document.querySelectorAll('.cuad-cat-btn').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');

        document.querySelectorAll('#cuadBankGrid .cuad-bank-item').forEach((item) => {
            const cat = item.getAttribute('data-categoria') || '';
            item.style.display = (categoria === 'todas' || cat === categoria) ? '' : 'none';
        });
    }

    inputTitulo.addEventListener('input', () => {
        const val = inputTitulo.value.trim();
        previewTitulo.textContent = val !== '' ? val : 'Mi Cuaderno ABP';
    });

    document.getElementById('formGuardarCuaderno').addEventListener('submit', () => {
        sincronizarJson();
    });

    renderCanvas();
</script>
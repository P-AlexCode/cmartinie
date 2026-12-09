<?php
declare(strict_types=1);
?>
<div class="modal-overlay" id="modalDetalleComunicado" onclick="if (event.target === this) cerrarModalComunicadoGeneral()">
    <div class="modal-card" style="max-width: 620px;">
        <div class="modal-header">
            <div>
                <h4 id="comModTitulo" style="color: var(--blue); margin: 0;">Comunicado Institucional</h4>
                <p id="comModMeta" style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"></p>
            </div>
            <button type="button" class="icon-btn" onclick="cerrarModalComunicadoGeneral()" title="Cerrar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="modal-body" style="display: flex; flex-direction: column; gap: 14px;">
            <div id="comModMensaje" style="font-size: 13.5px; color: var(--text-dark); line-height: 1.65; white-space: pre-wrap; background: var(--bg-body); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px;"></div>

            <div id="comModImgWrap" style="display: none; text-align: center; background: var(--bg-body); border: 1px solid var(--border); border-radius: 12px; padding: 10px;">
                <a id="comModImgLink" href="#" target="_blank" rel="noopener" title="Abrir imagen en tamaño completo">
                    <img id="comModImg" src="" alt="Imagen del comunicado" style="max-width: 100%; max-height: 420px; border-radius: 8px; object-fit: contain; display: block; margin: 0 auto;">
                </a>
                <small style="display: block; margin-top: 6px; font-size: 11px; color: var(--text-muted);">Haz clic en la imagen para abrirla en una pestaña nueva.</small>
            </div>
        </div>

        <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="#" id="comModDownloadLink" class="btn-secondary" style="display: none; text-decoration: none; align-items: center; gap: 6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                Descargar archivo adjunto
            </a>
            <button type="button" class="btn-primary" style="margin-left: auto;" onclick="cerrarModalComunicadoGeneral()">Cerrar</button>
        </div>
    </div>
</div>

<script>
    function abrirModalComunicadoGeneral(trigger) {
        const card   = trigger.closest('[data-com-id]') || trigger;
        const id     = card.getAttribute('data-com-id') || '';
        const titulo = card.getAttribute('data-com-titulo') || 'Comunicado Institucional';
        const msg    = card.getAttribute('data-com-mensaje') || '';
        const prio   = card.getAttribute('data-com-prioridad') || 'Normal';
        const expira = card.getAttribute('data-com-expira') || '';
        const adj    = card.getAttribute('data-com-adjunto') || '';
        const esImg  = /\.(png|jpe?g|webp|gif)$/i.test(adj);

        document.getElementById('comModTitulo').textContent  = titulo;
        document.getElementById('comModMeta').textContent    = `Prioridad: ${prio}` + (expira ? ` · Vigente hasta ${expira}` : '');
        document.getElementById('comModMensaje').textContent = msg;

        const imgWrap = document.getElementById('comModImgWrap');
        const imgEl   = document.getElementById('comModImg');
        const imgLink = document.getElementById('comModImgLink');
        const dlLink  = document.getElementById('comModDownloadLink');

        if (adj !== '' && id !== '') {
            const urlBase   = '/comunicados/adjunto/' + encodeURIComponent(id);
            const urlInline = urlBase + '?inline=1';

            dlLink.href = urlBase;
            dlLink.style.display = 'inline-flex';

            if (esImg) {
                imgEl.src = urlInline;
                imgLink.href = urlInline;
                imgWrap.style.display = 'block';
            } else {
                imgEl.src = '';
                imgWrap.style.display = 'none';
            }
        } else {
            imgEl.src = '';
            imgWrap.style.display = 'none';
            dlLink.style.display = 'none';
        }

        document.getElementById('modalDetalleComunicado').classList.add('active');
    }

    function cerrarModalComunicadoGeneral() {
        document.getElementById('modalDetalleComunicado').classList.remove('active');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            cerrarModalComunicadoGeneral();
        }
    });
</script>
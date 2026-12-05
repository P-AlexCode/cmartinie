document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const openBtn = document.getElementById('openSidebarBtn');
    const closeBtn = document.getElementById('closeSidebarBtn');
    const MOBILE_BP = 950;

    let backdrop = document.getElementById('sidebarBackdrop');
    if (!backdrop && sidebar) {
        backdrop = document.createElement('div');
        backdrop.id = 'sidebarBackdrop';
        backdrop.className = 'sidebar-backdrop';
        document.body.appendChild(backdrop);
    }

    function esMovil() {
        return window.innerWidth <= MOBILE_BP;
    }

    function abrirMenu() {
        if (!sidebar) return;
        if (esMovil()) {
            sidebar.classList.add('mobile-open');
            if (backdrop) backdrop.classList.add('show');
        } else {
            sidebar.classList.remove('collapsed');
            document.body.classList.remove('sidebar-is-closed');
            localStorage.setItem('martinie_sidebar_desktop', 'open');
        }
    }

    function cerrarMenu() {
        if (!sidebar) return;
        if (esMovil()) {
            sidebar.classList.remove('mobile-open');
            if (backdrop) backdrop.classList.remove('show');
        } else {
            sidebar.classList.add('collapsed');
            document.body.classList.add('sidebar-is-closed');
            localStorage.setItem('martinie_sidebar_desktop', 'closed');
        }
    }

    if (sidebar && !esMovil() && localStorage.getItem('martinie_sidebar_desktop') === 'closed') {
        sidebar.classList.add('collapsed');
        document.body.classList.add('sidebar-is-closed');
    }

    if (openBtn) openBtn.addEventListener('click', abrirMenu);
    if (closeBtn) closeBtn.addEventListener('click', cerrarMenu);
    if (backdrop) backdrop.addEventListener('click', cerrarMenu);

    if (sidebar) {
        sidebar.querySelectorAll('a.nav-item, a.sub-nav-item').forEach((link) => {
            link.addEventListener('click', () => {
                if (esMovil()) cerrarMenu();
            });
        });
    }

    window.addEventListener('resize', () => {
        if (!sidebar) return;
        if (!esMovil()) {
            sidebar.classList.remove('mobile-open');
            if (backdrop) backdrop.classList.remove('show');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && esMovil() && sidebar && sidebar.classList.contains('mobile-open')) {
            cerrarMenu();
        }
    });

    const notifWrapper = document.getElementById('notifWrapper');
    const notifToggleBtn = document.getElementById('notifToggleBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    const profileWrapper = document.getElementById('profileWrapper');
    const profileToggleBtn = document.getElementById('profileToggleBtn');
    const profileDropdown = document.getElementById('profileDropdown');

    if (notifToggleBtn && notifDropdown) {
        notifToggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifDropdown.classList.toggle('show');
            if (profileDropdown) profileDropdown.classList.remove('show');
        });
    }

    if (profileToggleBtn && profileDropdown) {
        profileToggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.classList.toggle('show');
            if (notifDropdown) notifDropdown.classList.remove('show');
        });
    }

    document.addEventListener('click', (e) => {
        if (notifWrapper && notifDropdown && !notifWrapper.contains(e.target)) {
            notifDropdown.classList.remove('show');
        }
        if (profileWrapper && profileDropdown && !profileWrapper.contains(e.target)) {
            profileDropdown.classList.remove('show');
        }
    });

    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const moonIcon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
    const sunIcon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';

    function actualizarEtiquetaTema() {
        if (!themeToggleBtn) return;
        const isDark = document.body.classList.contains('dark-mode');
        themeToggleBtn.innerHTML = isDark ? `${sunIcon} Activar Modo Claro` : `${moonIcon} Activar Modo Oscuro`;
    }

    if (localStorage.getItem('martinie_theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }
    actualizarEtiquetaTema();

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('martinie_theme', isDark ? 'dark' : 'light');
            actualizarEtiquetaTema();

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) {
                const body = new URLSearchParams();
                body.set('csrf_token', csrfMeta.content);
                body.set('tema_oscuro', isDark ? '1' : '0');
                fetch('/api/preferencias/tema', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString(),
                    credentials: 'same-origin',
                }).catch(() => { });
            }
        });
    }
});


document.addEventListener('DOMContentLoaded', () => {
    const TABLE_SELECTORS = '.users-table, .periods-table, .classes-table, .doc-table, .report-table';
    const CARD_LIST_CONFIG = [
        { selector: '.projects-list', itemSelector: ':scope > .project-card', perPage: 6 },
        { selector: '#historyContainer', itemSelector: ':scope > .history-item', perPage: 8 },
        { selector: '#historyDocContainer', itemSelector: ':scope > .history-item', perPage: 8 },
        { selector: '#historyTutorContainer', itemSelector: ':scope > .history-row-tutor', perPage: 8 },
        { selector: '#listaNotificaciones', itemSelector: ':scope > .notif-row', perPage: 10 },
        { selector: '#listaNotifsDoc', itemSelector: ':scope > .notif-row', perPage: 10 },
    ];

    function sincronizarEtiquetasTabla(table) {
        const headers = Array.from(table.querySelectorAll('thead th')).map((th) => th.textContent.trim());
        table.querySelectorAll('tbody tr').forEach((tr) => {
            const tds = Array.from(tr.children);
            if (tds.length === 1 && tds[0].hasAttribute('colspan')) {
                tr.classList.add('row-empty-state');
                return;
            }
            tds.forEach((td, idx) => {
                if (td.classList.contains('checkbox-cell')) {
                    td.setAttribute('data-label', 'Seleccionar');
                } else {
                    td.setAttribute('data-label', headers[idx] || '');
                }
            });
        });
    }

    function crearPaginador({ container, getItems, mountAfterEl, defaultPerPage, isTable = false }) {
        let currentPage = 1;
        let perPage = defaultPerPage;
        let rafPending = false;

        const bar = document.createElement('div');
        bar.className = 'pagination-bar';
        bar.style.display = 'none';

        const info = document.createElement('div');
        info.className = 'pagination-info';

        const rangeText = document.createElement('span');
        const sizeSelect = document.createElement('select');
        sizeSelect.className = 'pagination-size';
        sizeSelect.title = 'Registros por página';
        [5, 8, 10, 25, 50].forEach((n) => {
            const opt = document.createElement('option');
            opt.value = String(n);
            opt.textContent = `${n} por página`;
            if (n === defaultPerPage) opt.selected = true;
            sizeSelect.appendChild(opt);
        });

        sizeSelect.addEventListener('change', () => {
            perPage = parseInt(sizeSelect.value, 10) || defaultPerPage;
            currentPage = 1;
            render();
        });

        info.appendChild(rangeText);
        info.appendChild(sizeSelect);

        const controls = document.createElement('div');
        controls.className = 'pagination-controls';

        bar.appendChild(info);
        bar.appendChild(controls);
        mountAfterEl.insertAdjacentElement('afterend', bar);

        function obtenerVisiblesPorFiltro() {
            return getItems().filter((el) => {
                if (el.classList.contains('row-empty-state')) return false;
                return el.style.display !== 'none';
            });
        }

        function crearBoton(label, targetPage, disabled, active = false) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'page-btn' + (active ? ' active' : '');
            btn.textContent = label;
            btn.disabled = disabled;
            if (!disabled && !active) {
                btn.addEventListener('click', () => {
                    currentPage = targetPage;
                    render();
                    mountAfterEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            }
            return btn;
        }

        function construirListaPaginas(actual, total) {
            if (total <= 7) {
                return Array.from({ length: total }, (_, i) => i + 1);
            }
            const paginas = [1];
            if (actual > 3) paginas.push('...');
            const ini = Math.max(2, actual - 1);
            const fin = Math.min(total - 1, actual + 1);
            for (let i = ini; i <= fin; i++) paginas.push(i);
            if (actual < total - 2) paginas.push('...');
            paginas.push(total);
            return paginas;
        }

        function render() {
            const todos = getItems();
            const visibles = obtenerVisiblesPorFiltro();
            const total = visibles.length;

            if (total === 0) {
                todos.forEach((el) => el.removeAttribute('data-page-hidden'));
                bar.style.display = 'none';
                return;
            }

            const totalPages = Math.max(1, Math.ceil(total / perPage));
            if (currentPage > totalPages) currentPage = totalPages;

            const startIdx = (currentPage - 1) * perPage;
            const endIdx = startIdx + perPage;

            todos.forEach((el) => el.removeAttribute('data-page-hidden'));
            visibles.forEach((el, idx) => {
                if (idx < startIdx || idx >= endIdx) {
                    el.setAttribute('data-page-hidden', '1');
                }
            });

            const mostrandoIni = startIdx + 1;
            const mostrandoFin = Math.min(endIdx, total);
            rangeText.textContent = `Mostrando ${mostrandoIni}–${mostrandoFin} de ${total}`;

            controls.innerHTML = '';
            controls.appendChild(crearBoton('Anterior', currentPage - 1, currentPage <= 1));

            construirListaPaginas(currentPage, totalPages).forEach((p) => {
                if (p === '...') {
                    const span = document.createElement('span');
                    span.className = 'page-ellipsis';
                    span.textContent = '…';
                    controls.appendChild(span);
                } else {
                    controls.appendChild(crearBoton(String(p), p, false, p === currentPage));
                }
            });

            controls.appendChild(crearBoton('Siguiente', currentPage + 1, currentPage >= totalPages));
            bar.style.display = 'flex';
        }

        function programarRecalculo(resetPage = true) {
            if (rafPending) return;
            rafPending = true;
            requestAnimationFrame(() => {
                rafPending = false;
                if (resetPage) currentPage = 1;
                if (isTable) sincronizarEtiquetasTabla(container);
                render();
            });
        }

        const observer = new MutationObserver((mutations) => {
            const cambioRelevante = mutations.some((m) => m.type === 'childList' || m.attributeName === 'style' || m.attributeName === 'class');
            if (cambioRelevante) programarRecalculo(true);
        });

        const targetObserve = isTable ? (container.querySelector('tbody') || container) : container;
        observer.observe(targetObserve, { attributes: true, subtree: true, childList: true, attributeFilter: ['style', 'class'] });

        if (isTable) {
            const thead = container.querySelector('thead');
            if (thead) {
                const headObs = new MutationObserver(() => sincronizarEtiquetasTabla(container));
                headObs.observe(thead, { childList: true, subtree: true, characterData: true });
            }
        }

        render();
    }

    document.querySelectorAll(TABLE_SELECTORS).forEach((table) => {
        if (table.dataset.martinieEnhanced === '1') return;
        table.dataset.martinieEnhanced = '1';
        table.classList.add('mobile-cards');
        sincronizarEtiquetasTabla(table);

        const parent = table.parentElement;
        const esWrapperSoloScroll = parent
            && parent.style.overflowX
            && !parent.classList.contains('report-pane')
            && !parent.classList.contains('settings-pane');
        const wrapper = esWrapperSoloScroll ? parent : table;
        crearPaginador({
            container: table,
            getItems: () => Array.from(table.querySelectorAll('tbody tr')),
            mountAfterEl: wrapper,
            defaultPerPage: 10,
            isTable: true,
        });
    });

    CARD_LIST_CONFIG.forEach(({ selector, itemSelector, perPage }) => {
        document.querySelectorAll(selector).forEach((container) => {
            if (container.dataset.martinieEnhanced === '1') return;
            const initialItems = container.querySelectorAll(itemSelector);
            if (initialItems.length === 0) return;

            container.dataset.martinieEnhanced = '1';
            crearPaginador({
                container,
                getItems: () => Array.from(container.querySelectorAll(itemSelector)),
                mountAfterEl: container,
                defaultPerPage: perPage,
                isTable: false,
            });
        });
    });
});
(function () {
    'use strict';

    const DESKTOP_BP = 992;
    const MOBILE_BP = 768;

    const svgIcon = (name, size = 18) => {
        const paths = {
            'search': '<circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.65" y2="16.65"/>',
            'list': '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
            'kanban': '<rect x="3" y="4" width="5" height="14" rx="1"/><rect x="10" y="4" width="5" height="9" rx="1"/><rect x="17" y="4" width="4" height="16" rx="1"/>',
            'more-vertical': '<circle cx="12" cy="5" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.4" fill="currentColor" stroke="none"/>',
            'filter': '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
            'x': '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>'
        };
        const d = paths[name] || '';
        return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
    };

    const initShell = () => {
        const body = document.body;
        const backdrop = document.getElementById('aza-backdrop');
        const leftDrawer = document.getElementById('aza-drawer-left');
        const rightDrawer = document.getElementById('aza-drawer-right');
        const leftToggle = document.getElementById('aza-mobile-menu-btn');
        const userTrigger = document.getElementById('aza-user-trigger');
        const userWrap = document.getElementById('aza-user-menu-wrap');
        const sheetEl = document.getElementById('aza-bottom-sheet');
        const sheetTitleEl = document.getElementById('aza-sheet-title');
        const sheetContentEl = document.getElementById('aza-sheet-content');

        let activeSurface = null;
        let lastFocused = null;

        const closeTopNavDropdowns = () => {
            document.querySelectorAll('.aza-top-nav-item.is-open').forEach((item) => {
                item.classList.remove('is-open');
                const btn = item.querySelector('.aza-top-nav-trigger');
                if (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
            if (userWrap) {
                userWrap.classList.remove('is-open');
                if (userTrigger) {
                    userTrigger.setAttribute('aria-expanded', 'false');
                }
            }
        };

        const closeAllOverlays = (restoreFocus = false) => {
            if (leftDrawer) {
                leftDrawer.classList.remove('is-open');
                leftDrawer.setAttribute('aria-hidden', 'true');
            }
            if (rightDrawer) {
                rightDrawer.classList.remove('is-open');
                rightDrawer.setAttribute('aria-hidden', 'true');
            }
            if (sheetEl) {
                sheetEl.classList.remove('is-open');
                sheetEl.setAttribute('aria-hidden', 'true');
            }
            if (backdrop) {
                backdrop.classList.remove('is-open');
            }
            if (leftToggle) {
                leftToggle.setAttribute('aria-expanded', 'false');
            }
            document.documentElement.classList.remove('aza-drawer-open', 'aza-sheet-open');
            body.classList.remove('aza-drawer-open', 'aza-sheet-open');
            activeSurface = null;

            if (restoreFocus && lastFocused && typeof lastFocused.focus === 'function') {
                lastFocused.focus();
                lastFocused = null;
            }
        };

        const openDrawer = (drawer, triggerBtn) => {
            if (!drawer) {
                return;
            }
            closeTopNavDropdowns();
            closeAllOverlays(false);
            lastFocused = triggerBtn || document.activeElement;
            drawer.classList.add('is-open');
            drawer.setAttribute('aria-hidden', 'false');
            if (backdrop) {
                backdrop.classList.add('is-open');
            }
            document.documentElement.classList.add('aza-drawer-open');
            body.classList.add('aza-drawer-open');
            if (triggerBtn) {
                triggerBtn.setAttribute('aria-expanded', 'true');
            }
            activeSurface = drawer;
            const closeBtn = drawer.querySelector('.aza-drawer-close');
            if (closeBtn) {
                closeBtn.focus();
            }
        };

        const openSheet = (title, buildContent) => {
            if (!sheetEl || !sheetTitleEl || !sheetContentEl) {
                return;
            }
            closeTopNavDropdowns();
            closeAllOverlays(false);
            lastFocused = document.activeElement;
            sheetTitleEl.textContent = title || '';
            sheetContentEl.innerHTML = '';
            if (typeof buildContent === 'function') {
                buildContent(sheetContentEl);
            } else if (buildContent instanceof Node) {
                sheetContentEl.appendChild(buildContent);
            }
            sheetEl.classList.add('is-open');
            sheetEl.setAttribute('aria-hidden', 'false');
            if (backdrop) {
                backdrop.classList.add('is-open');
            }
            document.documentElement.classList.add('aza-sheet-open');
            body.classList.add('aza-sheet-open');
            activeSurface = sheetEl;
            const closeBtn = sheetEl.querySelector('.aza-drawer-close');
            if (closeBtn) {
                closeBtn.focus();
            }
        };

        window.AzaSheet = {
            open: openSheet,
            close: () => closeAllOverlays(true)
        };

        // TopBar desktop horizontal dropdown menus
        const navDropdownItems = Array.from(document.querySelectorAll('.aza-top-nav-item[data-has-menu="true"]'));
        navDropdownItems.forEach((item) => {
            const trigger = item.querySelector('.aza-top-nav-trigger');
            if (!trigger) {
                return;
            }
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const wasOpen = item.classList.contains('is-open');
                closeTopNavDropdowns();
                if (!wasOpen) {
                    item.classList.add('is-open');
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });
            item.addEventListener('mouseenter', () => {
                if (window.innerWidth < DESKTOP_BP) {
                    return;
                }
                const anyOpen = navDropdownItems.some((other) => other.classList.contains('is-open'));
                if (anyOpen && !item.classList.contains('is-open')) {
                    closeTopNavDropdowns();
                    item.classList.add('is-open');
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });
        });

        // Mobile left drawer button
        if (leftToggle) {
            leftToggle.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (leftDrawer && leftDrawer.classList.contains('is-open')) {
                    closeAllOverlays(true);
                } else {
                    openDrawer(leftDrawer, leftToggle);
                }
            });
        }

        // User avatar trigger: dropdown on desktop, right drawer on mobile
        if (userTrigger) {
            userTrigger.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (window.innerWidth < DESKTOP_BP) {
                    if (rightDrawer && rightDrawer.classList.contains('is-open')) {
                        closeAllOverlays(true);
                    } else {
                        openDrawer(rightDrawer, userTrigger);
                    }
                    return;
                }
                if (userWrap) {
                    const wasOpen = userWrap.classList.contains('is-open');
                    closeTopNavDropdowns();
                    if (!wasOpen) {
                        userWrap.classList.add('is-open');
                        userTrigger.setAttribute('aria-expanded', 'true');
                    }
                }
            });
        }

        // Drawer / sheet close buttons & backdrop
        document.querySelectorAll('.aza-drawer-close').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                closeAllOverlays(true);
            });
        });

        if (backdrop) {
            backdrop.addEventListener('click', () => closeAllOverlays(true));
        }

        // Close overlays when clicking modal links inside drawers
        document.querySelectorAll('.aza-drawer a.modal-dlg').forEach((link) => {
            link.addEventListener('click', () => closeAllOverlays(false));
        });

        // Global outside click & Escape key
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.aza-top-nav-item') && !e.target.closest('.aza-user-menu-wrap')) {
                closeTopNavDropdowns();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeTopNavDropdowns();
                if (activeSurface) {
                    e.preventDefault();
                    closeAllOverlays(true);
                }
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= DESKTOP_BP && activeSurface && activeSurface !== sheetEl) {
                closeAllOverlays(false);
            }
        });

        // Seamless header fusion when page starts with Control Panel or #title_bar
        if (document.querySelector('.aza-control-panel, .aza-bi-cp, .aza-bi-mobile-header, .aza-sales-cp, .aza-acc-cp, #title_bar')) {
            body.classList.add('aza-has-control-panel');
        }

        // Enhance Home App Launcher live search
        initLauncherSearch();

        // Enhance legacy #title_bar + bootstrap-table pages into Odoo-style Control Panel
        initControlPanelEnhancer();
    };

    const initLauncherSearch = () => {
        const launcher = document.getElementById('aza-launcher');
        const input = document.getElementById('aza-launcher-search');
        const clearBtn = document.getElementById('aza-launcher-search-clear');
        const resultsBox = document.getElementById('aza-launcher-results');
        const emptyState = document.getElementById('aza-launcher-empty');

        if (!launcher || !input) {
            return;
        }

        const tiles = Array.from(launcher.querySelectorAll('.aza-app-tile'));
        let entries = [];
        try {
            entries = JSON.parse(launcher.getAttribute('data-search-entries') || '[]');
        } catch (err) {
            entries = [];
        }

        const baseUrl = launcher.getAttribute('data-base-url') || '';
        let selectedIndex = -1;

        const renderSearch = () => {
            const rawQuery = input.value.trim();
            const query = rawQuery.toLowerCase();

            if (clearBtn) {
                clearBtn.classList.toggle('is-visible', query.length > 0);
            }

            let visibleCount = 0;
            tiles.forEach((tile) => {
                const hay = (tile.getAttribute('data-app-keywords') || '').toLowerCase();
                const match = query === '' || hay.includes(query);
                tile.style.display = match ? '' : 'none';
                if (match) {
                    visibleCount += 1;
                }
            });

            if (emptyState) {
                emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
            }

            if (!resultsBox) {
                return;
            }

            if (query.length < 1) {
                resultsBox.classList.remove('is-open');
                resultsBox.innerHTML = '';
                selectedIndex = -1;
                return;
            }

            const matched = entries.filter((entry) => {
                const label = (entry.label || '').toLowerCase();
                const appLabel = (entry.appLabel || '').toLowerCase();
                return label.includes(query) || appLabel.includes(query);
            }).slice(0, 10);

            if (matched.length === 0) {
                resultsBox.classList.remove('is-open');
                resultsBox.innerHTML = '';
                selectedIndex = -1;
                return;
            }

            resultsBox.innerHTML = '';
            selectedIndex = 0;

            matched.forEach((entry, idx) => {
                const a = document.createElement('a');
                a.className = 'aza-launcher-result-item' + (idx === 0 ? ' is-selected' : '');
                a.href = baseUrl + entry.path;

                const labelSpan = document.createElement('span');
                labelSpan.textContent = entry.label;

                const appSpan = document.createElement('span');
                appSpan.className = 'aza-launcher-result-app';
                appSpan.textContent = entry.type === 'app' ? 'App' : entry.appLabel;

                a.appendChild(labelSpan);
                a.appendChild(appSpan);
                resultsBox.appendChild(a);
            });

            resultsBox.classList.add('is-open');
        };

        input.addEventListener('input', renderSearch);

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                renderSearch();
                input.focus();
            });
        }

        input.addEventListener('keydown', (e) => {
            if (!resultsBox || !resultsBox.classList.contains('is-open')) {
                return;
            }
            const items = Array.from(resultsBox.querySelectorAll('.aza-launcher-result-item'));
            if (items.length === 0) {
                return;
            }
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedIndex = (selectedIndex + 1) % items.length;
                items.forEach((el, i) => el.classList.toggle('is-selected', i === selectedIndex));
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = (selectedIndex - 1 + items.length) % items.length;
                items.forEach((el, i) => el.classList.toggle('is-selected', i === selectedIndex));
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const active = items[selectedIndex] || items[0];
                if (active) {
                    window.location.href = active.href;
                }
            } else if (e.key === 'Escape') {
                input.value = '';
                renderSearch();
            }
        });

        // Type-anywhere on desktop launcher immediately filters apps
        document.addEventListener('keydown', (e) => {
            if (window.innerWidth < DESKTOP_BP) {
                return;
            }
            if (e.ctrlKey || e.metaKey || e.altKey) {
                return;
            }
            const tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') {
                return;
            }
            if (e.key.length === 1 && /\S/.test(e.key)) {
                input.focus();
            }
        });

        document.addEventListener('click', (e) => {
            if (resultsBox && !e.target.closest('.aza-launcher-search-wrap')) {
                resultsBox.classList.remove('is-open');
            }
        });
    };

    const initControlPanelEnhancer = () => {
        const titleBar = document.getElementById('title_bar');
        const pageTitle = document.body.getAttribute('data-aza-title') || '';

        if (titleBar && pageTitle && !titleBar.querySelector('.aza-title-heading')) {
            const heading = document.createElement('span');
            heading.className = 'aza-title-heading';
            heading.textContent = pageTitle;
            titleBar.insertBefore(heading, titleBar.firstChild);
        }

        const tableEl = document.getElementById('table');
        const tableHolder = document.getElementById('table_holder');
        if (!tableEl || !tableHolder) {
            return;
        }

        // Wait briefly for bootstrap-table to render toolbar DOM
        const attachMobileControlBar = () => {
            const toolbar = tableHolder.querySelector('.fixed-table-toolbar');
            if (!toolbar || document.getElementById('aza-mobile-cp-bar')) {
                return;
            }

            const bar = document.createElement('div');
            bar.id = 'aza-mobile-cp-bar';
            bar.className = 'aza-mobile-cp-bar print_hide';

            const leftSlot = document.createElement('div');
            leftSlot.className = 'aza-mobile-cp-left';

            const rightSlot = document.createElement('div');
            rightSlot.className = 'aza-mobile-cp-right';

            // Selection count badge (appears dynamically on bulk select)
            const selectionBadge = document.createElement('span');
            selectionBadge.className = 'aza-selection-pill';
            selectionBadge.style.display = 'none';
            leftSlot.appendChild(selectionBadge);

            // Detect filter controls inside #toolbar
            const hasFilters = Boolean(toolbar.querySelector('.bs-bars select, .bs-bars input[type="text"], .bs-bars input[type="date"], .bs-bars #daterangepicker'));
            const hasSearch = Boolean(toolbar.querySelector('.search input'));

            toolbar.classList.add('is-mobile-search-hidden');
            if (hasFilters) {
                toolbar.classList.add('is-mobile-filters-hidden');
            }

            // Secondary Actions (⋮) -> opens Bottom Sheet with secondary #title_bar buttons + export
            const titleButtons = titleBar ? Array.from(titleBar.querySelectorAll('a.btn, button.btn')) : [];
            const primaryBtn = titleButtons.find((btn) => btn.classList.contains('btn-info') || btn.classList.contains('btn-primary')) || titleButtons[0];
            const secondaryButtons = titleButtons.filter((btn) => btn !== primaryBtn);

            if (primaryBtn && titleBar) {
                const cloneCta = document.createElement('button');
                cloneCta.type = 'button';
                cloneCta.className = 'btn btn-primary btn-sm';
                cloneCta.style.minHeight = '40px';
                cloneCta.textContent = (primaryBtn.textContent || 'New').trim();
                cloneCta.addEventListener('click', () => primaryBtn.click());
                leftSlot.insertBefore(cloneCta, selectionBadge);

                // Hide legacy duplicate #title_bar on mobile once promoted to mobile CP bar
                titleBar.classList.add('hidden-xs');
            }

            if (secondaryButtons.length > 0) {
                const actionsBtn = document.createElement('button');
                actionsBtn.type = 'button';
                actionsBtn.className = 'aza-cp-icon-btn';
                actionsBtn.setAttribute('aria-label', 'More actions');
                actionsBtn.innerHTML = svgIcon('more-vertical', 18);
                actionsBtn.addEventListener('click', () => {
                    window.AzaSheet.open('Actions', (container) => {
                        const list = document.createElement('div');
                        list.className = 'aza-sheet-action-list';
                        secondaryButtons.forEach((origBtn) => {
                            const item = document.createElement('button');
                            item.type = 'button';
                            item.className = 'aza-sheet-action-item';
                            item.textContent = (origBtn.textContent || origBtn.getAttribute('title') || 'Action').trim();
                            item.addEventListener('click', () => {
                                window.AzaSheet.close();
                                origBtn.click();
                            });
                            list.appendChild(item);
                        });
                        container.appendChild(list);
                    });
                });
                rightSlot.appendChild(actionsBtn);
            }

            if (hasFilters) {
                const filterBtn = document.createElement('button');
                filterBtn.type = 'button';
                filterBtn.className = 'aza-cp-icon-btn';
                filterBtn.setAttribute('aria-label', 'Toggle filters');
                filterBtn.innerHTML = svgIcon('filter', 17);
                filterBtn.addEventListener('click', () => {
                    const isHidden = toolbar.classList.toggle('is-mobile-filters-hidden');
                    filterBtn.classList.toggle('is-active', !isHidden);
                });
                rightSlot.appendChild(filterBtn);
            }

            // View Switcher button (Cards vs List Bottom Sheet)
            if (window.table_support && typeof window.table_support.setViewMode === 'function') {
                const viewBtn = document.createElement('button');
                viewBtn.type = 'button';
                viewBtn.className = 'aza-cp-icon-btn';
                viewBtn.setAttribute('aria-label', 'Switch view');
                const syncViewIcon = () => {
                    const mode = window.table_support.getViewMode();
                    viewBtn.innerHTML = svgIcon(mode === 'cards' ? 'kanban' : 'list', 18);
                };
                syncViewIcon();

                viewBtn.addEventListener('click', () => {
                    const current = window.table_support.getViewMode();
                    window.AzaSheet.open('Switch View', (container) => {
                        const grid = document.createElement('div');
                        grid.className = 'aza-sheet-tiles';

                        [
                            { id: 'cards', label: 'Cards', icon: 'kanban' },
                            { id: 'list', label: 'List', icon: 'list' }
                        ].forEach((opt) => {
                            const tile = document.createElement('button');
                            tile.type = 'button';
                            tile.className = 'aza-sheet-tile' + (current === opt.id ? ' is-active' : '');
                            tile.innerHTML = svgIcon(opt.icon, 22) + `<span>${opt.label}</span>`;
                            tile.addEventListener('click', () => {
                                window.table_support.setViewMode(opt.id);
                                syncViewIcon();
                                window.AzaSheet.close();
                            });
                            grid.appendChild(tile);
                        });
                        container.appendChild(grid);
                    });
                });
                rightSlot.appendChild(viewBtn);
            }

            if (hasSearch) {
                const searchBtn = document.createElement('button');
                searchBtn.type = 'button';
                searchBtn.className = 'aza-cp-icon-btn';
                searchBtn.setAttribute('aria-label', 'Toggle search');
                searchBtn.innerHTML = svgIcon('search', 18);
                searchBtn.addEventListener('click', () => {
                    const isHidden = toolbar.classList.toggle('is-mobile-search-hidden');
                    searchBtn.classList.toggle('is-active', !isHidden);
                    if (!isHidden) {
                        const searchInput = toolbar.querySelector('.search input');
                        if (searchInput) {
                            searchInput.focus();
                        }
                    }
                });
                rightSlot.appendChild(searchBtn);
            }

            bar.appendChild(leftSlot);
            bar.appendChild(rightSlot);
            tableHolder.insertBefore(bar, tableHolder.firstChild);

            // Desktop & Mobile bulk selection pill synchronization
            const desktopSelectionBar = document.createElement('div');
            desktopSelectionBar.className = 'aza-selection-pill hidden-xs';
            desktopSelectionBar.style.display = 'none';
            toolbar.insertBefore(desktopSelectionBar, toolbar.firstChild);

            const updateSelectionUi = (count) => {
                if (count > 0) {
                    const text = `${count} selected`;
                    const buildPill = (el) => {
                        el.innerHTML = '';
                        const span = document.createElement('span');
                        span.textContent = text;
                        const clearBtn = document.createElement('button');
                        clearBtn.type = 'button';
                        clearBtn.className = 'aza-selection-pill-clear';
                        clearBtn.setAttribute('aria-label', 'Clear selection');
                        clearBtn.innerHTML = svgIcon('x', 14);
                        clearBtn.addEventListener('click', () => {
                            if (window.jQuery && window.jQuery('#table').data('bootstrap.table')) {
                                window.jQuery('#table').bootstrapTable('uncheckAll');
                            }
                        });
                        el.appendChild(span);
                        el.appendChild(clearBtn);
                        el.style.display = 'inline-flex';
                    };
                    buildPill(selectionBadge);
                    buildPill(desktopSelectionBar);
                    toolbar.classList.remove('is-mobile-filters-hidden');
                } else {
                    selectionBadge.style.display = 'none';
                    desktopSelectionBar.style.display = 'none';
                }
            };

            document.addEventListener('aza:table-selection', (ev) => {
                const count = (ev.detail && typeof ev.detail.count === 'number') ? ev.detail.count : 0;
                updateSelectionUi(count);
            });
        };

        if (window.innerWidth < MOBILE_BP || tableHolder.querySelector('.fixed-table-toolbar')) {
            window.setTimeout(attachMobileControlBar, 120);
        }
        const observer = new MutationObserver(() => {
            if (tableHolder.querySelector('.fixed-table-toolbar')) {
                attachMobileControlBar();
                observer.disconnect();
            }
        });
        observer.observe(tableHolder, { childList: true, subtree: true });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initShell);
    } else {
        initShell();
    }
})();

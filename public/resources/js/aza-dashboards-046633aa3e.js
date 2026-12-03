(function () {
    'use strict';

    const STORAGE_SIDEBAR_KEY = 'aza_bi_sidebar_collapsed';
    const STORAGE_FAVS_KEY = 'aza_bi_favorites';

    const formatAxisValue = (value) => {
        const abs = Math.abs(value);
        if (abs >= 1000000000) {
            return (value / 1000000000).toFixed(1).replace(/\.0$/, '') + 'B';
        }
        if (abs >= 1000000) {
            return (value / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
        }
        if (abs >= 1000) {
            return (value / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
        }
        return String(value);
    };

    const renderChartInto = (container, config, heightOverride) => {
        if (!container || typeof window.Chartist === 'undefined' || !config || !Array.isArray(config.labels) || config.labels.length === 0) {
            return null;
        }

        const tooltipPlugin = window.Chartist.plugins && window.Chartist.plugins.tooltip
            ? [window.Chartist.plugins.tooltip()]
            : [];

        const data = {
            labels: config.labels,
            series: (config.series || []).map((s) => ({
                name: s.name || '',
                data: (s.data || []).map((v) => Number(v) || 0)
            }))
        };

        const isArea = config.type === 'area';

        const responsiveOpts = [
            ['(max-width: 767px)', {
                seriesBarDistance: 12,
                axisX: {
                    labelInterpolationFnc: (val, idx) => {
                        if (config.labels.length > 6 && idx % 2 === 1) {
                            return '';
                        }
                        const str = String(val);
                        return /^\w{3}\s+\d{4}$/.test(str) ? str.slice(0, 3) : str.slice(0, 9);
                    }
                },
                axisY: {
                    offset: 38,
                    scaleMinSpace: 28,
                    labelInterpolationFnc: formatAxisValue
                },
                chartPadding: { top: 8, right: isArea ? 34 : 10, bottom: 0, left: 0 }
            }]
        ];

        const baseOpts = {
            low: 0,
            fullWidth: true,
            axisY: {
                offset: 52,
                scaleMinSpace: 30,
                labelInterpolationFnc: formatAxisValue
            },
            chartPadding: { top: 12, right: isArea ? 54 : 18, bottom: 4, left: 4 },
            plugins: tooltipPlugin
        };

        if (heightOverride) {
            container.style.height = heightOverride;
        }

        if (isArea) {
            return new window.Chartist.Line(container, data, Object.assign({}, baseOpts, {
                showArea: true,
                showPoint: true
            }), responsiveOpts);
        }

        return new window.Chartist.Bar(container, data, Object.assign({}, baseOpts, {
            seriesBarDistance: data.series.length > 1 ? 18 : 0
        }), responsiveOpts);
    };

    const initDashboards = () => {
        const shell = document.getElementById('aza-bi-shell');
        if (!shell) {
            return;
        }

        const activeSlug = shell.getAttribute('data-active-slug') || 'sales';
        const backdrop = document.getElementById('aza-backdrop');

        // 1. Desktop collapsible sidebar rail (with persisted state)
        const sidebar = document.getElementById('aza-bi-sidebar');
        const sidebarToggle = document.getElementById('aza-bi-sidebar-toggle');
        const railExpand = document.getElementById('aza-bi-rail-expand');

        const setSidebarCollapsed = (collapsed) => {
            if (!sidebar) {
                return;
            }
            sidebar.classList.toggle('is-collapsed', collapsed);
            try {
                window.localStorage.setItem(STORAGE_SIDEBAR_KEY, collapsed ? '1' : '0');
            } catch (err) {
                // Ignore storage quota / private mode failures
            }
            window.setTimeout(() => window.dispatchEvent(new Event('resize')), 200);
        };

        try {
            if (window.localStorage.getItem(STORAGE_SIDEBAR_KEY) === '1' && sidebar) {
                sidebar.classList.add('is-collapsed');
            }
        } catch (err) {
            // Ignore storage access issues
        }

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', () => {
                setSidebarCollapsed(!sidebar.classList.contains('is-collapsed'));
            });
        }

        if (railExpand) {
            railExpand.addEventListener('click', () => setSidebarCollapsed(false));
        }

        // 2. Desktop Popovers (Filter & Period Picker)
        const filterBtn = document.getElementById('aza-bi-filter-toggle');
        const filterPop = document.getElementById('aza-bi-filter-popover');
        const periodBtn = document.getElementById('aza-bi-period-toggle');
        const periodPop = document.getElementById('aza-bi-period-popover');

        const closePopovers = () => {
            if (filterPop) {
                filterPop.classList.remove('is-open');
            }
            if (filterBtn) {
                filterBtn.setAttribute('aria-expanded', 'false');
            }
            if (periodPop) {
                periodPop.classList.remove('is-open');
            }
            if (periodBtn) {
                periodBtn.classList.remove('is-open');
                periodBtn.setAttribute('aria-expanded', 'false');
            }
        };

        if (filterBtn && filterPop) {
            filterBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const willOpen = !filterPop.classList.contains('is-open');
                closePopovers();
                if (willOpen) {
                    filterPop.classList.add('is-open');
                    filterBtn.setAttribute('aria-expanded', 'true');
                }
            });
        }

        if (periodBtn && periodPop) {
            periodBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const willOpen = !periodPop.classList.contains('is-open');
                closePopovers();
                if (willOpen) {
                    periodPop.classList.add('is-open');
                    periodBtn.classList.add('is-open');
                    periodBtn.setAttribute('aria-expanded', 'true');
                }
            });
        }

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.aza-bi-search-wrap') && !e.target.closest('#aza-bi-period-group')) {
                closePopovers();
            }
        });

        // 3. Mobile Category Slide-Over Drawer (Plum ← BACK Header)
        const catBtn = document.getElementById('aza-bi-m-cat-btn');
        const catDrawer = document.getElementById('aza-bi-cat-drawer');
        const catBack = document.getElementById('aza-bi-cat-back');

        const closeCatDrawer = (restoreFocus = false) => {
            if (!catDrawer) {
                return;
            }
            catDrawer.classList.remove('is-open');
            catDrawer.setAttribute('aria-hidden', 'true');
            if (catBtn) {
                catBtn.setAttribute('aria-expanded', 'false');
            }
            if (backdrop) {
                backdrop.classList.remove('is-open');
            }
            document.documentElement.classList.remove('aza-drawer-open');
            document.body.classList.remove('aza-drawer-open');
            if (restoreFocus && catBtn) {
                catBtn.focus();
            }
        };

        if (catBtn && catDrawer) {
            catBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                catDrawer.classList.add('is-open');
                catDrawer.setAttribute('aria-hidden', 'false');
                catBtn.setAttribute('aria-expanded', 'true');
                if (backdrop) {
                    backdrop.classList.add('is-open');
                }
                document.documentElement.classList.add('aza-drawer-open');
                document.body.classList.add('aza-drawer-open');
                if (catBack) {
                    catBack.focus();
                }
            });
        }

        if (catBack) {
            catBack.addEventListener('click', () => closeCatDrawer(true));
        }

        if (backdrop) {
            backdrop.addEventListener('click', () => {
                if (catDrawer && catDrawer.classList.contains('is-open')) {
                    closeCatDrawer(true);
                }
            });
        }

        // 4. Mobile Inline Search Toggle & Native Bottom Sheets
        const mobileSearchBtn = document.getElementById('aza-bi-m-search-btn');
        const mobileSearchRow = document.getElementById('aza-bi-m-search-row');
        if (mobileSearchBtn && mobileSearchRow) {
            mobileSearchBtn.addEventListener('click', () => {
                const isOpen = mobileSearchRow.classList.toggle('is-open');
                mobileSearchBtn.classList.toggle('is-active', isOpen);
                mobileSearchBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                if (isOpen) {
                    const input = mobileSearchRow.querySelector('.js-bi-search');
                    if (input) {
                        input.focus();
                    }
                }
            });
        }

        const mobilePeriodBtn = document.getElementById('aza-bi-m-period-btn');
        const periodSheetTpl = document.getElementById('aza-bi-period-sheet-tpl');
        if (mobilePeriodBtn && periodSheetTpl && window.AzaSheet) {
            mobilePeriodBtn.addEventListener('click', () => {
                window.AzaSheet.open('Select Period', (container) => {
                    container.appendChild(periodSheetTpl.content.cloneNode(true));
                });
            });
        }

        const mobileFilterBtn = document.getElementById('aza-bi-m-filter-sheet-btn');
        const filterSheetTpl = document.getElementById('aza-bi-filter-sheet-tpl');
        if (mobileFilterBtn && filterSheetTpl && window.AzaSheet) {
            mobileFilterBtn.addEventListener('click', () => {
                window.AzaSheet.open('Filter Dashboard', (container) => {
                    container.appendChild(filterSheetTpl.content.cloneNode(true));
                });
            });
        }

        // 5. Live Cross-Card Search Filtering
        const searchInputs = Array.from(shell.querySelectorAll('.js-bi-search'));
        const filterRows = (rawValue) => {
            const query = rawValue.trim().toLowerCase();
            searchInputs.forEach((inp) => {
                if (inp.value !== rawValue) {
                    inp.value = rawValue;
                }
            });
            shell.querySelectorAll('[data-bi-row]').forEach((row) => {
                const text = row.getAttribute('data-bi-row') || '';
                row.style.display = query === '' || text.includes(query) ? '' : 'none';
            });
        };

        searchInputs.forEach((inp) => {
            inp.addEventListener('input', () => filterRows(inp.value));
        });

        // 6. Share Link & Favorite Star
        shell.querySelectorAll('.js-bi-share').forEach((btn) => {
            btn.addEventListener('click', () => {
                const url = window.location.href;
                const announce = () => {
                    if (window.jQuery && typeof window.jQuery.notify === 'function') {
                        window.jQuery.notify('Dashboard link copied to clipboard', { type: 'success' });
                    }
                };
                if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    navigator.clipboard.writeText(url).then(announce).catch(announce);
                } else {
                    announce();
                }
            });
        });

        const readFavs = () => {
            try {
                const parsed = JSON.parse(window.localStorage.getItem(STORAGE_FAVS_KEY) || '[]');
                return Array.isArray(parsed) ? parsed : [];
            } catch (err) {
                return [];
            }
        };

        const syncStarButtons = () => {
            const favs = readFavs();
            const isStarred = favs.includes(activeSlug);
            shell.querySelectorAll('.js-bi-star').forEach((btn) => {
                btn.classList.toggle('is-starred', isStarred);
                btn.setAttribute('aria-pressed', isStarred ? 'true' : 'false');
            });
        };

        syncStarButtons();
        shell.querySelectorAll('.js-bi-star').forEach((btn) => {
            btn.addEventListener('click', () => {
                const favs = readFavs();
                const idx = favs.indexOf(activeSlug);
                if (idx >= 0) {
                    favs.splice(idx, 1);
                } else {
                    favs.push(activeSlug);
                }
                try {
                    window.localStorage.setItem(STORAGE_FAVS_KEY, JSON.stringify(favs));
                } catch (err) {
                    // Ignore storage failures
                }
                syncStarButtons();
            });
        });

        // 7. Render Main Chart
        const chartEl = document.getElementById('aza-bi-main-chart');
        let mainChartConfig = null;
        if (chartEl) {
            try {
                mainChartConfig = JSON.parse(chartEl.getAttribute('data-chart-config') || 'null');
            } catch (err) {
                mainChartConfig = null;
            }
            if (mainChartConfig) {
                renderChartInto(chartEl, mainChartConfig);
            }
        }

        // 8. Desktop Fullscreen Widget Expand Lightbox
        const lightbox = document.getElementById('aza-bi-lightbox');
        const lightboxTitle = document.getElementById('aza-bi-lightbox-title');
        const lightboxBody = document.getElementById('aza-bi-lightbox-body');
        const lightboxClose = document.getElementById('aza-bi-lightbox-close');

        const closeLightbox = () => {
            if (!lightbox) {
                return;
            }
            lightbox.classList.remove('is-open');
            lightbox.setAttribute('aria-hidden', 'true');
            if (lightboxBody) {
                lightboxBody.innerHTML = '';
            }
        };

        shell.querySelectorAll('.js-bi-expand').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!lightbox || !lightboxTitle || !lightboxBody) {
                    return;
                }
                const card = btn.closest('[data-bi-card]');
                if (!card) {
                    return;
                }
                const titleEl = card.querySelector('.aza-bi-card-title');
                lightboxTitle.textContent = titleEl ? titleEl.textContent : '';
                lightboxBody.innerHTML = '';

                const cardChart = card.querySelector('#aza-bi-main-chart');
                if (cardChart && mainChartConfig) {
                    const expandedChart = document.createElement('div');
                    expandedChart.className = 'aza-bi-chart-canvas';
                    lightboxBody.appendChild(expandedChart);
                    lightbox.classList.add('is-open');
                    lightbox.setAttribute('aria-hidden', 'false');
                    window.setTimeout(() => renderChartInto(expandedChart, mainChartConfig, '420px'), 30);
                } else {
                    const tableWrap = card.querySelector('.aza-bi-table-wrap');
                    if (tableWrap) {
                        lightboxBody.appendChild(tableWrap.cloneNode(true));
                    }
                    lightbox.classList.add('is-open');
                    lightbox.setAttribute('aria-hidden', 'false');
                }
            });
        });

        if (lightboxClose) {
            lightboxClose.addEventListener('click', closeLightbox);
        }

        if (lightbox) {
            lightbox.addEventListener('click', (e) => {
                if (e.target === lightbox) {
                    closeLightbox();
                }
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closePopovers();
                closeCatDrawer(true);
                closeLightbox();
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboards);
    } else {
        initDashboards();
    }
})();

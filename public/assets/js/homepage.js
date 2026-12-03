(function () {
    'use strict';

    const body = document.body;

    // 1. Mobile Navigation Drawer
    const drawer = document.getElementById('mobile-drawer');
    const openBtn = document.getElementById('mobile-menu-open');
    const closeBtn = document.getElementById('mobile-menu-close');
    const backdrop = drawer ? drawer.querySelector('[data-drawer-close]') : null;

    function getFocusableInDrawer() {
        if (!drawer) {
            return [];
        }
        return Array.from(
            drawer.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')
        ).filter(function (el) {
            return !el.hasAttribute('hidden') && el.offsetParent !== null;
        });
    }

    function openDrawer() {
        if (!drawer || !openBtn) {
            return;
        }
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        openBtn.setAttribute('aria-expanded', 'true');
        body.classList.add('drawer-open');
        if (closeBtn) {
            closeBtn.focus();
        }
    }

    function closeDrawer(restoreFocus) {
        if (!drawer || !openBtn) {
            return;
        }
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        openBtn.setAttribute('aria-expanded', 'false');
        body.classList.remove('drawer-open');
        if (restoreFocus) {
            openBtn.focus();
        }
    }

    if (openBtn && drawer) {
        openBtn.addEventListener('click', openDrawer);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            closeDrawer(true);
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            closeDrawer(true);
        });
    }

    if (drawer) {
        drawer.querySelectorAll('a[href]').forEach(function (link) {
            link.addEventListener('click', function () {
                closeDrawer(false);
            });
        });

        drawer.querySelectorAll('[data-mobile-sub-toggle]').forEach(function (subToggle) {
            const targetId = subToggle.getAttribute('aria-controls');
            const subList = targetId ? document.getElementById(targetId) : null;
            if (subList) {
                subToggle.addEventListener('click', function () {
                    const expanded = subToggle.getAttribute('aria-expanded') === 'true';
                    subToggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                    subList.hidden = expanded;
                });
            }
        });
    }

    // 2. Full-Width Odoo Apps Mega-Menu + Dimmed Backdrop
    const megaBtn = document.getElementById('mega-menu-btn');
    const megaPanel = document.getElementById('mega-menu-panel');
    const megaBackdrop = document.getElementById('mega-backdrop');

    function setMegaOpen(isOpen) {
        if (!megaBtn || !megaPanel) {
            return;
        }
        megaBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        megaPanel.hidden = !isOpen;
        body.classList.toggle('mega-open', isOpen);
        if (megaBackdrop) {
            megaBackdrop.classList.toggle('is-visible', isOpen);
        }
    }

    if (megaBtn && megaPanel) {
        megaBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const isOpen = megaBtn.getAttribute('aria-expanded') === 'true';
            setMegaOpen(!isOpen);
        });

        if (megaBackdrop) {
            megaBackdrop.addEventListener('click', function () {
                setMegaOpen(false);
            });
        }

        document.addEventListener('click', function (e) {
            if (!megaPanel.hidden && !megaPanel.contains(e.target) && !megaBtn.contains(e.target)) {
                setMegaOpen(false);
            }
        });
    }

    // Global keyboard handler (Escape & drawer focus trap)
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (drawer && drawer.classList.contains('is-open')) {
                closeDrawer(true);
                return;
            }
            if (megaPanel && !megaPanel.hidden) {
                setMegaOpen(false);
                if (megaBtn) {
                    megaBtn.focus();
                }
            }
        }

        if (e.key === 'Tab' && drawer && drawer.classList.contains('is-open')) {
            const focusables = getFocusableInDrawer();
            if (focusables.length === 0) {
                return;
            }
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    // 3. "Imagine without Aza Akaunting" Interactive Toggle
    const imagineSwitch = document.getElementById('imagine-without-switch');
    const appsStage = document.getElementById('apps-stage');
    const imagineWrap = document.getElementById('imagine-toggle-wrap');

    function toggleImagineWithout() {
        if (!imagineSwitch || !appsStage) {
            return;
        }
        const nextState = imagineSwitch.getAttribute('aria-pressed') !== 'true';
        imagineSwitch.setAttribute('aria-pressed', nextState ? 'true' : 'false');
        appsStage.classList.toggle('is-without', nextState);
    }

    if (imagineWrap && imagineSwitch) {
        imagineWrap.addEventListener('click', function (e) {
            if (e.target === imagineSwitch) {
                toggleImagineWithout();
                return;
            }
            toggleImagineWithout();
        });
    }

    // 4. Interactive Workspace Showcase Player (Odoo Scrubber Tabs + Optional Auto-Cycle)
    document.querySelectorAll('[data-showcase-player]').forEach(function (player) {
        const tabs = Array.from(player.querySelectorAll('.showcase-tab'));
        const panels = Array.from(player.querySelectorAll('.showcase-panel'));
        const urlBadge = player.querySelector('[data-showcase-url]');
        const captionEl = player.querySelector('[data-showcase-caption]');
        const fillEl = player.querySelector('[data-scrubber-fill]');
        const thumbEl = player.querySelector('[data-scrubber-thumb]');
        const playBtn = player.querySelector('[data-scrubber-play]');
        let currentIndex = 0;
        let timerId = null;

        function activateSlide(index) {
            if (tabs.length === 0) {
                return;
            }
            currentIndex = (index + tabs.length) % tabs.length;
            const activeTab = tabs[currentIndex];
            const targetId = activeTab.getAttribute('aria-controls');
            const pct = (((currentIndex + 1) / tabs.length) * 100).toFixed(2) + '%';

            tabs.forEach(function (tab, i) {
                tab.setAttribute('aria-selected', i === currentIndex ? 'true' : 'false');
            });

            panels.forEach(function (panel) {
                panel.hidden = panel.id !== targetId;
            });

            if (urlBadge && activeTab.dataset.url) {
                urlBadge.textContent = activeTab.dataset.url;
            }
            if (captionEl && activeTab.dataset.caption) {
                captionEl.textContent = activeTab.dataset.caption;
            }
            if (fillEl) {
                fillEl.style.width = pct;
            }
            if (thumbEl) {
                thumbEl.style.left = pct;
            }
        }

        function stopAuto() {
            if (timerId !== null) {
                clearInterval(timerId);
                timerId = null;
            }
            if (playBtn) {
                playBtn.setAttribute('aria-pressed', 'false');
                playBtn.setAttribute('aria-label', 'Auto-cycle workspace screens');
            }
        }

        function startAuto() {
            stopAuto();
            if (playBtn) {
                playBtn.setAttribute('aria-pressed', 'true');
                playBtn.setAttribute('aria-label', 'Pause workspace tour');
            }
            timerId = setInterval(function () {
                activateSlide(currentIndex + 1);
            }, 4500);
        }

        tabs.forEach(function (tab, idx) {
            tab.addEventListener('click', function () {
                stopAuto();
                activateSlide(idx);
            });
        });

        if (playBtn) {
            playBtn.addEventListener('click', function () {
                if (timerId !== null) {
                    stopAuto();
                } else {
                    startAuto();
                }
            });
        }

        activateSlide(0);
    });

    // 5. Interactive Real-Screenshot Workflow Accordion
    document.querySelectorAll('[data-workflow-group]').forEach(function (group) {
        const triggers = Array.from(group.querySelectorAll('.wf-trigger'));
        const bodies = Array.from(group.querySelectorAll('.wf-body'));
        const panels = Array.from(group.querySelectorAll('.wf-panel'));

        triggers.forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                const targetBodyId = trigger.getAttribute('aria-controls');
                const targetPanelId = trigger.getAttribute('data-panel-target');

                triggers.forEach(function (btn) {
                    btn.setAttribute('aria-expanded', btn === trigger ? 'true' : 'false');
                });
                bodies.forEach(function (itemBody) {
                    itemBody.hidden = itemBody.id !== targetBodyId;
                });
                panels.forEach(function (panel) {
                    panel.hidden = panel.id !== targetPanelId;
                });
            });
        });
    });

    // 6. Pricing Billing Toggle (Monthly vs Annual)
    const billingSwitch = document.getElementById('billing-cycle-switch');
    const billingLabels = Array.from(document.querySelectorAll('[data-billing-label]'));
    const priceFigures = Array.from(document.querySelectorAll('[data-price-monthly]'));

    function updateBillingDisplay(isAnnual) {
        if (billingSwitch) {
            billingSwitch.setAttribute('aria-pressed', isAnnual ? 'true' : 'false');
        }
        billingLabels.forEach(function (lbl) {
            const mode = lbl.getAttribute('data-billing-label');
            lbl.classList.toggle('is-active', (mode === 'annual') === isAnnual);
        });
        priceFigures.forEach(function (el) {
            el.textContent = isAnnual ? el.dataset.priceAnnual : el.dataset.priceMonthly;
        });
        document.querySelectorAll('[data-strike-annual]').forEach(function (el) {
            el.textContent = isAnnual ? el.dataset.strikeAnnual : '';
        });
    }

    if (billingSwitch) {
        billingSwitch.addEventListener('click', function () {
            const nextAnnual = billingSwitch.getAttribute('aria-pressed') !== 'true';
            updateBillingDisplay(nextAnnual);
        });
        billingLabels.forEach(function (lbl) {
            lbl.addEventListener('click', function () {
                updateBillingDisplay(lbl.getAttribute('data-billing-label') === 'annual');
            });
        });
    }

    // 7. Interactive "Cut costs with Aza Akaunting" Savings Calculator
    const calcRoot = document.getElementById('savings-calculator');
    if (calcRoot) {
        const toolButtons = Array.from(calcRoot.querySelectorAll('.calc-tool-btn'));
        const userCountEl = document.getElementById('calc-user-count');
        const decBtn = document.getElementById('calc-user-dec');
        const incBtn = document.getElementById('calc-user-inc');
        const receiptList = document.getElementById('calc-receipt-list');
        const oldTotalEl = document.getElementById('calc-old-total');
        const azaTotalEl = document.getElementById('calc-aza-total');
        const azaPlanNameEl = document.getElementById('calc-aza-plan');
        const annualSavingsEl = document.getElementById('calc-annual-savings');
        let users = 2;

        function fmtTzs(amount) {
            return 'TZS ' + Math.round(amount).toLocaleString('en-US');
        }

        function renderCalculator() {
            if (userCountEl) {
                userCountEl.textContent = String(users);
            }
            const selected = toolButtons.filter(function (btn) {
                return btn.getAttribute('aria-pressed') === 'true';
            });

            let oldMonthly = 0;
            if (receiptList) {
                receiptList.innerHTML = '';
                selected.forEach(function (btn) {
                    const base = Number(btn.dataset.baseCost || 0);
                    const perUser = Number(btn.dataset.userCost || 0);
                    const lineCost = base + perUser * users;
                    oldMonthly += lineCost;

                    const li = document.createElement('li');
                    const nameSpan = document.createElement('span');
                    nameSpan.textContent = btn.dataset.toolName || '';
                    const costSpan = document.createElement('strong');
                    costSpan.textContent = fmtTzs(lineCost) + ' / mo';
                    li.appendChild(nameSpan);
                    li.appendChild(costSpan);
                    receiptList.appendChild(li);
                });

                if (selected.length === 0) {
                    const emptyLi = document.createElement('li');
                    emptyLi.textContent = 'Select tools on the left to compare costs.';
                    receiptList.appendChild(emptyLi);
                }
            }

            let azaMonthly = 25000;
            let planText = '2 User Plan (up to 2 stores)';
            if (users > 2 && users <= 6) {
                azaMonthly = 40000;
                planText = '6 User Plan (up to 4 stores)';
            } else if (users > 6) {
                azaMonthly = 40000 + Math.ceil((users - 6) / 4) * 20000;
                planText = 'Multi-Branch Team (' + users + ' users)';
            }

            if (oldTotalEl) {
                oldTotalEl.textContent = fmtTzs(oldMonthly) + ' / mo';
            }
            if (azaTotalEl) {
                azaTotalEl.textContent = fmtTzs(azaMonthly) + ' / mo';
            }
            if (azaPlanNameEl) {
                azaPlanNameEl.textContent = planText;
            }
            if (annualSavingsEl) {
                const yearlySave = Math.max(0, (oldMonthly - azaMonthly) * 12);
                annualSavingsEl.textContent = fmtTzs(yearlySave) + ' saved per year';
            }
        }

        toolButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const active = btn.getAttribute('aria-pressed') === 'true';
                btn.setAttribute('aria-pressed', active ? 'false' : 'true');
                renderCalculator();
            });
        });

        if (decBtn) {
            decBtn.addEventListener('click', function () {
                users = Math.max(1, users - 1);
                renderCalculator();
            });
        }

        if (incBtn) {
            incBtn.addEventListener('click', function () {
                users = Math.min(20, users + 1);
                renderCalculator();
            });
        }

        renderCalculator();
    }

    // 8. FAQ Accordions (#F1EDF0 Active State)
    document.querySelectorAll('[data-faq-group]').forEach(function (faqGroup) {
        const triggers = Array.from(faqGroup.querySelectorAll('.faq-trigger'));
        triggers.forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                const answerId = trigger.getAttribute('aria-controls');
                const answerEl = document.getElementById(answerId);
                const isOpen = trigger.getAttribute('aria-expanded') === 'true';

                triggers.forEach(function (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                    const otherId = btn.getAttribute('aria-controls');
                    const otherEl = document.getElementById(otherId);
                    if (otherEl) {
                        otherEl.hidden = true;
                    }
                });

                if (!isOpen && answerEl) {
                    trigger.setAttribute('aria-expanded', 'true');
                    answerEl.hidden = false;
                }
            });
        });
    });

    // 9. Header Elevation, Scrollspy & Scroll to Top
    const siteHeader = document.querySelector('.site-header');
    const scrollTopBtn = document.getElementById('scroll-top-btn');
    const spyLinks = Array.from(document.querySelectorAll('.desktop-nav a.nav-link[href^="#"]'));
    const spyTargets = spyLinks
        .map(function (link) {
            const id = link.getAttribute('href').slice(1);
            const section = id ? document.getElementById(id) : null;
            return section ? { link: link, section: section } : null;
        })
        .filter(Boolean);

    function syncScrollUi() {
        const y = window.scrollY;
        if (siteHeader) {
            siteHeader.classList.toggle('is-scrolled', y > 12);
        }
        if (scrollTopBtn) {
            scrollTopBtn.hidden = y < 420;
        }
        if (spyTargets.length > 0) {
            let activeItem = spyTargets[0];
            for (let i = 0; i < spyTargets.length; i++) {
                if (spyTargets[i].section.getBoundingClientRect().top <= 140) {
                    activeItem = spyTargets[i];
                }
            }
            spyTargets.forEach(function (item) {
                if (item === activeItem) {
                    item.link.setAttribute('aria-current', 'page');
                } else {
                    item.link.removeAttribute('aria-current');
                }
            });
        }
    }

    syncScrollUi();
    window.addEventListener('scroll', syncScrollUi, { passive: true });

    if (scrollTopBtn) {
        scrollTopBtn.addEventListener('click', function () {
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({
                top: 0,
                behavior: reduced ? 'auto' : 'smooth'
            });
        });
    }
})();

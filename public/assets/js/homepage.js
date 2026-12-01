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

        const subToggle = drawer.querySelector('[data-mobile-sub-toggle]');
        const subList = document.getElementById('mobile-solutions-list');
        if (subToggle && subList) {
            subToggle.addEventListener('click', function () {
                const expanded = subToggle.getAttribute('aria-expanded') === 'true';
                subToggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                subList.hidden = expanded;
            });
        }
    }

    // 2. Desktop Mega-Menu
    const megaWrap = document.getElementById('mega-menu-wrap');
    const megaBtn = document.getElementById('mega-menu-btn');
    const megaPanel = document.getElementById('mega-menu-panel');
    let megaCloseTimer = null;

    function setMegaOpen(isOpen) {
        if (!megaBtn || !megaPanel) {
            return;
        }
        megaBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        megaPanel.hidden = !isOpen;
    }

    if (megaWrap && megaBtn && megaPanel) {
        let openedByHoverAt = 0;

        megaBtn.addEventListener('click', function (e) {
            e.preventDefault();
            if (Date.now() - openedByHoverAt < 350) {
                setMegaOpen(true);
                return;
            }
            const isOpen = megaBtn.getAttribute('aria-expanded') === 'true';
            setMegaOpen(!isOpen);
        });

        megaWrap.addEventListener('mouseenter', function () {
            if (window.innerWidth >= 1024) {
                clearTimeout(megaCloseTimer);
                if (megaPanel.hidden) {
                    openedByHoverAt = Date.now();
                }
                setMegaOpen(true);
            }
        });

        megaWrap.addEventListener('mouseleave', function () {
            if (window.innerWidth >= 1024) {
                megaCloseTimer = setTimeout(function () {
                    setMegaOpen(false);
                }, 140);
            }
        });

        document.addEventListener('click', function (e) {
            if (!megaWrap.contains(e.target)) {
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

    // 3. Interactive Real-Screenshot Workflow Accordion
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

    // 4. FAQ Accordions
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

    // 5. Header Elevation & Scroll to Top
    const siteHeader = document.querySelector('.site-header');
    const scrollTopBtn = document.getElementById('scroll-top-btn');

    function syncScrollUi() {
        const y = window.scrollY;
        if (siteHeader) {
            siteHeader.classList.toggle('is-scrolled', y > 12);
        }
        if (scrollTopBtn) {
            scrollTopBtn.hidden = y < 420;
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

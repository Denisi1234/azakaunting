(function () {
    'use strict';

    const mount = document.getElementById('shared-footer');
    if (mount) {
        const year = new Date().getFullYear();

        mount.innerHTML = `
            <style>
                .aza-footer {
                    background: var(--odoo-white, #FFFFFF);
                    border-top: 1px solid var(--odoo-gray-300, #E6E9ED);
                    color: var(--odoo-text, #374151);
                    font-family: var(--font-sans, 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif);
                }
                .aza-footer-container {
                    width: 100%;
                    max-width: var(--container-max, 1200px);
                    margin: 0 auto;
                    padding: 0 24px;
                }
                .aza-footer-top {
                    display: grid;
                    grid-template-columns: minmax(240px, 1.2fr) 2.2fr;
                    gap: 64px;
                    align-items: start;
                    padding: 56px 0 48px;
                }
                .aza-footer-brand {
                    max-width: 320px;
                }
                .aza-footer-logo {
                    display: inline-flex;
                    align-items: center;
                    gap: 9px;
                    text-decoration: none;
                    flex-shrink: 0;
                }
                .aza-footer-logo img {
                    width: 60px;
                    height: 60px;
                    object-fit: contain;
                    display: block;
                }
                .aza-footer-wordmark {
                    font-size: 1.25rem;
                    font-weight: 700;
                    letter-spacing: -0.04em;
                    color: var(--odoo-plum, #714B67);
                    line-height: 1;
                }
                .aza-footer-wordmark span {
                    color: var(--odoo-gray-600, #6C757D);
                    font-weight: 500;
                }
                .aza-footer-tagline {
                    margin: 18px 0 0;
                    font-size: 0.9rem;
                    line-height: 1.65;
                    color: var(--odoo-gray-600, #6C757D);
                }
                .aza-footer-cta {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    margin-top: 22px;
                    padding: 10px 20px;
                    border-radius: 0.4rem;
                    background: var(--odoo-plum, #714B67);
                    color: var(--odoo-white, #FFFFFF);
                    font-size: 0.875rem;
                    font-weight: 600;
                    text-decoration: none;
                    transition: background-color 0.15s ease;
                }
                .aza-footer-cta:hover {
                    background: var(--odoo-plum-hover, #604058);
                    color: var(--odoo-white, #FFFFFF);
                }
                .aza-footer-nav {
                    display: grid;
                    grid-template-columns: repeat(4, minmax(0, 1fr));
                    gap: 32px;
                }
                .aza-footer-title {
                    font-size: 0.78rem;
                    font-weight: 600;
                    color: var(--odoo-ink, #111827);
                    text-transform: uppercase;
                    letter-spacing: 0.06em;
                    margin: 0 0 14px;
                }
                .aza-footer-links {
                    list-style: none;
                    padding: 0;
                    margin: 0;
                    display: grid;
                    gap: 9px;
                }
                .aza-footer-links a {
                    display: inline-block;
                    color: var(--odoo-text, #374151);
                    font-size: 0.875rem;
                    font-weight: 500;
                    line-height: 1.45;
                    text-decoration: none;
                    transition: color 0.15s ease;
                }
                .aza-footer-links a:hover {
                    color: var(--odoo-plum, #714B67);
                }
                .aza-footer-bottom {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 16px;
                    border-top: 1px solid var(--odoo-gray-300, #E6E9ED);
                    padding: 22px 0 28px;
                    font-size: 0.82rem;
                    color: var(--odoo-gray-600, #6C757D);
                }
                .aza-footer-bottom strong {
                    color: var(--odoo-ink, #111827);
                    font-weight: 600;
                }
                .aza-footer-meta {
                    display: inline-flex;
                    align-items: center;
                    gap: 10px;
                }
                .aza-footer-meta a {
                    color: var(--odoo-gray-600, #6C757D);
                    text-decoration: none;
                    transition: color 0.15s ease;
                }
                .aza-footer-meta a:hover {
                    color: var(--odoo-plum, #714B67);
                }
                .aza-footer-dot {
                    width: 3px;
                    height: 3px;
                    border-radius: 50%;
                    background: currentColor;
                    opacity: 0.6;
                }
                .aza-footer-lang {
                    display: inline-flex;
                    align-items: center;
                    gap: 7px;
                }
                @media (max-width: 991px) {
                    .aza-footer-top {
                        grid-template-columns: 1fr;
                        gap: 40px;
                        padding: 44px 0 36px;
                    }
                    .aza-footer-brand {
                        max-width: none;
                    }
                }
                @media (max-width: 639px) {
                    .aza-footer-container {
                        padding: 0 16px;
                    }
                    .aza-footer-nav {
                        grid-template-columns: repeat(2, minmax(0, 1fr));
                        gap: 28px 24px;
                    }
                    .aza-footer-bottom {
                        flex-direction: column;
                        align-items: flex-start;
                        gap: 10px;
                    }
                }
            </style>
            <footer class="aza-footer">
                <div class="aza-footer-container">
                    <div class="aza-footer-top">
                        <div class="aza-footer-brand">
                            <a href="index.html" class="aza-footer-logo">
                                <img src="assets/aza_assert/aza-app-logo.png" alt="" width="60" height="60">
                                <span class="aza-footer-wordmark">Aza <span>Akaunting</span></span>
                            </a>
                            <p class="aza-footer-tagline">All your business on one platform — POS, inventory, invoicing, payroll, and double-entry accounting.</p>
                            <a href="/app/register" class="aza-footer-cta">Try now for free</a>
                        </div>

                        <nav class="aza-footer-nav" aria-label="Footer navigation">
                            <div>
                                <h3 class="aza-footer-title">Finance &amp; Sales</h3>
                                <ul class="aza-footer-links">
                                    <li><a href="feature-accounting.html">Accounting &amp; GL</a></li>
                                    <li><a href="feature-invoicing-docs.html">Invoicing &amp; AR</a></li>
                                    <li><a href="feature-pos-sales.html">Point of Sale</a></li>
                                    <li><a href="feature-banking-expenses.html">Banking &amp; Expenses</a></li>
                                    <li><a href="feature-fixed-assets.html">Fixed Assets</a></li>
                                    <li><a href="feature-customers-loyalty.html">Customers &amp; Credit</a></li>
                                </ul>
                            </div>

                            <div>
                                <h3 class="aza-footer-title">Operations &amp; HR</h3>
                                <ul class="aza-footer-links">
                                    <li><a href="feature-inventory-transfers.html">Multi-Store Inventory</a></li>
                                    <li><a href="feature-items-barcodes.html">Products &amp; Barcodes</a></li>
                                    <li><a href="feature-purchasing-bills.html">Purchasing &amp; AP</a></li>
                                    <li><a href="feature-payroll-hr.html">Payroll &amp; Employees</a></li>
                                    <li><a href="feature-projects-costing.html">Projects &amp; Timesheets</a></li>
                                    <li><a href="feature-taxes-portals.html">Taxes &amp; Audit Reports</a></li>
                                </ul>
                            </div>

                            <div>
                                <h3 class="aza-footer-title">Platform</h3>
                                <ul class="aza-footer-links">
                                    <li><a href="feature-details.html">All 12 Apps</a></li>
                                    <li><a href="index.html#pricing">Pricing Plans</a></li>
                                    <li><a href="index.html#savings-calculator">Savings Calculator</a></li>
                                    <li><a href="faq.html">Help &amp; FAQ</a></li>
                                    <li><a href="tel:+25524105850">Call support: +255 24 105 850</a></li>
                                </ul>
                            </div>

                            <div>
                                <h3 class="aza-footer-title">Account</h3>
                                <ul class="aza-footer-links">
                                    <li><a href="/app/register">Try now for free</a></li>
                                    <li><a href="/app/forgot_password">Reset Password</a></li>
                                </ul>
                            </div>
                        </nav>
                    </div>

                    <div class="aza-footer-bottom">
                        <span>&copy; ${year} <strong>Aza Akaunting</strong>. All rights reserved.</span>
                        <span class="aza-footer-meta">
                            <a href="faq.html">Help &amp; FAQ</a>
                            <span class="aza-footer-dot" aria-hidden="true"></span>
                            <span class="aza-footer-lang">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                                English (TZS)
                            </span>
                        </span>
                    </div>
                </div>
            </footer>
        `;
    }

    const configuredOrigin = typeof window.AZA_APP_ORIGIN === 'string' ? window.AZA_APP_ORIGIN.trim() : '';
    const isLocalHost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
    const targetOrigin = configuredOrigin !== '' ? configuredOrigin : (isLocalHost ? 'http://localhost:8080' : '');

    document.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
            return;
        }
        const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!link) {
            return;
        }
        const href = link.getAttribute('href') || '';
        const cleanPath = href.replace(/^\/+/, '').replace(/^app\//i, '');
        const isAuthRoute = /^(login|register|signup|forgot_password)(?:[?#].*)?$/i.test(cleanPath);
        if (!isAuthRoute) {
            return;
        }
        document.body.classList.remove('drawer-open');
        if (targetOrigin === '') {
            return;
        }
        e.preventDefault();
        const baseOrigin = targetOrigin.replace(/\/+$/, '') + '/';
        window.location.assign(new URL(cleanPath, baseOrigin).toString());
    });
})();

(function () {
    'use strict';

    const mount = document.getElementById('shared-footer');
    if (!mount) {
        return;
    }

    const year = new Date().getFullYear();

    mount.innerHTML = `
        <style>
            .aza-footer {
                background: #F2F6F9;
                border-top: 1px solid #E2E7EE;
                color: #333E4F;
                font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            }
            .aza-footer-container {
                width: 100%;
                max-width: 1160px;
                margin: 0 auto;
                padding: 0 24px;
            }
            .aza-footer-top {
                padding: 52px 0 40px;
            }
            .aza-footer-grid {
                display: grid;
                grid-template-columns: 1.4fr repeat(4, minmax(0, 1fr));
                gap: 32px;
            }
            .aza-footer-logo {
                display: inline-flex;
                align-items: center;
                gap: 9px;
                margin-bottom: 12px;
                text-decoration: none;
            }
            .aza-footer-logo img {
                height: 32px;
                width: 32px;
                object-fit: contain;
                display: block;
            }
            .aza-footer-logo span {
                font-size: 17.5px;
                font-weight: 700;
                color: #0B1641;
                letter-spacing: -0.02em;
            }
            .aza-footer-tagline {
                font-size: 14px;
                line-height: 1.6;
                color: #526071;
                margin: 0 0 12px;
                max-width: 280px;
            }
            .aza-footer-meta {
                font-size: 13px;
                color: #526071;
                margin: 0;
            }
            .aza-footer-title {
                font-size: 13.5px;
                font-weight: 700;
                color: #0B1641;
                margin: 0 0 12px;
            }
            .aza-footer-links {
                list-style: none;
                padding: 0;
                margin: 0;
                display: grid;
                gap: 4px;
            }
            .aza-footer-links a {
                display: inline-flex;
                align-items: center;
                min-height: 36px;
                color: #333E4F;
                font-size: 14px;
                text-decoration: none;
            }
            .aza-footer-links a:hover {
                color: #1F65D6;
                text-decoration: underline;
            }
            .aza-footer-bottom {
                border-top: 1px solid #E2E7EE;
                padding: 18px 0;
                font-size: 13px;
                color: #526071;
            }
            .aza-footer-bottom-inner {
                display: flex;
                justify-content: space-between;
                align-items: center;
                flex-wrap: wrap;
                gap: 8px 18px;
            }
            @media (max-width: 991px) {
                .aza-footer-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 28px;
                }
                .aza-footer-brand-col {
                    grid-column: 1 / -1;
                }
            }
            @media (max-width: 639px) {
                .aza-footer-container {
                    padding: 0 16px;
                }
                .aza-footer-grid {
                    grid-template-columns: 1fr;
                    gap: 24px;
                }
            }
        </style>
        <footer class="aza-footer">
            <div class="aza-footer-top">
                <div class="aza-footer-container">
                    <div class="aza-footer-grid">
                        <div class="aza-footer-brand-col">
                            <a href="index.html" class="aza-footer-logo">
                                <img src="assets/aza_assert/aza-app-logo.png" alt="" width="32" height="32">
                                <span>Aza Akaunting</span>
                            </a>
                            <p class="aza-footer-tagline">Unified point of sale, multi-store inventory, invoicing, payroll, and double-entry accounting.</p>
                            <p class="aza-footer-meta">Runs in desktop &amp; mobile browsers.</p>
                        </div>
                        <div>
                            <h3 class="aza-footer-title">Modules</h3>
                            <ul class="aza-footer-links">
                                <li><a href="feature-pos-sales.html">POS &amp; Shifts</a></li>
                                <li><a href="feature-invoicing-docs.html">Invoicing &amp; AR</a></li>
                                <li><a href="feature-inventory-transfers.html">Multi-Store Stock</a></li>
                                <li><a href="feature-accounting.html">Accounting &amp; GL</a></li>
                                <li><a href="feature-payroll-hr.html">Payroll &amp; HR</a></li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="aza-footer-title">Operations</h3>
                            <ul class="aza-footer-links">
                                <li><a href="feature-purchasing-bills.html">Purchasing &amp; Bills</a></li>
                                <li><a href="feature-items-barcodes.html">Items &amp; Barcodes</a></li>
                                <li><a href="feature-banking-expenses.html">Banking &amp; Expenses</a></li>
                                <li><a href="feature-fixed-assets.html">Fixed Assets</a></li>
                                <li><a href="feature-projects-costing.html">Projects &amp; Costing</a></li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="aza-footer-title">Resources</h3>
                            <ul class="aza-footer-links">
                                <li><a href="feature-details.html">All Features</a></li>
                                <li><a href="index.html#pricing">Pricing Plans</a></li>
                                <li><a href="faq.html">FAQ</a></li>
                                <li><a href="feature-taxes-portals.html">Taxes &amp; Audit</a></li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="aza-footer-title">Account</h3>
                            <ul class="aza-footer-links">
                                <li><a href="register">Create Account</a></li>
                                <li><a href="login">Sign in</a></li>
                                <li><a href="forgot_password">Reset Password</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="aza-footer-bottom">
                <div class="aza-footer-container">
                    <div class="aza-footer-bottom-inner">
                        <span>&copy; ${year} Aza Akaunting. All rights reserved.</span>
                        <span>Point of Sale, Inventory, Payroll &amp; Double-Entry Accounting</span>
                    </div>
                </div>
            </div>
        </footer>
    `;

    const configuredOrigin = typeof window.AZA_APP_ORIGIN === 'string' ? window.AZA_APP_ORIGIN.trim() : '';
    const isLocalHost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
    const isStaticPublicPreview = isLocalHost && /^\/public\//i.test(window.location.pathname) && window.location.port !== '' && window.location.port !== '8080';
    const targetOrigin = configuredOrigin !== '' ? configuredOrigin : (isStaticPublicPreview ? 'http://localhost:8080' : '');

    document.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
            return;
        }
        const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!link) {
            return;
        }
        const href = link.getAttribute('href') || '';
        const cleanPath = href.replace(/^\/+/, '');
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

(function () {
    const mount = document.getElementById('shared-footer');
    if (!mount) {
        return;
    }

    const year = new Date().getFullYear();
    const loginUrl = 'http://localhost:8080/login';

    mount.innerHTML = `
        <style>
            .aza-footer {
                background: #f9fafb;
                border-top: 1px solid #e4e7ec;
                color: #475467;
                font-family: 'Open Sans', sans-serif;
            }
            .aza-footer-top {
                padding: 48px 0 36px;
            }
            .aza-footer-logo {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                margin-bottom: 12px;
                text-decoration: none;
            }
            .aza-footer-logo img {
                height: 44px;
                width: auto;
                display: block;
            }
            .aza-footer-logo span {
                font-family: 'Poppins', sans-serif;
                font-size: 18px;
                font-weight: 700;
                color: #101828;
            }
            .aza-footer-tagline {
                font-size: 14px;
                line-height: 1.6;
                color: #475467;
                margin: 0;
                max-width: 280px;
            }
            .aza-footer-title {
                font-family: 'Poppins', sans-serif;
                font-size: 14px;
                font-weight: 600;
                color: #101828;
                margin: 0 0 14px;
            }
            .aza-footer-links {
                list-style: none;
                padding: 0;
                margin: 0;
            }
            .aza-footer-links li {
                margin-bottom: 8px;
                font-size: 14px;
            }
            .aza-footer-links a {
                color: #475467;
                text-decoration: none;
            }
            .aza-footer-links a:hover {
                color: #101828;
                text-decoration: underline;
            }
            .aza-footer-bottom {
                border-top: 1px solid #e4e7ec;
                padding: 16px 0;
                font-size: 13px;
                color: #667085;
            }
            @media (max-width: 767px) {
                .aza-footer-col {
                    margin-bottom: 24px;
                }
            }
        </style>
        <footer class="aza-footer">
            <div class="aza-footer-top">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-4 col-md-6 aza-footer-col">
                            <a href="index.html" class="aza-footer-logo">
                                <img src="assets/aza_assert/aza-app-logo.png" alt="Aza Akaunting">
                                <span>Aza Akaunting</span>
                            </a>
                            <p class="aza-footer-tagline">Point of sale, inventory, and double-entry accounting for everyday retail business.</p>
                        </div>
                        <div class="col-lg-3 col-md-6 aza-footer-col">
                            <h4 class="aza-footer-title">Product</h4>
                            <ul class="aza-footer-links">
                                <li><a href="feature-pos-sales.html">Supermarket POS &amp; Shifts</a></li>
                                <li><a href="feature-invoicing-docs.html">Invoicing &amp; Receivables</a></li>
                                <li><a href="feature-purchasing-bills.html">Inventory &amp; Purchasing</a></li>
                                <li><a href="feature-accounting.html">Accounting &amp; Reports</a></li>
                                <li><a href="feature-details.html">All Features</a></li>
                            </ul>
                        </div>
                        <div class="col-lg-2 col-md-6 aza-footer-col">
                            <h4 class="aza-footer-title">Company</h4>
                            <ul class="aza-footer-links">
                                <li><a href="index.html">Home</a></li>
                                <li><a href="index.html#pricing">Pricing</a></li>
                                <li><a href="faq.html">FAQ</a></li>
                            </ul>
                        </div>
                        <div class="col-lg-3 col-md-6 aza-footer-col">
                            <h4 class="aza-footer-title">Access</h4>
                            <ul class="aza-footer-links">
                                <li><a href="http://localhost:8080/signup">Sign up</a></li>
                                <li><a href="${loginUrl}">Sign in</a></li>
                                <li><a href="index.html#pricing">View Plans</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="aza-footer-bottom">
                <div class="container">
                    <div class="d-flex justify-content-between flex-wrap" style="gap: 8px;">
                        <span>&copy; ${year} Aza Akaunting. All rights reserved.</span>
                        <span>Point of Sale &amp; Business Accounting</span>
                    </div>
                </div>
            </div>
        </footer>
    `;

    // Reliable, centralized auth navigation for all Sign in / Sign up buttons across the portal
    const currentHost = window.location.hostname || '127.0.0.1';
    const appOrigin = window.AZA_APP_ORIGIN || ((window.location.protocol === 'https:' ? 'https://' : 'http://') + currentHost + ':8080');
    document.addEventListener('click', function (e) {
        const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!link) {
            return;
        }
        const href = link.getAttribute('href') || '';
        const isLogin = href.includes('/login') || href === '/app/';
        const isSignup = href.includes('/signup');
        if (!isLogin && !isSignup) {
            return;
        }
        e.preventDefault();
        document.body.classList.remove('mobile-menu-visible');

        let targetUrl = href;
        if (href === '/app/') {
            targetUrl = appOrigin + '/login';
        } else if (href.startsWith('http://localhost:8080')) {
            targetUrl = href.replace('http://localhost:8080', appOrigin);
        } else if (href.startsWith('/')) {
            targetUrl = appOrigin + href;
        }

        const txtEl = link.querySelector('.txt') || link;
        if (txtEl && !link.dataset.azaNavigating) {
            link.dataset.azaNavigating = '1';
            txtEl.textContent = isSignup ? 'Opening Sign up…' : 'Opening Sign in…';
        }
        window.location.assign(targetUrl);
    }, true);
})();

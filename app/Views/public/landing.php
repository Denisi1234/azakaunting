<?php
/**
 * @var bool   $is_logged_in
 * @var string $login_url
 * @var string $app_url
 * @var string $register_url
 */
$basePublicUrl = base_url();
$primaryUrl    = $is_logged_in ? $app_url : site_url('register');
$primaryLabel  = $is_logged_in ? 'Open Workspace' : 'Try now for free';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aza Akaunting — All Your Business on One Platform</title>
    <meta name="description" content="Simple, efficient, yet affordable ERP with POS checkout, multi-store inventory, VAT invoicing, payroll, projects, and double-entry accounting.">
    <meta name="theme-color" content="#2354C7">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=DM+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= esc($basePublicUrl . 'assets/css/homepage.css?v=20261204.5', 'attr') ?>">
    <link rel="icon" type="image/png" href="<?= esc($basePublicUrl . 'assets/aza_assert/aza-app-logo.png', 'attr') ?>" sizes="32x32">
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <header class="site-header">
        <div class="container header-bar">
            <a href="<?= esc($basePublicUrl . 'index.html', 'attr') ?>" class="brand-link">
                <img src="<?= esc($basePublicUrl . 'assets/aza_assert/aza-app-logo.png', 'attr') ?>" alt="" width="30" height="30">
                <span class="brand-wordmark">Aza <span>Akaunting</span></span>
            </a>

            <nav class="desktop-nav" aria-label="Primary navigation">
                <a href="#apps" class="nav-link">Apps</a>
                <a href="#workspace" class="nav-link">Workspace</a>
                <a href="<?= esc($basePublicUrl . 'feature-details.html', 'attr') ?>" class="nav-link">All Modules</a>
                <a href="<?= esc($basePublicUrl . 'index.html#pricing', 'attr') ?>" class="nav-link">Pricing</a>
                <a href="<?= esc($basePublicUrl . 'faq.html', 'attr') ?>" class="nav-link">Help</a>
            </nav>

            <div class="header-actions">
                <?php if ($is_logged_in) : ?>
                    <a href="<?= esc($register_url, 'attr') ?>" class="header-signin-link">Open POS Terminal</a>
                <?php endif; ?>
                <a href="<?= esc($primaryUrl, 'attr') ?>" class="btn btn-primary btn-sm header-cta"><?= esc($primaryLabel) ?></a>
                <?php if (! $is_logged_in) : ?>
                    <a href="<?= esc($login_url, 'attr') ?>" class="header-signin-link">Sign in</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="main-content">
        <section class="odoo-hero">
            <div class="container">
                <div class="hero-headline-stack">
                    <h1 class="display-1">
                        All your business on
                        <span class="hl-wrap hl-amber">
                            <svg class="hl-stroke" viewBox="0 0 360 72" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M8 22 C88 12, 265 9, 352 18 L345 58 C258 66, 86 64, 14 57 Z" fill="#F5C76A" opacity="0.92"/>
                            </svg>
                            <span>one platform.</span>
                        </span>
                    </h1>
                    <h2 class="display-3">
                        Simple, efficient, yet
                        <span class="hl-wrap">
                            <span>affordable</span>
                            <svg class="ul-stroke" viewBox="0 0 260 18" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M4 12 C74 4, 188 4, 256 10" stroke="#4189E3" stroke-width="6.5" stroke-linecap="round" fill="none"/>
                            </svg>
                        </span>!
                    </h2>
                    <div class="hero-cta-row">
                        <a href="<?= esc($primaryUrl, 'attr') ?>" class="btn btn-primary"><?= esc($primaryLabel) ?></a>
                        <?php if (! $is_logged_in) : ?>
                            <a href="<?= esc($login_url, 'attr') ?>" class="btn btn-outline">Sign in</a>
                        <?php endif; ?>
                        <?php if ($is_logged_in) : ?>
                            <a href="<?= esc($register_url, 'attr') ?>" class="btn btn-light">Open POS Terminal</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <div class="arch-top" aria-hidden="true">
            <svg viewBox="0 0 1440 92" preserveAspectRatio="none">
                <path d="M0,92 Q720,-24 1440,92 L1440,92 L0,92 Z" fill="#F0F4FC"></path>
            </svg>
        </div>

        <section id="apps" class="apps-band">
            <div class="container">
                <div class="apps-stage">
                    <div class="app-icon-grid">
                        <a href="<?= esc($basePublicUrl . 'feature-accounting.html', 'attr') ?>" class="app-tile">
                            <span class="app-tile-box" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="15" cy="15" r="7" fill="#F4B740"/><circle cx="33" cy="33" r="7" fill="#00B8A9"/><path d="M13 37L35 11" stroke="#2354C7" stroke-width="6.5" stroke-linecap="round"/></svg></span>
                            <span class="app-tile-label">Accounting</span>
                        </a>
                        <a href="<?= esc($basePublicUrl . 'feature-pos-sales.html', 'attr') ?>" class="app-tile">
                            <span class="app-tile-box" aria-hidden="true"><svg viewBox="0 0 48 48"><path d="M9 11h30l3 10H6l3-10z" fill="#F2A93B"/><path d="M17 11h7l1 10h-9l1-10z" fill="#2354C7"/><path d="M31 11h8l3 10h-9l-2-10z" fill="#5278D6"/><rect x="9" y="21" width="30" height="18" rx="2" fill="#E6E9EF"/><rect x="13" y="25" width="11" height="14" rx="1.5" fill="#2354C7"/><rect x="27" y="25" width="9" height="8" rx="1.5" fill="#087761"/></svg></span>
                            <span class="app-tile-label">Point of Sale</span>
                        </a>
                        <a href="<?= esc($basePublicUrl . 'feature-invoicing-docs.html', 'attr') ?>" class="app-tile">
                            <span class="app-tile-box" aria-hidden="true"><svg viewBox="0 0 48 48"><rect x="7" y="24" width="11" height="16" rx="2.5" fill="#2354C7"/><rect x="18.5" y="16" width="11" height="24" rx="2.5" fill="#E86F52"/><rect x="30" y="9" width="11" height="31" rx="2.5" fill="#F4B740"/></svg></span>
                            <span class="app-tile-label">Sales &amp; Invoicing</span>
                        </a>
                        <a href="<?= esc($basePublicUrl . 'feature-inventory-transfers.html', 'attr') ?>" class="app-tile">
                            <span class="app-tile-box" aria-hidden="true"><svg viewBox="0 0 48 48"><polygon points="24,6 40,15 24,24 8,15" fill="#F4B740"/><polygon points="8,15 24,24 24,42 8,33" fill="#E86F52"/><polygon points="40,15 24,24 24,42 40,33" fill="#2354C7"/></svg></span>
                            <span class="app-tile-label">Inventory</span>
                        </a>
                        <a href="<?= esc($basePublicUrl . 'feature-purchasing-bills.html', 'attr') ?>" class="app-tile">
                            <span class="app-tile-box" aria-hidden="true"><svg viewBox="0 0 48 48"><rect x="10" y="14" width="28" height="26" rx="4" fill="#087761"/><path d="M17 14v-2a7 7 0 0 1 14 0v2" fill="none" stroke="#2354C7" stroke-width="4" stroke-linecap="round"/><rect x="16" y="22" width="16" height="4" rx="2" fill="#FFFFFF" opacity="0.9"/><rect x="16" y="29" width="10" height="4" rx="2" fill="#F4B740"/></svg></span>
                            <span class="app-tile-label">Purchases</span>
                        </a>
                        <a href="<?= esc($basePublicUrl . 'feature-payroll-hr.html', 'attr') ?>" class="app-tile">
                            <span class="app-tile-box" aria-hidden="true"><svg viewBox="0 0 48 48"><rect x="6" y="10" width="36" height="28" rx="5" fill="#2354C7"/><rect x="6" y="10" width="36" height="10" rx="4" fill="#7291E0"/><rect x="11" y="25" width="12" height="4" rx="2" fill="#FFFFFF" opacity="0.92"/><circle cx="34" cy="27" r="4.5" fill="#E86F52"/><circle cx="34" cy="27" r="2" fill="#F4B740"/></svg></span>
                            <span class="app-tile-label">Payroll &amp; HR</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section id="workspace" class="white-band">
            <div class="container">
                <div class="section-heading-center">
                    <h2 class="display-2">
                        Level up your quality of <span class="text-mint">work</span>
                    </h2>
                    <p class="lead-copy">Run POS checkout, multi-store inventory, invoicing, payroll, and double-entry books inside one modern workspace.</p>
                </div>
                <div class="showcase-stage">
                    <div class="erp-frame">
                        <div class="erp-frame-screen">
                            <img src="<?= esc($basePublicUrl . 'assets/aza_assert/screen-launcher.png', 'attr') ?>" alt="Aza Akaunting App Launcher" width="1680" height="890">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="final-cta-band">
            <div class="container">
                <h2 class="display-1" style="margin-bottom:30px;">Unleash your <span class="text-mint">growth potential</span></h2>
                <a href="<?= esc($primaryUrl, 'attr') ?>" class="btn btn-primary btn-lg"><?= esc($primaryLabel) ?></a>
                <?php if (! $is_logged_in) : ?>
                    <a href="<?= esc($login_url, 'attr') ?>" class="btn btn-light btn-lg">Sign in</a>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div id="shared-footer"></div>
    <script src="<?= esc($basePublicUrl . 'assets/js/homepage.js', 'attr') ?>"></script>
    <script src="<?= esc($basePublicUrl . 'assets/js/shared-footer.js?v=20261204.1', 'attr') ?>"></script>
</body>
</html>

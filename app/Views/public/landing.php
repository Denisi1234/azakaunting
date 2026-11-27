<?php
/**
 * @var bool   $is_logged_in
 * @var string $login_url
 * @var string $app_url
 * @var string $register_url
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aza Akaunting — Supermarket POS &amp; Double-Entry Accounting</title>
    <meta name="description" content="Run fast supermarket checkout lanes, track inventory, issue VAT-ready invoices, and keep balanced double-entry books in one platform.">
    <style>
        :root {
            --navy: #1e3a5f;
            --navy-dark: #142842;
            --accent: #2563eb;
            --accent-hover: #1d4ed8;
            --green: #15803d;
            --text: #0f172a;
            --muted: #475569;
            --border: #e2e8f0;
            --bg-soft: #f8fafc;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: var(--text);
            background: #ffffff;
            line-height: 1.6;
        }
        a { color: inherit; text-decoration: none; }
        .container {
            width: 100%;
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 20px;
        }
        /* Header */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #ffffff;
            border-bottom: 1px solid var(--border);
        }
        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 64px;
            gap: 16px;
        }
        .brand {
            font-size: 20px;
            font-weight: 800;
            color: var(--navy);
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .brand-mark {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            background: var(--navy);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            font-weight: 800;
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 24px;
            font-size: 14px;
            font-weight: 500;
            color: var(--muted);
        }
        .nav-links a:hover { color: var(--navy); }
        .header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .btn-primary {
            background: var(--navy);
            color: #ffffff;
        }
        .btn-primary:hover { background: var(--navy-dark); }
        .btn-outline {
            background: #ffffff;
            color: var(--navy);
            border-color: #cbd5e1;
        }
        .btn-outline:hover { background: var(--bg-soft); }
        .btn-lg {
            padding: 13px 24px;
            font-size: 15px;
        }
        .menu-toggle {
            display: none;
            background: transparent;
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 16px;
            cursor: pointer;
            color: var(--navy);
        }
        /* Hero */
        .hero {
            padding: 56px 0 48px;
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            border-bottom: 1px solid var(--border);
        }
        .hero-grid {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 40px;
            align-items: center;
        }
        .eyebrow {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--accent);
            background: #eff6ff;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 14px;
        }
        .hero h1 {
            margin: 0 0 16px;
            font-size: 40px;
            line-height: 1.15;
            color: var(--navy-dark);
            letter-spacing: -0.02em;
        }
        .hero p.lead {
            margin: 0 0 24px;
            font-size: 17px;
            color: var(--muted);
            max-width: 560px;
        }
        .hero-cta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .hero-note {
            font-size: 13px;
            color: var(--muted);
        }
        /* Live Checkout Preview Card */
        .preview-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .preview-bar {
            background: var(--navy);
            color: #ffffff;
            padding: 10px 14px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .preview-badge {
            background: rgba(255, 255, 255, 0.16);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
        }
        .preview-body {
            padding: 16px;
        }
        .preview-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-bottom: 14px;
        }
        .preview-table th, .preview-table td {
            padding: 8px 6px;
            border-bottom: 1px solid var(--border);
            text-align: left;
        }
        .preview-table th { color: var(--muted); font-weight: 600; font-size: 12px; }
        .preview-table .num { text-align: right; font-variant-numeric: tabular-nums; }
        .preview-totals {
            background: var(--bg-soft);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 12px;
            font-size: 13px;
        }
        .preview-totals-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }
        .preview-totals-row.total {
            font-size: 16px;
            font-weight: 800;
            color: var(--navy-dark);
            border-top: 1px solid var(--border);
            padding-top: 8px;
            margin-top: 6px;
        }
        .preview-totals-row.change {
            color: var(--green);
            font-weight: 700;
            margin-bottom: 0;
        }
        /* Sections */
        section.band {
            padding: 56px 0;
            border-bottom: 1px solid var(--border);
        }
        section.band.soft { background: var(--bg-soft); }
        .section-head {
            max-width: 680px;
            margin-bottom: 32px;
        }
        .section-head h2 {
            margin: 0 0 10px;
            font-size: 28px;
            color: var(--navy-dark);
            letter-spacing: -0.01em;
        }
        .section-head p {
            margin: 0;
            color: var(--muted);
            font-size: 15px;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
        }
        .card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 20px;
        }
        .card h3 {
            margin: 0 0 8px;
            font-size: 17px;
            color: var(--navy-dark);
        }
        .card p {
            margin: 0;
            font-size: 14px;
            color: var(--muted);
        }
        .card ul {
            margin: 12px 0 0;
            padding-left: 18px;
            font-size: 13.5px;
            color: var(--text);
        }
        .card li { margin-bottom: 5px; }
        /* CTA Band */
        .cta-box {
            background: var(--navy);
            color: #ffffff;
            border-radius: 10px;
            padding: 36px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
        }
        .cta-box h2 { margin: 0 0 8px; font-size: 24px; }
        .cta-box p { margin: 0; color: #cbd5e1; max-width: 560px; font-size: 15px; }
        .btn-white {
            background: #ffffff;
            color: var(--navy-dark);
        }
        .btn-white:hover { background: #f1f5f9; }
        /* Footer */
        .site-footer {
            padding: 28px 0;
            font-size: 13px;
            color: var(--muted);
            background: #ffffff;
        }
        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .footer-links {
            display: flex;
            gap: 18px;
        }
        .footer-links a:hover { color: var(--navy); }
        /* Mobile */
        @media (max-width: 900px) {
            .hero-grid, .grid-2, .grid-4 { grid-template-columns: 1fr; }
            .hero h1 { font-size: 30px; }
        }
        @media (max-width: 767px) {
            .nav-links {
                display: none;
                position: absolute;
                top: 64px;
                left: 0;
                right: 0;
                background: #ffffff;
                border-bottom: 1px solid var(--border);
                flex-direction: column;
                align-items: flex-start;
                padding: 16px 20px;
                gap: 14px;
            }
            .nav-links.is-open { display: flex; }
            .menu-toggle { display: inline-flex; }
            .header-actions .btn-outline { display: none; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= site_url('/') ?>" class="brand">
                <span class="brand-mark">A</span>
                <span>Aza Akaunting</span>
            </a>
            <nav id="site_nav" class="nav-links" aria-label="Main navigation">
                <a href="#workflows">Workflows</a>
                <a href="#accounting">Accounting</a>
                <a href="#businesses">Who It's For</a>
                <a href="#demo">Demo</a>
            </nav>
            <div class="header-actions">
                <?php if ($is_logged_in): ?>
                    <a href="<?= esc($register_url) ?>" class="btn btn-outline">Open POS</a>
                    <a href="<?= esc($app_url) ?>" class="btn btn-primary">Open Dashboard</a>
                <?php else: ?>
                    <a href="<?= esc($login_url) ?>" class="btn btn-outline">Sign in</a>
                    <a href="<?= esc($login_url) ?>" class="btn btn-primary">Try Demo</a>
                <?php endif; ?>
                <button type="button" id="mobile_menu_toggle" class="menu-toggle" aria-label="Toggle menu" aria-expanded="false">&#9776;</button>
            </div>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="container hero-grid">
                <div>
                    <span class="eyebrow">Supermarket POS &amp; Accounting</span>
                    <h1>Fast retail checkout connected directly to your books.</h1>
                    <p class="lead">
                        Aza Akaunting helps supermarket owners, retail shops, and managers scan items at the register,
                        track stock and shifts, issue VAT-ready invoices, and review live Profit &amp; Loss and Trial Balance without double entry.
                    </p>
                    <div class="hero-cta">
                        <?php if ($is_logged_in): ?>
                            <a href="<?= esc($app_url) ?>" class="btn btn-primary btn-lg">Open Dashboard</a>
                            <a href="<?= esc($register_url) ?>" class="btn btn-outline btn-lg">Open Sales Register</a>
                        <?php else: ?>
                            <a href="<?= esc($login_url) ?>" class="btn btn-primary btn-lg">Try Demo</a>
                            <a href="<?= esc($login_url) ?>" class="btn btn-outline btn-lg">Sign in</a>
                        <?php endif; ?>
                    </div>
                    <div class="hero-note">
                        Runs in desktop and mobile browsers &middot; Supports Bluetooth HID barcode scanners &middot; Built-in accrual double-entry accounting.
                    </div>
                </div>

                <div class="preview-card" aria-label="Sample POS Checkout Preview">
                    <div class="preview-bar">
                        <span>Sales Register &mdash; Lane 1</span>
                        <span class="preview-badge">1-Click Pay &amp; Complete</span>
                    </div>
                    <div class="preview-body">
                        <table class="preview-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="num">Qty</th>
                                    <th class="num">Price</th>
                                    <th class="num">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Cooking Oil 5L (EAN-13)</td>
                                    <td class="num">2</td>
                                    <td class="num">25,000</td>
                                    <td class="num">50,000</td>
                                </tr>
                                <tr>
                                    <td>Sugar 2kg Pack</td>
                                    <td class="num">3</td>
                                    <td class="num">6,500</td>
                                    <td class="num">19,500</td>
                                </tr>
                                <tr>
                                    <td>Maize Flour 5kg</td>
                                    <td class="num">1</td>
                                    <td class="num">10,500</td>
                                    <td class="num">10,500</td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="preview-totals">
                            <div class="preview-totals-row">
                                <span>Subtotal</span><span>TZS 80,000.00</span>
                            </div>
                            <div class="preview-totals-row">
                                <span>VAT (18%)</span><span>TZS 14,400.00</span>
                            </div>
                            <div class="preview-totals-row total">
                                <span>Total Due</span><span>TZS 94,400.00</span>
                            </div>
                            <div class="preview-totals-row">
                                <span>Cash Tendered</span><span>TZS 100,000.00</span>
                            </div>
                            <div class="preview-totals-row change">
                                <span>Change Due</span><span>TZS 5,600.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="workflows" class="band">
            <div class="container">
                <div class="section-head">
                    <h2>Built for daily supermarket &amp; retail workflows</h2>
                    <p>Every screen is designed around what cashiers, store managers, and accountants actually do from opening float to month-end close.</p>
                </div>
                <div class="grid-2">
                    <div class="card">
                        <h3>1. Fast Barcode Checkout &amp; Returns</h3>
                        <p>Keep queues moving with zero-reload AJAX scanning, keyboard shortcuts, and clear change calculation.</p>
                        <ul>
                            <li>Bluetooth HID keyboard scanners &amp; browser camera QR/barcode scanning</li>
                            <li>1-click <strong>Pay &amp; Complete</strong>, quick-cash buttons, and printed Change Due</li>
                            <li>Suspend/resume carts, split tenders, and native Return mode refunds</li>
                        </ul>
                    </div>
                    <div class="card">
                        <h3>2. Inventory, Suppliers &amp; Purchasing</h3>
                        <p>Track stocked, non-inventory, service, and bundle items across store locations.</p>
                        <ul>
                            <li>Purchase orders, supplier receivings, and stock transfers</li>
                            <li>Barcode/QR scanning directly on the Add Item form</li>
                            <li>Accounts Payable tracking alongside supplier bills and expenses</li>
                        </ul>
                    </div>
                    <div class="card">
                        <h3>3. Invoicing, Partial Payments &amp; Credit</h3>
                        <p>Sell on credit to business customers and collect partial payments with full traceability.</p>
                        <ul>
                            <li>Proforma quotes, VAT-ready corporate invoices, and delivery notes</li>
                            <li>Record partial payments directly on invoices with synced Payment Receipts</li>
                            <li>Live Accounts Receivable ageing and customer statements</li>
                        </ul>
                    </div>
                    <div id="accounting" class="card">
                        <h3>4. Automatic Double-Entry Accounting</h3>
                        <p>Every completed sale, return, invoice payment, and expense posts directly to your General Ledger.</p>
                        <ul>
                            <li>Operational P&amp;L reconciled with GL Income Statement (Accrual basis)</li>
                            <li>1-click drill-down from Profit &amp; Loss and Trial Balance to General Ledger</li>
                            <li>Register shift close with TZS denomination counter &amp; daily Payment Reconciliation</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section id="businesses" class="band soft">
            <div class="container">
                <div class="section-head">
                    <h2>Who uses Aza Akaunting</h2>
                    <p>One system for both the front counter and the back office.</p>
                </div>
                <div class="grid-4">
                    <div class="card">
                        <h3>Supermarkets &amp; Mini-Marts</h3>
                        <p>High-frequency barcode checkout, shift cash drawer counts, and daily tender reconciliation.</p>
                    </div>
                    <div class="card">
                        <h3>Retail &amp; Hardware Shops</h3>
                        <p>Mixed cash counter sales and credit customer invoicing with real-time receivable tracking.</p>
                    </div>
                    <div class="card">
                        <h3>Wholesalers &amp; Distributors</h3>
                        <p>Proforma quotes, delivery notes, partial invoice payments, and credit memos.</p>
                    </div>
                    <div class="card">
                        <h3>Store Accountants</h3>
                        <p>Chart of Accounts, journals, period lock dates, Trial Balance, Balance Sheet, and P&amp;L exports.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="demo" class="band">
            <div class="container">
                <div class="cta-box">
                    <div>
                        <h2>Ready to see Aza Akaunting in action?</h2>
                        <p>Sign in to the authorized demo workspace to test the Sales Register, Invoicing, Payment Receipts, and Accounting reports live.</p>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <?php if ($is_logged_in): ?>
                            <a href="<?= esc($app_url) ?>" class="btn btn-white btn-lg">Open Dashboard</a>
                        <?php else: ?>
                            <a href="<?= esc($login_url) ?>" class="btn btn-white btn-lg">Try Demo</a>
                            <a href="<?= esc($login_url) ?>" class="btn btn-outline btn-lg" style="color:#ffffff; border-color:rgba(255,255,255,0.4); background:transparent;">Sign in</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>&copy; <?= date('Y') ?> Aza Akaunting. Supermarket POS &amp; Business Accounting.</div>
            <div class="footer-links">
                <a href="#workflows">Workflows</a>
                <a href="#accounting">Accounting</a>
                <a href="<?= esc($login_url) ?>">Sign in</a>
            </div>
        </div>
    </footer>

    <script>
    (function() {
        const toggle = document.getElementById('mobile_menu_toggle');
        const nav = document.getElementById('site_nav');
        if (toggle && nav) {
            toggle.addEventListener('click', function() {
                const open = nav.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            nav.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', function() {
                    nav.classList.remove('is-open');
                    toggle.setAttribute('aria-expanded', 'false');
                });
            });
        }
    })();
    </script>
</body>
</html>

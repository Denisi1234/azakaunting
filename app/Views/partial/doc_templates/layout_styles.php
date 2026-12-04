<?php
use App\Libraries\DocumentTemplateHelper;

$docCfg       = DocumentTemplateHelper::getDocumentConfig($docLayoutOverrides ?? []);
$primaryColor = $docCfg['primary_color'];
$secondary    = $docCfg['secondary_color'];
$primaryRgb   = $docCfg['primary_rgb'];
$secondaryRgb = $docCfg['secondary_rgb'];
$fontStack    = $docCfg['font_stack'];
$paperSizeCss = DocumentTemplateHelper::paperFormats()[$docCfg['paper_format']]['css_size'] ?? 'A4 portrait';
?>
.aza-document {
    --doc-primary: <?= esc($primaryColor) ?>;
    --doc-secondary: <?= esc($secondary) ?>;
    --doc-primary-soft: rgba(<?= esc($primaryRgb) ?>, 0.09);
    --doc-primary-tint: rgba(<?= esc($primaryRgb) ?>, 0.045);
    --doc-secondary-soft: rgba(<?= esc($secondaryRgb) ?>, 0.12);
    --doc-ink: #111827;
    --doc-muted: #6b7280;
    --doc-border: #d1d5db;
    --doc-border-soft: #e5e7eb;
    --doc-font: <?= $fontStack ?>;
    box-sizing: border-box;
    position: relative;
    width: 210mm;
    max-width: 100%;
    min-height: 297mm;
    margin: 0 auto 24px;
    background: #fff;
    color: var(--doc-ink);
    font-family: var(--doc-font);
    font-size: 12.5px;
    line-height: 1.48;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.08);
    border: 1px solid #e5e7eb;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    color-adjust: exact !important;
}

.aza-document--preview {
    width: 100%;
    min-height: 540px;
    margin: 0;
    box-shadow: 0 1px 6px rgba(15, 23, 42, 0.06);
    font-size: 11px;
}

.aza-document--preview .report-letterhead {
    padding: 18px 20px 12px;
}

.aza-document--preview .report-content {
    padding: 0 20px 14px;
}

.aza-document--preview .report-footer {
    padding: 8px 20px 10px;
}

.aza-document--preview h1,
.aza-document--preview .aza-doc-heading {
    font-size: 18px;
}

/* Status corner ribbon (Odoo Paid / Partial / Draft style) */
.aza-doc-ribbon {
    position: absolute;
    top: 12px;
    right: -38px;
    z-index: 6;
    width: 126px;
    padding: 3px 0;
    text-align: center;
    font-size: 9.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #fff;
    transform: rotate(45deg);
    pointer-events: none;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.14);
}

.aza-doc-ribbon.is-paid { background: #16a34a; }
.aza-doc-ribbon.is-partial { background: #d97706; }
.aza-doc-ribbon.is-draft { background: #64748b; }

.aza-document.aza-doc-has-ribbon .report-letterhead {
    padding-right: 78px;
}

.aza-document--preview.aza-doc-has-ribbon .report-letterhead {
    padding-right: 72px;
}

/* Page Header Geometry */
.aza-document .report-letterhead {
    position: relative;
    overflow: hidden;
    padding: 26px 32px 16px;
    background-size: 100% 100% !important;
    background-repeat: no-repeat !important;
    background-position: top center !important;
}

.aza-document .report-identification {
    position: relative;
    z-index: 2;
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

.aza-document .report-identification td {
    border: 0;
    padding: 0;
    vertical-align: top;
}

.aza-document .report-logo img { max-width: 108px !important; max-height: 68px !important; width: auto !important; height: auto !important; object-fit: contain; display: block; }

.aza-document .report-company-name {
    font-size: 15px;
    font-weight: 700;
    color: var(--doc-ink);
    line-height: 1.25;
}

.aza-document .report-tagline {
    font-size: 11px;
    color: var(--doc-primary);
    font-weight: 600;
    margin-top: 2px;
}

.aza-document .report-company-meta {
    margin-top: 3px;
    color: var(--doc-muted);
    font-size: 11px;
    line-height: 1.42;
}

.aza-document .report-address-row {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0 14px;
}

.aza-document .report-address-row td {
    border: 0;
    padding: 0;
    vertical-align: top;
    font-size: 12px;
    line-height: 1.45;
}

.aza-document .report-address-label {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--doc-muted);
    margin-bottom: 3px;
}

/* Header Variations Matching Odoo 19/20 Configure Document Layout */
.aza-doc-layout-light .report-identification {
    width: 100%;
}

.aza-doc-layout-light .report-header-divider {
    height: 1px;
    background: var(--doc-border-soft);
    margin: 12px 0 0;
}

.aza-doc-layout-bubble .report-letterhead {
    min-height: 126px;
}

.aza-doc-layout-bubble .aza-doc-heading {
    text-align: right;
}

.aza-doc-layout-wave .report-letterhead {
    padding-bottom: 34px;
}

.aza-doc-layout-folder .report-letterhead {
    min-height: 118px;
}

.aza-doc-layout-folder .aza-doc-heading {
    text-align: right;
}

.aza-doc-layout-center .report-letterhead {
    padding-top: 20px;
    padding-bottom: 18px;
    border-bottom: 1px solid rgba(<?= esc($primaryRgb) ?>, 0.16);
}

.aza-doc-layout-dual .report-letterhead {
    padding-top: 26px;
    padding-bottom: 18px;
}

.aza-doc-layout-lines .report-letterhead {
    padding-top: 22px;
    padding-bottom: 20px;
}

.aza-doc-layout-lines .aza-doc-heading {
    text-align: center;
}

.aza-doc-layout-compact .report-letterhead {
    padding: 16px 28px 10px;
    border-bottom: 1px solid var(--doc-border-soft);
}

.aza-doc-layout-compact .report-content {
    padding: 12px 28px 18px;
}

.aza-doc-layout-compact .report-footer {
    padding: 8px 28px 12px;
}

/* Document Body & Heading */
.aza-document .report-content {
    position: relative;
    z-index: 2;
    flex: 1 0 auto;
    padding: 10px 32px 24px;
}

.aza-document h1,
.aza-document .aza-doc-heading {
    margin: 0 0 12px;
    font-family: var(--doc-font);
    font-size: 22px;
    font-weight: 500;
    letter-spacing: -0.01em;
    color: var(--doc-primary);
    line-height: 1.25;
}

.aza-document .report-meta {
    width: 100%;
    border-collapse: collapse;
    margin: 0 0 16px;
}

.aza-document .report-meta td {
    border: 0;
    padding: 4px 12px 6px 0;
    vertical-align: top;
    font-size: 12px;
}

.aza-document .report-meta-label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: var(--doc-primary);
    margin-bottom: 1px;
}

/* Shared Middle-Section Helpers */
.aza-document .report-mid-split {
    width: 100%;
    border-collapse: collapse;
    margin: 4px 0 16px;
}

.aza-document .report-mid-split > tbody > tr > td {
    border: 0;
    padding: 0;
    vertical-align: top;
    font-size: 12px;
    line-height: 1.48;
}

.aza-document .report-mid-party-strong {
    font-weight: 700;
    color: var(--doc-ink);
    font-size: 12.5px;
    line-height: 1.35;
}

.aza-document .report-mid-party-sub {
    color: #374151;
    font-size: 11.5px;
    line-height: 1.45;
    margin-top: 2px;
}

.aza-document .report-mid-kv-table {
    border-collapse: collapse;
    margin-left: auto;
    margin-top: 4px;
}

.aza-document .report-mid-kv-table--left {
    width: 100%;
    margin-left: 0;
}

.aza-document .report-mid-kv-table th,
.aza-document .report-mid-kv-table td {
    border: 0;
    padding: 2.5px 0;
    font-size: 11.5px;
    line-height: 1.4;
}

.aza-document .report-mid-kv-table th {
    font-weight: 600;
    color: var(--doc-muted);
    text-align: left;
    padding-right: 12px;
    white-space: nowrap;
}

.aza-document .report-mid-kv-table td {
    color: var(--doc-ink);
    font-weight: 600;
    text-align: right;
    white-space: nowrap;
}

/* Middle Section: 2. Bubble — Clean Minimal Split & Airy Meta */
.aza-doc-layout-bubble .report-mid-bubble-card {
    background: transparent;
    border: 0;
    padding: 4px 0 8px;
    margin: 4px 0 14px;
}

.aza-doc-layout-bubble .report-mid-bubble-card .report-mid-split {
    margin: 0;
}

.aza-doc-layout-bubble .report-mid-pill-tag {
    display: block;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--doc-muted);
    margin-bottom: 4px;
}

.aza-doc-layout-bubble .report-mid-bubble-card .aza-doc-heading {
    margin: 0 0 6px;
    font-size: 20px;
    font-weight: 700;
}

.aza-doc-layout-bubble .report-mid-bubble-pills {
    text-align: right;
}

.aza-doc-layout-bubble .report-mid-meta-chip {
    display: inline-block;
    padding: 2px 0;
    margin: 0 0 0 14px;
    font-size: 11.5px;
    color: var(--doc-ink);
}

.aza-doc-layout-bubble .report-mid-meta-chip strong {
    color: var(--doc-muted);
    font-weight: 600;
}

/* Middle Section: 3. Wave — Clean Split Header & Hairline Meta Row */
.aza-doc-layout-wave .report-mid-wave-top {
    margin: 0 0 12px;
}

.aza-doc-layout-wave .report-mid-wave-title-wrap {
    padding-left: 0;
}

.aza-doc-layout-wave .report-mid-wave-title-wrap .aza-doc-heading {
    margin: 0;
    font-weight: 700;
}

.aza-doc-layout-wave .report-mid-wave-sub {
    font-size: 11px;
    font-weight: 500;
    color: var(--doc-muted);
    margin-top: 2px;
}

.aza-doc-layout-wave .report-mid-wave-band {
    background: #fff;
    border: 0;
    margin: 0 0 16px;
}

.aza-doc-layout-wave .report-mid-wave-band td {
    padding: 7px 12px 7px 0;
}

.aza-doc-layout-wave .report-mid-wave-band .report-meta-val {
    font-weight: 600;
    color: var(--doc-ink);
}

/* Middle Section: 4. Folder — Clean Left Bill-To & Right KV Meta */
.aza-doc-layout-folder .report-mid-folder {
    margin: 2px 0 18px;
}

.aza-doc-layout-folder .report-mid-folder-box {
    background: transparent;
    border: 0;
    padding: 0;
}

.aza-doc-layout-folder .report-mid-folder-heading {
    text-transform: uppercase;
    letter-spacing: 0.03em;
    font-size: 19px;
    font-weight: 700;
    margin: 0 0 6px;
}

/* Middle Section: 5. Center — Clean Symmetric Title & Ruled Meta */
.aza-doc-layout-center .report-mid-center-banner {
    text-align: center;
    margin: 6px 0 12px;
}

.aza-doc-layout-center .report-mid-center-banner .aza-doc-heading {
    text-align: center;
    margin: 0;
    font-weight: 700;
    letter-spacing: 0.02em;
}

.aza-doc-layout-center .report-mid-center-rule {
    width: 48px;
    height: 1.5px;
    background: var(--doc-border);
    margin: 6px auto 0;
}

.aza-doc-layout-center .report-mid-center-meta {
    border: 0;
    background: #fff;
    margin: 0 0 16px;
}

.aza-doc-layout-center .report-mid-center-meta td {
    text-align: center;
    padding: 7px 10px;
}

.aza-doc-layout-center .report-mid-center-meta .report-meta-val {
    font-weight: 600;
    color: var(--doc-ink);
}

/* Middle Section: 6. Dual — Clean Asymmetric Split */
.aza-doc-layout-dual .report-mid-dual {
    margin: 4px 0 18px;
}

.aza-doc-layout-dual .report-mid-dual-heading {
    margin: 0 0 8px;
    font-weight: 700;
    font-size: 20px;
}

.aza-doc-layout-dual .report-mid-dual-accent {
    width: 40px;
    height: 1.5px;
    background: var(--doc-border);
    margin-bottom: 10px;
}

.aza-doc-layout-dual .report-mid-dual-panel {
    background: #fff;
    border-left: 1px solid var(--doc-border);
    padding: 2px 0 2px 14px;
}

/* Middle Section: 7. Lines — Clean Ruled Title & Fine 2-Column Grid */
.aza-doc-layout-lines .report-mid-lines-title {
    border: 0;
    padding: 4px 0;
    margin: 4px 0 12px;
    text-align: center;
}

.aza-doc-layout-lines .report-mid-lines-title .aza-doc-heading {
    margin: 0;
    text-align: center;
    font-size: 18px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.aza-doc-layout-lines .report-mid-lines-grid {
    width: 100%;
    border-collapse: collapse;
    border: 0;
    margin: 0 0 16px;
}

.aza-doc-layout-lines .report-mid-lines-cell {
    padding: 4px 12px 4px 0;
    vertical-align: top;
    border: 0;
    background: transparent;
}

.aza-doc-layout-lines .report-mid-lines-cell--meta {
    border-left: 1px solid var(--doc-border-soft);
    padding: 4px 0 4px 14px;
    background: transparent;
}

/* Middle Section: 8. Compact — Clean Single-Row Operations Bar */
.aza-doc-layout-compact .report-mid-compact-bar {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border: 0;
    margin: 0 0 12px;
}

.aza-doc-layout-compact .report-mid-compact-bar td {
    padding: 6px 0;
    vertical-align: middle;
    border: 0;
}

.aza-doc-layout-compact .report-mid-compact-title .aza-doc-heading {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
}

.aza-doc-layout-compact .report-mid-compact-meta {
    text-align: right;
    font-size: 11px;
    color: var(--doc-ink);
}

.aza-doc-layout-compact .report-mid-compact-item {
    display: inline-block;
    margin-left: 12px;
    white-space: nowrap;
}

.aza-doc-layout-compact .report-mid-compact-item strong {
    color: var(--doc-muted);
}

/* Clean Per-Template Item Table Typography & Spacing */
.aza-document .report-lines th.ctr,
.aza-document .report-lines td.ctr {
    text-align: center;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.aza-document .report-line-idx {
    color: var(--doc-muted);
    font-variant-numeric: tabular-nums;
}

.aza-document .report-line-code {
    font-size: 11px;
    color: #4b5563;
    white-space: nowrap;
}

.aza-document .report-line-desc {
    color: #374151;
    font-size: 11.5px;
    line-height: 1.45;
}

.aza-document .report-line-muted {
    color: var(--doc-muted);
}

.aza-document .report-line-strong {
    font-weight: 600;
    color: var(--doc-ink);
}

.aza-document .report-compact-inline-desc {
    color: var(--doc-muted);
    font-size: 11px;
    font-weight: 400;
}

.aza-document .report-lines--bubble th,
.aza-document .report-lines--bubble td {
    padding: 10px 8px;
}

.aza-document .report-lines--lines {
    border: 1px solid #d1d5db;
}

.aza-document .report-lines--lines thead th,
.aza-document .report-lines--lines tbody td {
    border: 1px solid #d1d5db;
}

.aza-document .report-lines--compact th,
.aza-document .report-lines--compact td {
    padding: 5px 6px;
    font-size: 11.5px;
}

.aza-document .report-lines--center thead th {
    text-transform: uppercase;
    font-size: 10.5px;
    letter-spacing: 0.05em;
}

/* Middle Section & Layout: 9. Jobarn Style — Exact Corporate Form */
.aza-doc-layout-jobarn .report-letterhead {
    padding: 24px 32px 14px;
}

.aza-doc-layout-jobarn .report-header-divider {
    height: 1px;
    background: #cbd5e1;
    margin: 16px 0 0;
}

.aza-doc-layout-jobarn .report-jobarn-company-name {
    font-size: 13px;
    font-weight: 500;
    color: #1f2937;
    line-height: 1.45;
}

.aza-doc-layout-jobarn .report-jobarn-company-meta {
    font-size: 11.5px;
    color: #1f2937;
    line-height: 1.5;
}

.aza-doc-layout-jobarn .report-jobarn-doc-title {
    font-size: 26px;
    font-weight: 700;
    color: #313366;
    line-height: 1.15;
    margin: 0 0 6px;
    letter-spacing: -0.01em;
}

.aza-doc-layout-jobarn .report-jobarn-ref {
    font-size: 13.5px;
    font-weight: 700;
    color: #111827;
    line-height: 1.3;
}

.aza-doc-layout-jobarn .report-mid-jobarn {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0 22px;
}

.aza-doc-layout-jobarn .report-mid-jobarn td {
    border: 0;
    padding: 0;
    vertical-align: top;
}

.aza-doc-layout-jobarn .report-mid-jobarn-left {
    width: 54%;
    padding-right: 16px;
}

.aza-doc-layout-jobarn .report-mid-jobarn-right {
    width: 46%;
    text-align: right;
}

.aza-doc-layout-jobarn .report-jobarn-billto-label {
    font-size: 13.5px;
    font-weight: 600;
    color: #9ca3af;
    margin-bottom: 5px;
}

.aza-doc-layout-jobarn .report-jobarn-party-name {
    font-size: 12.5px;
    font-weight: 700;
    color: #111827;
    line-height: 1.4;
    margin-bottom: 2px;
}

.aza-doc-layout-jobarn .report-jobarn-party-details {
    font-size: 12px;
    color: #1f2937;
    line-height: 1.55;
}

.aza-doc-layout-jobarn .report-jobarn-meta-line {
    font-size: 12px;
    color: #1f2937;
    line-height: 1.65;
}

.aza-doc-layout-jobarn .report-jobarn-table-wrap {
    position: relative;
}

.aza-doc-layout-jobarn .report-jobarn-watermark {
    position: absolute;
    left: 50%;
    top: 56%;
    transform: translate(-50%, -50%);
    max-width: 190px;
    max-height: 150px;
    width: auto;
    height: auto;
    opacity: 0.065;
    pointer-events: none;
    z-index: 0;
}

.aza-doc-layout-jobarn .report-lines--jobarn {
    position: relative;
    z-index: 1;
    border: 1px solid #d1d5db;
    background: transparent;
}

.aza-doc-layout-jobarn .report-lines--jobarn thead th {
    background: #fff !important;
    color: #9ca3af !important;
    font-weight: 600 !important;
    font-size: 12px !important;
    text-transform: none !important;
    letter-spacing: 0 !important;
    border: 1px solid #d1d5db !important;
    padding: 8px 10px;
}

.aza-doc-layout-jobarn .report-lines--jobarn tbody td {
    border: 1px solid #d1d5db !important;
    background: transparent !important;
    color: #1f2937;
    padding: 10px;
    vertical-align: top;
}

.aza-doc-layout-jobarn .report-jobarn-idx {
    color: #374151;
    font-weight: 500;
}

.aza-doc-layout-jobarn .report-jobarn-desc {
    color: #1f2937;
    font-size: 12px;
    line-height: 1.5;
}

.aza-doc-layout-jobarn .report-totals {
    border: 0;
}

.aza-doc-layout-jobarn .report-totals th,
.aza-doc-layout-jobarn .report-totals td {
    padding: 4px 0;
    border: 0;
}

.aza-doc-layout-jobarn .report-totals tr.report-total-primary th,
.aza-doc-layout-jobarn .report-totals tr.report-total-primary td {
    border-top: 1px solid #d1d5db;
    color: #111827;
}

.aza-doc-layout-jobarn .report-totals tr.report-grand-total th,
.aza-doc-layout-jobarn .report-totals tr.report-grand-total td {
    background: transparent !important;
    color: #111827 !important;
    border-top: 1.5px solid #111827;
    padding: 7px 0 3px;
}

.aza-document--preview.aza-doc-layout-jobarn .report-jobarn-doc-title {
    font-size: 20px;
}

.aza-document--preview.aza-doc-layout-jobarn .report-jobarn-ref {
    font-size: 11.5px;
}

/* Base Table Layout + 7 Independent Odoo Table Styles */
.aza-document .report-lines {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 16px;
}

.aza-document .report-lines thead {
    display: table-header-group;
}

.aza-document .report-lines tr,
.aza-document .report-summary-split,
.aza-document .report-remittance-section,
.aza-document .report-remittance-table,
.aza-document .report-totals,
.aza-document .report-terms,
.aza-document .report-signatures {
    page-break-inside: avoid;
    break-inside: avoid;
}

.aza-document .report-lines th,
.aza-document .report-lines td {
    padding: 7px 8px;
    text-align: left;
    vertical-align: top;
    font-size: 12px;
}

.aza-document .report-lines th.num,
.aza-document .report-lines td.num {
    text-align: right;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.aza-document .report-item-name {
    font-weight: 600;
    color: var(--doc-ink);
}

.aza-document .report-item-sku {
    color: var(--doc-muted);
    font-weight: 600;
    margin-right: 4px;
}

.aza-document .report-item-desc {
    color: var(--doc-muted);
    font-size: 11px;
    margin-top: 2px;
}

.aza-document .report-tax-chip {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 999px;
    background: #f3f4f6;
    color: #374151;
    font-size: 10.5px;
    font-weight: 500;
}

/* 1. Table Style: Light */
.aza-doc-table-light .report-lines thead th {
    border-top: 1px solid var(--doc-ink);
    border-bottom: 1px solid var(--doc-ink);
    font-weight: 700;
    color: var(--doc-ink);
    background: transparent;
}

.aza-doc-table-light .report-lines tbody td {
    border-bottom: 1px solid var(--doc-border-soft);
}

/* 2. Table Style: Boxed */
.aza-doc-table-boxed .report-lines {
    border: 1px solid #9ca3af;
}

.aza-doc-table-boxed .report-lines thead th {
    border: 1px solid #9ca3af;
    text-transform: uppercase;
    font-size: 10.5px;
    letter-spacing: 0.04em;
    font-weight: 700;
    background: #f9fafb;
    color: var(--doc-ink);
}

.aza-doc-table-boxed .report-lines tbody td {
    border-left: 1px solid var(--doc-border);
    border-right: 1px solid var(--doc-border);
    border-bottom: 1px solid var(--doc-border-soft);
}

.aza-doc-table-boxed .report-totals {
    border: 0;
}

/* 3. Table Style: Bold */
.aza-doc-table-bold .report-lines thead th {
    border-top: 2px solid var(--doc-ink);
    border-bottom: 2px solid var(--doc-ink);
    font-weight: 700;
    color: var(--doc-ink);
}

.aza-doc-table-bold .report-lines tbody td {
    border-bottom: 1px solid var(--doc-border);
}

/* 4. Table Style: Striped */
.aza-doc-table-striped .report-lines thead th {
    border-top: 1px solid var(--doc-primary);
    border-bottom: 1.5px solid var(--doc-primary);
    color: var(--doc-primary);
    font-weight: 700;
}

.aza-doc-table-striped .report-lines tbody tr:nth-child(even) td {
    background: var(--doc-primary-tint) !important;
}

/* 5. Table Style: Bubble */
.aza-doc-table-bubble .report-lines thead th {
    background: var(--doc-primary) !important;
    color: #fff !important;
    font-weight: 700;
    border: 0;
}

.aza-doc-table-bubble .report-lines thead th:first-child {
    border-top-left-radius: 6px;
    border-bottom-left-radius: 6px;
}

.aza-doc-table-bubble .report-lines thead th:last-child {
    border-top-right-radius: 6px;
    border-bottom-right-radius: 6px;
}

.aza-doc-table-bubble .report-lines tbody td {
    border-bottom: 1px solid var(--doc-border-soft);
}

/* 6. Table Style: Column */
.aza-doc-table-column .report-lines thead th {
    background: var(--doc-secondary) !important;
    color: #fff !important;
    font-weight: 700;
    border: 0;
}

.aza-doc-table-column .report-lines tbody td {
    border-bottom: 1px solid var(--doc-border-soft);
}

/* 7. Table Style: Compact */
.aza-doc-table-compact .report-lines th,
.aza-doc-table-compact .report-lines td {
    padding: 4px 6px;
    font-size: 11.5px;
    border-bottom: 1px solid var(--doc-border-soft);
}

.aza-doc-table-compact .report-lines thead th {
    border-top: 1px solid var(--doc-border);
    border-bottom: 1.5px solid var(--doc-ink);
    font-weight: 700;
}

/* Totals + Payment Communication Split Grid */
.aza-document .report-summary-split {
    width: 100%;
    border-collapse: collapse;
    margin-top: 6px;
}

.aza-document .report-summary-split > tbody > tr > td {
    vertical-align: top;
    border: 0;
    padding: 0;
}

.aza-document .report-summary-left {
    width: 58%;
    padding-right: 18px !important;
}

.aza-document .report-summary-right {
    width: 42%;
}

.aza-document .report-totals {
    width: 100%;
    border-collapse: collapse;
    margin: 2px 0 0;
    border: 0;
}

.aza-document .report-totals th,
.aza-document .report-totals td {
    padding: 4px 0;
    border: 0;
    font-size: 12px;
    line-height: 1.45;
}

.aza-document .report-totals th {
    text-align: left;
    font-weight: 500;
    color: #4b5563;
    padding-right: 14px;
}

.aza-document .report-totals td {
    text-align: right;
    color: var(--doc-ink);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.aza-document .report-totals tr.report-total-primary th,
.aza-document .report-totals tr.report-total-primary td {
    color: var(--doc-ink);
    font-weight: 700;
    font-size: 12.5px;
    border-top: 1px solid var(--doc-border);
    padding-top: 7px;
    padding-bottom: 6px;
}

.aza-document .report-totals tr.report-paid-row th,
.aza-document .report-totals tr.report-paid-row td {
    font-style: normal;
    color: var(--doc-muted);
    padding-top: 3px;
    padding-bottom: 4px;
}

.aza-document .report-totals tr.report-grand-total th,
.aza-document .report-totals tr.report-grand-total td {
    font-weight: 700;
    font-size: 13.5px;
    color: var(--doc-ink);
    border-top: 1.5px solid var(--doc-ink);
    border-bottom: 0;
    padding-top: 7px;
    padding-bottom: 4px;
}

.aza-document .report-payment-comm {
    font-size: 12px;
    color: var(--doc-ink);
    margin: 0 0 6px;
}

.aza-document .report-payment-comm strong {
    color: var(--doc-ink);
}

.aza-document .report-remittance-section {
    margin-top: 16px;
    padding-top: 0;
    border-top: 0;
}

.aza-document .report-remittance-section .report-payment-comm:last-child {
    margin-bottom: 0;
}

.aza-document .report-remittance-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

.aza-document .report-remittance-main {
    vertical-align: top;
    border: 0;
    padding: 0;
}

.aza-document .report-remittance-qr {
    width: 1%;
    white-space: nowrap;
    text-align: right;
    vertical-align: top;
    border: 0;
    padding: 0 0 0 16px;
}

.aza-document .report-qr-block {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 6px 10px;
    border: 1px solid var(--doc-border-soft);
    border-radius: 6px;
    margin-top: 6px;
    background: #fafafa;
}

.aza-document .report-qr-block img {
    width: 52px;
    height: 52px;
    display: block;
}

.aza-document .report-qr-caption {
    font-size: 10.5px;
    color: var(--doc-muted);
    line-height: 1.35;
}

.aza-document .report-terms {
    margin-top: 12px;
    padding-top: 0;
    border-top: 0;
    color: #374151;
    font-size: 11px;
    line-height: 1.48;
}

.aza-document .report-stamp { display: block; margin-left: auto; max-width: 150px !important; max-height: 82px !important; width: auto !important; height: auto !important; object-fit: contain; margin-top: 12px; }

.aza-document .report-auth-stamp {
    width: 100%;
    border-collapse: collapse;
    margin-top: 22px;
    page-break-inside: avoid;
    break-inside: avoid;
}

.aza-document .report-auth-stamp td {
    border: 0;
    padding: 0;
    vertical-align: top;
}

.aza-document .report-auth-sig-col {
    width: 58%;
    padding-right: 16px !important;
}

.aza-document .report-auth-sig {
    font-size: 11.5px;
    font-weight: 500;
    color: var(--doc-ink);
    white-space: nowrap;
}

.aza-document .report-auth-sig-dots {
    display: inline-block;
    width: 145px;
    margin-left: 6px;
    border-bottom: 1px dotted #4b5563;
    vertical-align: baseline;
}

.aza-document .report-auth-note {
    margin-top: 7px;
    font-size: 10.5px;
    font-style: italic;
    color: var(--doc-muted);
}

.aza-document .report-auth-stamp-col {
    width: 42%;
    text-align: right;
}

.aza-document .report-auth-stamp-label {
    font-size: 11.5px;
    font-weight: 500;
    color: var(--doc-ink);
}

.aza-document .report-auth-stamp .report-stamp {
    margin-top: 6px;
}

.aza-document .report-signatures {
    width: 100%;
    border-collapse: collapse;
    margin-top: 18px;
}

.aza-document .report-signatures td {
    vertical-align: top;
    padding: 0 12px 0 0;
    border: 0;
    font-size: 11px;
    color: var(--doc-muted);
}

.aza-document .report-sig-line {
    border-top: 1px solid var(--doc-border);
    padding-top: 5px;
    margin-top: 26px;
    color: var(--doc-ink);
    font-weight: 600;
}

.aza-document .report-footer {
    position: relative;
    overflow: hidden;
    margin-top: auto;
    padding: 12px 32px 16px;
    border-top: 0;
    text-align: center;
    font-size: 10.5px;
    color: #374151;
    background-size: 100% 100% !important;
    background-repeat: no-repeat !important;
    background-position: bottom center !important;
}

.aza-doc-layout-bubble .report-footer,
.aza-doc-layout-wave .report-footer,
.aza-doc-layout-dual .report-footer,
.aza-doc-layout-lines .report-footer {
    border-top: 0;
    padding-top: 22px;
}

.aza-doc-layout-folder .report-footer,
.aza-doc-layout-dual .report-footer,
.aza-doc-layout-lines .report-footer,
.aza-doc-layout-compact .report-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    text-align: left;
    gap: 12px;
}

/* Odoo Customer Portal & Document Viewer Shell (Screen Only) */
.aza-doc-cp {
    position: sticky;
    top: 46px;
    z-index: 25;
    background: #fff;
    border-bottom: 1px solid #e5e7eb;
    padding: 8px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-height: 48px;
    flex-wrap: wrap;
}

.aza-doc-cp-left,
.aza-doc-cp-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    min-width: 0;
}

.aza-doc-cp .btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.aza-doc-cp-title {
    font-size: 15.5px;
    font-weight: 600;
    color: #111827;
    margin: 0;
    white-space: nowrap;
}

.aza-doc-portal-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 18px 16px 32px;
}

.aza-doc-portal-grid {
    display: grid;
    grid-template-columns: 260px minmax(0, 1fr);
    gap: 20px;
    align-items: start;
}

.aza-doc-sidebar {
    background: #fff;
    border: 1px solid var(--aza-border, #e5e7eb);
    border-radius: 8px;
    padding: 16px;
    position: sticky;
    top: 106px;
}

.aza-doc-sidebar-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 12px;
}

.aza-doc-sidebar-amount {
    font-size: 20px;
    font-weight: 700;
    color: var(--aza-ink, #111827);
    font-variant-numeric: tabular-nums;
    line-height: 1.2;
}

.aza-doc-sidebar-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 16px;
}

.aza-doc-sidebar-actions .btn {
    width: 100%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 36px;
    font-weight: 500;
}

.aza-doc-sidebar-meta {
    border-top: 1px solid #f1f3f5;
    padding-top: 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 12.5px;
}

.aza-doc-sidebar-row {
    display: flex;
    justify-content: space-between;
    gap: 8px;
}

.aza-doc-sidebar-label {
    color: var(--aza-ink-muted, #6b7280);
}

.aza-doc-sidebar-val {
    color: var(--aza-ink, #111827);
    font-weight: 500;
    text-align: right;
}

.aza-doc-paper-stage {
    min-width: 0;
}

.aza-doc-table-scroll {
    width: 100%;
}

/* Mobile Screen Adaptation (390x844 — Zero Horizontal Overflow) */
@media screen and (max-width: 960px) {
    .aza-doc-portal-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
    }

    .aza-doc-sidebar {
        position: static;
        padding: 12px 14px;
    }

    .aza-doc-sidebar-actions {
        flex-direction: row;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }

    .aza-doc-sidebar-actions .btn {
        flex: 1 1 130px;
        min-height: 40px;
    }
}

@media screen and (max-width: 840px) {
    .aza-doc-portal-wrap {
        padding: 10px 8px 24px;
    }

    .aza-document {
        width: 100%;
        max-width: 100%;
        min-height: 0;
        border-radius: 6px;
        margin-bottom: 16px;
    }

    .aza-document .report-letterhead {
        padding: 16px 12px 12px;
    }

    .aza-document.aza-doc-has-ribbon .report-letterhead,
    .aza-document--preview.aza-doc-has-ribbon .report-letterhead {
        padding-right: 60px;
    }

    .aza-document .report-content {
        padding: 10px 12px 16px;
    }

    .aza-document .report-footer {
        padding: 10px 12px 12px;
        flex-wrap: wrap;
    }

    .aza-document .report-summary-split,
    .aza-document .report-summary-split > tbody,
    .aza-document .report-summary-split > tbody > tr,
    .aza-document .report-summary-left,
    .aza-document .report-summary-right,
    .aza-document .report-mid-split,
    .aza-document .report-mid-split > tbody,
    .aza-document .report-mid-split > tbody > tr,
    .aza-document .report-mid-col-left,
    .aza-document .report-mid-col-right,
    .aza-document .report-mid-jobarn,
    .aza-document .report-mid-jobarn > tbody,
    .aza-document .report-mid-jobarn > tbody > tr,
    .aza-document .report-mid-jobarn-left,
    .aza-document .report-mid-jobarn-right,
    .aza-document .report-mid-lines-grid,
    .aza-document .report-mid-lines-grid > tbody,
    .aza-document .report-mid-lines-grid > tbody > tr,
    .aza-document .report-mid-lines-cell,
    .aza-document .report-mid-compact-bar,
    .aza-document .report-mid-compact-bar > tbody,
    .aza-document .report-mid-compact-bar > tbody > tr,
    .aza-document .report-mid-compact-title,
    .aza-document .report-mid-compact-meta,
    .aza-document .report-remittance-table,
    .aza-document .report-remittance-table > tbody,
    .aza-document .report-remittance-table > tbody > tr,
    .aza-document .report-remittance-main,
    .aza-document .report-remittance-qr {
        display: block;
        width: 100% !important;
        padding-right: 0 !important;
        padding-left: 0 !important;
        text-align: left !important;
    }

    .aza-document .report-mid-col-right,
    .aza-document .report-mid-jobarn-right,
    .aza-document .report-mid-compact-meta {
        margin-top: 10px;
    }

    .aza-document .report-mid-lines-cell--meta {
        border-left: 0 !important;
        border-top: 1px solid var(--doc-border);
    }

    .aza-document .report-mid-kv-table {
        margin-left: 0;
    }

    .aza-document .report-summary-totals .report-summary-left {
        display: none;
    }

    .aza-document .report-summary-right {
        margin-top: 12px;
    }

    .aza-document .report-remittance-qr {
        margin-top: 10px;
    }

    .aza-doc-table-scroll {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .aza-document .report-lines {
        width: 100%;
        min-width: 0;
        table-layout: auto;
    }

    .aza-document .report-lines th,
    .aza-document .report-lines td {
        padding: 5px 4px;
        font-size: 10.5px;
    }

    .aza-document .report-lines th.num,
    .aza-document .report-lines td.num {
        padding: 5px 3px;
        font-size: 10px;
        white-space: nowrap;
    }

    .aza-document .report-item-name {
        font-size: 10.5px;
        line-height: 1.3;
    }

    .aza-document .report-item-desc {
        font-size: 9.5px;
    }

    .aza-document .report-tax-chip {
        padding: 1px 4px;
        font-size: 9px;
    }

    .aza-document h1,
    .aza-document .aza-doc-heading {
        font-size: 17px;
    }
}

@page { size: <?= esc($paperSizeCss) ?>; margin: 10mm 0 0 0; }
@page :first { size: <?= esc($paperSizeCss) ?>; margin: 0; }

/* Defeat Bootstrap 3 print reset so printed A4 documents match screen design identically */
@media print {
    html,
    body,
    .aza-document,
    .aza-document *,
    .aza-document *::before,
    .aza-document *::after {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
    }

    html,
    body,
    .wrapper,
    .ospos-layout,
    .ospos-main,
    .ospos-main > .container {
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
        min-height: 100vh !important;
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
    }

    .topbar,
    .ospos-sidebar,
    .ospos-drawer-backdrop,
    .footer,
    #footer,
    .print_hide,
    #title_bar,
    #control_buttons,
    #ospos-nav-progress,
    #ospos-loading-indicator,
    #debug-icon,
    #toolbarContainer,
    .aza-topbar,
    .aza-acc-cp,
    .aza-sales-cp,
    .aza-doc-cp,
    .aza-doc-sidebar,
    .aza-drawer,
    .aza-backdrop,
    .aza-bottom-sheet {
        display: none !important;
    }

    .ospos-layout,
    .ospos-main,
    .ospos-main .container,
    .container,
    .row,
    .aza-workspace,
    .aza-doc-portal-wrap,
    .aza-doc-portal-grid,
    .aza-doc-paper-stage {
        display: block !important;
        width: 100% !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .aza-document {
        box-sizing: border-box !important;
        display: flex !important;
        flex-direction: column !important;
        width: 210mm !important;
        max-width: 100% !important;
        min-height: 100vh !important;
        height: auto !important;
        max-height: none !important;
        margin: 0 auto !important;
        background: #fff !important;
        color: var(--doc-ink) !important;
        font-family: var(--doc-font) !important;
        font-size: 12.5px !important;
        line-height: 1.48 !important;
        box-shadow: none !important;
        border: 0 !important;
        overflow: visible !important;
    }

    .aza-document .report-content {
        flex: 1 0 auto !important;
        padding: 10px 32px 24px !important;
    }

    .aza-document .report-letterhead {
        padding: 26px 32px 16px !important;
    }

    .aza-document.aza-doc-has-ribbon .report-letterhead {
        padding-right: 78px !important;
    }

    .aza-document .report-footer {
        margin-top: auto !important;
        padding: 12px 32px 16px !important;
        color: var(--doc-muted) !important;
    }

    .aza-doc-layout-compact .report-letterhead {
        padding: 16px 28px 10px !important;
    }

    .aza-doc-layout-compact .report-content {
        padding: 12px 28px 18px !important;
    }

    .aza-doc-layout-compact .report-footer {
        padding: 8px 28px 12px !important;
    }

    .aza-document a {
        text-decoration: none !important;
        color: inherit !important;
    }

    .aza-document a[href]::after {
        content: "" !important;
    }

    .aza-document *,
    .aza-document *::before,
    .aza-document *::after {
        color: inherit !important;
    }

    .aza-document h1,
    .aza-document .aza-doc-heading,
    .aza-document .report-meta-label,
    .aza-document .report-tagline,
    .aza-doc-table-striped .report-lines thead th {
        color: var(--doc-primary) !important;
    }

    .aza-document .report-company-meta,
    .aza-document .report-address-label,
    .aza-document .report-item-sku,
    .aza-document .report-item-desc,
    .aza-document .report-totals tr.report-paid-row th,
    .aza-document .report-totals tr.report-paid-row td,
    .aza-document .report-qr-caption,
    .aza-document .report-signatures td {
        color: var(--doc-muted) !important;
    }

    .aza-document .report-summary-split,
    .aza-document .report-remittance-table {
        display: table !important;
        width: 100% !important;
    }

    .aza-document .report-summary-split > tbody,
    .aza-document .report-remittance-table > tbody {
        display: table-row-group !important;
    }

    .aza-document .report-summary-split > tbody > tr,
    .aza-document .report-remittance-table > tbody > tr {
        display: table-row !important;
    }

    .aza-document .report-summary-left,
    .aza-document .report-summary-right,
    .aza-document .report-remittance-main,
    .aza-document .report-remittance-qr {
        display: table-cell !important;
    }

    .aza-document .report-summary-totals .report-summary-left {
        display: table-cell !important;
    }

    .aza-document .report-summary-left {
        width: 54% !important;
        padding-right: 18px !important;
    }

    .aza-document .report-summary-right {
        width: 46% !important;
    }

    .aza-document .report-lines {
        width: 100% !important;
        min-width: 0 !important;
    }

    .aza-doc-table-bubble .report-lines thead th {
        background-color: var(--doc-primary) !important;
        color: #fff !important;
    }

    .aza-doc-table-column .report-lines thead th {
        background-color: var(--doc-secondary) !important;
        color: #fff !important;
    }

    .aza-doc-table-boxed .report-lines thead th {
        background-color: #f9fafb !important;
    }

    .aza-doc-table-striped .report-lines tbody tr:nth-child(even) td {
        background-color: var(--doc-primary-tint) !important;
    }

    .aza-doc-ribbon {
        color: #fff !important;
    }

    .aza-doc-ribbon.is-paid {
        background-color: #16a34a !important;
    }

    .aza-doc-ribbon.is-partial {
        background-color: #d97706 !important;
    }

    .aza-doc-ribbon.is-draft {
        background-color: #64748b !important;
    }

    .aza-document .report-tax-chip {
        background-color: #f3f4f6 !important;
        color: #374151 !important;
    }

    .aza-document .report-qr-block {
        background-color: #fafafa !important;
    }
}

<?php

use App\Libraries\DocumentTemplateHelper;

?>
<style<?= ! empty($printOnly) ? ' media="print"' : '' ?>>
/* Layouts adapted from Odoo Community report redesign, odoo/odoo#169512. */
.aza-document { box-sizing: border-box; display: flex; flex-direction: column; width: 210mm; max-width: 100%; min-height: 297mm; margin: 20px auto; background: #fff !important; color: #212529 !important; font: 13px/1.45 Helvetica, Arial, sans-serif; box-shadow: 0 2px 14px rgba(15, 23, 42, 0.12); color-adjust: exact !important; print-color-adjust: exact !important; -webkit-print-color-adjust: exact !important; }
.aza-document--preview { width: 100%; max-width: 794px; min-height: 0; margin: 0 auto; box-shadow: none; }
.aza-document table { width: 100%; border-collapse: collapse; }
.aza-document th, .aza-document td { vertical-align: top; }
.aza-document .report-letterhead, .aza-document .report-content, .aza-document .report-footer { padding: 18px 30px; }
.aza-document .report-letterhead { padding-top: 28px; }
.aza-document .report-content { flex: 1 0 auto; }
.aza-document .report-identification { margin: 0; }
.aza-document .report-logo { width: 108px; padding-right: 16px; }
.aza-document .report-logo img { max-width: 108px !important; max-height: 68px !important; width: auto; height: auto; }
.aza-document .report-logo, .aza-document .report-logo img { background: transparent !important; }
.aza-document--modern_business .report-logo img { filter: drop-shadow(0 0 1px #fff); }
.aza-document .report-company { text-align: right; }
.aza-document .report-company strong { font-size: 16px; }
.aza-document .report-address { margin-bottom: 20px; }
.aza-document .report-address td { width: 50%; padding: 6px 8px; }
.aza-document .report-reference { text-align: right; }
.aza-document h1 { color: #463944 !important; font-family: Helvetica, Arial, sans-serif; font-size: 26px; font-weight: 600; margin: 12px 0; line-height: 1.2; }
.aza-document .report-meta { margin: 0 0 18px; }
.aza-document .report-meta td { padding: 5px 8px 5px 0; overflow-wrap: anywhere; }
.aza-document .report-lines thead { display: table-header-group; }
.aza-document .report-lines tr { page-break-inside: avoid; break-inside: avoid; }
.aza-document .report-lines th, .aza-document .report-lines td { padding: 7px 8px; border-bottom: 1px solid #ddd; }
.aza-document .report-lines thead th { border-bottom: 2px solid #515151; }
.aza-document .report-item-description { font-size: 9px; color: #4b5563 !important; }
.aza-document .report-lines .amt { text-align: right; }
.aza-document .report-totals { margin: 15px 0 0 auto; width: 46%; page-break-inside: avoid; break-inside: avoid; }
.aza-document .report-totals th, .aza-document .report-totals td { padding: 6px 8px; }
.aza-document .report-totals th { text-align: left; }
.aza-document .report-totals td { text-align: right; white-space: nowrap; }
.aza-document .report-grand-total { border-top: 2px solid #515151; }
.aza-document .report-terms { margin: 16px 0; page-break-inside: avoid; break-inside: avoid; }
.aza-document .report-stamp { display: block; margin-left: auto; max-width: 150px !important; max-height: 82px !important; width: auto; height: auto; }
.aza-document .report-footer { margin-top: auto; border-top: 1px solid #ccc; text-align: center; color: #565057 !important; }
.aza-document--classic_ledger .report-company { text-align: left; }
.aza-document--classic_ledger .report-address { text-align: right; }
.aza-document--trade_dispatch .report-letterhead { border: 1px solid #514751; }
.aza-document--trade_dispatch .report-address { border: 1px solid #827582; }
.aza-document--trade_dispatch .report-lines th, .aza-document--trade_dispatch .report-lines td { border: 1px solid #aaa1a9; }
.aza-document--trade_dispatch .report-lines thead th { background-color: #eee9ee !important; }
.aza-document--trade_dispatch .report-totals { border: 1px solid #827582; }
.aza-document--modern_business .report-letterhead { background-color: #463944 !important; color: #fff !important; }
.aza-document--modern_business .report-letterhead * { color: #fff !important; }
.aza-document--modern_business .report-lines thead,
.aza-document--modern_business .report-lines thead tr,
.aza-document--modern_business .report-lines thead th,
.aza-document--modern_business .report-grand-total,
.aza-document--modern_business .report-grand-total th,
.aza-document--modern_business .report-grand-total td { background-color: #463944 !important; color: #fff !important; }
.aza-document--modern_business h1 { font-weight: 700; }
.aza-document--striped .report-identification { border-bottom: 3px solid #776776; }
.aza-document--striped .report-lines tbody tr:nth-child(even),
.aza-document--striped .report-lines tbody tr:nth-child(even) td,
.aza-document--striped .report-meta,
.aza-document--striped .report-meta td { background-color: #efedf0 !important; }
.aza-document--striped .report-lines thead th { border-top: 1px solid #515151; }
.aza-document--corporate_letterhead .report-letterhead { background-color: #efedf0 !important; padding-bottom: 0; }
.aza-document--corporate_letterhead .report-folder-tab { display: block; margin-left: 32%; margin-bottom: 0; padding: 9px 0 9px 65px; text-align: right; background-color: #fff !important; background-image: url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2080%2048%22%20preserveAspectRatio%3D%22none%22%3E%3Cpath%20d%3D%22M5.70364%2048H0V0.00100806H73.5404L80%200C74.2028%200.665869%2068.7417%203.06684%2064.332%206.88852L25.3513%2040.6709C19.8969%2045.3979%2012.9212%2048%205.70364%2048Z%22%20fill%3D%22%23efedf0%22%2F%3E%3C%2Fsvg%3E") !important; background-size: 58px 100% !important; background-repeat: no-repeat !important; background-position: left top !important; }
.aza-document--corporate_letterhead .report-footer { text-align: left; }
.aza-document--minimal_monochrome .report-letterhead { padding-bottom: 42px; background-image: url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%201000%20240%22%20preserveAspectRatio%3D%22none%22%3E%3Cpath%20fill%3D%22%23efedf0%22%20d%3D%22M1000%20230.734C937.384%20240.621%20803.83%20250.266%20562.185%20220.602C311.343%20189.809%20104.626%20201.375%200%20211.598V0.5H1000V230.734Z%22%2F%3E%3C%2Fsvg%3E") !important; background-position: center top !important; }
.aza-document--minimal_monochrome .report-footer { padding-top: 35px; background-image: url("<?= DocumentTemplateHelper::footerArtwork('minimal_monochrome') ?>") !important; background-position: center bottom !important; }
.aza-document--minimal_monochrome .report-letterhead, .aza-document--minimal_monochrome .report-footer { background-size: 100% 100% !important; background-repeat: no-repeat !important; border: 0; }
.aza-document--bubble .report-letterhead { padding-bottom: 36px; background-image: url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%201100%201100%22%3E%3Ccircle%20cx%3D%22550%22%20cy%3D%22550%22%20r%3D%22550%22%20fill%3D%22%23efedf0%22%2F%3E%3C%2Fsvg%3E") !important; background-size: 920px 920px !important; background-repeat: no-repeat !important; background-position: right -330px bottom -30px !important; }
.aza-document--bubble .report-bubble-title { text-align: right; margin: 0 0 16px; }
.aza-document--bubble .report-lines thead th,
.aza-document--bubble .report-grand-total,
.aza-document--bubble .report-grand-total th,
.aza-document--bubble .report-grand-total td { background-color: #efedf0 !important; border: 0; }
.aza-document--bubble .report-footer { border: 0; padding-top: 28px; background-image: url("<?= DocumentTemplateHelper::footerArtwork('bubble') ?>") !important; background-position: left bottom !important; background-repeat: no-repeat !important; background-size: 62% 100% !important; }
.aza-document--classic_ledger .report-letterhead { border-bottom: 1px solid #d8d2d8; }
.aza-document--trade_dispatch .report-company { background-color: #eee9ee !important; padding: 10px 14px; }
.aza-document--modern_business .report-bold-title { color: #fff !important; margin: 20px 0 0; }
.aza-document--striped .report-company, .aza-document--bubble .report-company, .aza-document--lines .report-company { text-align: left; }
.aza-document--striped .report-logo, .aza-document--bubble .report-logo, .aza-document--lines .report-logo { text-align: right; padding-right: 0; }
.aza-document--striped .report-letterhead { border-top: 6px solid #776776; }
.aza-document--striped .report-address { border-bottom: 1px solid #b7aeb7; }
.aza-document--center .report-identification td { width: 33.33%; }
.aza-document--center .report-logo { text-align: center; padding: 0 8px; }
.aza-document--center .report-company { text-align: left; }
.aza-document--center .report-recipient { text-align: right; }
.aza-document--center .report-letterhead { border-bottom: 1px solid #aaa; }
.aza-document--center .report-content h1 { text-align: center; }
.aza-document--dual .report-letterhead { background-image: url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%201000%2060%22%20preserveAspectRatio%3D%22none%22%3E%3Cpath%20d%3D%22M0%200h1000v16L0%2060z%22%20fill%3D%22%23ede7ed%22%2F%3E%3Cpath%20d%3D%22M0%200h80L0%2060z%22%20fill%3D%22%23dcd0dc%22%2F%3E%3C%2Fsvg%3E") !important; background-size: 100% 100% !important; background-repeat: no-repeat !important; background-position: left top !important; padding-bottom: 30px; }
.aza-document--dual .report-address { border-left: 4px solid #dcd0dc; }
.aza-document--dual .report-footer { border-top: 4px solid #dcd0dc; text-align: left; }
.aza-document--lines .report-letterhead { background-image: url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20520%20245%22%20preserveAspectRatio%3D%22none%22%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%239e869c%22%3E%3Cpath%20d%3D%22M0%200%20C110%200%20170%2025%20200%2065%20S300%20135%20520%20135%22%2F%3E%3Cpath%20d%3D%22M0%2015%20C110%2015%20170%2040%20200%2080%20S300%20150%20520%20150%22%2F%3E%3Cpath%20d%3D%22M0%2030%20C110%2030%20170%2055%20200%2095%20S300%20165%20520%20165%22%2F%3E%3Cpath%20d%3D%22M0%2045%20C110%2045%20170%2070%20200%20110%20S300%20180%20520%20180%22%2F%3E%3Cpath%20d%3D%22M0%2060%20C110%2060%20170%2085%20200%20125%20S300%20195%20520%20195%22%2F%3E%3Cpath%20d%3D%22M0%2075%20C110%2075%20170%20100%20200%20140%20S300%20210%20520%20210%22%2F%3E%3Cpath%20d%3D%22M0%2090%20C110%2090%20170%20115%20200%20155%20S300%20225%20520%20225%22%2F%3E%3Cpath%20d%3D%22M0%20105%20C110%20105%20170%20130%20200%20170%20S300%20240%20520%20240%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E") !important; background-position: right top !important; background-repeat: no-repeat !important; background-size: 46% 90% !important; }
.aza-document--lines .report-lines thead th { border-bottom: 3px double #776776; }
.aza-document--lines .report-footer { border-top: 3px double #776776; text-align: right; }
@media screen and (max-width: 840px) {
    .aza-document { width: 100%; min-height: 0; margin: 8px auto; box-shadow: none; }
}
/* Bootstrap 3 resets every element to black text, transparent backgrounds, and max-width: 100% images in print. */
@media print {
    @page { size: A4 portrait; margin: 10mm 0 0 0; }
    @page :first { size: A4 portrait; margin: 0; }
    html, body, .aza-document, .aza-document *, .aza-document *::before, .aza-document *::after {
        color-adjust: exact !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    html, body, .wrapper, .ospos-layout, .ospos-main, .ospos-main > .container {
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow: visible !important;
        background: #fff !important;
    }
    .aza-document *, .aza-document *::before, .aza-document *::after { color: inherit !important; }
    .aza-document {
        box-sizing: border-box !important;
        display: flex !important;
        flex-direction: column !important;
        width: 100% !important;
        max-width: none !important;
        min-height: 100vh !important;
        margin: 0 !important;
        box-shadow: none !important;
        font: 13px/1.45 Helvetica, Arial, sans-serif !important;
    }
    .aza-document .report-content { flex: 1 0 auto !important; }
    .aza-document .report-footer { margin-top: auto !important; }
    .aza-document--trade_dispatch { padding: 8mm !important; }
    .aza-document a { text-decoration: none !important; }
    .aza-document a[href]::after { content: "" !important; }
    .topbar, .ospos-sidebar, .ospos-drawer-backdrop, .print_hide, #footer, #ospos-nav-progress, #ospos-loading-indicator, #debug-icon, #toolbarContainer { display: none !important; }
    .ospos-layout { display: block !important; }
    .ospos-main, .ospos-main .container { width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important; }
}
</style>

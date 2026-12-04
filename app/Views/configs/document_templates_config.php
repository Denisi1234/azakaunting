<?php

use App\Libraries\DocumentTemplateHelper;
use Config\OSPOS;

$docCfg       = DocumentTemplateHelper::getDocumentConfig();
$families     = DocumentTemplateHelper::families();
$tableStyles  = DocumentTemplateHelper::tableStyles();
$fonts        = DocumentTemplateHelper::fonts();
$paperFormats = DocumentTemplateHelper::paperFormats();
$settings     = config(OSPOS::class)->settings ?? [];
$primaryOdoo  = ['classic_ledger', 'bubble', 'minimal_monochrome', 'corporate_letterhead', 'center', 'dual', 'lines', 'compact', 'jobarn'];

$sampleInvoiceDoc = [
    'title'           => 'Invoice',
    'number'          => 'INV/2026/00042',
    'date'            => '02 Dec 2026',
    'date_label'      => 'Invoice Date',
    'due_label'       => 'Due Date',
    'valid_until'     => '16 Dec 2026',
    'status'          => 'PAID',
    'status_tone'     => 'success',
    'show_ribbon'     => true,
    'company_name'    => (string) ($settings['company'] ?? 'AZA GROUP LTD'),
    'company_address' => trim(implode("\n", array_filter([
        (string) ($settings['address'] ?? 'Plot 42 Nyerere Road'),
        (string) ($settings['city'] ?? 'Dodoma'),
        (string) ($settings['country'] ?? 'Tanzania'),
    ]))),
    'company_phone'         => (string) ($settings['phone'] ?? ''),
    'company_email'         => (string) ($settings['email'] ?? ''),
    'company_website'       => (string) ($settings['website'] ?? ''),
    'company_tax_id'        => (string) ($settings['tax_id'] ?? ''),
    'currency_code'         => strtoupper((string) ($settings['currency_code'] ?? ($settings['currency_symbol'] ?? 'TZS'))),
    'tagline'               => $docCfg['tagline'],
    'footer'                => $docCfg['footer'],
    'party_label'           => 'CUSTOMER',
    'party_info'            => "Kilimanjaro Supplies Ltd\n77 Nyerere Road, Block B\nDar es Salaam, Tanzania",
    'show_prices'           => true,
    'show_sku'              => true,
    'show_tax'              => true,
    'show_qr'               => true,
    'payment_communication' => 'INV/2026/00042',
    'bank_details'          => 'Payment Terms: 14 Days Net',
    'items'                 => [
        [
            'sku'         => 'FURN_8999',
            'name'        => 'Three-Seat Executive Sofa',
            'description' => 'Three seater office lounge sofa in slate fabric',
            'qty'         => '2.00',
            'price'       => '1,500,000.00',
            'tax'         => '18% VAT',
            'total'       => '3,000,000.00',
        ],
        [
            'sku'         => 'FURN_8220',
            'name'        => 'Modular Workstation Desk',
            'description' => 'Four-person steel & oak acoustic desk',
            'qty'         => '1.00',
            'price'       => '1,110,169.49',
            'tax'         => '18% VAT',
            'total'       => '1,110,169.49',
        ],
    ],
    'totals' => [
        ['label' => 'Untaxed Amount', 'value' => 'TZS 4,110,169.49'],
        ['label' => 'VAT 18%', 'value' => 'TZS 739,830.51'],
        ['label' => 'Total', 'value' => 'TZS 4,850,000.00', 'is_primary' => true],
        ['label' => 'Paid on 02/12/2026', 'value' => 'TZS 4,850,000.00', 'is_paid' => true],
        ['label' => 'Amount Due', 'value' => 'TZS 0.00', 'is_grand' => true],
    ],
];
?>

<?= DocumentTemplateHelper::renderStyleTag() ?>

<style>
    .aza-doc-studio {
        display: grid;
        grid-template-columns: minmax(300px, 420px) minmax(0, 1fr);
        gap: 20px;
        align-items: start;
        padding: 12px 0 24px;
        max-width: 100%;
    }

    .aza-doc-studio-panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 18px 20px;
        min-width: 0;
        max-width: 100%;
    }

    .aza-doc-studio-title {
        font-size: 16px;
        font-weight: 600;
        color: #111827;
        margin: 0 0 14px;
    }

    .aza-doc-field {
        margin-bottom: 14px;
    }

    .aza-doc-field-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 6px;
    }

    .aza-doc-pill-group {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .aza-doc-choice-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 5px 11px;
        font-size: 12.5px;
        font-weight: 500;
        color: #374151;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 5px;
        cursor: pointer;
        transition: all 0.12s ease;
    }

    .aza-doc-choice-btn:hover {
        background: #f9fafb;
        border-color: #9ca3af;
    }

    .aza-doc-choice-btn.is-active {
        color: #017e84;
        border-color: #017e84;
        background: #effafa;
        font-weight: 600;
        box-shadow: 0 0 0 1px #017e84 inset;
    }

    .aza-doc-color-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .aza-doc-color-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 8px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        background: #fff;
        font-size: 12px;
    }

    .aza-doc-color-chip input[type="color"] {
        width: 24px;
        height: 24px;
        border: 0;
        padding: 0;
        background: transparent;
        cursor: pointer;
    }

    .aza-doc-preview-shell {
        background: #f3f4f6;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 18px;
        min-width: 0;
        max-width: 100%;
    }

    .aza-doc-preview-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }

    .aza-doc-preview-caption {
        font-size: 12px;
        color: #6b7280;
    }

    @media (max-width: 960px) {
        .aza-doc-studio {
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
            padding: 8px 0 20px;
        }

        .aza-doc-studio-panel {
            padding: 14px 12px;
        }

        .aza-doc-preview-shell {
            padding: 12px 8px;
        }
    }
</style>

<?php if ($errorMessage = session('document_template_error')) : ?>
    <div class="alert alert-danger" role="alert"><?= esc($errorMessage) ?></div>
<?php endif; ?>

<?php if ($successMessage = session('document_template_success')) : ?>
    <div class="alert alert-success" role="alert"><?= esc($successMessage) ?></div>
<?php endif; ?>

<div class="aza-doc-studio" id="aza-doc-layout-studio">
    <div class="aza-doc-studio-panel">
        <h3 class="aza-doc-studio-title">Configure Document Layout</h3>

        <?= form_open('config/saveDocumentTemplate', ['id' => 'document_templates_form']) ?>
            <input type="hidden" name="document_template_family" id="input_doc_family" value="<?= esc($docCfg['family'], 'attr') ?>">
            <input type="hidden" name="document_table_style" id="input_doc_table_style" value="<?= esc($docCfg['table_style'], 'attr') ?>">

            <div class="aza-doc-field">
                <span class="aza-doc-field-label">Layout</span>
                <div class="aza-doc-pill-group" role="group" aria-label="Document header and footer layout">
                    <?php foreach ($primaryOdoo as $famId) : ?>
                        <?php $fam = $families[$famId]; ?>
                        <button
                            type="button"
                            class="aza-doc-choice-btn js-layout-choice <?= $docCfg['family'] === $famId ? 'is-active' : '' ?>"
                            data-family="<?= esc($famId, 'attr') ?>"
                            data-odoo-layout="<?= esc($fam['odoo_key'], 'attr') ?>"
                        >
                            <?= esc($fam['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="aza-doc-field">
                <span class="aza-doc-field-label">Tables</span>
                <div class="aza-doc-pill-group" role="group" aria-label="Document table style">
                    <?php foreach ($tableStyles as $tId => $tMeta) : ?>
                        <button
                            type="button"
                            class="aza-doc-choice-btn js-table-choice <?= $docCfg['table_style'] === $tId ? 'is-active' : '' ?>"
                            data-table-style="<?= esc($tId, 'attr') ?>"
                        >
                            <?= esc($tMeta['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="aza-doc-field">
                <label class="aza-doc-field-label" for="input_doc_font">Text Font</label>
                <select name="document_font" id="input_doc_font" class="form-control input-sm">
                    <?php foreach ($fonts as $fId => $fMeta) : ?>
                        <option value="<?= esc($fId, 'attr') ?>" data-stack="<?= esc($fMeta['stack'], 'attr') ?>" <?= $docCfg['font'] === $fId ? 'selected' : '' ?>>
                            <?= esc($fMeta['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="aza-doc-field">
                <span class="aza-doc-field-label">Colors</span>
                <div class="aza-doc-color-row">
                    <label class="aza-doc-color-chip">
                        <input type="color" name="document_primary_color" id="input_doc_primary" value="<?= esc($docCfg['primary_color'], 'attr') ?>">
                        <span>Primary</span>
                    </label>
                    <label class="aza-doc-color-chip">
                        <input type="color" name="document_secondary_color" id="input_doc_secondary" value="<?= esc($docCfg['secondary_color'], 'attr') ?>">
                        <span>Secondary</span>
                    </label>
                    <button type="button" class="btn btn-default btn-xs" id="btn_reset_doc_colors">Reset</button>
                </div>
            </div>

            <div class="aza-doc-field">
                <label class="aza-doc-field-label" for="input_doc_tagline">Company Tagline</label>
                <input
                    type="text"
                    name="document_tagline"
                    id="input_doc_tagline"
                    class="form-control input-sm"
                    maxlength="120"
                    placeholder="e.g. Global Business Solutions"
                    value="<?= esc($docCfg['tagline'], 'attr') ?>"
                >
            </div>

            <div class="aza-doc-field">
                <label class="aza-doc-field-label" for="input_doc_footer">Footer</label>
                <textarea
                    name="document_footer"
                    id="input_doc_footer"
                    class="form-control input-sm"
                    rows="2"
                    placeholder="Leave empty to auto-show Phone | Email | Website | TIN"
                ><?= esc($docCfg['footer']) ?></textarea>
            </div>

            <div class="aza-doc-field">
                <label class="aza-doc-field-label" for="input_doc_paper">Paper Format</label>
                <select name="document_paper_format" id="input_doc_paper" class="form-control input-sm">
                    <?php foreach ($paperFormats as $pId => $pMeta) : ?>
                        <option value="<?= esc($pId, 'attr') ?>" <?= $docCfg['paper_format'] === $pId ? 'selected' : '' ?>>
                            <?= esc($pMeta['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="aza-doc-field">
                <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:500; cursor:pointer;">
                    <input type="checkbox" name="document_show_qr" id="input_doc_qr" value="1" <?= ! empty($docCfg['show_qr']) ? 'checked' : '' ?>>
                    Show verification QR Code on invoices &amp; quotes
                </label>
            </div>

            <div style="padding-top:6px;">
                <button type="submit" class="btn btn-primary btn-sm">Save Document Layout</button>
            </div>
        <?= form_close() ?>
    </div>

    <div class="aza-doc-preview-shell">
        <div class="aza-doc-preview-bar">
            <strong style="font-size:13px; color:#111827;">Live Document Preview</strong>
            <span class="aza-doc-preview-caption" id="preview_layout_summary">
                <?= esc($docCfg['family_name'] . ' Layout · ' . ucfirst($docCfg['table_style']) . ' Tables') ?>
            </span>
        </div>

        <div id="aza-doc-live-preview-stage">
            <?= view('partial/doc_templates/document', [
                'doc'               => $sampleInvoiceDoc,
                'isTemplatePreview' => true,
            ], ['saveData' => false]) ?>
        </div>

        <div id="aza-doc-layout-templates" style="display:none;" aria-hidden="true">
            <?php foreach ($primaryOdoo as $famId) : ?>
                <template data-layout-template="<?= esc($famId, 'attr') ?>">
                    <?= view('partial/doc_templates/document', [
                        'doc'               => $sampleInvoiceDoc,
                        'documentFamily'    => $famId,
                        'isTemplatePreview' => true,
                    ], ['saveData' => false]) ?>
                </template>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    (function () {
        const studio = document.getElementById('aza-doc-layout-studio');
        if (!studio) {
            return;
        }

        const previewStage = document.getElementById('aza-doc-live-preview-stage');
        let docArticle = previewStage ? previewStage.querySelector('.aza-document') : null;
        const familyInput = document.getElementById('input_doc_family');
        const tableInput = document.getElementById('input_doc_table_style');
        const fontSelect = document.getElementById('input_doc_font');
        const primaryInput = document.getElementById('input_doc_primary');
        const secondaryInput = document.getElementById('input_doc_secondary');
        const taglineInput = document.getElementById('input_doc_tagline');
        const footerInput = document.getElementById('input_doc_footer');
        const qrInput = document.getElementById('input_doc_qr');
        const resetBtn = document.getElementById('btn_reset_doc_colors');
        const summaryLabel = document.getElementById('preview_layout_summary');
        let currentRenderedFamily = familyInput ? familyInput.value : 'classic_ledger';

        const swapPreviewLayout = (familyKey) => {
            if (!previewStage || !familyKey || familyKey === currentRenderedFamily) {
                return;
            }
            const tpl = studio.querySelector(`#aza-doc-layout-templates template[data-layout-template="${familyKey}"]`);
            if (!tpl) {
                return;
            }
            previewStage.innerHTML = '';
            previewStage.appendChild(tpl.content.cloneNode(true));
            docArticle = previewStage.querySelector('.aza-document');
            currentRenderedFamily = familyKey;
        };

        const buildHeaderSvg = (layout, p, s) => {
            if (layout === 'bubble') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 180" preserveAspectRatio="none"><circle cx="670" cy="-95" r="245" fill="${p}" fill-opacity="0.11"/><circle cx="760" cy="40" r="110" fill="${s}" fill-opacity="0.09"/></svg>`;
            }
            if (layout === 'wave') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 170" preserveAspectRatio="none"><path d="M0,0 L800,0 L800,122 C630,170 430,85 215,126 C110,145 45,138 0,124 Z" fill="${p}" fill-opacity="0.11"/><path d="M0,0 L800,0 L800,98 C620,140 430,72 215,112 C110,130 45,122 0,110 Z" fill="${s}" fill-opacity="0.07"/></svg>`;
            }
            if (layout === 'folder') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 155" preserveAspectRatio="none"><polygon points="0,0 800,0 800,48 390,48 345,135 0,135" fill="${p}" fill-opacity="0.11"/></svg>`;
            }
            if (layout === 'center') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 140" preserveAspectRatio="none"><rect x="0" y="0" width="800" height="140" fill="${p}" fill-opacity="0.08"/></svg>`;
            }
            if (layout === 'dual') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 145" preserveAspectRatio="none"><polygon points="0,0 530,0 265,68 0,98" fill="${p}" fill-opacity="0.14"/><polygon points="290,0 800,0 800,82 520,42" fill="${s}" fill-opacity="0.10"/></svg>`;
            }
            if (layout === 'lines') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 145" preserveAspectRatio="none"><path d="M-20,25 C190,115 410,-15 820,80" fill="none" stroke="${p}" stroke-opacity="0.18" stroke-width="1.4"/><path d="M-20,48 C210,132 420,5 820,98" fill="none" stroke="${s}" stroke-opacity="0.18" stroke-width="1.1"/><path d="M-20,70 C230,148 440,26 820,114" fill="none" stroke="${p}" stroke-opacity="0.14" stroke-width="1"/></svg>`;
            }
            return '';
        };

        const buildFooterSvg = (layout, p, s) => {
            if (layout === 'bubble') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 110" preserveAspectRatio="none"><circle cx="95" cy="145" r="145" fill="${p}" fill-opacity="0.12"/></svg>`;
            }
            if (layout === 'wave') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 95" preserveAspectRatio="none"><path d="M0,44 C200,4 460,82 800,18 L800,95 L0,95 Z" fill="${p}" fill-opacity="0.11"/></svg>`;
            }
            if (layout === 'dual') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 80" preserveAspectRatio="none"><polygon points="0,80 350,80 0,38" fill="${s}" fill-opacity="0.12"/><polygon points="330,80 800,80 800,12" fill="${p}" fill-opacity="0.13"/></svg>`;
            }
            if (layout === 'lines') {
                return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 85" preserveAspectRatio="none"><path d="M-20,62 C210,12 480,74 820,18" fill="none" stroke="${p}" stroke-opacity="0.18" stroke-width="1.2"/><path d="M-20,76 C220,26 490,88 820,34" fill="none" stroke="${s}" stroke-opacity="0.16" stroke-width="1"/></svg>`;
            }
            return '';
        };

        const hexToRgbTuple = (hex) => {
            const clean = hex.replace('#', '');
            if (clean.length !== 6) {
                return [82, 159, 175];
            }
            return [parseInt(clean.slice(0, 2), 16), parseInt(clean.slice(2, 4), 16), parseInt(clean.slice(4, 6), 16)];
        };

        const syncPreview = () => {
            if (!docArticle) {
                return;
            }
            const activeLayoutBtn = studio.querySelector('.js-layout-choice.is-active');
            const activeTableBtn = studio.querySelector('.js-table-choice.is-active');
            const odooLayout = activeLayoutBtn ? activeLayoutBtn.getAttribute('data-odoo-layout') : 'light';
            const layoutName = activeLayoutBtn ? activeLayoutBtn.textContent.trim() : 'Light';
            const tableStyle = tableInput.value || 'light';
            const tableName = activeTableBtn ? activeTableBtn.textContent.trim() : 'Light';
            const pHex = primaryInput.value || '#529faf';
            const sHex = secondaryInput.value || '#2dc2d2';
            const [r, g, b] = hexToRgbTuple(pHex);

            const familyKey = familyInput ? (familyInput.value || 'classic_ledger') : 'classic_ledger';
            const [sr, sg, sb] = hexToRgbTuple(sHex);

            docArticle.className = docArticle.className
                .replace(/\baza-document--[a-z0-9_-]+/g, '')
                .replace(/\baza-doc-layout-[a-z0-9_-]+/g, '')
                .replace(/\baza-doc-table-[a-z0-9_-]+/g, '')
                .trim() + ` aza-document--${familyKey} aza-document--preview aza-doc-layout-${odooLayout} aza-doc-table-${tableStyle}`;
            docArticle.setAttribute('data-layout', odooLayout);
            docArticle.setAttribute('data-table-style', tableStyle);
            docArticle.style.setProperty('--doc-primary', pHex);
            docArticle.style.setProperty('--doc-secondary', sHex);
            docArticle.style.setProperty('--doc-primary-soft', `rgba(${r}, ${g}, ${b}, 0.09)`);
            docArticle.style.setProperty('--doc-primary-tint', `rgba(${r}, ${g}, ${b}, 0.045)`);
            docArticle.style.setProperty('--doc-secondary-soft', `rgba(${sr}, ${sg}, ${sb}, 0.12)`);

            const opt = fontSelect.options[fontSelect.selectedIndex];
            if (opt && opt.getAttribute('data-stack')) {
                docArticle.style.setProperty('--doc-font', opt.getAttribute('data-stack'));
            }

            const headerEl = docArticle.querySelector('.report-letterhead');
            const footerEl = docArticle.querySelector('.report-footer');
            if (headerEl) {
                const hSvg = buildHeaderSvg(odooLayout, pHex, sHex);
                headerEl.style.setProperty('background-image', hSvg ? `url('data:image/svg+xml;utf8,${encodeURIComponent(hSvg)}')` : 'none', 'important');
            }
            if (footerEl) {
                const fSvg = buildFooterSvg(odooLayout, pHex, sHex);
                footerEl.style.setProperty('background-image', fSvg ? `url('data:image/svg+xml;utf8,${encodeURIComponent(fSvg)}')` : 'none', 'important');
                const ft = footerEl.querySelector('.report-footer-text');
                if (ft && footerInput.value.trim() !== '') {
                    ft.textContent = footerInput.value.trim();
                }
            }

            const qrEl = docArticle.querySelector('.report-qr-block');
            if (qrEl) {
                qrEl.style.display = qrInput.checked ? 'inline-flex' : 'none';
            }

            let tagEl = docArticle.querySelector('.report-tagline');
            const tagText = taglineInput.value.trim();
            if (tagText !== '') {
                if (!tagEl) {
                    const comp = docArticle.querySelector('.report-company-name');
                    if (comp) {
                        tagEl = document.createElement('div');
                        tagEl.className = 'report-tagline';
                        comp.insertAdjacentElement('afterend', tagEl);
                    }
                }
                if (tagEl) {
                    tagEl.textContent = tagText;
                    tagEl.style.display = 'block';
                }
            } else if (tagEl) {
                tagEl.style.display = 'none';
            }

            if (summaryLabel) {
                summaryLabel.textContent = `${layoutName} Layout · ${tableName} Tables`;
            }
        };

        studio.querySelectorAll('.js-layout-choice').forEach((btn) => {
            btn.addEventListener('click', () => {
                studio.querySelectorAll('.js-layout-choice').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                const selectedFamily = btn.getAttribute('data-family') || 'classic_ledger';
                familyInput.value = selectedFamily;
                swapPreviewLayout(selectedFamily);
                syncPreview();
            });
        });

        studio.querySelectorAll('.js-table-choice').forEach((btn) => {
            btn.addEventListener('click', () => {
                studio.querySelectorAll('.js-table-choice').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                tableInput.value = btn.getAttribute('data-table-style') || 'light';
                syncPreview();
            });
        });

        [fontSelect, primaryInput, secondaryInput, taglineInput, footerInput, qrInput].forEach((el) => {
            if (el) {
                el.addEventListener('input', syncPreview);
                el.addEventListener('change', syncPreview);
            }
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                primaryInput.value = '#529faf';
                secondaryInput.value = '#2dc2d2';
                syncPreview();
            });
        }

        syncPreview();
    })();
</script>

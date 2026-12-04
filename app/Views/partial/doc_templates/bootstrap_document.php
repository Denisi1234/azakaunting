<?php
use App\Libraries\AzaIcons;
use App\Libraries\DocumentTemplateHelper;

$docCfg       = DocumentTemplateHelper::getDocumentConfig($docLayoutOverrides ?? []);
$pdfUrlValue  = trim((string) ($pdfUrl ?? ''));
$fallbackPrint = ! empty($usePrintDoc) ? 'if(typeof printdoc===\'function\'){printdoc();}else{window.print();}' : 'window.print();';
$printOnclick = $pdfUrlValue !== '' ? 'azaPrintDocumentPdf(this)' : $fallbackPrint;
$backUrl      = (string) ($backUrl ?? site_url('sales/orders'));
$backLabel    = (string) ($backLabel ?? 'Orders');
$docNumber    = (string) ($doc['number'] ?? ($doc['title'] ?? 'Document'));
$statusText   = trim((string) ($doc['status'] ?? 'ISSUED'));
$statusTone   = match (strtolower((string) ($doc['status_tone'] ?? 'info'))) {
    'success' => 'is-success',
    'warning' => 'is-warning',
    'danger'  => 'is-danger',
    default   => 'is-info',
};
$heroValue = trim((string) ($doc['hero_value'] ?? ''));
?>
<?= DocumentTemplateHelper::renderStyleTag() ?>
<?php if (empty($hideDocumentToolbar)): ?>
    <div class="aza-acc-cp aza-doc-cp print_hide" id="control_buttons">
        <div class="aza-acc-cp-left aza-doc-cp-left">
            <a href="<?= esc($backUrl, 'attr') ?>" class="btn btn-default btn-sm">
                <?= AzaIcons::ui('arrow-left', 14) ?> <?= esc($backLabel) ?>
            </a>
            <h1 class="aza-acc-title aza-doc-cp-title"><?= esc($docNumber) ?></h1>
            <?php if ($statusText !== ''): ?>
                <span class="aza-pill <?= esc($statusTone, 'attr') ?>"><?= esc(ucwords(strtolower($statusText))) ?></span>
            <?php endif; ?>
        </div>
        <div class="aza-acc-cp-right aza-doc-cp-right">
            <button type="button" class="btn btn-primary btn-sm" id="show_print_button" onclick="<?= $printOnclick ?>">
                <?= AzaIcons::ui('printer', 14) ?> <?= lang('Common.print') ?>
            </button>
            <?= $actionsHtml ?? '' ?>
        </div>
    </div>

    <div class="aza-doc-portal-wrap">
        <div class="aza-doc-portal-grid">
            <aside class="aza-doc-sidebar print_hide">
                <?php if ($heroValue !== ''): ?>
                    <div class="aza-doc-sidebar-hero">
                        <div>
                            <div style="font-size:11px; color:var(--aza-ink-muted, #6b7280); text-transform:uppercase; letter-spacing:0.04em;">
                                <?= esc((string) ($doc['hero_label'] ?? 'TOTAL')) ?>
                            </div>
                            <div class="aza-doc-sidebar-amount"><?= esc($heroValue) ?></div>
                        </div>
                        <span class="aza-pill <?= esc($statusTone, 'attr') ?>"><?= esc(ucwords(strtolower($statusText))) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (! empty($sidebarActionsHtml)): ?>
                    <div class="aza-doc-sidebar-actions">
                        <?= $sidebarActionsHtml ?>
                    </div>
                <?php endif; ?>

                <div class="aza-doc-sidebar-meta">
                    <div class="aza-doc-sidebar-row">
                        <span class="aza-doc-sidebar-label">Document</span>
                        <span class="aza-doc-sidebar-val"><?= esc($docNumber) ?></span>
                    </div>
                    <?php if (! empty($doc['date'])): ?>
                        <div class="aza-doc-sidebar-row">
                            <span class="aza-doc-sidebar-label"><?= esc((string) ($doc['date_label'] ?? 'Date')) ?></span>
                            <span class="aza-doc-sidebar-val"><?= esc((string) $doc['date']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($doc['valid_until'])): ?>
                        <div class="aza-doc-sidebar-row">
                            <span class="aza-doc-sidebar-label"><?= esc((string) ($doc['due_label'] ?? 'Due')) ?></span>
                            <span class="aza-doc-sidebar-val"><?= esc((string) $doc['valid_until']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="aza-doc-sidebar-row">
                        <span class="aza-doc-sidebar-label">Template</span>
                        <span class="aza-doc-sidebar-val">
                            <?= esc($docCfg['family_name'] . ' / ' . ucfirst($docCfg['table_style'])) ?>
                        </span>
                    </div>
                    <div style="padding-top:4px;">
                        <a href="<?= site_url('config?tab=document_templates#document_templates_tab') ?>" style="font-size:12px; color:var(--aza-teal, #017e84); text-decoration:none; font-weight:500;">
                            Configure Document Layout &rarr;
                        </a>
                    </div>
                </div>
            </aside>

            <div class="aza-doc-paper-stage">
                <?= view('partial/doc_templates/document', ['doc' => $doc, 'tableId' => $tableId ?? null], ['saveData' => false]) ?>
            </div>
        </div>
    </div>
    <?php if ($pdfUrlValue !== ''): ?>
        <script type="text/javascript">
            function azaPrintDocumentPdf(button) {
                const pdfUrl = <?= json_encode($pdfUrlValue, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                const runFallback = () => { <?= $fallbackPrint ?> };
                const originalHtml = button ? button.innerHTML : '';

                if (button) {
                    button.disabled = true;
                }

                fetch(pdfUrl, { credentials: 'same-origin' })
                    .then((response) => {
                        const contentType = response.headers.get('content-type') || '';
                        if (!response.ok || !contentType.toLowerCase().includes('pdf')) {
                            throw new Error('PDF response unavailable');
                        }
                        return response.blob();
                    })
                    .then((blob) => {
                        const blobUrl = URL.createObjectURL(blob);
                        let frame = document.getElementById('aza_pdf_print_frame');
                        if (frame) {
                            frame.remove();
                        }
                        frame = document.createElement('iframe');
                        frame.id = 'aza_pdf_print_frame';
                        frame.style.position = 'fixed';
                        frame.style.right = '0';
                        frame.style.bottom = '0';
                        frame.style.width = '0';
                        frame.style.height = '0';
                        frame.style.border = '0';
                        frame.onload = () => {
                            try {
                                frame.contentWindow.focus();
                                frame.contentWindow.print();
                            } catch (e) {
                                window.open(blobUrl, '_blank');
                            }
                            setTimeout(() => {
                                URL.revokeObjectURL(blobUrl);
                            }, 60000);
                        };
                        frame.src = blobUrl;
                        document.body.appendChild(frame);
                    })
                    .catch(() => {
                        runFallback();
                    })
                    .finally(() => {
                        if (button) {
                            button.disabled = false;
                            button.innerHTML = originalHtml;
                        }
                    });
            }
        </script>
    <?php endif; ?>
<?php else: ?>
    <?= view('partial/doc_templates/document', [
        'doc'                => $doc,
        'tableId'            => $tableId ?? null,
        'isTemplatePreview'  => $isTemplatePreview ?? false,
        'documentFamily'     => $documentFamily ?? null,
        'documentTableStyle' => $documentTableStyle ?? null,
        'docLayoutOverrides' => $docLayoutOverrides ?? [],
    ], ['saveData' => false]) ?>
<?php endif; ?>

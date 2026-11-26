<?php

use App\Libraries\EnterpriseDocumentBuilder;

if (isset($error_message)) {
    echo '<div style="color:#a94442; padding:12px; border:1px solid #ebccd1; background:#f2dede;">' . esc($error_message) . '</div>';

    return;
}

$doc = EnterpriseDocumentBuilder::fromSale('delivery_note', get_defined_vars(), $config ?? null);
echo view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);

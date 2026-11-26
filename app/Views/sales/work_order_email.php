<?php

use App\Libraries\EnterpriseDocumentBuilder;

if (isset($error_message)) {
    echo '<div style="color:#991b1b; padding:12px; border:1px solid #fecaca; background:#fef2f2;">' . esc($error_message) . '</div>';

    return;
}

$doc = EnterpriseDocumentBuilder::fromSale('work_order', get_defined_vars(), $config ?? null);
echo view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);

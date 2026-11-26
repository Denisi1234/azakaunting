<?php

use App\Libraries\EnterpriseDocumentBuilder;

/** @var object $order */
/** @var array $items */
$doc = EnterpriseDocumentBuilder::fromPurchaseOrder($order, $items ?? []);
echo view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);

<?php

use App\Libraries\EnterpriseDocumentBuilder;

/** @var object $receipt */
$doc = EnterpriseDocumentBuilder::fromPaymentReceipt($receipt);
echo view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);

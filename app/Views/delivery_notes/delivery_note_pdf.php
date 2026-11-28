<?php

use App\Libraries\EnterpriseDocumentBuilder;

/** @var object $deliveryNote */
$doc = EnterpriseDocumentBuilder::fromDeliveryNote($deliveryNote);
echo view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);

<?php

use App\Libraries\EnterpriseDocumentBuilder;

/** @var object $note */
/** @var array $items */
$doc = EnterpriseDocumentBuilder::fromCreditNote($note, $items ?? []);
echo view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);

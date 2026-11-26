<?php

use App\Libraries\EnterpriseDocumentBuilder;

/** @var object $debitNote */
$doc = EnterpriseDocumentBuilder::fromDebitNote($debitNote);
echo view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);

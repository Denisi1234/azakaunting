<?php

namespace App\Libraries;

use Config\OSPOS;
use Throwable;

class EnterpriseDocumentBuilder
{
    private const CURRENCY_WORDS = [
        'USD' => ['Dollar', 'Dollars', 'Cent', 'Cents'],
        'EUR' => ['Euro', 'Euros', 'Cent', 'Cents'],
        'GBP' => ['Pound', 'Pounds', 'Penny', 'Pence'],
        'TZS' => ['Tanzanian Shilling', 'Tanzanian Shillings', 'Cent', 'Cents'],
        'KES' => ['Kenyan Shilling', 'Kenyan Shillings', 'Cent', 'Cents'],
        'UGX' => ['Ugandan Shilling', 'Ugandan Shillings', 'Cent', 'Cents'],
        'AED' => ['Dirham', 'Dirhams', 'Fils', 'Fils'],
        'SAR' => ['Riyal', 'Riyals', 'Halala', 'Halalas'],
        'ZAR' => ['Rand', 'Rand', 'Cent', 'Cents'],
        'INR' => ['Rupee', 'Rupees', 'Paisa', 'Paise'],
        'CAD' => ['Canadian Dollar', 'Canadian Dollars', 'Cent', 'Cents'],
        'AUD' => ['Australian Dollar', 'Australian Dollars', 'Cent', 'Cents'],
    ];

    public static function settings(?array $override = null): array
    {
        if ($override !== null && $override !== []) {
            return $override;
        }

        try {
            $ospos = config(OSPOS::class);
            if ($ospos !== null && is_array($ospos->settings)) {
                return $ospos->settings;
            }
        } catch (Throwable) {
        }

        return [];
    }

    public static function fromSale(string $docKind, array $vars, ?array $settings = null): array
    {
        $cfg          = self::settings($settings ?? (is_array($vars['config'] ?? null) ? $vars['config'] : null));
        $currencyObj  = $vars['currency'] ?? null;
        $currencyCode = is_object($currencyObj) && ! empty($currencyObj->currency_code)
            ? strtoupper((string) $currencyObj->currency_code)
            : strtoupper((string) ($cfg['currency_code'] ?? 'USD'));
        $currencySymbol = is_object($currencyObj) && ! empty($currencyObj->currency_symbol)
            ? (string) $currencyObj->currency_symbol
            : (string) ($cfg['currency_symbol'] ?? '$');

        $isQuote        = $docKind === 'quote';
        $isTaxInvoice   = $docKind === 'tax_invoice';
        $isDeliveryNote = $docKind === 'delivery_note';
        $isWorkOrder    = $docKind === 'work_order';
        $printPrices    = $isWorkOrder ? (bool) ($vars['print_price_info'] ?? true) : ! $isDeliveryNote;
        $includeHsn     = ! empty($vars['include_hsn']);

        $cart        = is_array($vars['cart'] ?? null) ? $vars['cart'] : [];
        $docItems    = [];
        $hasDiscount = false;
        $hasSku      = false;

        $taxes        = is_array($vars['taxes'] ?? null) ? $vars['taxes'] : [];
        $hasLineTaxes = $taxes !== [];
        $defaultTaxLb = '-';
        if ($taxes !== []) {
            $firstTax = reset($taxes);
            if (is_array($firstTax)) {
                $rateVal      = (float) ($firstTax['tax_rate'] ?? 0);
                $groupName    = trim((string) ($firstTax['tax_group'] ?? ($firstTax['name'] ?? 'Tax')));
                $defaultTaxLb = self::normalizeTaxLabel($groupName, $rateVal);
            }
        }

        foreach ($cart as $item) {
            if (! is_array($item)) {
                continue;
            }
            if (isset($item['print_option']) && defined('PRINT_YES') && (int) $item['print_option'] !== PRINT_YES) {
                continue;
            }
            $sku = trim((string) ($item['item_number'] ?? ''));
            if ($sku !== '') {
                $hasSku = true;
            }
            $discVal = (float) ($item['discount'] ?? 0);
            if ($discVal > 0.0) {
                $hasDiscount = true;
            }
            $discText = '-';
            if ($discVal > 0.0) {
                $isFixed  = defined('FIXED') && ($item['discount_type'] ?? null) === FIXED;
                $discText = $isFixed ? self::fmtMoney($discVal) : self::fmtNumber($discVal, 2) . '%';
            }
            $metaParts = [];
            if ($includeHsn && ! empty($item['hsn_code'])) {
                $metaParts[] = 'HSN: ' . (string) $item['hsn_code'];
            }
            if (! empty($item['is_serialized']) && ! empty($item['serialnumber'])) {
                $metaParts[] = 'S/N: ' . (string) $item['serialnumber'];
            }

            $itemName = trim((string) ($item['name'] ?? '') . ' ' . (string) ($item['attribute_values'] ?? ''));
            $lineAmt  = (float) ($item['discounted_total'] ?? ($item['total'] ?? ((float) ($item['price'] ?? 0) * (float) ($item['quantity'] ?? 1))));
            $lineTax  = trim((string) ($item['tax_label'] ?? ''));
            if ($lineTax === '' && $hasLineTaxes) {
                $lineTax = $defaultTaxLb;
            }

            $docItems[] = [
                'sku'           => $sku,
                'name'          => $itemName !== '' ? $itemName : (string) ($item['description'] ?? 'Item'),
                'description'   => trim((string) ($item['description'] ?? '')),
                'meta'          => implode(' | ', $metaParts),
                'qty'           => self::fmtQty((float) ($item['quantity'] ?? 1)),
                'ordered_qty'   => self::fmtQty((float) ($item['quantity'] ?? 1)),
                'delivered_qty' => self::fmtQty((float) ($item['quantity'] ?? 1)),
                'remaining_qty' => self::fmtQty(0.0),
                'price'         => $printPrices ? self::fmtMoney((float) ($item['price'] ?? 0)) : '-',
                'discount'      => $discText,
                'tax'           => $lineTax !== '' ? $lineTax : '-',
                'total'         => $printPrices ? self::fmtMoney($lineAmt) : '-',
            ];
        }

        $subtotal  = (float) ($vars['subtotal'] ?? ($vars['tax_exclusive_subtotal'] ?? 0));
        $total     = (float) ($vars['total'] ?? 0);
        $payments  = is_array($vars['payments'] ?? null) ? $vars['payments'] : [];
        $paidTotal = 0.0;

        foreach ($payments as $payment) {
            if (is_array($payment)) {
                $paymentType = strtolower(trim((string) ($payment['payment_type'] ?? '')));
                if (str_contains($paymentType, 'due') || (int) ($payment['cash_adjustment'] ?? 0) !== 0) {
                    continue;
                }
                $paidTotal += (float) ($payment['payment_amount'] ?? 0) - (float) ($payment['cash_refund'] ?? 0);
            }
        }

        $balanceDue = max(0.0, round($total - $paidTotal, 2));
        $docTotals  = [];

        if ($printPrices) {
            $docTotals[] = ['label' => 'Untaxed Amount', 'value' => self::fmtMoney($subtotal), 'is_grand' => false, 'tone' => null];
            $discountTot = (float) ($vars['discount'] ?? 0);
            if ($discountTot > 0.0) {
                $docTotals[] = ['label' => 'Discount', 'value' => '-' . self::fmtMoney($discountTot), 'is_grand' => false, 'tone' => null];
            }

            $mergedTaxes = [];

            foreach ($taxes as $taxKey => $taxEntry) {
                if (is_array($taxEntry)) {
                    $rateVal   = (float) ($taxEntry['tax_rate'] ?? 0);
                    $rawGroup  = (string) ($taxEntry['tax_group'] ?? ($taxEntry['name'] ?? 'VAT'));
                    $taxLabel  = self::normalizeTaxLabel($rawGroup, $rateVal);
                    $taxAmount = (float) ($taxEntry['sale_tax_amount'] ?? $taxEntry['tax_amount'] ?? $taxEntry['amount'] ?? 0);
                } else {
                    $taxLabel  = self::normalizeTaxLabel(is_string($taxKey) ? $taxKey : 'VAT', 0.0);
                    $taxAmount = (float) $taxEntry;
                }
                $labelKey               = $taxLabel !== '' ? $taxLabel : 'VAT';
                $mergedTaxes[$labelKey] = ($mergedTaxes[$labelKey] ?? 0.0) + $taxAmount;
            }

            foreach ($mergedTaxes as $taxLabel => $taxAmount) {
                $docTotals[] = ['label' => $taxLabel, 'value' => self::fmtMoney($taxAmount), 'is_grand' => false, 'tone' => null];
            }
            $docTotals[] = ['label' => 'Total', 'value' => self::fmtMoney($total), 'is_primary' => true, 'is_grand' => $isQuote, 'tone' => 'primary'];

            if (! $isQuote && ! $isDeliveryNote) {
                if ($payments !== []) {
                    foreach ($payments as $payment) {
                        $payType = strtolower(trim((string) ($payment['payment_type'] ?? '')));
                        if (str_contains($payType, 'due')) {
                            continue;
                        }
                        $parts       = explode(':', (string) ($payment['payment_type'] ?? 'Payment'));
                        $payTimeRaw  = (string) ($payment['payment_time'] ?? '');
                        $payDateStr  = $payTimeRaw !== '' ? date('d/m/Y', strtotime($payTimeRaw) ?: time()) : '';
                        $paidLabel   = $payDateStr !== '' ? 'Paid on ' . $payDateStr : 'Paid (' . trim($parts[0]) . ')';
                        $docTotals[] = ['label' => $paidLabel, 'value' => self::fmtMoney((float) ($payment['payment_amount'] ?? 0)), 'is_paid' => true, 'is_grand' => false, 'tone' => 'success'];
                    }
                }
                $docTotals[] = [
                    'label'    => 'Amount Due',
                    'value'    => self::fmtMoney($balanceDue),
                    'is_grand' => true,
                    'tone'     => $balanceDue <= 0.009 ? 'success' : 'danger',
                ];
            }
        } else {
            $totalUnits  = array_reduce($cart, static fn (float $sum, $it): float => $sum + (is_array($it) ? (float) ($it['quantity'] ?? 0) : 0.0), 0.0);
            $docTotals[] = ['label' => 'Total Line Items', 'value' => (string) count($docItems), 'is_grand' => false, 'tone' => null];
            $docTotals[] = ['label' => 'Total Dispatched Quantity', 'value' => self::fmtQty($totalUnits), 'is_grand' => true, 'tone' => 'primary'];
        }

        $saleIdNum = (string) ($vars['sale_id_num'] ?? ($vars['sale_id'] ?? ''));
        $titleMap  = [
            'quote'         => ['Quotation', 'Commercial Price Proposal', 'Quote #', (string) ($vars['quote_number'] ?? ('QTN-' . $saleIdNum))],
            'invoice'       => ['Invoice', 'Official Billing Statement', 'Invoice #', (string) ($vars['invoice_number'] ?? ('INV-' . $saleIdNum))],
            'tax_invoice'   => ['Tax Invoice', 'Statutory VAT / Tax Billing Document', 'Tax Invoice #', (string) ($vars['invoice_number'] ?? ('INV-' . $saleIdNum))],
            'delivery_note' => ['Delivery Note', 'Dispatch & Proof of Delivery Document', 'Delivery Note #', (string) ($vars['delivery_note_number'] ?? ('DN-' . $saleIdNum))],
            'work_order'    => ['Work Order', 'Service & Fulfillment Job Sheet', (string) ($vars['work_order_number_label'] ?? 'Work Order #'), (string) ($vars['work_order_number'] ?? ('WO-' . $saleIdNum))],
        ];
        [$title, $subtitle, $numberLabel, $number] = $titleMap[$docKind] ?? $titleMap['invoice'];

        if ($isQuote) {
            $status     = 'OPEN QUOTATION';
            $statusTone = 'info';
        } elseif ($isDeliveryNote) {
            $status     = 'DISPATCHED';
            $statusTone = 'info';
        } elseif ($isWorkOrder) {
            $status     = 'IN PROGRESS';
            $statusTone = 'warning';
        } elseif ($total > 0.0 && $balanceDue <= 0.009) {
            $status     = 'PAID';
            $statusTone = 'success';
        } elseif ($paidTotal > 0.0) {
            $status     = 'PARTIALLY PAID';
            $statusTone = 'warning';
        } else {
            $status     = 'PAYMENT DUE';
            $statusTone = 'danger';
        }

        $dateStr    = (string) ($vars['transaction_date'] ?? date('Y-m-d'));
        $validUntil = $isQuote ? (string) ($vars['quote_expiry_date'] ?? '') : '';
        $dueLabel   = $isQuote ? 'Valid Until' : null;

        $metaRows = [
            ['label' => $numberLabel, 'value' => $number],
            ['label' => $isQuote ? 'Quote Date' : ($isDeliveryNote ? 'Dispatch Date' : 'Issue Date'), 'value' => $dateStr],
        ];
        if ($validUntil !== '') {
            $metaRows[] = ['label' => 'Valid Until', 'value' => $validUntil];
        }
        $metaRows[] = ['label' => 'Currency', 'value' => $currencyCode . ' (' . $currencySymbol . ')'];
        if (! empty($vars['quote_reference'])) {
            $metaRows[] = ['label' => 'Reference', 'value' => (string) $vars['quote_reference']];
        }
        if (! empty($vars['salesperson'])) {
            $metaRows[] = ['label' => 'Salesperson', 'value' => (string) $vars['salesperson']];
        }

        $secondaryLines = [];
        if (! empty($vars['quote_reference'])) {
            $secondaryLines[] = ['label' => 'Customer Ref', 'value' => (string) $vars['quote_reference']];
        }
        if (! empty($vars['salesperson'])) {
            $secondaryLines[] = ['label' => 'Account Manager', 'value' => (string) $vars['salesperson']];
        }
        if (! empty($vars['employee'])) {
            $secondaryLines[] = ['label' => 'Issued By', 'value' => (string) $vars['employee']];
        }
        if (! empty($cfg['tax_id'])) {
            $secondaryLines[] = ['label' => 'Supplier TIN / VAT', 'value' => (string) $cfg['tax_id']];
        }
        $secondaryLines[] = ['label' => 'Payment Status', 'value' => $status];

        $paymentDetails = trim((string) ($vars['quote_payment_details'] ?? ($cfg['quote_payment_details'] ?? ($cfg['payment_message'] ?? ''))));
        $terms          = trim((string) ($isQuote
            ? ($vars['quote_terms_and_conditions'] ?? ($cfg['quote_terms_and_conditions'] ?? ($cfg['return_policy'] ?? '')))
            : ($cfg['return_policy'] ?? '')));
        if ($terms === '') {
            $terms = self::defaultTerms($docKind);
        }

        $comments = trim((string) ($vars['comments'] ?? ''));
        if ($comments === '' && ! $isQuote && ! empty($cfg['invoice_default_comments'])) {
            $comments = trim((string) $cfg['invoice_default_comments']);
        }

        $companyAddress = ! empty($vars['company_info'])
            ? self::htmlToPlainLines((string) $vars['company_info'])
            : self::formatCompanyAddress($cfg);
        $partyInfo = ! empty($vars['customer_info'])
            ? self::htmlToPlainLines((string) $vars['customer_info'])
            : 'Walk-in / Counter Customer';

        $barcodeHtml = '';
        if (! empty($vars['barcode'])) {
            $rawBarcode = (string) $vars['barcode'];
            if (str_contains($rawBarcode, '<svg') || str_contains($rawBarcode, '<img')) {
                $barcodeHtml = $rawBarcode;
            } else {
                $barcodeHtml = '<img alt="Barcode" style="max-height:42px;" src="data:image/png;base64,' . esc($rawBarcode) . '">';
            }
        }

        return self::assembleDocument([
            'doc_kind'              => $docKind,
            'title'                 => $title,
            'subtitle'              => $subtitle,
            'number_label'          => $numberLabel,
            'number'                => $number,
            'date_label'            => $isDeliveryNote ? 'Dispatch Date' : 'Issue Date',
            'date'                  => $dateStr,
            'due_label'             => $dueLabel,
            'valid_until'           => $validUntil,
            'status'                => $status,
            'status_tone'           => $statusTone,
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'company_address'       => $companyAddress,
            'party_label'           => $isDeliveryNote ? 'DELIVER TO' : ($isQuote ? 'PREPARED FOR' : 'BILL TO'),
            'party_info'            => $partyInfo,
            'secondary_label'       => $isDeliveryNote ? 'DISPATCH DETAILS' : ($isQuote ? 'PROPOSAL DETAILS' : 'BILLING SUMMARY'),
            'secondary_lines'       => $secondaryLines,
            'meta_rows'             => $metaRows,
            'show_prices'           => $printPrices,
            'show_sku'              => $hasSku,
            'show_discount'         => $printPrices && $hasDiscount,
            'show_tax'              => $printPrices && $hasLineTaxes,
            'show_ribbon'           => ! $isDeliveryNote,
            'payment_communication' => $number,
            'qty_columns'           => $isDeliveryNote ? 'delivery' : 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $printPrices && $total > 0.0 ? self::amountToWords($total, $currencyCode) : '',
            'hero_label'            => $printPrices ? ($isQuote ? 'QUOTED TOTAL' : ($balanceDue > 0.0 ? 'BALANCE DUE' : 'TOTAL PAID')) : 'TOTAL UNITS',
            'hero_value'            => $printPrices ? self::fmtMoney($isQuote ? $total : ($balanceDue > 0.0 ? $balanceDue : $total)) : ($docTotals[1]['value'] ?? '0'),
            'comments'              => $comments,
            'bank_details'          => $paymentDetails !== '' ? $paymentDetails : self::defaultBankDetails($cfg),
            'terms'                 => $terms,
            'barcode_html'          => $barcodeHtml,
            'barcode_label'         => (string) ($vars['sale_id'] ?? $number),
            'signatures'            => self::defaultSignatures($docKind, (string) ($vars['salesperson'] ?? ($vars['employee'] ?? ''))),
        ], $cfg);
    }

    public static function fromPurchaseOrder(object $order, array $items, ?array $settings = null): array
    {
        $cfg          = self::settings($settings);
        $currencyCode = strtoupper((string) ($cfg['currency_code'] ?? 'USD'));
        $docItems     = [];
        $hasDiscount  = false;
        $hasTax       = false;
        $subtotal     = 0.0;

        foreach ($items as $row) {
            $item       = is_array($row) ? $row : (array) $row;
            $orderedQty = (float) ($item['ordered_quantity'] ?? ($item['quantity'] ?? 1));
            $recvQty    = (float) ($item['received_quantity'] ?? 0);
            $unitCost   = (float) ($item['unit_cost'] ?? 0);
            $discVal    = (float) ($item['discount'] ?? 0);
            $taxVal     = (float) ($item['tax'] ?? 0);
            $lineTotal  = (float) ($item['line_total'] ?? ($orderedQty * $unitCost));
            $subtotal += $orderedQty * $unitCost;

            if ($discVal > 0.0) {
                $hasDiscount = true;
            }
            if ($taxVal > 0.0) {
                $hasTax = true;
            }

            $isPct    = defined('PERCENT') ? ((int) ($item['discount_type'] ?? 0) === PERCENT) : false;
            $discText = $discVal > 0.0 ? ($isPct ? self::fmtNumber($discVal, 2) . '%' : self::fmtMoney($discVal)) : '-';

            $docItems[] = [
                'sku'           => (string) ($item['item_number'] ?? ''),
                'name'          => (string) ($item['name'] ?? ($item['item_name'] ?? 'Item')),
                'description'   => trim((string) ($item['description'] ?? '')),
                'meta'          => '',
                'qty'           => self::fmtQty($orderedQty),
                'ordered_qty'   => self::fmtQty($orderedQty),
                'delivered_qty' => self::fmtQty($recvQty),
                'remaining_qty' => self::fmtQty(max(0.0, $orderedQty - $recvQty)),
                'price'         => self::fmtMoney($unitCost),
                'discount'      => $discText,
                'tax'           => self::fmtMoney($taxVal),
                'total'         => self::fmtMoney($lineTotal),
            ];
        }

        $shipping = (float) ($order->shipping_cost ?? 0);
        $customs  = (float) ($order->customs_duty ?? 0);
        $ins      = (float) ($order->insurance_cost ?? 0);
        $handling = (float) ($order->handling_cost ?? 0);
        $landed   = $shipping + $customs + $ins + $handling;
        $discount = (float) ($order->discount ?? 0);
        $tax      = (float) ($order->tax ?? 0);
        $total    = (float) ($order->total ?? $subtotal);

        $docTotals = [
            ['label' => 'Order Subtotal', 'value' => self::fmtMoney($subtotal), 'is_grand' => false, 'tone' => null],
        ];
        if ($discount > 0.0) {
            $isPct       = defined('PERCENT') && (int) ($order->discount_type ?? 0) === PERCENT;
            $docTotals[] = ['label' => 'Order Discount', 'value' => '-' . ($isPct ? self::fmtNumber($discount, 2) . '%' : self::fmtMoney($discount)), 'is_grand' => false, 'tone' => null];
        }
        if ($landed > 0.0) {
            $docTotals[] = ['label' => 'Shipping & Landed Costs', 'value' => self::fmtMoney($landed), 'is_grand' => false, 'tone' => null];
        }
        $docTotals[] = ['label' => 'Total Tax / VAT', 'value' => self::fmtMoney($tax), 'is_grand' => false, 'tone' => null];
        $docTotals[] = ['label' => 'LPO Grand Total', 'value' => self::fmtMoney($total), 'is_grand' => true, 'tone' => 'primary'];

        $supplierName  = trim((string) (($order->company_name ?? '') ?: (($order->first_name ?? '') . ' ' . ($order->last_name ?? ''))));
        $supplierLines = [$supplierName !== '' ? $supplierName : 'Registered Supplier'];
        if (! empty($order->supplier_reference)) {
            $supplierLines[] = 'Vendor Ref: ' . (string) $order->supplier_reference;
        }
        if (! empty($order->email)) {
            $supplierLines[] = 'Email: ' . (string) $order->email;
        }
        if (! empty($order->phone_number)) {
            $supplierLines[] = 'Phone: ' . (string) $order->phone_number;
        }

        $statusRaw = strtolower((string) ($order->status ?? 'draft'));
        $tone      = match ($statusRaw) {
            'approved', 'fully_received', 'closed'                       => 'success',
            'pending_approval', 'partially_received', 'sent_to_supplier' => 'warning',
            'rejected', 'cancelled'                                      => 'danger',
            default                                                      => 'info',
        };

        $creatorName  = trim((string) (($order->creator_first_name ?? '') . ' ' . ($order->creator_last_name ?? '')));
        $approverName = trim((string) (($order->approver_first_name ?? '') . ' ' . ($order->approver_last_name ?? '')));

        $secondaryLines = [
            ['label' => 'Deliver To Warehouse', 'value' => (string) ($order->delivery_location_name ?? ($order->location_name ?? 'Main Warehouse'))],
            ['label' => 'Expected Delivery', 'value' => (string) ($order->expected_date ?? 'As Agreed')],
            ['label' => 'Payment Terms', 'value' => (string) (($order->payment_terms ?? '') ?: 'Net 30 Days')],
            ['label' => 'Revision', 'value' => 'Rev #' . (string) ($order->revision ?? 1)],
        ];
        if (! empty($order->project_name)) {
            $secondaryLines[] = ['label' => 'Project / Cost Center', 'value' => (string) $order->project_name];
        }
        if ($approverName !== '') {
            $secondaryLines[] = ['label' => 'Approved By', 'value' => $approverName];
        }

        $orderNumber = (string) ($order->order_number ?? ('LPO-' . ($order->purchase_order_id ?? '')));
        $metaRows    = [
            ['label' => 'LPO Number', 'value' => $orderNumber],
            ['label' => 'Order Date', 'value' => (string) ($order->order_date ?? date('Y-m-d'))],
            ['label' => 'Delivery Deadline', 'value' => (string) ($order->expected_date ?? 'TBD')],
            ['label' => 'Revision', 'value' => 'v' . (string) ($order->revision ?? 1)],
        ];

        return self::assembleDocument([
            'doc_kind'        => 'purchase_order',
            'title'           => 'LOCAL PURCHASE ORDER (LPO)',
            'subtitle'        => 'Authorized Procurement Commitment',
            'number_label'    => 'LPO #',
            'number'          => $orderNumber,
            'date_label'      => 'Order Date',
            'date'            => (string) ($order->order_date ?? date('Y-m-d')),
            'due_label'       => 'Expected Delivery',
            'valid_until'     => (string) ($order->expected_date ?? ''),
            'status'          => strtoupper(str_replace('_', ' ', $statusRaw)),
            'status_tone'     => $tone,
            'currency_code'   => $currencyCode,
            'party_label'     => 'SUPPLIER / VENDOR',
            'party_info'      => implode("\n", $supplierLines),
            'secondary_label' => 'DELIVERY & PROCUREMENT TERMS',
            'secondary_lines' => $secondaryLines,
            'meta_rows'       => $metaRows,
            'show_prices'     => true,
            'show_sku'        => true,
            'show_discount'   => $hasDiscount,
            'show_tax'        => $hasTax,
            'qty_columns'     => 'lpo',
            'items'           => $docItems,
            'totals'          => $docTotals,
            'amount_in_words' => $total > 0.0 ? self::amountToWords($total, $currencyCode) : '',
            'hero_label'      => 'AUTHORIZED LPO VALUE',
            'hero_value'      => self::fmtMoney($total),
            'comments'        => trim((string) ($order->comment ?? '')),
            'bank_details'    => self::defaultBankDetails($cfg),
            'terms'           => self::defaultTerms('purchase_order'),
            'signatures'      => [
                ['role' => 'Prepared By (Procurement)', 'name' => $creatorName, 'caption' => 'Signature & Date'],
                ['role' => 'Approved By (Authorized Signatory)', 'name' => $approverName, 'caption' => 'Management Approval & Stamp'],
                ['role' => 'Supplier Acceptance', 'name' => $supplierName, 'caption' => 'Sign, Stamp & Return Copy'],
            ],
        ], $cfg);
    }

    public static function fromDeliveryNote(object $deliveryNote, ?array $settings = null): array
    {
        $cfg      = self::settings($settings);
        $docItems = [];
        $rawItems = $deliveryNote->items ?? [];

        if (is_array($rawItems) && $rawItems !== []) {
            foreach ($rawItems as $row) {
                $it         = is_array($row) ? $row : (array) $row;
                $ord        = (float) ($it['ordered_quantity'] ?? ($it['quantity'] ?? 1));
                $del        = (float) ($it['delivered_quantity'] ?? ($it['quantity'] ?? $ord));
                $rem        = max(0.0, (float) ($it['remaining_quantity'] ?? ($ord - $del)));
                $docItems[] = [
                    'sku'           => (string) ($it['item_number'] ?? ($it['sku'] ?? '')),
                    'name'          => (string) ($it['item_name'] ?? ($it['name'] ?? ($it['description'] ?? 'Consignment Item'))),
                    'description'   => trim((string) ($it['description'] ?? '')),
                    'meta'          => ! empty($it['batch_number']) ? 'Batch: ' . $it['batch_number'] : '',
                    'qty'           => self::fmtQty($del),
                    'ordered_qty'   => self::fmtQty($ord),
                    'delivered_qty' => self::fmtQty($del),
                    'remaining_qty' => self::fmtQty($rem),
                    'price'         => '-',
                    'discount'      => '-',
                    'tax'           => '-',
                    'total'         => '-',
                ];
            }
        } else {
            $ord  = (float) ($deliveryNote->ordered_quantity ?? 0);
            $del  = (float) ($deliveryNote->delivered_quantity ?? 0);
            $rem  = (float) ($deliveryNote->remaining_quantity ?? max(0.0, $ord - $del));
            $meta = [];
            if (! empty($deliveryNote->batch_number)) {
                $meta[] = 'Batch #: ' . (string) $deliveryNote->batch_number;
            }
            if (! empty($deliveryNote->serial_numbers)) {
                $meta[] = 'Serial(s): ' . (string) $deliveryNote->serial_numbers;
            }
            $origRef = (string) ($deliveryNote->original_sales_order_number
                ?? $deliveryNote->original_invoice_number
                ?? $deliveryNote->original_quotation_number
                ?? 'Dispatched Consignment');

            $docItems[] = [
                'sku'           => (string) ($deliveryNote->batch_number ?? 'CONS-01'),
                'name'          => 'Goods Delivered Against ' . $origRef,
                'description'   => trim((string) ($deliveryNote->delivery_notes ?? ($deliveryNote->notes ?? ''))),
                'meta'          => implode(' | ', $meta),
                'qty'           => self::fmtQty($del),
                'ordered_qty'   => self::fmtQty($ord),
                'delivered_qty' => self::fmtQty($del),
                'remaining_qty' => self::fmtQty($rem),
                'price'         => '-',
                'discount'      => '-',
                'tax'           => '-',
                'total'         => '-',
            ];
        }

        $partyLines = [];
        if (! empty($deliveryNote->customer_name)) {
            $partyLines[] = (string) $deliveryNote->customer_name;
        }
        if (! empty($deliveryNote->supplier_name)) {
            $partyLines[] = 'Supplier: ' . (string) $deliveryNote->supplier_name;
        }
        if (! empty($deliveryNote->delivery_address)) {
            $partyLines[] = (string) $deliveryNote->delivery_address;
        }

        $origRef   = (string) ($deliveryNote->original_sales_order_number ?? $deliveryNote->original_invoice_number ?? $deliveryNote->original_quotation_number ?? '-');
        $statusRaw = strtolower((string) ($deliveryNote->status ?? 'draft'));
        $tone      = match ($statusRaw) {
            'delivered', 'settled'                                                  => 'success',
            'dispatched', 'in_transit', 'partially_delivered', 'ready_for_dispatch' => 'warning',
            'failed', 'returned'                                                    => 'danger',
            default                                                                 => 'info',
        };

        $secondaryLines = [
            ['label' => 'Source Reference', 'value' => $origRef],
            ['label' => 'Dispatch Warehouse', 'value' => (string) ($deliveryNote->warehouse_name ?? 'Main Warehouse')],
            ['label' => 'Delivery Person / Driver', 'value' => (string) ($deliveryNote->delivery_person_name ?? '-')],
            ['label' => 'Transport / Vehicle', 'value' => (string) ($deliveryNote->transport_details ?? '-')],
            ['label' => 'Expected Delivery', 'value' => (string) ($deliveryNote->expected_delivery_date ?? '-')],
            ['label' => 'Actual Delivery', 'value' => (string) ($deliveryNote->actual_delivery_date ?? 'Pending POD')],
        ];

        $dnNumber = (string) ($deliveryNote->delivery_note_number ?? '');
        $delDate  = self::fmtDate((string) ($deliveryNote->delivery_date ?? date('Y-m-d')));

        return self::assembleDocument([
            'doc_kind'        => 'delivery_note',
            'title'           => 'DELIVERY NOTE',
            'subtitle'        => 'Goods Dispatch & Proof of Delivery (POD)',
            'number_label'    => 'DN #',
            'number'          => $dnNumber,
            'date_label'      => 'Dispatch Date',
            'date'            => $delDate,
            'due_label'       => 'Expected Delivery',
            'valid_until'     => (string) ($deliveryNote->expected_delivery_date ?? ''),
            'status'          => strtoupper(str_replace('_', ' ', $statusRaw)),
            'status_tone'     => $tone,
            'party_label'     => 'DELIVER TO / CONSIGNEE',
            'party_info'      => $partyLines !== [] ? implode("\n", $partyLines) : 'Consignee on File',
            'secondary_label' => 'LOGISTICS & DISPATCH CONTROL',
            'secondary_lines' => $secondaryLines,
            'meta_rows'       => [
                ['label' => 'Delivery Note #', 'value' => $dnNumber],
                ['label' => 'Dispatch Date', 'value' => $delDate],
                ['label' => 'Reference #', 'value' => $origRef],
                ['label' => 'Batch / Lot #', 'value' => (string) (($deliveryNote->batch_number ?? '') ?: '-')],
            ],
            'show_prices'   => false,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'delivery',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Ordered Quantity', 'value' => self::fmtQty((float) ($deliveryNote->ordered_quantity ?? 0)), 'is_grand' => false, 'tone' => null],
                ['label' => 'Delivered Quantity', 'value' => self::fmtQty((float) ($deliveryNote->delivered_quantity ?? 0)), 'is_grand' => true, 'tone' => 'primary'],
                ['label' => 'Remaining / Backorder', 'value' => self::fmtQty((float) ($deliveryNote->remaining_quantity ?? 0)), 'is_grand' => false, 'tone' => ((float) ($deliveryNote->remaining_quantity ?? 0)) > 0 ? 'warning' : 'success'],
            ],
            'hero_label'   => 'DELIVERED QTY',
            'hero_value'   => self::fmtQty((float) ($deliveryNote->delivered_quantity ?? 0)),
            'comments'     => trim((string) ($deliveryNote->delivery_notes ?? ($deliveryNote->notes ?? ''))),
            'bank_details' => '',
            'terms'        => self::defaultTerms('delivery_note'),
            'signatures'   => [
                ['role' => 'Dispatched By (Warehouse)', 'name' => (string) ($deliveryNote->warehouse_name ?? ''), 'caption' => 'Name, Signature & Date'],
                ['role' => 'Carrier / Driver', 'name' => (string) ($deliveryNote->delivery_person_name ?? ''), 'caption' => 'Driver Signature & Vehicle Reg'],
                ['role' => 'Received in Good Condition By', 'name' => (string) ($deliveryNote->receiver_name ?? ''), 'caption' => 'Customer Name, Signature & Stamp'],
            ],
        ], $cfg);
    }

    public static function fromCreditNote(object $note, array $items, ?array $settings = null): array
    {
        $cfg          = self::settings($settings);
        $currencyCode = strtoupper((string) ($cfg['currency_code'] ?? 'USD'));
        $docItems     = [];
        $hasDiscount  = false;
        $hasTax       = false;

        foreach ($items as $row) {
            $item    = is_array($row) ? $row : (array) $row;
            $discVal = (float) ($item['discount'] ?? 0);
            $taxVal  = (float) ($item['tax_amount'] ?? 0);
            if ($discVal > 0.0) {
                $hasDiscount = true;
            }
            if ($taxVal > 0.0) {
                $hasTax = true;
            }
            $isPct    = defined('PERCENT') && (int) ($item['discount_type'] ?? 0) === PERCENT;
            $discText = $discVal > 0.0 ? ($isPct ? self::fmtNumber($discVal, 2) . '%' : self::fmtMoney($discVal)) : '-';

            $docItems[] = [
                'sku'           => (string) ($item['item_number'] ?? ''),
                'name'          => (string) ($item['name'] ?? ($item['item_name'] ?? 'Credited Item')),
                'description'   => trim((string) ($item['description'] ?? '')),
                'meta'          => '',
                'qty'           => self::fmtQty((float) ($item['quantity'] ?? 1)),
                'ordered_qty'   => self::fmtQty((float) ($item['quantity'] ?? 1)),
                'delivered_qty' => self::fmtQty((float) ($item['quantity'] ?? 1)),
                'remaining_qty' => self::fmtQty(0.0),
                'price'         => self::fmtMoney((float) ($item['unit_price'] ?? 0)),
                'discount'      => $discText,
                'tax'           => self::fmtMoney($taxVal),
                'total'         => self::fmtMoney((float) ($item['line_total'] ?? 0)),
            ];
        }

        $total     = (float) ($note->total ?? ($note->total_amount ?? 0));
        $applied   = (float) ($note->applied_amount ?? 0);
        $refunded  = (float) ($note->refunded_amount ?? 0);
        $remaining = (float) ($note->remaining_amount ?? max(0.0, $total - $applied - $refunded));

        $docTotals = [
            ['label' => 'Credit Subtotal', 'value' => self::fmtMoney((float) ($note->subtotal ?? $total)), 'is_grand' => false, 'tone' => null],
            ['label' => 'Tax Adjustment', 'value' => self::fmtMoney((float) ($note->tax_total ?? 0)), 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Credit Value', 'value' => self::fmtMoney($total), 'is_grand' => true, 'tone' => 'primary'],
            ['label' => 'Applied to Invoices', 'value' => self::fmtMoney($applied), 'is_grand' => false, 'tone' => null],
            ['label' => 'Refunded to Customer', 'value' => self::fmtMoney($refunded), 'is_grand' => false, 'tone' => null],
            ['label' => 'Available Credit Balance', 'value' => self::fmtMoney($remaining), 'is_grand' => true, 'tone' => $remaining > 0.0 ? 'info' : 'success'],
        ];

        $statusRaw = strtolower((string) ($note->status ?? 'draft'));
        $tone      = match ($statusRaw) {
            'issued', 'applied', 'settled', 'approved' => 'success',
            'pending_approval', 'draft'                => 'warning',
            'cancelled'                                => 'danger',
            default                                    => 'info',
        };

        $origInvoice = (string) (($note->invoice_number ?? '') ?: (! empty($note->sale_id) ? ('#' . $note->sale_id) : '-'));
        $partyName   = (string) (($note->company_name ?? '') ?: ($note->customer_name ?? 'Customer'));
        $partyLines  = [$partyName];
        if (! empty($note->email)) {
            $partyLines[] = 'Email: ' . (string) $note->email;
        }

        return self::assembleDocument([
            'doc_kind'        => 'credit_note',
            'title'           => 'CREDIT NOTE',
            'subtitle'        => 'Official Tax Credit & Account Adjustment',
            'number_label'    => 'Credit Note #',
            'number'          => (string) ($note->credit_note_number ?? ''),
            'date_label'      => 'Credit Date',
            'date'            => (string) ($note->credit_date ?? date('Y-m-d')),
            'status'          => strtoupper(str_replace('_', ' ', $statusRaw)),
            'status_tone'     => $tone,
            'currency_code'   => $currencyCode,
            'party_label'     => 'CREDITED TO (CUSTOMER)',
            'party_info'      => implode("\n", $partyLines),
            'secondary_label' => 'CREDIT ADJUSTMENT REFERENCE',
            'secondary_lines' => [
                ['label' => 'Original Invoice', 'value' => $origInvoice],
                ['label' => 'Original Sale Date', 'value' => (string) ($note->sale_time ?? '-')],
                ['label' => 'Adjustment Reason', 'value' => (string) ($note->reason ?? '-')],
                ['label' => 'Inventory Restock', 'value' => ! empty($note->restock) ? ('Yes (' . ($note->location_name ?? 'Warehouse') . ')') : 'No'],
            ],
            'meta_rows' => [
                ['label' => 'Credit Note #', 'value' => (string) ($note->credit_note_number ?? '')],
                ['label' => 'Credit Date', 'value' => (string) ($note->credit_date ?? '')],
                ['label' => 'Original Invoice', 'value' => $origInvoice],
                ['label' => 'Currency', 'value' => $currencyCode],
            ],
            'show_prices'     => true,
            'show_sku'        => true,
            'show_discount'   => $hasDiscount,
            'show_tax'        => $hasTax,
            'qty_columns'     => 'single',
            'items'           => $docItems,
            'totals'          => $docTotals,
            'amount_in_words' => $total > 0.0 ? self::amountToWords($total, $currencyCode) : '',
            'hero_label'      => 'TOTAL CREDIT',
            'hero_value'      => self::fmtMoney($total),
            'comments'        => trim((string) ($note->notes ?? '')),
            'bank_details'    => self::defaultBankDetails($cfg),
            'terms'           => self::defaultTerms('credit_note'),
            'signatures'      => self::defaultSignatures('credit_note'),
        ], $cfg);
    }

    public static function fromDebitNote(object $debitNote, ?array $settings = null): array
    {
        $cfg          = self::settings($settings);
        $currencyCode = strtoupper((string) ($cfg['currency_code'] ?? 'USD'));

        $qty        = max(1.0, (float) ($debitNote->quantity ?? 1));
        $unitPrice  = (float) ($debitNote->unit_price ?? 0);
        $charge     = (float) ($debitNote->additional_charge ?? ($qty * $unitPrice));
        $taxAmount  = (float) ($debitNote->tax_amount ?? 0);
        $grandTotal = round($charge + $taxAmount, 2);

        $docItems = [
            [
                'sku'           => (string) ($debitNote->reason_code ?? 'ADJ-01'),
                'name'          => (string) (($debitNote->adjustment_reason ?? '') ?: 'Debit Adjustment / Additional Charge'),
                'description'   => ! empty($debitNote->original_invoice_number) ? ('Adjustment against Invoice ' . $debitNote->original_invoice_number) : '',
                'meta'          => ! empty($debitNote->tax_type) ? ('Tax Treatment: ' . $debitNote->tax_type) : '',
                'qty'           => self::fmtQty($qty),
                'ordered_qty'   => self::fmtQty($qty),
                'delivered_qty' => self::fmtQty($qty),
                'remaining_qty' => self::fmtQty(0.0),
                'price'         => self::fmtMoney($unitPrice > 0.0 ? $unitPrice : $charge),
                'discount'      => '-',
                'tax'           => self::fmtMoney($taxAmount),
                'total'         => self::fmtMoney($grandTotal),
            ],
        ];

        $partyLines = [];
        if (! empty($debitNote->customer_name)) {
            $partyLines[] = (string) $debitNote->customer_name;
        }
        if (! empty($debitNote->supplier_name)) {
            $partyLines[] = 'Supplier: ' . (string) $debitNote->supplier_name;
        }

        $statusRaw = strtolower((string) ($debitNote->status ?? 'draft'));
        $tone      = match ($statusRaw) {
            'approved', 'issued', 'settled' => 'success',
            'pending_approval', 'draft'     => 'warning',
            'cancelled', 'rejected'         => 'danger',
            default                         => 'info',
        };

        $dnNumber = (string) ($debitNote->debit_note_number ?? '');
        $dnDate   = self::fmtDate((string) ($debitNote->debit_note_date ?? date('Y-m-d')));

        return self::assembleDocument([
            'doc_kind'        => 'debit_note',
            'title'           => 'DEBIT NOTE',
            'subtitle'        => 'Official Supplementary Charge & Ledger Adjustment',
            'number_label'    => 'Debit Note #',
            'number'          => $dnNumber,
            'date_label'      => 'Issue Date',
            'date'            => $dnDate,
            'status'          => strtoupper(str_replace('_', ' ', $statusRaw)),
            'status_tone'     => $tone,
            'currency_code'   => $currencyCode,
            'party_label'     => 'DEBITED TO',
            'party_info'      => $partyLines !== [] ? implode("\n", $partyLines) : 'Account Holder',
            'secondary_label' => 'ADJUSTMENT & APPROVAL CONTROL',
            'secondary_lines' => [
                ['label' => 'Original Invoice #', 'value' => (string) (($debitNote->original_invoice_number ?? '') ?: '-')],
                ['label' => 'Reason Code', 'value' => (string) (($debitNote->reason_code ?? '') ?: '-')],
                ['label' => 'Tax Type', 'value' => (string) (($debitNote->tax_type ?? '') ?: 'Standard')],
                ['label' => 'Approved By', 'value' => (string) (($debitNote->approver_name ?? '') ?: 'Pending Approval')],
                ['label' => 'Approval Date', 'value' => (string) (($debitNote->approval_date ?? '') ?: '-')],
            ],
            'meta_rows' => [
                ['label' => 'Debit Note #', 'value' => $dnNumber],
                ['label' => 'Issue Date', 'value' => $dnDate],
                ['label' => 'Original Invoice', 'value' => (string) (($debitNote->original_invoice_number ?? '') ?: '-')],
                ['label' => 'Currency', 'value' => $currencyCode],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => true,
            'qty_columns'   => 'single',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Adjustment Subtotal', 'value' => self::fmtMoney($charge), 'is_grand' => false, 'tone' => null],
                ['label' => 'Tax Amount', 'value' => self::fmtMoney($taxAmount), 'is_grand' => false, 'tone' => null],
                ['label' => 'Total Debit Amount', 'value' => self::fmtMoney($grandTotal), 'is_grand' => true, 'tone' => 'danger'],
            ],
            'amount_in_words' => $grandTotal > 0.0 ? self::amountToWords($grandTotal, $currencyCode) : '',
            'hero_label'      => 'TOTAL DEBIT DUE',
            'hero_value'      => self::fmtMoney($grandTotal),
            'comments'        => trim((string) ($debitNote->approval_details ?? '')),
            'bank_details'    => self::defaultBankDetails($cfg),
            'terms'           => self::defaultTerms('debit_note'),
            'signatures'      => [
                ['role' => 'Prepared By (Accounts)', 'name' => '', 'caption' => 'Signature & Date'],
                ['role' => 'Approved By', 'name' => (string) ($debitNote->approver_name ?? ''), 'caption' => 'Management Approval'],
                ['role' => 'Authorized Stamp', 'name' => '', 'caption' => 'Company Seal & Date'],
            ],
        ], $cfg);
    }

    public static function fromPaymentReceipt(object $receipt, ?array $settings = null): array
    {
        $cfg          = self::settings($settings);
        $currencyCode = strtoupper((string) ($cfg['currency_code'] ?? 'USD'));
        $amount       = (float) ($receipt->payment_amount ?? 0);
        $rcpNumber    = (string) ($receipt->receipt_number ?? '');
        $payDate      = self::fmtDate((string) ($receipt->payment_date ?? date('Y-m-d')));
        $statusRaw    = strtolower((string) ($receipt->status ?? 'confirmed'));
        $tone         = match ($statusRaw) {
            'confirmed', 'posted', 'paid' => 'success',
            'draft'                       => 'warning',
            'reversed', 'refunded'        => 'danger',
            default                       => 'info',
        };

        $docItems = [
            [
                'sku'           => (string) (($receipt->invoice_reference ?? '') ?: 'PMT'),
                'name'          => (string) (($receipt->description ?? '') ?: ('Payment Received Against ' . (($receipt->invoice_reference ?? '') ?: 'Customer Account'))),
                'description'   => 'Payment Method: ' . (string) ($receipt->payment_method ?? 'Payment') . (! empty($receipt->transaction_reference) ? (' | Ref: ' . $receipt->transaction_reference) : ''),
                'meta'          => ! empty($receipt->deposit_account) ? ('Deposited To: ' . $receipt->deposit_account) : '',
                'qty'           => '1',
                'ordered_qty'   => '1',
                'delivered_qty' => '1',
                'remaining_qty' => '0',
                'price'         => self::fmtMoney($amount),
                'discount'      => '-',
                'tax'           => '-',
                'total'         => self::fmtMoney($amount),
            ],
        ];

        return self::assembleDocument([
            'doc_kind'        => 'payment_receipt',
            'title'           => 'OFFICIAL PAYMENT RECEIPT',
            'subtitle'        => 'Acknowledgement of Funds Received',
            'number_label'    => 'Receipt #',
            'number'          => $rcpNumber,
            'date_label'      => 'Payment Date',
            'date'            => $payDate,
            'status'          => strtoupper($statusRaw),
            'status_tone'     => $tone,
            'currency_code'   => $currencyCode,
            'party_label'     => 'RECEIVED WITH THANKS FROM',
            'party_info'      => (string) (($receipt->customer_name ?? '') ?: 'Valued Customer'),
            'secondary_label' => 'SETTLEMENT & TREASURY DETAILS',
            'secondary_lines' => [
                ['label' => 'Payment Method', 'value' => (string) ($receipt->payment_method ?? '-')],
                ['label' => 'Transaction Ref', 'value' => (string) (($receipt->transaction_reference ?? '') ?: '-')],
                ['label' => 'Invoice Reference', 'value' => (string) (($receipt->invoice_reference ?? '') ?: 'On Account')],
                ['label' => 'Deposit Account', 'value' => (string) (($receipt->deposit_account ?? '') ?: 'Main Operating Account')],
                ['label' => 'Received By', 'value' => (string) (($receipt->received_by_name ?? '') ?: 'Cashier / Accounts')],
            ],
            'meta_rows' => [
                ['label' => 'Receipt #', 'value' => $rcpNumber],
                ['label' => 'Payment Date', 'value' => $payDate],
                ['label' => 'Payment Method', 'value' => (string) ($receipt->payment_method ?? '-')],
                ['label' => 'Currency', 'value' => $currencyCode],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'single',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Amount Received', 'value' => self::fmtMoney($amount), 'is_grand' => true, 'tone' => 'success'],
            ],
            'amount_in_words' => $amount > 0.0 ? self::amountToWords($amount, $currencyCode) : '',
            'hero_label'      => 'AMOUNT RECEIVED',
            'hero_value'      => self::fmtMoney($amount),
            'comments'        => trim((string) ($receipt->description ?? '')),
            'bank_details'    => '',
            'terms'           => self::defaultTerms('payment_receipt'),
            'signatures'      => [
                ['role' => 'Received By (Cashier / Accounts)', 'name' => (string) ($receipt->received_by_name ?? ''), 'caption' => 'Authorized Signature & Date'],
                ['role' => 'Official Company Stamp', 'name' => (string) ($cfg['company'] ?? ''), 'caption' => 'Verified Funds Receipt'],
            ],
        ], $cfg);
    }

    public static function fromCommercialDocument(array $doc, ?array $settings = null): array
    {
        $cfg          = self::settings($settings);
        $docType      = (string) ($doc['doc_type'] ?? 'tax_invoice');
        $currencyCode = strtoupper((string) ($doc['currency_code'] ?? ($cfg['currency_code'] ?? 'USD')));
        $isDelivery   = $docType === 'delivery_note';
        $hasDiscount  = (float) ($doc['discount_total'] ?? 0) > 0.0;
        $hasTax       = (float) ($doc['tax_total'] ?? 0) > 0.0;

        $docItems = [];

        foreach ($doc['items'] ?? [] as $line) {
            $qty     = (float) ($line['quantity'] ?? 1);
            $del     = (float) ($line['delivered_quantity'] ?? ($isDelivery ? $qty : 0));
            $rem     = max(0.0, $qty - $del);
            $discPct = (float) ($line['discount_percent'] ?? 0);
            if ($discPct > 0.0) {
                $hasDiscount = true;
            }
            $docItems[] = [
                'sku'           => 'LN-' . str_pad((string) ($line['line_no'] ?? 1), 2, '0', STR_PAD_LEFT),
                'name'          => (string) ($line['description'] ?? 'Item'),
                'description'   => '',
                'meta'          => ! empty($line['tax_rate']) && (float) $line['tax_rate'] > 0 ? ('Tax Rate: ' . self::fmtNumber((float) $line['tax_rate'], 2) . '%') : '',
                'qty'           => self::fmtQty($qty),
                'ordered_qty'   => self::fmtQty($qty),
                'delivered_qty' => self::fmtQty($del),
                'remaining_qty' => self::fmtQty($rem),
                'price'         => self::fmtMoney((float) ($line['unit_price'] ?? 0)),
                'discount'      => $discPct > 0.0 ? self::fmtNumber($discPct, 2) . '%' : '-',
                'tax'           => self::fmtMoney((float) ($line['line_tax'] ?? 0)),
                'total'         => self::fmtMoney((float) ($line['line_total'] ?? 0)),
            ];
        }

        $titleMap = [
            'quotation'        => ['CUSTOMER QUOTATION', 'Commercial Price Proposal', 'Quotation #'],
            'sales_order'      => ['SALES ORDER', 'Confirmed Customer Order', 'Sales Order #'],
            'proforma_invoice' => ['PROFORMA INVOICE', 'Advance Commercial Billing Estimate', 'Proforma #'],
            'tax_invoice'      => ['TAX INVOICE', 'Official Statutory VAT / Tax Invoice', 'Tax Invoice #'],
            'delivery_note'    => ['DELIVERY NOTE', 'Goods Dispatch & Proof of Delivery (POD)', 'Delivery Note #'],
            'credit_note'      => ['CREDIT NOTE', 'Official Customer Credit Adjustment', 'Credit Note #'],
            'sales_return'     => ['SALES RETURN AUTHORIZATION', 'Returned Goods Inspection & Credit Record', 'Return #'],
        ];
        [$title, $subtitle, $numberLabel] = $titleMap[$docType] ?? ['COMMERCIAL DOCUMENT', 'Official Commercial Record', 'Document #'];

        $total     = (float) ($doc['total_amount'] ?? 0);
        $paid      = (float) ($doc['amount_paid'] ?? 0);
        $credit    = (float) ($doc['credit_applied'] ?? 0);
        $balance   = (float) ($doc['balance_due'] ?? 0);
        $docTotals = [];

        if (! $isDelivery) {
            $docTotals[] = ['label' => 'Net Subtotal', 'value' => self::fmtMoney((float) ($doc['subtotal'] ?? 0)), 'is_grand' => false, 'tone' => null];
            if ((float) ($doc['discount_total'] ?? 0) > 0.0) {
                $docTotals[] = ['label' => 'Total Discounts', 'value' => '-' . self::fmtMoney((float) $doc['discount_total']), 'is_grand' => false, 'tone' => null];
            }
            $docTotals[] = ['label' => 'Total Tax / VAT', 'value' => self::fmtMoney((float) ($doc['tax_total'] ?? 0)), 'is_grand' => false, 'tone' => null];
            $docTotals[] = ['label' => 'Grand Total', 'value' => self::fmtMoney($total), 'is_grand' => true, 'tone' => 'primary'];
            if ($docType === 'tax_invoice') {
                if ($paid > 0.0) {
                    $docTotals[] = ['label' => 'Receipts Paid', 'value' => '-' . self::fmtMoney($paid), 'is_grand' => false, 'tone' => 'success'];
                }
                if ($credit > 0.0) {
                    $docTotals[] = ['label' => 'Credit Notes Applied', 'value' => '-' . self::fmtMoney($credit), 'is_grand' => false, 'tone' => 'info'];
                }
                $docTotals[] = ['label' => 'Balance Due', 'value' => self::fmtMoney($balance), 'is_grand' => true, 'tone' => $balance <= 0.009 ? 'success' : 'danger'];
            }
        } else {
            $totalQty    = array_reduce($doc['items'] ?? [], static fn (float $sum, array $l): float => $sum + (float) ($l['quantity'] ?? 0), 0.0);
            $docTotals[] = ['label' => 'Total Dispatched Lines', 'value' => (string) count($docItems), 'is_grand' => false, 'tone' => null];
            $docTotals[] = ['label' => 'Total Dispatched Qty', 'value' => self::fmtQty($totalQty), 'is_grand' => true, 'tone' => 'primary'];
        }

        $partyName  = trim((string) (($doc['customer_company'] ?? '') ?: (($doc['customer_first_name'] ?? '') . ' ' . ($doc['customer_last_name'] ?? ''))));
        $partyLines = [$partyName !== '' ? $partyName : 'Customer Account'];
        if (! empty($doc['customer_first_name']) && ! empty($doc['customer_company'])) {
            $partyLines[] = 'Attn: ' . trim((string) $doc['customer_first_name'] . ' ' . (string) ($doc['customer_last_name'] ?? ''));
        }
        if (! empty($doc['customer_email'])) {
            $partyLines[] = 'Email: ' . (string) $doc['customer_email'];
        }
        if (! empty($doc['customer_phone'])) {
            $partyLines[] = 'Phone: ' . (string) $doc['customer_phone'];
        }
        if (! empty($doc['tax_registration_no'])) {
            $partyLines[] = 'Customer TIN / VAT: ' . (string) $doc['tax_registration_no'];
        }

        $statusRaw = strtolower((string) ($doc['status'] ?? 'issued'));
        $tone      = match ($statusRaw) {
            'paid', 'delivered', 'applied', 'accepted', 'confirmed', 'approved' => 'success',
            'partially_paid', 'dispatched', 'issued', 'draft'                   => 'warning',
            'cancelled', 'overdue'                                              => 'danger',
            default                                                             => 'info',
        };

        $secondaryLines = [];
        if (! empty($doc['source_doc_number'])) {
            $secondaryLines[] = ['label' => 'Source Reference', 'value' => (string) $doc['source_doc_number']];
        }
        if (! empty($doc['due_date'])) {
            $secondaryLines[] = ['label' => 'Payment Due Date', 'value' => (string) $doc['due_date']];
        }
        if (! empty($doc['valid_until'])) {
            $secondaryLines[] = ['label' => 'Valid Until', 'value' => (string) $doc['valid_until']];
        }
        if (! empty($doc['delivery_address'])) {
            $secondaryLines[] = ['label' => 'Delivery Address', 'value' => (string) $doc['delivery_address']];
        }
        if (! empty($doc['transport_details'])) {
            $secondaryLines[] = ['label' => 'Transport / Fleet', 'value' => (string) $doc['transport_details']];
        }
        if (! empty($doc['received_by_name'])) {
            $secondaryLines[] = ['label' => 'Received By (POD)', 'value' => (string) $doc['received_by_name'] . (! empty($doc['delivered_at']) ? (' · ' . $doc['delivered_at']) : '')];
        }
        if (! empty($doc['return_reason'])) {
            $secondaryLines[] = ['label' => 'Return / Credit Reason', 'value' => (string) $doc['return_reason']];
        }
        if ($secondaryLines === []) {
            $secondaryLines[] = ['label' => 'Currency', 'value' => $currencyCode];
            $secondaryLines[] = ['label' => 'Document Status', 'value' => strtoupper(str_replace('_', ' ', $statusRaw))];
        }

        $dueOrValid = (string) (($doc['due_date'] ?? '') ?: ($doc['valid_until'] ?? ''));
        $metaRows   = [
            ['label' => $numberLabel, 'value' => (string) ($doc['doc_number'] ?? '')],
            ['label' => 'Issue Date', 'value' => (string) ($doc['issue_date'] ?? date('Y-m-d'))],
        ];
        if ($dueOrValid !== '') {
            $metaRows[] = ['label' => ! empty($doc['due_date']) ? 'Due Date' : 'Valid Until', 'value' => $dueOrValid];
        }
        $metaRows[] = ['label' => 'Currency', 'value' => $currencyCode];

        return self::assembleDocument([
            'doc_kind'        => $docType,
            'title'           => $title,
            'subtitle'        => $subtitle,
            'number_label'    => $numberLabel,
            'number'          => (string) ($doc['doc_number'] ?? ''),
            'date_label'      => 'Issue Date',
            'date'            => (string) ($doc['issue_date'] ?? date('Y-m-d')),
            'due_label'       => ! empty($doc['due_date']) ? 'Due Date' : (! empty($doc['valid_until']) ? 'Valid Until' : null),
            'valid_until'     => $dueOrValid,
            'status'          => strtoupper(str_replace('_', ' ', $statusRaw)),
            'status_tone'     => $tone,
            'currency_code'   => $currencyCode,
            'party_label'     => $isDelivery ? 'DELIVER TO' : 'BILL TO',
            'party_info'      => implode("\n", $partyLines),
            'secondary_label' => $isDelivery ? 'DISPATCH & POD DETAILS' : 'COMMERCIAL DETAILS',
            'secondary_lines' => $secondaryLines,
            'meta_rows'       => $metaRows,
            'show_prices'     => ! $isDelivery,
            'show_sku'        => true,
            'show_discount'   => ! $isDelivery && $hasDiscount,
            'show_tax'        => ! $isDelivery && $hasTax,
            'qty_columns'     => $isDelivery ? 'delivery' : 'single',
            'items'           => $docItems,
            'totals'          => $docTotals,
            'amount_in_words' => ! $isDelivery && $total > 0.0 ? self::amountToWords($total, $currencyCode) : '',
            'hero_label'      => $docType === 'tax_invoice' ? ($balance > 0.0 ? 'BALANCE DUE' : 'PAID IN FULL') : ($isDelivery ? 'STATUS' : 'DOCUMENT TOTAL'),
            'hero_value'      => $docType === 'tax_invoice' ? self::fmtMoney($balance > 0.0 ? $balance : $total) : ($isDelivery ? strtoupper($statusRaw) : self::fmtMoney($total)),
            'comments'        => trim((string) ($doc['notes'] ?? '')),
            'bank_details'    => self::defaultBankDetails($cfg),
            'terms'           => trim((string) ($doc['terms_and_conditions'] ?? '')) ?: self::defaultTerms($docType),
            'signatures'      => self::defaultSignatures($docType, '', (string) ($doc['received_by_name'] ?? '')),
        ], $cfg);
    }

    public static function fromCommercialReceipt(array $receipt, ?array $settings = null): array
    {
        $obj = (object) [
            'receipt_number'        => $receipt['receipt_number'] ?? '',
            'payment_date'          => $receipt['payment_date'] ?? date('Y-m-d'),
            'payment_amount'        => (float) ($receipt['amount'] ?? 0),
            'payment_method'        => ucwords(str_replace('_', ' ', (string) ($receipt['payment_method'] ?? 'bank_transfer'))),
            'transaction_reference' => $receipt['reference_no'] ?? '',
            'deposit_account'       => $receipt['deposit_account'] ?? '',
            'invoice_reference'     => $receipt['invoice_number'] ?? '',
            'customer_name'         => ($receipt['customer_company'] ?? '') ?: trim((string) (($receipt['customer_first_name'] ?? '') . ' ' . ($receipt['customer_last_name'] ?? ''))),
            'description'           => $receipt['notes'] ?? '',
            'received_by_name'      => trim((string) (($receipt['receiver_first_name'] ?? '') . ' ' . ($receipt['receiver_last_name'] ?? ''))),
            'status'                => $receipt['status'] ?? 'posted',
        ];

        return self::fromPaymentReceipt($obj, $settings);
    }

    public static function fromServiceOrder(array $order, ?array $settings = null): array
    {
        $cfg          = self::settings($settings);
        $currencyCode = strtoupper((string) ($order['currency_code'] ?? ($cfg['currency_code'] ?? 'USD')));
        $docItems     = [];
        $hasDiscount  = (float) ($order['discount_total'] ?? 0) > 0.0;
        $hasTax       = (float) ($order['tax_total'] ?? 0) > 0.0;

        foreach ($order['items'] ?? [] as $line) {
            $qty     = (float) ($line['quantity'] ?? 1);
            $discPct = (float) ($line['discount_percent'] ?? 0);
            if ($discPct > 0.0) {
                $hasDiscount = true;
            }
            $docItems[] = [
                'sku'           => 'SVC-' . str_pad((string) ($line['line_no'] ?? 1), 2, '0', STR_PAD_LEFT),
                'name'          => (string) ($line['description'] ?? 'Service Line'),
                'description'   => ! empty($line['unit_of_measure']) ? ('Unit: ' . $line['unit_of_measure']) : '',
                'meta'          => ! empty($line['tax_rate']) && (float) $line['tax_rate'] > 0 ? ('Tax: ' . self::fmtNumber((float) $line['tax_rate'], 2) . '%') : '',
                'qty'           => self::fmtQty($qty),
                'ordered_qty'   => self::fmtQty($qty),
                'delivered_qty' => self::fmtQty((float) ($line['delivered_quantity'] ?? 0)),
                'remaining_qty' => self::fmtQty(max(0.0, $qty - (float) ($line['delivered_quantity'] ?? 0))),
                'price'         => self::fmtMoney((float) ($line['unit_price'] ?? 0)),
                'discount'      => $discPct > 0.0 ? self::fmtNumber($discPct, 2) . '%' : '-',
                'tax'           => self::fmtMoney((float) ($line['line_tax'] ?? 0)),
                'total'         => self::fmtMoney((float) ($line['line_total'] ?? 0)),
            ];
        }

        $total      = (float) ($order['total_amount'] ?? 0);
        $partyName  = trim((string) (($order['customer_company'] ?? '') ?: (($order['customer_first_name'] ?? '') . ' ' . ($order['customer_last_name'] ?? ''))));
        $partyLines = [$partyName !== '' ? $partyName : 'Service Client'];
        if (! empty($order['customer_email'])) {
            $partyLines[] = 'Email: ' . (string) $order['customer_email'];
        }
        if (! empty($order['site_location'])) {
            $partyLines[] = 'Site: ' . (string) $order['site_location'];
        }

        $leadTech  = trim((string) (($order['tech_first_name'] ?? '') . ' ' . ($order['tech_last_name'] ?? '')));
        $statusRaw = strtolower((string) ($order['status'] ?? 'scheduled'));
        $tone      = match ($statusRaw) {
            'certified', 'billed', 'closed', 'delivered' => 'success',
            'in_progress', 'scheduled'                   => 'warning',
            'cancelled'                                  => 'danger',
            default                                      => 'info',
        };

        $docTotals = [
            ['label' => 'Service Subtotal', 'value' => self::fmtMoney((float) ($order['subtotal'] ?? 0)), 'is_grand' => false, 'tone' => null],
        ];
        if ((float) ($order['discount_total'] ?? 0) > 0.0) {
            $docTotals[] = ['label' => 'Discounts', 'value' => '-' . self::fmtMoney((float) $order['discount_total']), 'is_grand' => false, 'tone' => null];
        }
        $docTotals[] = ['label' => 'Tax / VAT', 'value' => self::fmtMoney((float) ($order['tax_total'] ?? 0)), 'is_grand' => false, 'tone' => null];
        $docTotals[] = ['label' => 'Service Order Total', 'value' => self::fmtMoney($total), 'is_grand' => true, 'tone' => 'primary'];

        return self::assembleDocument([
            'doc_kind'        => 'service_order',
            'title'           => 'SERVICE ORDER',
            'subtitle'        => (string) ($order['title'] ?? 'Authorized Service Execution Order'),
            'number_label'    => 'Service Order #',
            'number'          => (string) ($order['order_number'] ?? ''),
            'date_label'      => 'Scheduled Start',
            'date'            => (string) (($order['scheduled_start'] ?? '') ?: date('Y-m-d')),
            'due_label'       => 'Target Completion',
            'valid_until'     => (string) ($order['scheduled_end'] ?? ''),
            'status'          => strtoupper(str_replace('_', ' ', $statusRaw)),
            'status_tone'     => $tone,
            'currency_code'   => $currencyCode,
            'party_label'     => 'CLIENT / SITE',
            'party_info'      => implode("\n", $partyLines),
            'secondary_label' => 'SERVICE EXECUTION DETAILS',
            'secondary_lines' => [
                ['label' => 'Billing Model', 'value' => ucwords(str_replace('_', ' ', (string) ($order['billing_model'] ?? 'fixed_fee')))],
                ['label' => 'Lead Technician', 'value' => $leadTech !== '' ? $leadTech : 'Assigned Team'],
                ['label' => 'Linked Quotation', 'value' => (string) (($order['quotation_number'] ?? '') ?: '-')],
                ['label' => 'Linked Invoice', 'value' => (string) (($order['invoice_number'] ?? '') ?: 'Pending Billing')],
            ],
            'meta_rows' => [
                ['label' => 'Service Order #', 'value' => (string) ($order['order_number'] ?? '')],
                ['label' => 'Scheduled Start', 'value' => (string) (($order['scheduled_start'] ?? '') ?: '-')],
                ['label' => 'Target Finish', 'value' => (string) (($order['scheduled_end'] ?? '') ?: '-')],
                ['label' => 'Currency', 'value' => $currencyCode],
            ],
            'show_prices'     => true,
            'show_sku'        => true,
            'show_discount'   => $hasDiscount,
            'show_tax'        => $hasTax,
            'qty_columns'     => 'single',
            'items'           => $docItems,
            'totals'          => $docTotals,
            'amount_in_words' => $total > 0.0 ? self::amountToWords($total, $currencyCode) : '',
            'hero_label'      => 'AUTHORIZED SERVICE VALUE',
            'hero_value'      => self::fmtMoney($total),
            'comments'        => trim((string) (($order['scope_summary'] ?? '') . "\n" . ($order['notes'] ?? ''))),
            'bank_details'    => self::defaultBankDetails($cfg),
            'terms'           => "1. Services shall be executed in accordance with the agreed scope, safety regulations, and SLA milestones.\n2. Upon completion, a formal Service Completion Certificate will be issued for client sign-off and invoicing.",
            'signatures'      => [
                ['role' => 'Service Delivery Lead', 'name' => $leadTech, 'caption' => 'Signature & Date'],
                ['role' => 'Operations Manager', 'name' => '', 'caption' => 'Authorization & Stamp'],
                ['role' => 'Client Authorization', 'name' => $partyName, 'caption' => 'Signatory Name, Date & Stamp'],
            ],
        ], $cfg);
    }

    public static function fromServiceDeliveryRecord(array $record, ?array $settings = null): array
    {
        $cfg          = self::settings($settings);
        $deliverables = is_array($record['deliverables'] ?? null) ? $record['deliverables'] : [];
        $docItems     = [];

        if ($deliverables !== []) {
            foreach ($deliverables as $idx => $entry) {
                $docItems[] = [
                    'sku'           => 'DLV-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                    'name'          => (string) $entry,
                    'description'   => 'Verified field service deliverable',
                    'meta'          => '',
                    'qty'           => '1',
                    'ordered_qty'   => '1',
                    'delivered_qty' => '1',
                    'remaining_qty' => '0',
                    'price'         => '-',
                    'discount'      => '-',
                    'tax'           => '-',
                    'total'         => '-',
                ];
            }
        } else {
            $docItems[] = [
                'sku'           => 'LOG-01',
                'name'          => (string) ($record['order_title'] ?? 'Service Execution Log'),
                'description'   => (string) ($record['work_summary'] ?? ''),
                'meta'          => ! empty($record['materials_used']) ? ('Materials: ' . $record['materials_used']) : '',
                'qty'           => self::fmtQty((float) ($record['hours_worked'] ?? 0)) . ' hrs',
                'ordered_qty'   => '100%',
                'delivered_qty' => ((int) ($record['progress_percent'] ?? 0)) . '%',
                'remaining_qty' => max(0, 100 - (int) ($record['progress_percent'] ?? 0)) . '%',
                'price'         => '-',
                'discount'      => '-',
                'tax'           => '-',
                'total'         => '-',
            ];
        }

        $partyName = trim((string) (($record['customer_company'] ?? '') ?: (($record['customer_first_name'] ?? '') . ' ' . ($record['customer_last_name'] ?? ''))));
        $techName  = trim((string) (($record['tech_first_name'] ?? '') . ' ' . ($record['tech_last_name'] ?? '')));
        $statusRaw = strtolower((string) ($record['status'] ?? 'logged'));

        return self::assembleDocument([
            'doc_kind'        => 'service_delivery',
            'title'           => 'SERVICE DELIVERY RECORD',
            'subtitle'        => 'Field Execution Log & Client Verification',
            'number_label'    => 'Record #',
            'number'          => (string) ($record['record_number'] ?? ''),
            'date_label'      => 'Service Date',
            'date'            => (string) ($record['service_date'] ?? date('Y-m-d')),
            'status'          => strtoupper($statusRaw),
            'status_tone'     => $statusRaw === 'accepted' ? 'success' : 'info',
            'party_label'     => 'CLIENT & SITE',
            'party_info'      => implode("\n", array_filter([$partyName, ! empty($record['site_location']) ? ('Site: ' . $record['site_location']) : '', ! empty($record['site_contact_name']) ? ('Site Contact: ' . $record['site_contact_name']) : ''])),
            'secondary_label' => 'EXECUTION METRICS',
            'secondary_lines' => [
                ['label' => 'Service Order #', 'value' => (string) ($record['order_number'] ?? '-')],
                ['label' => 'Engineer / Technician', 'value' => $techName !== '' ? $techName : '-'],
                ['label' => 'Hours Logged', 'value' => self::fmtNumber((float) ($record['hours_worked'] ?? 0), 2) . ' hrs'],
                ['label' => 'Progress Achieved', 'value' => ((int) ($record['progress_percent'] ?? 0)) . '%'],
                ['label' => 'Client Sign-Off', 'value' => (string) (($record['customer_signed_by'] ?? '') ?: 'Pending')],
            ],
            'meta_rows' => [
                ['label' => 'Record #', 'value' => (string) ($record['record_number'] ?? '')],
                ['label' => 'Service Date', 'value' => (string) ($record['service_date'] ?? '')],
                ['label' => 'Service Order', 'value' => (string) ($record['order_number'] ?? '-')],
                ['label' => 'Progress', 'value' => ((int) ($record['progress_percent'] ?? 0)) . '%'],
            ],
            'show_prices'   => false,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'single',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Hours Logged', 'value' => self::fmtNumber((float) ($record['hours_worked'] ?? 0), 2) . ' hrs', 'is_grand' => false, 'tone' => null],
                ['label' => 'Cumulative Completion', 'value' => ((int) ($record['progress_percent'] ?? 0)) . '%', 'is_grand' => true, 'tone' => 'primary'],
            ],
            'hero_label'   => 'COMPLETION PROGRESS',
            'hero_value'   => ((int) ($record['progress_percent'] ?? 0)) . '%',
            'comments'     => trim((string) (($record['work_summary'] ?? '') . (! empty($record['materials_used']) ? ("\nMaterials Used: " . $record['materials_used']) : ''))),
            'bank_details' => '',
            'terms'        => 'Client signature confirms that the service tasks and hours listed above were performed on-site in accordance with the Service Order.',
            'signatures'   => [
                ['role' => 'Performed By (Engineer / Technician)', 'name' => $techName, 'caption' => 'Signature & Date'],
                ['role' => 'Client Site Verification', 'name' => (string) ($record['customer_signed_by'] ?? ''), 'caption' => 'Client Name, Signature & Stamp'],
            ],
        ], $cfg);
    }

    public static function fromCompletionCertificate(array $cert, ?array $settings = null): array
    {
        $cfg      = self::settings($settings);
        $docItems = [];
        $rawItems = $cert['items'] ?? [];

        if ($rawItems !== []) {
            foreach ($rawItems as $line) {
                $qty        = (float) ($line['quantity'] ?? 1);
                $del        = (float) ($line['delivered_quantity'] ?? $qty);
                $docItems[] = [
                    'sku'           => 'ITM-' . str_pad((string) ($line['line_no'] ?? 1), 2, '0', STR_PAD_LEFT),
                    'name'          => (string) ($line['description'] ?? 'Delivered Service'),
                    'description'   => ! empty($line['unit_of_measure']) ? ('Unit: ' . $line['unit_of_measure']) : '',
                    'meta'          => 'Verified & Handed Over',
                    'qty'           => self::fmtQty($del),
                    'ordered_qty'   => self::fmtQty($qty),
                    'delivered_qty' => self::fmtQty($del),
                    'remaining_qty' => self::fmtQty(max(0.0, $qty - $del)),
                    'price'         => '-',
                    'discount'      => '-',
                    'tax'           => '-',
                    'total'         => '-',
                ];
            }
        } else {
            $docItems[] = [
                'sku'           => 'CERT-01',
                'name'          => (string) ($cert['order_title'] ?? 'Completed Service Scope'),
                'description'   => (string) ($cert['scope_delivered_summary'] ?? ''),
                'meta'          => (string) ($cert['deliverables_verified'] ?? ''),
                'qty'           => '100%',
                'ordered_qty'   => '1',
                'delivered_qty' => '1',
                'remaining_qty' => '0',
                'price'         => '-',
                'discount'      => '-',
                'tax'           => '-',
                'total'         => '-',
            ];
        }

        $partyName = trim((string) (($cert['customer_company'] ?? '') ?: (($cert['customer_first_name'] ?? '') . ' ' . ($cert['customer_last_name'] ?? ''))));
        $certifier = trim((string) (($cert['certifier_first_name'] ?? '') . ' ' . ($cert['certifier_last_name'] ?? '')));
        $statusRaw = strtolower((string) ($cert['status'] ?? 'issued'));

        return self::assembleDocument([
            'doc_kind'        => 'completion_certificate',
            'title'           => 'SERVICE COMPLETION CERTIFICATE',
            'subtitle'        => 'Official Handover, Quality Sign-Off & Warranty Certificate',
            'number_label'    => 'Certificate #',
            'number'          => (string) ($cert['certificate_number'] ?? ''),
            'date_label'      => 'Completion Date',
            'date'            => (string) ($cert['completion_date'] ?? date('Y-m-d')),
            'due_label'       => 'Warranty Until',
            'valid_until'     => (string) ($cert['warranty_expiry_date'] ?? ''),
            'status'          => strtoupper(str_replace('_', ' ', $statusRaw)),
            'status_tone'     => $statusRaw === 'customer_accepted' ? 'success' : ($statusRaw === 'disputed' ? 'danger' : 'info'),
            'party_label'     => 'ISSUED TO (CLIENT)',
            'party_info'      => implode("\n", array_filter([$partyName, ! empty($cert['customer_email']) ? ('Email: ' . $cert['customer_email']) : '', ! empty($cert['site_location']) ? ('Site: ' . $cert['site_location']) : ''])),
            'secondary_label' => 'CERTIFICATION & WARRANTY',
            'secondary_lines' => [
                ['label' => 'Service Order #', 'value' => (string) ($cert['order_number'] ?? '-')],
                ['label' => 'Completion Date', 'value' => (string) ($cert['completion_date'] ?? '-')],
                ['label' => 'Warranty Period', 'value' => ((int) ($cert['warranty_period_days'] ?? 0)) . ' Days'],
                ['label' => 'Warranty Expiry', 'value' => (string) (($cert['warranty_expiry_date'] ?? '') ?: 'N/A')],
                ['label' => 'Quality Rating', 'value' => ! empty($cert['quality_rating']) ? ($cert['quality_rating'] . ' / 5') : 'Pending Client Rating'],
            ],
            'meta_rows' => [
                ['label' => 'Certificate #', 'value' => (string) ($cert['certificate_number'] ?? '')],
                ['label' => 'Completion Date', 'value' => (string) ($cert['completion_date'] ?? '')],
                ['label' => 'Service Order #', 'value' => (string) ($cert['order_number'] ?? '-')],
                ['label' => 'Warranty Expiry', 'value' => (string) (($cert['warranty_expiry_date'] ?? '') ?: '-')],
            ],
            'show_prices'   => false,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'delivery',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Verified Scope Items', 'value' => (string) count($docItems), 'is_grand' => false, 'tone' => null],
                ['label' => 'Certification Status', 'value' => strtoupper(str_replace('_', ' ', $statusRaw)), 'is_grand' => true, 'tone' => 'success'],
            ],
            'hero_label'   => 'SERVICE STATUS',
            'hero_value'   => '100% CERTIFIED',
            'comments'     => trim((string) (($cert['scope_delivered_summary'] ?? '') . (! empty($cert['deliverables_verified']) ? ("\nVerified Deliverables: " . $cert['deliverables_verified']) : '') . (! empty($cert['remarks']) ? ("\nRemarks: " . $cert['remarks']) : ''))),
            'bank_details' => '',
            'terms'        => "1. This Certificate confirms that all contracted services and deliverables under the referenced Service Order have been satisfactorily executed, tested, and handed over.\n2. Workmanship warranty applies strictly until the stated Warranty Expiry Date.\n3. This certificate serves as formal authorization for final customer invoicing and settlement.",
            'signatures'   => [
                ['role' => 'Certified By (Service Provider)', 'name' => $certifier, 'caption' => 'Lead Engineer / Manager & Date'],
                ['role' => 'Quality Assurance / Company Seal', 'name' => (string) ($cfg['company'] ?? ''), 'caption' => 'Official Company Stamp'],
                ['role' => 'Client Acceptance & Sign-Off', 'name' => trim((string) (($cert['customer_signatory_name'] ?? '') . (! empty($cert['customer_signatory_title']) ? (' — ' . $cert['customer_signatory_title']) : ''))), 'caption' => 'Authorized Client Signatory & Stamp'],
            ],
        ], $cfg);
    }

    public static function fromProcurementRfq(array $rfq, ?array $settings = null): array
    {
        $cfg      = self::settings($settings);
        $docItems = [];

        foreach ($rfq['items'] ?? [] as $line) {
            $docItems[] = [
                'sku'           => 'LN-' . str_pad((string) ($line['line_no'] ?? 1), 2, '0', STR_PAD_LEFT),
                'name'          => (string) ($line['description'] ?? 'Item'),
                'description'   => ! empty($line['unit_of_measure']) ? ('Unit: ' . $line['unit_of_measure']) : '',
                'meta'          => '',
                'qty'           => self::fmtQty((float) ($line['quantity'] ?? 1)),
                'ordered_qty'   => self::fmtQty((float) ($line['quantity'] ?? 1)),
                'delivered_qty' => '0',
                'remaining_qty' => self::fmtQty((float) ($line['quantity'] ?? 1)),
                'price'         => '-',
                'discount'      => '-',
                'tax'           => '-',
                'total'         => '-',
            ];
        }

        $invitedNames = array_values(array_filter(array_map(static fn (array $inv): string => (string) ($inv['supplier_company'] ?? ''), $rfq['invitations'] ?? [])));

        return self::assembleDocument([
            'doc_kind'        => 'rfq',
            'title'           => 'REQUEST FOR QUOTATION (RFQ)',
            'subtitle'        => (string) ($rfq['title'] ?? 'Formal Competitive Sourcing Invitation'),
            'number_label'    => 'RFQ #',
            'number'          => (string) ($rfq['rfq_number'] ?? ''),
            'date_label'      => 'Issue Date',
            'date'            => (string) ($rfq['issue_date'] ?? date('Y-m-d')),
            'due_label'       => 'Bid Deadline',
            'valid_until'     => (string) ($rfq['submission_deadline'] ?? ''),
            'status'          => strtoupper((string) ($rfq['status'] ?? 'open')),
            'status_tone'     => ($rfq['status'] ?? 'open') === 'awarded' ? 'success' : 'info',
            'currency_code'   => strtoupper((string) ($rfq['currency_code'] ?? 'USD')),
            'party_label'     => 'INVITED SUPPLIERS',
            'party_info'      => $invitedNames !== [] ? implode("\n", $invitedNames) : 'Qualified Registered Suppliers',
            'secondary_label' => 'SUBMISSION INSTRUCTIONS',
            'secondary_lines' => [
                ['label' => 'Submission Deadline', 'value' => (string) ($rfq['submission_deadline'] ?? '-')],
                ['label' => 'Delivery Location', 'value' => (string) ($rfq['delivery_location'] ?? 'Main Warehouse')],
                ['label' => 'Currency', 'value' => strtoupper((string) ($rfq['currency_code'] ?? 'USD'))],
            ],
            'meta_rows' => [
                ['label' => 'RFQ Number', 'value' => (string) ($rfq['rfq_number'] ?? '')],
                ['label' => 'Issue Date', 'value' => (string) ($rfq['issue_date'] ?? '')],
                ['label' => 'Bid Deadline', 'value' => (string) ($rfq['submission_deadline'] ?? '')],
                ['label' => 'Currency', 'value' => strtoupper((string) ($rfq['currency_code'] ?? 'USD'))],
            ],
            'show_prices'   => false,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'single',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Total Requested Lines', 'value' => (string) count($docItems), 'is_grand' => true, 'tone' => 'primary'],
            ],
            'hero_label'   => 'BID DEADLINE',
            'hero_value'   => (string) ($rfq['submission_deadline'] ?? 'OPEN'),
            'comments'     => trim((string) ($rfq['terms_notes'] ?? '')),
            'bank_details' => '',
            'terms'        => "1. Please submit itemized unit pricing, applicable VAT/tax, delivery lead time, and payment terms before the stated Bid Deadline.\n2. Quote the RFQ Number clearly on your official quotation.\n3. Issuance of this RFQ does not obligate the company to accept the lowest or any quotation.",
            'signatures'   => [
                ['role' => 'Issued By (Procurement)', 'name' => '', 'caption' => 'Procurement Officer & Date'],
                ['role' => 'Approved By', 'name' => '', 'caption' => 'Head of Procurement'],
            ],
        ], $cfg);
    }

    public static function fromProcurementPo(array $po, ?array $settings = null): array
    {
        $orderObj = (object) [
            'purchase_order_id'      => $po['po_id'] ?? 0,
            'order_number'           => $po['po_number'] ?? '',
            'order_date'             => $po['order_date'] ?? date('Y-m-d'),
            'expected_date'          => $po['expected_date'] ?? '',
            'status'                 => $po['status'] ?? 'approved',
            'company_name'           => $po['supplier_company'] ?? 'Supplier',
            'email'                  => $po['supplier_email'] ?? '',
            'phone_number'           => $po['supplier_phone'] ?? '',
            'delivery_location_name' => $po['delivery_location'] ?? 'Main Warehouse',
            'payment_terms'          => $po['payment_terms'] ?? 'Net 30 Days',
            'revision'               => 1,
            'creator_first_name'     => $po['creator_first_name'] ?? '',
            'creator_last_name'      => $po['creator_last_name'] ?? '',
            'approver_first_name'    => $po['approver_first_name'] ?? '',
            'approver_last_name'     => $po['approver_last_name'] ?? '',
            'shipping_cost'          => (float) ($po['shipping_cost'] ?? 0),
            'tax'                    => (float) ($po['tax_total'] ?? 0),
            'total'                  => (float) ($po['total_amount'] ?? 0),
            'comment'                => $po['notes'] ?? '',
        ];

        $items = [];

        foreach ($po['items'] ?? [] as $line) {
            $items[] = [
                'name'              => (string) ($line['description'] ?? 'Item'),
                'item_number'       => 'LN-' . str_pad((string) ($line['line_no'] ?? 1), 2, '0', STR_PAD_LEFT),
                'ordered_quantity'  => (float) ($line['ordered_quantity'] ?? 1),
                'received_quantity' => (float) ($line['received_quantity'] ?? 0),
                'unit_cost'         => (float) ($line['unit_cost'] ?? 0),
                'discount'          => 0,
                'discount_type'     => 0,
                'tax'               => (float) ($line['line_tax'] ?? 0),
                'line_total'        => (float) ($line['line_total'] ?? 0),
            ];
        }

        return self::fromPurchaseOrder($orderObj, $items, $settings);
    }

    public static function fromProcurementGrn(array $grn, ?array $settings = null): array
    {
        $cfg      = self::settings($settings);
        $docItems = [];

        foreach ($grn['items'] ?? [] as $idx => $line) {
            $metaParts = [];
            if (! empty($line['batch_number'])) {
                $metaParts[] = 'Batch: ' . $line['batch_number'];
            }
            if ((float) ($line['rejected_quantity'] ?? 0) > 0) {
                $metaParts[] = 'Rejected: ' . self::fmtQty((float) $line['rejected_quantity']) . (! empty($line['rejection_reason']) ? (' (' . $line['rejection_reason'] . ')') : '');
            }
            $docItems[] = [
                'sku'           => 'GRN-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'name'          => (string) ($line['description'] ?? 'Item'),
                'description'   => '',
                'meta'          => implode(' | ', $metaParts),
                'qty'           => self::fmtQty((float) ($line['accepted_quantity'] ?? 0)),
                'ordered_qty'   => self::fmtQty((float) ($line['ordered_quantity'] ?? 0)),
                'delivered_qty' => self::fmtQty((float) ($line['accepted_quantity'] ?? 0)),
                'remaining_qty' => self::fmtQty((float) ($line['rejected_quantity'] ?? 0)),
                'price'         => self::fmtMoney((float) ($line['unit_cost'] ?? 0)),
                'discount'      => '-',
                'tax'           => '-',
                'total'         => self::fmtMoney((float) ($line['accepted_total'] ?? 0)),
            ];
        }

        $receiver = trim((string) (($grn['receiver_first_name'] ?? '') . ' ' . ($grn['receiver_last_name'] ?? '')));
        $insp     = (string) ($grn['inspection_status'] ?? 'passed');

        return self::assembleDocument([
            'doc_kind'        => 'grn',
            'title'           => 'GOODS RECEIVED NOTE (GRN)',
            'subtitle'        => 'Warehouse Receiving & Quality Inspection Voucher',
            'number_label'    => 'GRN #',
            'number'          => (string) ($grn['grn_number'] ?? ''),
            'date_label'      => 'Received Date',
            'date'            => (string) ($grn['received_date'] ?? date('Y-m-d')),
            'status'          => strtoupper($insp),
            'status_tone'     => $insp === 'passed' ? 'success' : ($insp === 'partial' ? 'warning' : 'danger'),
            'party_label'     => 'SUPPLIER',
            'party_info'      => (string) ($grn['supplier_company'] ?? 'Supplier'),
            'secondary_label' => 'RECEIVING & QC DETAILS',
            'secondary_lines' => [
                ['label' => 'Purchase Order #', 'value' => (string) ($grn['po_number'] ?? '-')],
                ['label' => 'Warehouse / Store', 'value' => (string) ($grn['warehouse_name'] ?? 'Main Warehouse')],
                ['label' => 'Supplier DN Ref', 'value' => (string) (($grn['supplier_delivery_ref'] ?? '') ?: '-')],
                ['label' => 'QC Inspection', 'value' => strtoupper($insp)],
            ],
            'meta_rows' => [
                ['label' => 'GRN Number', 'value' => (string) ($grn['grn_number'] ?? '')],
                ['label' => 'Received Date', 'value' => (string) ($grn['received_date'] ?? '')],
                ['label' => 'PO Number', 'value' => (string) ($grn['po_number'] ?? '-')],
                ['label' => 'Supplier DN', 'value' => (string) (($grn['supplier_delivery_ref'] ?? '') ?: '-')],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'delivery',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Total Accepted Goods Value', 'value' => self::fmtMoney((float) ($grn['accepted_value'] ?? 0)), 'is_grand' => true, 'tone' => 'primary'],
            ],
            'hero_label'   => 'ACCEPTED VALUE',
            'hero_value'   => self::fmtMoney((float) ($grn['accepted_value'] ?? 0)),
            'comments'     => trim((string) ($grn['notes'] ?? '')),
            'bank_details' => '',
            'terms'        => 'Goods accepted into inventory are verified against the referenced Purchase Order. Rejected quantities are held for Supplier Return / Credit Note.',
            'signatures'   => [
                ['role' => 'Received By (Storekeeper)', 'name' => $receiver, 'caption' => 'Signature & Date'],
                ['role' => 'Quality Control Inspector', 'name' => '', 'caption' => 'QC Sign-Off & Stamp'],
                ['role' => 'Supplier Driver / Rep', 'name' => '', 'caption' => 'Acknowledgement'],
            ],
        ], $cfg);
    }

    public static function fromPurchaseReturn(array $ret, ?array $settings = null): array
    {
        $cfg      = self::settings($settings);
        $docItems = [];

        foreach ($ret['items'] ?? [] as $idx => $line) {
            $docItems[] = [
                'sku'           => 'RTV-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'name'          => (string) ($line['description'] ?? 'Returned Item'),
                'description'   => '',
                'meta'          => '',
                'qty'           => self::fmtQty((float) ($line['quantity'] ?? 1)),
                'ordered_qty'   => self::fmtQty((float) ($line['quantity'] ?? 1)),
                'delivered_qty' => self::fmtQty((float) ($line['quantity'] ?? 1)),
                'remaining_qty' => '0',
                'price'         => self::fmtMoney((float) ($line['unit_cost'] ?? 0)),
                'discount'      => '-',
                'tax'           => self::fmtNumber((float) ($line['tax_rate'] ?? 0), 2) . '%',
                'total'         => self::fmtMoney((float) ($line['line_total'] ?? 0)),
            ];
        }

        $total = (float) ($ret['total_credit'] ?? 0);

        return self::assembleDocument([
            'doc_kind'        => 'purchase_return',
            'title'           => 'PURCHASE RETURN / DEBIT ADVICE',
            'subtitle'        => 'Return to Vendor (RTV) & Accounts Payable Credit Adjustment',
            'number_label'    => 'Return #',
            'number'          => (string) ($ret['return_number'] ?? ''),
            'date_label'      => 'Return Date',
            'date'            => (string) ($ret['return_date'] ?? date('Y-m-d')),
            'status'          => strtoupper((string) ($ret['status'] ?? 'dispatched')),
            'status_tone'     => 'danger',
            'party_label'     => 'RETURNED TO SUPPLIER',
            'party_info'      => (string) ($ret['supplier_company'] ?? 'Supplier'),
            'secondary_label' => 'RETURN REFERENCE',
            'secondary_lines' => [
                ['label' => 'Original PO #', 'value' => (string) ($ret['po_number'] ?? '-')],
                ['label' => 'Return Reason', 'value' => (string) ($ret['reason'] ?? '-')],
            ],
            'meta_rows' => [
                ['label' => 'Return #', 'value' => (string) ($ret['return_number'] ?? '')],
                ['label' => 'Return Date', 'value' => (string) ($ret['return_date'] ?? '')],
                ['label' => 'PO Number', 'value' => (string) ($ret['po_number'] ?? '-')],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => true,
            'qty_columns'   => 'single',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Return Subtotal', 'value' => self::fmtMoney((float) ($ret['subtotal'] ?? 0)), 'is_grand' => false, 'tone' => null],
                ['label' => 'Tax Adjustment', 'value' => self::fmtMoney((float) ($ret['tax_total'] ?? 0)), 'is_grand' => false, 'tone' => null],
                ['label' => 'Total Supplier Debit / Credit', 'value' => self::fmtMoney($total), 'is_grand' => true, 'tone' => 'danger'],
            ],
            'amount_in_words' => $total > 0.0 ? self::amountToWords($total, 'USD') : '',
            'hero_label'      => 'CREDIT ADJUSTMENT',
            'hero_value'      => self::fmtMoney($total),
            'terms'           => 'Please issue an official supplier credit note matching this Return to Vendor advice to adjust our Accounts Payable balance.',
            'signatures'      => [
                ['role' => 'Prepared By (Warehouse / Procurement)', 'name' => '', 'caption' => 'Signature & Date'],
                ['role' => 'Supplier Collection Sign-Off', 'name' => '', 'caption' => 'Driver / Vendor Rep & Stamp'],
            ],
        ], $cfg);
    }

    public static function fromSupplierPaymentRequest(array $payReq, ?array $settings = null): array
    {
        $cfg    = self::settings($settings);
        $amount = (float) ($payReq['amount'] ?? 0);
        $status = strtolower((string) ($payReq['status'] ?? 'requested'));

        return self::assembleDocument([
            'doc_kind'        => 'supplier_payment_request',
            'title'           => 'SUPPLIER PAYMENT VOUCHER',
            'subtitle'        => 'Accounts Payable Disbursement Authorization',
            'number_label'    => 'Voucher #',
            'number'          => (string) ($payReq['request_number'] ?? ''),
            'date_label'      => 'Request Date',
            'date'            => (string) ($payReq['request_date'] ?? date('Y-m-d')),
            'status'          => strtoupper($status),
            'status_tone'     => $status === 'paid' ? 'success' : ($status === 'approved' ? 'info' : 'warning'),
            'party_label'     => 'PAYEE / BENEFICIARY SUPPLIER',
            'party_info'      => implode("\n", array_filter([(string) ($payReq['supplier_company'] ?? 'Supplier'), ! empty($payReq['bank_details']) ? ('Bank: ' . $payReq['bank_details']) : ''])),
            'secondary_label' => 'DISBURSEMENT DETAILS',
            'secondary_lines' => [
                ['label' => 'AP Voucher #', 'value' => (string) ($payReq['voucher_number'] ?? '-')],
                ['label' => 'Vendor Invoice #', 'value' => (string) ($payReq['vendor_invoice_no'] ?? '-')],
                ['label' => 'Payment Method', 'value' => ucwords(str_replace('_', ' ', (string) ($payReq['payment_method'] ?? 'bank_transfer')))],
                ['label' => 'Payment Reference', 'value' => (string) (($payReq['payment_reference'] ?? '') ?: 'Pending Treasury')],
            ],
            'meta_rows' => [
                ['label' => 'Payment Req #', 'value' => (string) ($payReq['request_number'] ?? '')],
                ['label' => 'Request Date', 'value' => (string) ($payReq['request_date'] ?? '')],
                ['label' => 'Vendor Invoice', 'value' => (string) ($payReq['vendor_invoice_no'] ?? '-')],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'single',
            'items'         => [
                [
                    'sku'           => (string) ($payReq['voucher_number'] ?? 'AP'),
                    'name'          => 'Settlement of Vendor Invoice ' . (string) ($payReq['vendor_invoice_no'] ?? ''),
                    'description'   => (string) ($payReq['notes'] ?? ''),
                    'meta'          => ! empty($payReq['bank_details']) ? ('Beneficiary Bank: ' . $payReq['bank_details']) : '',
                    'qty'           => '1',
                    'ordered_qty'   => '1',
                    'delivered_qty' => '1',
                    'remaining_qty' => '0',
                    'price'         => self::fmtMoney($amount),
                    'discount'      => '-',
                    'tax'           => '-',
                    'total'         => self::fmtMoney($amount),
                ],
            ],
            'totals' => [
                ['label' => 'Authorized Payment Amount', 'value' => self::fmtMoney($amount), 'is_grand' => true, 'tone' => 'primary'],
            ],
            'amount_in_words' => $amount > 0.0 ? self::amountToWords($amount, 'USD') : '',
            'hero_label'      => 'PAYMENT AMOUNT',
            'hero_value'      => self::fmtMoney($amount),
            'terms'           => 'Disbursement authorized strictly against verified 3-way matched Supplier Invoice and Goods Received Note.',
            'signatures'      => [
                ['role' => 'Requested By (AP / Procurement)', 'name' => trim((string) (($payReq['requester_first_name'] ?? '') . ' ' . ($payReq['requester_last_name'] ?? ''))), 'caption' => 'Signature & Date'],
                ['role' => 'Approved By (Finance Controller)', 'name' => trim((string) (($payReq['approver_first_name'] ?? '') . ' ' . ($payReq['approver_last_name'] ?? ''))), 'caption' => 'Approval & Stamp'],
                ['role' => 'Treasury Disbursement', 'name' => '', 'caption' => 'Paid By & Bank Ref'],
            ],
        ], $cfg);
    }

    public static function fromWarehouseMovement(array $mov, ?array $settings = null): array
    {
        $cfg   = self::settings($settings);
        $type  = strtolower((string) ($mov['movement_type'] ?? 'receipt'));
        $title = match ($type) {
            'issue'        => 'STOCK ISSUE VOUCHER',
            'adjustment'   => 'STOCK ADJUSTMENT VOUCHER',
            'transfer_out' => 'WAREHOUSE DISPATCH VOUCHER',
            'transfer_in'  => 'WAREHOUSE RECEIPT VOUCHER',
            default        => 'STOCK RECEIPT VOUCHER',
        };
        $qty   = abs((float) ($mov['quantity_change'] ?? 0));
        $total = (float) ($mov['total_cost'] ?? 0);
        $actor = trim((string) (($mov['actor_first_name'] ?? '') . ' ' . ($mov['actor_last_name'] ?? '')));

        return self::assembleDocument([
            'doc_kind'        => 'warehouse_movement',
            'title'           => $title,
            'subtitle'        => 'Enterprise Inventory & Warehouse Ledger Voucher',
            'number_label'    => 'Voucher #',
            'number'          => (string) ($mov['movement_number'] ?? ''),
            'date_label'      => 'Movement Date',
            'date'            => (string) ($mov['movement_date'] ?? date('Y-m-d')),
            'status'          => strtoupper(str_replace('_', ' ', $type)),
            'status_tone'     => in_array($type, ['receipt', 'transfer_in'], true) ? 'success' : ($type === 'adjustment' ? 'warning' : 'info'),
            'party_label'     => 'WAREHOUSE / STORE',
            'party_info'      => trim((string) (($mov['warehouse_code'] ?? '') . ' — ' . ($mov['warehouse_name'] ?? 'Warehouse'))),
            'secondary_label' => 'MOVEMENT REFERENCE',
            'secondary_lines' => [
                ['label' => 'Reason Code', 'value' => ucwords(str_replace('_', ' ', (string) ($mov['reason_code'] ?? $type)))],
                ['label' => 'External Ref', 'value' => (string) (($mov['reference_number'] ?? '') ?: '-')],
                ['label' => 'Batch / Lot', 'value' => (string) (($mov['batch_number'] ?? '') ?: 'N/A')],
                ['label' => 'Balance After', 'value' => self::fmtQty((float) ($mov['balance_after'] ?? 0))],
            ],
            'meta_rows' => [
                ['label' => 'Voucher #', 'value' => (string) ($mov['movement_number'] ?? '')],
                ['label' => 'Date', 'value' => (string) ($mov['movement_date'] ?? '')],
                ['label' => 'GL Journal', 'value' => ! empty($mov['journal_entry_id']) ? ('JE #' . $mov['journal_entry_id']) : 'N/A'],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'single',
            'items'         => [
                [
                    'sku'           => (string) ($mov['sku'] ?? 'SKU'),
                    'name'          => (string) ($mov['item_name'] ?? 'Inventory Item'),
                    'description'   => (string) ($mov['notes'] ?? ''),
                    'meta'          => ! empty($mov['batch_number']) ? ('Batch: ' . $mov['batch_number']) : '',
                    'qty'           => (((float) ($mov['quantity_change'] ?? 0) >= 0) ? '+' : '-') . self::fmtQty($qty) . (! empty($mov['uom_code']) ? (' ' . $mov['uom_code']) : ''),
                    'ordered_qty'   => self::fmtQty($qty),
                    'delivered_qty' => self::fmtQty($qty),
                    'remaining_qty' => '0',
                    'price'         => self::fmtMoney((float) ($mov['unit_cost'] ?? 0)),
                    'discount'      => '-',
                    'tax'           => '-',
                    'total'         => self::fmtMoney($total),
                ],
            ],
            'totals' => [
                ['label' => 'Movement Valuation', 'value' => self::fmtMoney($total), 'is_grand' => true, 'tone' => 'primary'],
            ],
            'hero_label' => 'VALUATION IMPACT',
            'hero_value' => self::fmtMoney($total),
            'comments'   => trim((string) ($mov['notes'] ?? '')),
            'terms'      => 'Inventory movement recorded in real time with perpetual FIFO/Weighted Average valuation and audit trail.',
            'signatures' => [
                ['role' => 'Prepared / Posted By', 'name' => $actor, 'caption' => 'Storekeeper Signature & Date'],
                ['role' => 'Verified By', 'name' => '', 'caption' => 'Warehouse Manager / Audit'],
            ],
        ], $cfg);
    }

    public static function fromWarehouseTransfer(array $trf, ?array $settings = null): array
    {
        $cfg      = self::settings($settings);
        $docItems = [];

        foreach ($trf['items'] ?? [] as $line) {
            $req        = (float) ($line['requested_qty'] ?? 0);
            $disp       = (float) ($line['dispatched_qty'] ?? 0);
            $recv       = (float) ($line['received_qty'] ?? 0);
            $docItems[] = [
                'sku'           => (string) ($line['sku'] ?? 'SKU'),
                'name'          => (string) ($line['item_name'] ?? 'Item'),
                'description'   => ! empty($line['batch_number']) ? ('Batch: ' . $line['batch_number']) : '',
                'meta'          => '',
                'qty'           => self::fmtQty($req),
                'ordered_qty'   => self::fmtQty($req),
                'delivered_qty' => self::fmtQty($recv > 0 ? $recv : $disp),
                'remaining_qty' => self::fmtQty(max(0.0, $disp - $recv)),
                'price'         => self::fmtMoney((float) ($line['unit_cost'] ?? 0)),
                'discount'      => '-',
                'tax'           => '-',
                'total'         => self::fmtMoney((float) ($line['line_value'] ?? 0)),
            ];
        }

        $status = strtolower((string) ($trf['status'] ?? 'pending'));
        $total  = (float) ($trf['total_value'] ?? 0);

        return self::assembleDocument([
            'doc_kind'        => 'warehouse_transfer',
            'title'           => 'INTER-WAREHOUSE STOCK TRANSFER NOTE',
            'subtitle'        => 'Internal Multi-Warehouse Dispatch & Receiving Control',
            'number_label'    => 'Transfer #',
            'number'          => (string) ($trf['transfer_number'] ?? ''),
            'date_label'      => 'Transfer Date',
            'date'            => (string) ($trf['transfer_date'] ?? date('Y-m-d')),
            'status'          => strtoupper(str_replace('_', ' ', $status)),
            'status_tone'     => $status === 'received' ? 'success' : ($status === 'in_transit' ? 'warning' : 'info'),
            'party_label'     => 'DESTINATION WAREHOUSE',
            'party_info'      => trim((string) (($trf['dest_warehouse_code'] ?? '') . ' — ' . ($trf['dest_warehouse_name'] ?? 'Destination'))),
            'secondary_label' => 'DISPATCH ORIGIN & TIMESTAMPS',
            'secondary_lines' => [
                ['label' => 'Source Warehouse', 'value' => trim((string) (($trf['source_warehouse_code'] ?? '') . ' — ' . ($trf['source_warehouse_name'] ?? 'Source')))],
                ['label' => 'Dispatched At', 'value' => (string) (($trf['dispatched_at'] ?? '') ?: 'Pending Dispatch')],
                ['label' => 'Received At', 'value' => (string) (($trf['received_at'] ?? '') ?: 'In Transit / Pending')],
            ],
            'meta_rows' => [
                ['label' => 'Transfer #', 'value' => (string) ($trf['transfer_number'] ?? '')],
                ['label' => 'Transfer Date', 'value' => (string) ($trf['transfer_date'] ?? '')],
                ['label' => 'Lines', 'value' => (string) count($docItems)],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'delivery',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Total Transferred Cost Value', 'value' => self::fmtMoney($total), 'is_grand' => true, 'tone' => 'primary'],
            ],
            'hero_label' => 'TRANSFER VALUE',
            'hero_value' => self::fmtMoney($total),
            'comments'   => trim((string) ($trf['notes'] ?? '')),
            'terms'      => 'Goods remain tracked in transit until signed off and received at the Destination Warehouse.',
            'signatures' => [
                ['role' => 'Dispatched By (Source Store)', 'name' => '', 'caption' => 'Signature & Date'],
                ['role' => 'Carrier / Driver', 'name' => '', 'caption' => 'Name, Vehicle & Signature'],
                ['role' => 'Received By (Destination Store)', 'name' => '', 'caption' => 'Signature, Date & Stamp'],
            ],
        ], $cfg);
    }

    public static function fromWarehouseStocktake(array $st, ?array $settings = null): array
    {
        $cfg      = self::settings($settings);
        $docItems = [];

        foreach ($st['lines'] ?? [] as $line) {
            $sys        = (float) ($line['system_qty'] ?? 0);
            $cnt        = $line['counted_qty'] !== null ? (float) $line['counted_qty'] : null;
            $var        = (float) ($line['variance_qty'] ?? 0);
            $docItems[] = [
                'sku'           => (string) ($line['sku'] ?? 'SKU'),
                'name'          => (string) ($line['item_name'] ?? 'Item'),
                'description'   => ! empty($line['uom_code']) ? ('UOM: ' . $line['uom_code']) : '',
                'meta'          => $cnt === null ? 'Pending Physical Count' : ('Variance: ' . ($var >= 0 ? '+' : '') . self::fmtQty($var)),
                'qty'           => $cnt !== null ? self::fmtQty($cnt) : '___',
                'ordered_qty'   => self::fmtQty($sys),
                'delivered_qty' => $cnt !== null ? self::fmtQty($cnt) : '___',
                'remaining_qty' => ($var >= 0 ? '+' : '') . self::fmtQty($var),
                'price'         => self::fmtMoney((float) ($line['unit_cost'] ?? 0)),
                'discount'      => '-',
                'tax'           => '-',
                'total'         => self::fmtMoney((float) ($line['variance_value'] ?? 0)),
            ];
        }

        $status = strtolower((string) ($st['status'] ?? 'open'));
        $varVal = (float) ($st['total_variance_value'] ?? 0);

        return self::assembleDocument([
            'doc_kind'        => 'warehouse_stocktake',
            'title'           => 'PHYSICAL STOCKTAKING & VARIANCE SHEET',
            'subtitle'        => (string) ($st['scope_label'] ?? 'Warehouse Physical Inventory Audit'),
            'number_label'    => 'Stocktake #',
            'number'          => (string) ($st['stocktake_number'] ?? ''),
            'date_label'      => 'Count Date',
            'date'            => (string) ($st['count_date'] ?? date('Y-m-d')),
            'status'          => strtoupper($status),
            'status_tone'     => $status === 'posted' ? 'success' : 'warning',
            'party_label'     => 'AUDITED WAREHOUSE',
            'party_info'      => trim((string) (($st['warehouse_code'] ?? '') . ' — ' . ($st['warehouse_name'] ?? 'Warehouse'))),
            'secondary_label' => 'AUDIT SUMMARY',
            'secondary_lines' => [
                ['label' => 'Scope', 'value' => (string) ($st['scope_label'] ?? 'Full Count')],
                ['label' => 'Items Counted', 'value' => (string) ($st['total_items_counted'] ?? 0) . ' / ' . count($docItems)],
                ['label' => 'Posted At', 'value' => (string) (($st['posted_at'] ?? '') ?: 'Not Yet Reconciled')],
            ],
            'meta_rows' => [
                ['label' => 'Stocktake #', 'value' => (string) ($st['stocktake_number'] ?? '')],
                ['label' => 'Count Date', 'value' => (string) ($st['count_date'] ?? '')],
                ['label' => 'Total SKUs', 'value' => (string) count($docItems)],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'delivery',
            'items'         => $docItems,
            'totals'        => [
                ['label' => 'Net Inventory Variance Value', 'value' => self::fmtMoney($varVal), 'is_grand' => true, 'tone' => abs($varVal) > 0.01 ? 'danger' : 'success'],
            ],
            'hero_label' => 'NET VARIANCE',
            'hero_value' => self::fmtMoney($varVal),
            'comments'   => trim((string) ($st['notes'] ?? '')),
            'terms'      => 'All physical variances reconciled upon posting generate automatic Stock Adjustment vouchers and General Ledger shrinkage/surplus entries.',
            'signatures' => [
                ['role' => 'Count Team Lead', 'name' => '', 'caption' => 'Signature & Date'],
                ['role' => 'Warehouse Manager', 'name' => '', 'caption' => 'Verification & Stamp'],
                ['role' => 'Internal Audit / Finance', 'name' => '', 'caption' => 'Reconciliation Sign-Off'],
            ],
        ], $cfg);
    }

    public static function fromFleetAllocation(array $alc, ?array $settings = null): array
    {
        $cfg    = self::settings($settings);
        $driver = trim((string) (($alc['driver_first_name'] ?? '') . ' ' . ($alc['driver_last_name'] ?? '')));
        $status = strtolower((string) ($alc['status'] ?? 'active'));

        return self::assembleDocument([
            'doc_kind'     => 'fleet_allocation',
            'title'        => 'VEHICLE ALLOCATION & GATE PASS',
            'subtitle'     => 'Authorized Fleet Dispatch & Trip Control Voucher',
            'number_label' => 'Allocation #',
            'number'       => (string) ($alc['allocation_number'] ?? ''),
            'date_label'   => 'Dispatch Date',
            'date'         => (string) ($alc['start_date'] ?? date('Y-m-d')),
            'due_label'    => 'Expected Return',
            'valid_until'  => (string) ($alc['expected_return_date'] ?? ''),
            'status'       => strtoupper($status),
            'status_tone'  => $status === 'returned' ? 'success' : 'info',
            'party_label'  => 'ALLOCATED VEHICLE',
            'party_info'   => implode("\n", array_filter([
                trim((string) (($alc['registration_number'] ?? '') . ' — ' . ($alc['make'] ?? '') . ' ' . ($alc['model'] ?? ''))),
                ! empty($alc['fleet_code']) ? ('Fleet Code: ' . $alc['fleet_code']) : '',
                ! empty($alc['department_name']) ? ('Department: ' . $alc['department_name']) : '',
            ])),
            'secondary_label' => 'TRIP & ODOMETER DETAILS',
            'secondary_lines' => [
                ['label' => 'Assigned Driver', 'value' => $driver !== '' ? $driver : 'Pool Driver'],
                ['label' => 'Destination', 'value' => (string) (($alc['destination'] ?? '') ?: '-')],
                ['label' => 'Start Odometer', 'value' => self::fmtNumber((float) ($alc['start_odometer_km'] ?? 0), 1) . ' km'],
                ['label' => 'Return Odometer', 'value' => isset($alc['end_odometer_km']) && $alc['end_odometer_km'] !== null ? (self::fmtNumber((float) $alc['end_odometer_km'], 1) . ' km') : 'In Field'],
            ],
            'meta_rows' => [
                ['label' => 'Allocation #', 'value' => (string) ($alc['allocation_number'] ?? '')],
                ['label' => 'Plate #', 'value' => (string) ($alc['registration_number'] ?? '')],
                ['label' => 'Distance Logged', 'value' => self::fmtNumber((float) ($alc['distance_km'] ?? 0), 1) . ' km'],
            ],
            'show_prices'   => false,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'single',
            'items'         => [
                [
                    'sku'           => (string) ($alc['fleet_code'] ?? 'FLT'),
                    'name'          => (string) ($alc['purpose'] ?? 'Authorized Fleet Trip'),
                    'description'   => ! empty($alc['destination']) ? ('Destination: ' . $alc['destination']) : '',
                    'meta'          => (string) ($alc['notes'] ?? ''),
                    'qty'           => self::fmtNumber((float) ($alc['distance_km'] ?? 0), 1) . ' km',
                    'ordered_qty'   => '1',
                    'delivered_qty' => '1',
                    'remaining_qty' => '0',
                    'price'         => '-',
                    'discount'      => '-',
                    'tax'           => '-',
                    'total'         => '-',
                ],
            ],
            'totals' => [
                ['label' => 'Total Distance Covered', 'value' => self::fmtNumber((float) ($alc['distance_km'] ?? 0), 1) . ' km', 'is_grand' => true, 'tone' => 'primary'],
            ],
            'hero_label' => 'TRIP DISTANCE',
            'hero_value' => self::fmtNumber((float) ($alc['distance_km'] ?? 0), 1) . ' km',
            'comments'   => trim((string) ($alc['notes'] ?? '')),
            'terms'      => 'Driver must inspect tires, fluids, safety kit, and log odometer readings accurately before departure and upon return.',
            'signatures' => [
                ['role' => 'Fleet Officer / Dispatcher', 'name' => '', 'caption' => 'Authorization & Date'],
                ['role' => 'Driver Acknowledgement', 'name' => $driver, 'caption' => 'Signature & Time Out/In'],
                ['role' => 'Security Gate Check', 'name' => '', 'caption' => 'Gate Verification Stamp'],
            ],
        ], $cfg);
    }

    public static function fromFleetMaintenance(array $mnt, ?array $settings = null): array
    {
        $cfg    = self::settings($settings);
        $status = strtolower((string) ($mnt['status'] ?? 'scheduled'));
        $cost   = (float) ($mnt['actual_cost'] ?? 0) > 0 ? (float) $mnt['actual_cost'] : (float) ($mnt['estimated_cost'] ?? 0);

        return self::assembleDocument([
            'doc_kind'     => 'fleet_maintenance',
            'title'        => 'FLEET MAINTENANCE WORK ORDER',
            'subtitle'     => 'Vehicle Service Authorization & Workshop Completion Record',
            'number_label' => 'Work Order #',
            'number'       => (string) ($mnt['schedule_number'] ?? ''),
            'date_label'   => 'Scheduled Date',
            'date'         => (string) ($mnt['scheduled_date'] ?? date('Y-m-d')),
            'status'       => strtoupper(str_replace('_', ' ', $status)),
            'status_tone'  => $status === 'completed' ? 'success' : ($status === 'overdue' ? 'danger' : 'warning'),
            'party_label'  => 'SERVICE PROVIDER / WORKSHOP',
            'party_info'   => implode("\n", array_filter([
                (string) (($mnt['service_provider'] ?? '') ?: 'Authorized Workshop'),
                'Vehicle: ' . trim((string) (($mnt['registration_number'] ?? '') . ' — ' . ($mnt['make'] ?? '') . ' ' . ($mnt['model'] ?? ''))),
            ])),
            'secondary_label' => 'SERVICE SPECIFICATION',
            'secondary_lines' => [
                ['label' => 'Maintenance Type', 'value' => ucwords(str_replace('_', ' ', (string) ($mnt['maintenance_type'] ?? 'preventive_service')))],
                ['label' => 'Priority', 'value' => strtoupper((string) ($mnt['priority'] ?? 'normal'))],
                ['label' => 'Due / Comp. Odometer', 'value' => self::fmtNumber((float) (($mnt['completed_odometer_km'] ?? '') ?: ($mnt['due_odometer_km'] ?? ($mnt['current_odometer_km'] ?? 0))), 1) . ' km'],
                ['label' => 'Completed Date', 'value' => (string) (($mnt['completed_date'] ?? '') ?: 'Pending')],
            ],
            'meta_rows' => [
                ['label' => 'Work Order #', 'value' => (string) ($mnt['schedule_number'] ?? '')],
                ['label' => 'Plate #', 'value' => (string) ($mnt['registration_number'] ?? '')],
                ['label' => 'Priority', 'value' => strtoupper((string) ($mnt['priority'] ?? 'normal'))],
            ],
            'show_prices'   => true,
            'show_sku'      => true,
            'show_discount' => false,
            'show_tax'      => false,
            'qty_columns'   => 'single',
            'items'         => [
                [
                    'sku'           => (string) ($mnt['fleet_code'] ?? 'MNT'),
                    'name'          => (string) ($mnt['title'] ?? 'Scheduled Maintenance'),
                    'description'   => (string) ($mnt['work_notes'] ?? ''),
                    'meta'          => '',
                    'qty'           => '1',
                    'ordered_qty'   => '1',
                    'delivered_qty' => '1',
                    'remaining_qty' => '0',
                    'price'         => self::fmtMoney($cost),
                    'discount'      => '-',
                    'tax'           => '-',
                    'total'         => self::fmtMoney($cost),
                ],
            ],
            'totals' => [
                ['label' => 'Estimated Service Cost', 'value' => self::fmtMoney((float) ($mnt['estimated_cost'] ?? 0)), 'is_grand' => false, 'tone' => null],
                ['label' => 'Actual / Authorized Cost', 'value' => self::fmtMoney($cost), 'is_grand' => true, 'tone' => 'primary'],
            ],
            'hero_label' => 'WORK ORDER COST',
            'hero_value' => self::fmtMoney($cost),
            'comments'   => trim((string) ($mnt['work_notes'] ?? '')),
            'terms'      => 'All replaced parts must be returned for inspection unless waived. Any cost exceeding the estimated amount by >10% requires prior Fleet Manager approval.',
            'signatures' => [
                ['role' => 'Fleet Manager Authorization', 'name' => '', 'caption' => 'Signature & Date'],
                ['role' => 'Workshop Supervisor', 'name' => '', 'caption' => 'Completion Sign-Off & Stamp'],
            ],
        ], $cfg);
    }

    /**
     * @param array<string, mixed>      $slip
     * @param array<string, mixed>|null $settings
     *
     * @return array<string, mixed>
     */
    public static function fromPayslip(object $item, array $slip, ?array $settings = null): array
    {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $itemId      = (int) ($item->payroll_item_id ?? ($slip['payroll_item_id'] ?? 0));
        $periodStart = (string) ($slip['period_start'] ?? ($item->period_start ?? date('Y-m-01')));
        $periodTs    = strtotime($periodStart);
        $year        = $periodTs !== false ? date('Y', $periodTs) : date('Y');
        $number      = $itemId > 0 ? sprintf('PS/%s/%04d', $year, $itemId) : 'PS-DRAFT';
        $runRef      = trim((string) ($slip['run_reference'] ?? ''));

        $empName  = trim((string) ($slip['employee_name'] ?? trim((string) ($item->first_name ?? '') . ' ' . (string) ($item->last_name ?? ''))));
        $username = trim((string) ($slip['username'] ?? ($item->username ?? '')));
        $payType  = ucfirst((string) ($item->pay_type ?? ($slip['pay_type'] ?? 'monthly')));
        $empLines = [$empName !== '' ? $empName : 'Employee'];

        if ($username !== '') {
            $empLines[] = 'Employee ID / Username: ' . $username;
        }
        if (! empty($item->email)) {
            $empLines[] = 'Email: ' . (string) $item->email;
        }
        if (! empty($item->phone_number)) {
            $empLines[] = 'Phone: ' . (string) $item->phone_number;
        }
        $empLines[] = 'Pay Basis: ' . $payType;

        $totalHours = round((float) ($item->total_hours ?? ($slip['total_hours'] ?? 0.0)), 2);
        $basic      = round((float) ($item->basic_salary ?? ($slip['basic_salary'] ?? 0.0)), 2);
        $allowances = round((float) ($item->allowances ?? ($slip['allowances'] ?? 0.0)), 2);
        $deductions = round((float) ($item->deductions ?? ($slip['deductions'] ?? 0.0)), 2);
        $gross      = round($basic + $allowances, 2);
        $netPay     = round((float) ($item->net_pay ?? ($slip['net_pay'] ?? max(0.0, $gross - $deductions))), 2);

        $docItems = [
            [
                'sku'         => 'BASE',
                'name'        => 'Basic Salary',
                'description' => 'Contractual base remuneration (' . $payType . ')',
                'meta'        => $totalHours > 0.0 ? 'Worked Hours: ' . self::fmtQty($totalHours) . 'h' : '',
                'qty'         => $totalHours > 0.0 ? self::fmtQty($totalHours) . ' hrs' : '1',
                'price'       => self::fmtMoney($basic),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($basic),
            ],
        ];

        if ($allowances > 0.0) {
            $docItems[] = [
                'sku'         => 'ALW',
                'name'        => 'Allowances & Benefits',
                'description' => 'Housing, transport, and recurring taxable allowances',
                'meta'        => '',
                'qty'         => '1',
                'price'       => self::fmtMoney($allowances),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($allowances),
            ];
        }

        if ($deductions > 0.0) {
            $docItems[] = [
                'sku'         => 'DED',
                'name'        => 'Statutory & Other Deductions',
                'description' => 'PAYE, social security, NHIF, loan & payroll recoveries',
                'meta'        => '',
                'qty'         => '1',
                'price'       => '-' . self::fmtMoney($deductions),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => '-' . self::fmtMoney($deductions),
            ];
        }

        $docTotals = [
            ['label' => 'Basic Salary', 'value' => self::fmtMoney($basic), 'is_grand' => false, 'tone' => null],
            ['label' => 'Allowances', 'value' => self::fmtMoney($allowances), 'is_grand' => false, 'tone' => null],
            ['label' => 'Gross Earnings', 'value' => self::fmtMoney($gross), 'is_primary' => true, 'is_grand' => false, 'tone' => 'primary'],
            ['label' => 'Total Deductions', 'value' => '-' . self::fmtMoney($deductions), 'is_paid' => true, 'is_grand' => false, 'tone' => null],
            ['label' => 'Net Salary Payable', 'value' => self::fmtMoney($netPay), 'is_grand' => true, 'tone' => 'primary'],
        ];

        $rawStatus             = strtolower(trim((string) ($item->status ?? ($slip['status'] ?? 'draft'))));
        [$status, $statusTone] = match ($rawStatus) {
            'paid'                  => ['PAID', 'success'],
            'approved'              => ['VALIDATED', 'info'],
            'canceled', 'cancelled' => ['CANCELLED', 'danger'],
            default                 => ['DRAFT', 'warning'],
        };

        $paidDate    = trim((string) ($item->paid_date ?? ($slip['paid_date'] ?? '')));
        $periodLabel = trim((string) ($slip['period_label'] ?? '—'));

        $metaRows = [
            ['label' => 'Payslip #', 'value' => $number],
            ['label' => 'Pay Run', 'value' => $runRef !== '' ? $runRef : 'Off-Cycle'],
            ['label' => 'Pay Period', 'value' => $periodLabel],
            ['label' => 'Payment Date', 'value' => $paidDate !== '' ? self::fmtDate($paidDate) : 'Pending'],
            ['label' => 'Currency', 'value' => $currencyCode . ' (' . $currencySymbol . ')'],
        ];

        $settlementInfo = implode("\n", array_filter([
            'Salary Journal: 6200 - Salaries & Payroll Expense',
            $runRef !== '' ? 'Batch Reference: ' . $runRef : '',
            'Payment Status: ' . $status,
        ]));

        $terms = "1. Please review all earnings, allowances, and statutory deductions carefully and report any discrepancy within 7 working days.\n"
            . "2. Statutory deductions (PAYE, NSSF, WCF, SDL, NHIF) are remitted in accordance with applicable tax regulations.\n"
            . '3. This payslip is an official confidential payroll record issued by ' . $companyName . '.';

        return self::assembleDocument([
            'doc_kind'              => 'payslip',
            'title'                 => 'Employee Payslip',
            'subtitle'              => 'Official Remuneration & Statutory Statement',
            'number_label'          => 'Payslip #',
            'number'                => $number,
            'date_label'            => 'Pay Period',
            'date'                  => $periodLabel,
            'due_label'             => 'Payment Date',
            'valid_until'           => $paidDate !== '' ? self::fmtDate($paidDate) : 'Pending',
            'status'                => $status,
            'status_tone'           => $statusTone,
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'EMPLOYEE',
            'party_info'            => implode("\n", $empLines),
            'secondary_label'       => 'PAYSLIP DETAILS',
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => false,
            'show_ribbon'           => true,
            'payment_communication' => $number,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $netPay > 0.0 ? self::amountToWords($netPay, $currencyCode) : '',
            'hero_label'            => 'NET SALARY',
            'hero_value'            => self::fmtMoney($netPay),
            'comments'              => trim((string) ($item->notes ?? ($slip['notes'] ?? ''))),
            'bank_details'          => $settlementInfo,
            'terms'                 => $terms,
            'signatures'            => [
                ['role' => 'Authorized Signatory', 'name' => '', 'caption' => 'Payroll / Finance Officer & Stamp'],
                ['role' => 'Employee Acknowledgement', 'name' => $empName, 'caption' => 'Signature & Date'],
            ],
        ], $cfg);
    }

    /**
     * @param array<string, mixed>       $runData
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed>|null  $settings
     *
     * @return array<string, mixed>
     */
    public static function fromPayRun(
        array $runData,
        array $items,
        float $sumBasic,
        float $sumAllowances,
        float $sumDeductions,
        float $sumNet,
        ?array $settings = null,
    ): array {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $runRef      = (string) ($runData['reference'] ?? ('PR/' . date('Y') . '/0000'));
        $periodLabel = (string) ($runData['period_label'] ?? '—');
        $sumGross    = round($sumBasic + $sumAllowances, 2);

        $docItems = [];

        foreach ($items as $slip) {
            $empName   = trim((string) ($slip['employee_name'] ?? 'Employee'));
            $username  = trim((string) ($slip['username'] ?? ''));
            $payType   = ucfirst((string) ($slip['pay_type'] ?? 'monthly'));
            $hours     = round((float) ($slip['total_hours'] ?? 0.0), 2);
            $basic     = round((float) ($slip['basic_salary'] ?? 0.0), 2);
            $allow     = round((float) ($slip['allowances'] ?? 0.0), 2);
            $deduct    = round((float) ($slip['deductions'] ?? 0.0), 2);
            $net       = round((float) ($slip['net_pay'] ?? 0.0), 2);
            $slipState = (string) ($slip['status_label'] ?? 'Draft');

            $docItems[] = [
                'sku'         => $username,
                'name'        => $empName,
                'description' => $payType . ' · ' . $slipState,
                'meta'        => 'Allowances: +' . self::fmtMoney($allow) . ' | Deductions: -' . self::fmtMoney($deduct),
                'qty'         => $hours > 0.0 ? self::fmtQty($hours) . ' hrs' : '1',
                'price'       => self::fmtMoney($basic),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($net),
            ];
        }

        $docTotals = [
            ['label' => 'Basic Salaries', 'value' => self::fmtMoney($sumBasic), 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Allowances', 'value' => self::fmtMoney($sumAllowances), 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Gross Payroll', 'value' => self::fmtMoney($sumGross), 'is_primary' => true, 'is_grand' => false, 'tone' => 'primary'],
            ['label' => 'Total Deductions', 'value' => '-' . self::fmtMoney($sumDeductions), 'is_paid' => true, 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Net Disbursement', 'value' => self::fmtMoney($sumNet), 'is_grand' => true, 'tone' => 'primary'],
        ];

        $rawStatus             = strtolower(trim((string) ($runData['status'] ?? 'draft')));
        [$status, $statusTone] = match ($rawStatus) {
            'paid'                  => ['PAID', 'success'],
            'approved'              => ['APPROVED', 'info'],
            'canceled', 'cancelled' => ['CANCELLED', 'danger'],
            default                 => ['DRAFT', 'warning'],
        };

        $paidAt   = trim((string) ($runData['paid_at'] ?? ''));
        $created  = trim((string) ($runData['created_at'] ?? ''));
        $metaRows = [
            ['label' => 'Pay Run #', 'value' => $runRef],
            ['label' => 'Pay Period', 'value' => $periodLabel],
            ['label' => 'Employees', 'value' => count($items) . ' staff'],
            ['label' => 'Paid At', 'value' => $paidAt !== '' ? self::fmtDate($paidAt) : 'Pending'],
            ['label' => 'Currency', 'value' => $currencyCode . ' (' . $currencySymbol . ')'],
        ];

        $batchSummary = implode("\n", array_filter([
            'All Active Eligible Employees (' . count($items) . ' payslips)',
            'Period: ' . $periodLabel,
            $created !== '' ? 'Created: ' . self::fmtDate($created) : '',
        ]));

        $terms = "1. This Pay Run Register summarizes employee compensation approved for disbursement.\n"
            . "2. Upon payment confirmation, net payroll and statutory liabilities are posted to General Ledger.\n"
            . '3. Prepared exclusively for internal finance, audit, and disbursement authorization at ' . $companyName . '.';

        return self::assembleDocument([
            'doc_kind'              => 'pay_run',
            'title'                 => 'Pay Run Register',
            'subtitle'              => 'Authorized Employee Payroll Disbursement Schedule',
            'number_label'          => 'Pay Run #',
            'number'                => $runRef,
            'date_label'            => 'Pay Period',
            'date'                  => $periodLabel,
            'due_label'             => 'Paid At',
            'valid_until'           => $paidAt !== '' ? self::fmtDate($paidAt) : 'Pending',
            'status'                => $status,
            'status_tone'           => $statusTone,
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'PAYROLL BATCH',
            'party_info'            => $batchSummary,
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => false,
            'show_ribbon'           => true,
            'payment_communication' => $runRef,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $sumNet > 0.0 ? self::amountToWords($sumNet, $currencyCode) : '',
            'hero_label'            => 'TOTAL NET PAY',
            'hero_value'            => self::fmtMoney($sumNet),
            'comments'              => trim((string) ($runData['notes'] ?? '')),
            'bank_details'          => "Journal: 6200 - Salaries & Payroll Expense\nBatch Reference: " . $runRef,
            'terms'                 => $terms,
            'signatures'            => [
                ['role' => 'Prepared By', 'name' => '', 'caption' => 'Payroll Officer & Date'],
                ['role' => 'Approved By', 'name' => '', 'caption' => 'Finance Controller / Director & Stamp'],
            ],
        ], $cfg);
    }

    /**
     * @param list<array<string, mixed>> $runs
     * @param array<string, int>         $counts
     * @param array<string, mixed>|null  $settings
     *
     * @return array<string, mixed>
     */
    public static function fromPayrollReport(
        array $runs,
        array $counts,
        float $totalPaidNet,
        float $totalPendingNet,
        float $sumGross,
        float $sumNet,
        ?array $settings = null,
    ): array {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $docItems      = [];
        $totalPayslips = 0;
        $sumDeductions = 0.0;

        foreach ($runs as $run) {
            $empCount = (int) ($run['employees_count'] ?? 0);
            $gross    = round((float) ($run['total_gross'] ?? 0.0), 2);
            $deduct   = round((float) ($run['total_deductions'] ?? 0.0), 2);
            $net      = round((float) ($run['total_net'] ?? 0.0), 2);
            $totalPayslips += $empCount;
            $sumDeductions += $deduct;

            $docItems[] = [
                'sku'         => '',
                'name'        => (string) ($run['reference'] ?? ''),
                'description' => (string) ($run['period_label'] ?? '') . ' · ' . (string) ($run['status_label'] ?? ''),
                'meta'        => 'Gross: ' . self::fmtMoney($gross) . ' | Deductions: -' . self::fmtMoney($deduct),
                'qty'         => (string) $empCount,
                'price'       => self::fmtMoney($gross),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($net),
            ];
        }

        $number   = 'PR-SUM/' . date('Y-m');
        $metaRows = [
            ['label' => 'Report #', 'value' => $number],
            ['label' => 'Generated', 'value' => date('Y-m-d')],
            ['label' => 'Pay Runs', 'value' => (string) ($counts['all'] ?? count($runs))],
            ['label' => 'Payslips', 'value' => (string) $totalPayslips],
            ['label' => 'Currency', 'value' => $currencyCode . ' (' . $currencySymbol . ')'],
        ];

        $docTotals = [
            ['label' => 'Paid Net Payroll', 'value' => self::fmtMoney($totalPaidNet), 'is_paid' => true, 'is_grand' => false, 'tone' => 'success'],
            ['label' => 'Pending Approval / Payout', 'value' => self::fmtMoney($totalPendingNet), 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Gross Payroll', 'value' => self::fmtMoney($sumGross), 'is_primary' => true, 'is_grand' => false, 'tone' => 'primary'],
            ['label' => 'Total Deductions', 'value' => '-' . self::fmtMoney($sumDeductions), 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Net Payroll', 'value' => self::fmtMoney($sumNet), 'is_grand' => true, 'tone' => 'primary'],
        ];

        return self::assembleDocument([
            'doc_kind'              => 'payroll_summary',
            'title'                 => 'Payroll Summary',
            'subtitle'              => 'Executive Payroll Cost & Disbursement Statement',
            'number_label'          => 'Report #',
            'number'                => $number,
            'date_label'            => 'Generated',
            'date'                  => date('Y-m-d'),
            'status'                => 'ISSUED',
            'status_tone'           => 'info',
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'PREPARED FOR',
            'party_info'            => $companyName . "\nFinance & Executive Payroll Review\nTotal Runs: " . count($runs),
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => false,
            'show_ribbon'           => false,
            'payment_communication' => $number,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $sumNet > 0.0 ? self::amountToWords($sumNet, $currencyCode) : '',
            'hero_label'            => 'TOTAL NET PAYROLL',
            'hero_value'            => self::fmtMoney($sumNet),
            'bank_details'          => 'Paid Net: ' . self::fmtMoney($totalPaidNet) . "\nPending Net: " . self::fmtMoney($totalPendingNet),
            'terms'                 => 'Consolidated payroll register generated from approved and draft pay runs for ' . $companyName . '.',
            'signatures'            => [
                ['role' => 'Prepared By', 'name' => '', 'caption' => 'Payroll / HR Office & Date'],
                ['role' => 'Reviewed By', 'name' => '', 'caption' => 'Finance Controller & Stamp'],
            ],
        ], $cfg);
    }

    /**
     * @param array<string, mixed>      $normalized
     * @param array<string, mixed>|null $settings
     *
     * @return array<string, mixed>
     */
    public static function fromExpense(object $expenseInfo, array $normalized, ?array $settings = null): array
    {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $expenseId   = (int) ($expenseInfo->expense_id ?? ($normalized['expense_id'] ?? 0));
        $reference   = (string) ($normalized['reference'] ?? sprintf('EXP/%s/%04d', date('Y'), max(0, $expenseId)));
        $dateRaw     = (string) ($normalized['date'] ?? ($expenseInfo->date ?? date('Y-m-d')));
        $dateDisplay = self::fmtDate(substr($dateRaw, 0, 10));
        $netAmount   = round((float) ($normalized['amount'] ?? ($expenseInfo->amount ?? 0.0)), 2);
        $taxAmount   = round((float) ($normalized['tax_amount'] ?? ($expenseInfo->tax_amount ?? 0.0)), 2);
        $totalAmount = round((float) ($normalized['total_amount'] ?? ($netAmount + $taxAmount)), 2);
        $category    = trim((string) ($normalized['category_name'] ?? ($expenseInfo->category_name ?? 'General')));
        $payMethod   = trim((string) ($normalized['payment_type'] ?? ($expenseInfo->payment_type ?? 'Cash')));
        $empName     = trim((string) ($normalized['employee_name'] ?? 'Staff'));
        $supplier    = trim((string) ($normalized['supplier_name'] ?? ($expenseInfo->supplier_name ?? '')));
        $taxCode     = trim((string) ($normalized['supplier_tax_code'] ?? ($expenseInfo->supplier_tax_code ?? '')));
        $desc        = trim((string) ($normalized['description'] ?? ($expenseInfo->description ?? '')));

        $partyLines = [$supplier !== '' ? $supplier : ('Employee Reimbursable / Payee: ' . $empName)];
        if ($supplier !== '') {
            $partyLines[] = 'Submitted By: ' . $empName;
        }
        if ($taxCode !== '') {
            $partyLines[] = 'Vendor Tax / Receipt #: ' . $taxCode;
        }
        $partyLines[] = 'Expense Category: ' . $category;

        $statusRaw                  = strtolower((string) ($normalized['approval_status'] ?? 'approved'));
        [$statusLabel, $statusTone] = match ($statusRaw) {
            'pending_approval' => ['PENDING APPROVAL', 'warning'],
            'rejected'         => ['REJECTED', 'danger'],
            'deleted'          => ['DELETED', 'danger'],
            default            => ['APPROVED', 'success'],
        };

        $jeId     = (int) ($normalized['journal_entry_id'] ?? 0);
        $deptName = trim((string) ($normalized['department_name'] ?? ''));
        $ccName   = trim((string) ($normalized['cost_centre_name'] ?? ''));
        $metaRows = [
            ['label' => 'Voucher #', 'value' => $reference],
            ['label' => 'Expense Date', 'value' => $dateDisplay],
            ['label' => 'Category', 'value' => $category],
            ['label' => 'Paid By', 'value' => $payMethod],
            ['label' => 'Currency', 'value' => $currencyCode . ' (' . $currencySymbol . ')'],
        ];

        $docItems = [
            [
                'sku'         => 'EXP-' . $expenseId,
                'name'        => $desc !== '' ? $desc : $category,
                'description' => 'Category: ' . $category . ($deptName !== '' ? ' · Dept: ' . $deptName : '') . ($ccName !== '' ? ' · Cost Centre: ' . $ccName : ''),
                'meta'        => $taxCode !== '' ? 'Tax Ref / Code: ' . $taxCode : '',
                'qty'         => '1',
                'price'       => self::fmtMoney($netAmount),
                'discount'    => '-',
                'tax'         => self::fmtMoney($taxAmount),
                'total'       => self::fmtMoney($totalAmount),
            ],
        ];

        $docTotals = [
            ['label' => 'Subtotal (Excl. Tax)', 'value' => self::fmtMoney($netAmount), 'is_grand' => false, 'tone' => null],
            ['label' => 'Included Tax / VAT', 'value' => self::fmtMoney($taxAmount), 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Expense', 'value' => self::fmtMoney($totalAmount), 'is_grand' => true, 'tone' => 'primary'],
        ];

        $remitLines = array_filter([
            'Settlement Method: ' . $payMethod,
            $jeId > 0 ? 'Journal Entry: #' . $jeId : 'Journal Posting: ' . ($statusRaw === 'pending_approval' ? 'Awaiting Approval' : '6000 - Operating Expenses'),
            $deptName !== '' ? 'Department: ' . $deptName : '',
            $ccName !== '' ? 'Cost Centre: ' . $ccName : '',
        ]);

        return self::assembleDocument([
            'doc_kind'              => 'expense_voucher',
            'title'                 => 'Expense Voucher',
            'subtitle'              => 'Authorized Business Expenditure & Disbursement Record',
            'number_label'          => 'Voucher #',
            'number'                => $reference,
            'date_label'            => 'Expense Date',
            'date'                  => $dateDisplay,
            'status'                => $statusLabel,
            'status_tone'           => $statusTone,
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'PAYEE / SUPPLIER',
            'party_info'            => implode("\n", $partyLines),
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => $taxAmount > 0.0,
            'show_ribbon'           => true,
            'payment_communication' => $reference,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $totalAmount > 0.0 ? self::amountToWords($totalAmount, $currencyCode) : '',
            'hero_label'            => 'TOTAL EXPENSE',
            'hero_value'            => self::fmtMoney($totalAmount),
            'comments'              => $desc,
            'bank_details'          => implode("\n", $remitLines),
            'terms'                 => 'Official operating expenditure record submitted and verified under ' . $companyName . ' financial controls.',
            'signatures'            => [
                ['role' => 'Submitted By', 'name' => $empName, 'caption' => 'Employee / Claimant & Date'],
                ['role' => 'Approved By', 'name' => '', 'caption' => 'Finance / Manager Authorization'],
            ],
        ], $cfg);
    }

    /**
     * @param list<array<string, mixed>> $expenses
     * @param array<string, mixed>       $counts
     * @param array<string, mixed>|null  $settings
     *
     * @return array<string, mixed>
     */
    public static function fromExpensesReport(
        array $expenses,
        array $counts,
        float $sumNet,
        float $sumTax,
        float $sumTotal,
        ?array $settings = null,
    ): array {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $docItems = [];

        foreach ($expenses as $exp) {
            $docItems[] = [
                'sku'         => (string) ($exp['reference'] ?? ''),
                'name'        => (string) ($exp['title'] ?? 'Expense'),
                'description' => (string) ($exp['category_name'] ?? 'General') . ' · ' . (string) ($exp['date_label'] ?? ''),
                'meta'        => trim(((string) ($exp['supplier_name'] ?? '') !== '' ? 'Supplier: ' . (string) $exp['supplier_name'] . ' | ' : '') . 'Paid By: ' . (string) ($exp['payment_type'] ?? 'Cash')),
                'qty'         => '1',
                'price'       => self::fmtMoney((float) ($exp['amount'] ?? 0.0)),
                'discount'    => '-',
                'tax'         => self::fmtMoney((float) ($exp['tax_amount'] ?? 0.0)),
                'total'       => self::fmtMoney((float) ($exp['total_amount'] ?? 0.0)),
            ];
        }

        $number   = 'EXP-REG/' . date('Y-m');
        $metaRows = [
            ['label' => 'Register #', 'value' => $number],
            ['label' => 'Generated', 'value' => date('Y-m-d')],
            ['label' => 'Entries', 'value' => (string) count($expenses)],
            ['label' => 'Pending', 'value' => (string) ($counts['pending_approval'] ?? 0)],
            ['label' => 'Currency', 'value' => $currencyCode . ' (' . $currencySymbol . ')'],
        ];

        $docTotals = [
            ['label' => 'Subtotal (Net)', 'value' => self::fmtMoney($sumNet), 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Tax / VAT', 'value' => self::fmtMoney($sumTax), 'is_grand' => false, 'tone' => null],
            ['label' => 'Total Expenditure', 'value' => self::fmtMoney($sumTotal), 'is_grand' => true, 'tone' => 'primary'],
        ];

        return self::assembleDocument([
            'doc_kind'              => 'expense_register',
            'title'                 => 'Expense Register',
            'subtitle'              => 'Consolidated Operating Expenditure Statement',
            'number_label'          => 'Register #',
            'number'                => $number,
            'date_label'            => 'Generated',
            'date'                  => date('Y-m-d'),
            'status'                => 'ISSUED',
            'status_tone'           => 'info',
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'PREPARED FOR',
            'party_info'            => $companyName . "\nAccounts & Expenditure Review\nRecords Included: " . count($expenses),
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => $sumTax > 0.0,
            'show_ribbon'           => false,
            'payment_communication' => $number,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $sumTotal > 0.0 ? self::amountToWords($sumTotal, $currencyCode) : '',
            'hero_label'            => 'TOTAL EXPENDITURE',
            'hero_value'            => self::fmtMoney($sumTotal),
            'bank_details'          => 'Approved Entries: ' . (int) ($counts['approved'] ?? 0) . "\nPending Approval Spend: " . self::fmtMoney((float) ($counts['pending_spend'] ?? 0.0)),
            'terms'                 => 'Consolidated operating expense register generated from ' . $companyName . ' financial ledger.',
            'signatures'            => [
                ['role' => 'Prepared By', 'name' => '', 'caption' => 'Accounts Office & Date'],
                ['role' => 'Reviewed By', 'name' => '', 'caption' => 'Finance Controller & Stamp'],
            ],
        ], $cfg);
    }

    /**
     * @param array<string, mixed>       $normalized
     * @param list<array<string, mixed>> $outstandingSales
     * @param array<string, mixed>|null  $settings
     *
     * @return array<string, mixed>
     */
    public static function fromCustomerProfile(
        object $personInfo,
        array $normalized,
        array $outstandingSales = [],
        ?object $stats = null,
        ?array $settings = null,
    ): array {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $personId     = (int) ($personInfo->person_id ?? ($normalized['person_id'] ?? 0));
        $reference    = (string) ($normalized['reference'] ?? sprintf('CUS/%04d', max(0, $personId)));
        $displayName  = (string) ($normalized['display_name'] ?? 'Customer');
        $companyLabel = trim((string) ($normalized['company_name'] ?? ($personInfo->company_name ?? '')));
        $phone        = trim((string) ($normalized['phone_number'] ?? ($personInfo->phone_number ?? '')));
        $email        = trim((string) ($normalized['email'] ?? ($personInfo->email ?? '')));
        $taxId        = trim((string) ($normalized['tax_id'] ?? ($personInfo->tax_id ?? '')));
        $accountNo    = trim((string) ($normalized['account_number'] ?? ($personInfo->account_number ?? '')));
        $addressLine  = trim((string) ($normalized['address_summary'] ?? ''));

        $partyLines = [$displayName];
        if ($companyLabel !== '' && $companyLabel !== $displayName) {
            $partyLines[] = $companyLabel;
        }
        if ($addressLine !== '') {
            $partyLines[] = $addressLine;
        }
        if ($phone !== '') {
            $partyLines[] = 'Phone: ' . $phone;
        }
        if ($email !== '') {
            $partyLines[] = 'Email: ' . $email;
        }
        if ($taxId !== '') {
            $partyLines[] = 'Tax ID / TIN: ' . $taxId;
        }

        $totalSpent  = round((float) ($normalized['total_spent'] ?? ($stats->total ?? 0.0)), 2);
        $balanceDue  = round((float) ($normalized['outstanding_balance'] ?? array_sum(array_column($outstandingSales, 'balance'))), 2);
        $creditLimit = $normalized['credit_limit'] ?? null;
        $termsDays   = (int) ($normalized['credit_terms_days'] ?? 30);
        $statusTone  = ! empty($normalized['over_limit']) ? 'danger' : ($balanceDue > 0.01 ? 'warning' : 'success');
        $statusText  = strtoupper((string) ($normalized['status_label'] ?? 'ACTIVE'));

        $metaRows = [
            ['label' => 'Customer #', 'value' => $reference],
            ['label' => 'Account #', 'value' => $accountNo !== '' ? $accountNo : '-'],
            ['label' => 'Credit Terms', 'value' => $termsDays . ' Days'],
            ['label' => 'Credit Limit', 'value' => $creditLimit !== null ? self::fmtMoney((float) $creditLimit) : 'No Limit'],
            ['label' => 'Reward Points', 'value' => (string) ((int) ($normalized['points'] ?? 0))],
        ];

        $docItems = [];

        foreach ($outstandingSales as $inv) {
            $invNo      = (string) ($inv['invoice_number'] ?: ('POS #' . ($inv['sale_id'] ?? '')));
            $overdue    = (int) ($inv['days_overdue'] ?? 0);
            $docItems[] = [
                'sku'         => $invNo,
                'name'        => 'Open Credit Invoice ' . $invNo,
                'description' => 'Due Date: ' . (string) ($inv['due_date'] ?? '-'),
                'meta'        => $overdue > 0 ? ($overdue . ' days overdue') : 'Within credit terms',
                'qty'         => '1',
                'price'       => self::fmtMoney((float) ($inv['balance'] ?? 0.0)),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney((float) ($inv['balance'] ?? 0.0)),
            ];
        }

        if ($docItems === []) {
            $docItems[] = [
                'sku'         => $reference,
                'name'        => 'Account Standing & Purchase Summary',
                'description' => 'All invoices settled; no overdue credit balance',
                'meta'        => 'Orders Recorded: ' . (int) ($normalized['sales_count'] ?? 0),
                'qty'         => '1',
                'price'       => self::fmtMoney($totalSpent),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($balanceDue),
            ];
        }

        $docTotals = [
            ['label' => 'Lifetime Purchases', 'value' => self::fmtMoney($totalSpent), 'is_grand' => false, 'tone' => null],
            ['label' => 'Credit Limit', 'value' => $creditLimit !== null ? self::fmtMoney((float) $creditLimit) : 'Unlimited', 'is_grand' => false, 'tone' => null],
            ['label' => 'Outstanding Balance Due', 'value' => self::fmtMoney($balanceDue), 'is_grand' => true, 'tone' => $balanceDue > 0.01 ? 'warning' : 'primary'],
        ];

        return self::assembleDocument([
            'doc_kind'              => 'customer_profile',
            'title'                 => 'Customer Account Summary',
            'subtitle'              => 'Customer Profile, Credit Standing & Open Receivables',
            'number_label'          => 'Customer #',
            'number'                => $reference,
            'date_label'            => 'As Of Date',
            'date'                  => self::fmtDate(date('Y-m-d')),
            'status'                => $statusText,
            'status_tone'           => $statusTone,
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'CUSTOMER / ACCOUNT',
            'party_info'            => implode("\n", $partyLines),
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => false,
            'show_ribbon'           => true,
            'payment_communication' => $reference,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $balanceDue > 0.0 ? self::amountToWords($balanceDue, $currencyCode) : '',
            'hero_label'            => 'BALANCE DUE',
            'hero_value'            => self::fmtMoney($balanceDue),
            'bank_details'          => 'Credit Terms: ' . $termsDays . " Days\nOpen Invoices: " . count($outstandingSales),
            'terms'                 => 'Account profile and open receivables snapshot issued by ' . $companyName . '.',
            'signatures'            => [
                ['role' => 'Prepared By', 'name' => '', 'caption' => 'Accounts Receivable / Sales'],
                ['role' => 'Customer Acknowledgement', 'name' => $displayName, 'caption' => 'Authorized Signatory'],
            ],
        ], $cfg);
    }

    /**
     * @param array<string, mixed>      $statement
     * @param array<string, mixed>|null $settings
     *
     * @return array<string, mixed>
     */
    public static function fromCustomerStatement(
        array $statement,
        string $startDate,
        string $endDate,
        ?array $settings = null,
    ): array {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $customer    = $statement['customer'] ?? [];
        $txns        = $statement['transactions'] ?? [];
        $opening     = round((float) ($statement['opening_balance'] ?? 0.0), 2);
        $closing     = round((float) ($statement['closing_balance'] ?? $opening), 2);
        $customerId  = (int) ($customer['person_id'] ?? 0);
        $customerRef = sprintf('CUS/%04d', max(0, $customerId));
        $endTs       = strtotime($endDate);
        $statementNo = sprintf('STMT/%s/%04d', $endTs !== false ? date('Y', $endTs) : date('Y'), max(0, $customerId));

        $firstName   = trim((string) ($customer['first_name'] ?? ''));
        $lastName    = trim((string) ($customer['last_name'] ?? ''));
        $fullName    = trim($firstName . ' ' . $lastName);
        $companyLbl  = trim((string) ($customer['company_name'] ?? ''));
        $displayName = $fullName !== '' ? $fullName : ($companyLbl !== '' ? $companyLbl : ('Customer #' . $customerId));

        $partyLines = [$displayName];
        if ($companyLbl !== '' && $companyLbl !== $displayName) {
            $partyLines[] = $companyLbl;
        }
        if (! empty($customer['address_1'])) {
            $partyLines[] = trim((string) $customer['address_1']);
        }
        if (! empty($customer['phone_number'])) {
            $partyLines[] = 'Phone: ' . trim((string) $customer['phone_number']);
        }
        if (! empty($customer['email'])) {
            $partyLines[] = 'Email: ' . trim((string) $customer['email']);
        }
        if (! empty($customer['tax_id'])) {
            $partyLines[] = 'Tax ID / TIN: ' . trim((string) $customer['tax_id']);
        }

        $sumDebit  = 0.0;
        $sumCredit = 0.0;
        $docItems  = [];

        foreach ($txns as $tx) {
            $debit  = round((float) ($tx['debit'] ?? 0.0), 2);
            $credit = round((float) ($tx['credit'] ?? 0.0), 2);
            $bal    = round((float) ($tx['balance'] ?? 0.0), 2);
            $sumDebit += $debit;
            $sumCredit += $credit;

            $ref        = trim((string) ($tx['reference'] ?? ''));
            $txType     = trim((string) ($tx['type'] ?? 'Transaction'));
            $docItems[] = [
                'sku'         => $ref,
                'name'        => $ref !== '' ? ($ref . ' — ' . $txType) : $txType,
                'description' => trim((string) ($tx['description'] ?? '')),
                'date'        => self::fmtDate((string) ($tx['date'] ?? '')),
                'debit'       => self::fmtMoney($debit),
                'credit'      => self::fmtMoney($credit),
                'total'       => self::fmtMoney($bal),
            ];
        }

        if ($docItems === []) {
            $docItems[] = [
                'sku'         => $customerRef,
                'name'        => 'No transactions recorded in selected period',
                'description' => 'Balance carried forward from ' . self::fmtDate($startDate),
                'date'        => self::fmtDate($endDate),
                'debit'       => self::fmtMoney(0.0),
                'credit'      => self::fmtMoney(0.0),
                'total'       => self::fmtMoney($closing),
            ];
        }

        $termsDays   = max(0, (int) ($customer['credit_terms_days'] ?? 30));
        $creditLimit = isset($customer['credit_limit']) && $customer['credit_limit'] !== ''
            ? self::fmtMoney((float) $customer['credit_limit'])
            : 'Unlimited';

        $metaRows = [
            ['label' => 'Customer #', 'value' => $customerRef],
            ['label' => 'Period', 'value' => self::fmtDate($startDate) . ' → ' . self::fmtDate($endDate)],
            ['label' => 'Credit Terms', 'value' => $termsDays . ' Days'],
            ['label' => 'Credit Limit', 'value' => $creditLimit],
            ['label' => 'Currency', 'value' => $currencyCode . ' (' . $currencySymbol . ')'],
        ];

        $docTotals = [
            ['label' => 'Opening Balance', 'value' => self::fmtMoney($opening), 'is_grand' => false, 'tone' => null],
            ['label' => 'Period Charges (Debit)', 'value' => self::fmtMoney($sumDebit), 'is_grand' => false, 'tone' => null],
            ['label' => 'Payments & Credits', 'value' => ($sumCredit > 0.0 ? '-' : '') . self::fmtMoney($sumCredit), 'is_grand' => false, 'tone' => null],
            ['label' => 'Closing Balance Due', 'value' => self::fmtMoney($closing), 'is_grand' => true, 'tone' => $closing > 0.01 ? 'warning' : 'primary'],
        ];

        return self::assembleDocument([
            'doc_kind'              => 'customer_statement',
            'title'                 => 'Customer Statement',
            'subtitle'              => 'Account Activity, Charges, Receipts & Running Balance',
            'number_label'          => 'Statement #',
            'number'                => $statementNo,
            'date_label'            => 'As Of Date',
            'date'                  => self::fmtDate($endDate),
            'status'                => $closing > 0.01 ? 'BALANCE DUE' : 'SETTLED',
            'status_tone'           => $closing > 0.01 ? 'warning' : 'success',
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'CUSTOMER / ACCOUNT',
            'party_info'            => implode("\n", $partyLines),
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => false,
            'show_ribbon'           => true,
            'payment_communication' => $statementNo,
            'qty_columns'           => 'statement',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $closing > 0.0 ? self::amountToWords($closing, $currencyCode) : '',
            'hero_label'            => 'CLOSING BALANCE DUE',
            'hero_value'            => self::fmtMoney($closing),
            'bank_details'          => 'Credit Terms: ' . $termsDays . " Days\nOpening Balance: " . self::fmtMoney($opening) . "\nClosing Balance Due: " . self::fmtMoney($closing),
            'terms'                 => 'Customer account statement issued by ' . $companyName . '. Please quote the statement reference on all remittance transfers.',
            'signatures'            => [
                ['role' => 'Prepared By', 'name' => '', 'caption' => 'Accounts Receivable / Finance'],
                ['role' => 'Customer Acknowledgement', 'name' => $displayName, 'caption' => 'Authorized Signatory & Date'],
            ],
        ], $cfg);
    }

    /**
     * @param array<string, mixed>       $normalized
     * @param list<array<string, mixed>> $recentActivity
     * @param array<string, mixed>|null  $settings
     *
     * @return array<string, mixed>
     */
    public static function fromSupplierProfile(
        object $personInfo,
        array $normalized,
        array $recentActivity = [],
        ?array $settings = null,
    ): array {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $personId    = (int) ($personInfo->person_id ?? ($normalized['person_id'] ?? 0));
        $reference   = (string) ($normalized['reference'] ?? sprintf('SUP/%04d', max(0, $personId)));
        $displayName = (string) ($normalized['display_name'] ?? 'Supplier');
        $contactName = trim((string) ($normalized['contact_name'] ?? ''));
        $phone       = trim((string) ($normalized['phone_number'] ?? ''));
        $email       = trim((string) ($normalized['email'] ?? ''));
        $taxId       = trim((string) ($normalized['tax_id'] ?? ''));
        $accountNo   = trim((string) ($normalized['account_number'] ?? ''));
        $addressLine = trim((string) ($normalized['address_summary'] ?? ''));

        $partyLines = [$displayName];
        if ($contactName !== '' && $contactName !== $displayName) {
            $partyLines[] = 'Contact: ' . $contactName;
        }
        if ($addressLine !== '') {
            $partyLines[] = $addressLine;
        }
        if ($phone !== '') {
            $partyLines[] = 'Phone: ' . $phone;
        }
        if ($email !== '') {
            $partyLines[] = 'Email: ' . $email;
        }
        if ($taxId !== '') {
            $partyLines[] = 'Tax ID / TIN: ' . $taxId;
        }

        $totalPurchases = round((float) ($normalized['total_purchases'] ?? 0.0), 2);
        $payableBalance = round((float) ($normalized['payable_balance'] ?? 0.0), 2);
        $statusTone     = $payableBalance > 0.01 ? 'warning' : 'success';
        $statusText     = strtoupper((string) ($normalized['status_label'] ?? 'ACTIVE'));

        $metaRows = [
            ['label' => 'Supplier #', 'value' => $reference],
            ['label' => 'Category', 'value' => (string) ($normalized['category_label'] ?? 'Goods Supplier')],
            ['label' => 'Account #', 'value' => $accountNo !== '' ? $accountNo : '-'],
            ['label' => 'Purchases', 'value' => (string) ((int) ($normalized['purchases_count'] ?? count($recentActivity)))],
            ['label' => 'Currency', 'value' => $currencyCode . ' (' . $currencySymbol . ')'],
        ];

        $docItems = [];

        foreach ($recentActivity as $act) {
            $amt        = round((float) ($act['amount'] ?? 0.0), 2);
            $docItems[] = [
                'sku'         => (string) ($act['reference'] ?? ''),
                'name'        => trim(((string) ($act['kind'] ?? 'Transaction')) . ': ' . ((string) ($act['reference'] ?? ''))),
                'description' => 'Date: ' . (string) ($act['date_label'] ?? '-'),
                'meta'        => '',
                'qty'         => '1',
                'price'       => self::fmtMoney($amt),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($amt),
            ];
        }

        if ($docItems === []) {
            $docItems[] = [
                'sku'         => $reference,
                'name'        => 'Vendor Profile & Purchasing Summary',
                'description' => (string) ($normalized['category_label'] ?? 'Goods Supplier'),
                'meta'        => 'Agency: ' . ((string) ($normalized['agency_name'] ?: '-')),
                'qty'         => '1',
                'price'       => self::fmtMoney($totalPurchases),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($totalPurchases),
            ];
        }

        $docTotals = [
            ['label' => 'Lifetime Purchases & Expenses', 'value' => self::fmtMoney($totalPurchases), 'is_grand' => false, 'tone' => null],
            ['label' => 'Accounts Payable Due', 'value' => self::fmtMoney($payableBalance), 'is_grand' => true, 'tone' => $payableBalance > 0.01 ? 'warning' : 'primary'],
        ];

        return self::assembleDocument([
            'doc_kind'              => 'supplier_profile',
            'title'                 => 'Supplier Account Summary',
            'subtitle'              => 'Vendor Profile, Purchasing Activity & Payables Standing',
            'number_label'          => 'Supplier #',
            'number'                => $reference,
            'date_label'            => 'As Of Date',
            'date'                  => self::fmtDate(date('Y-m-d')),
            'status'                => $statusText,
            'status_tone'           => $statusTone,
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'VENDOR / SUPPLIER',
            'party_info'            => implode("\n", $partyLines),
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => false,
            'show_ribbon'           => true,
            'payment_communication' => $reference,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => $payableBalance > 0.0 ? self::amountToWords($payableBalance, $currencyCode) : '',
            'hero_label'            => 'PAYABLE DUE',
            'hero_value'            => self::fmtMoney($payableBalance),
            'bank_details'          => 'Category: ' . (string) ($normalized['category_label'] ?? 'Goods Supplier') . "\nActivity Records: " . count($recentActivity),
            'terms'                 => 'Vendor account profile issued by ' . $companyName . ' procurement & accounts payable.',
            'signatures'            => [
                ['role' => 'Prepared By', 'name' => '', 'caption' => 'Procurement / Accounts Payable'],
                ['role' => 'Vendor Representative', 'name' => $displayName, 'caption' => 'Authorized Signatory'],
            ],
        ], $cfg);
    }

    /**
     * Builds an Employee Dossier & HR Profile printable document.
     *
     * @param array<string, mixed>      $normalized
     * @param array<string, mixed>      $activity
     * @param array<string, mixed>|null $settings
     *
     * @return array<string, mixed>
     */
    public static function fromEmployeeProfile(
        object $personInfo,
        array $normalized,
        array $activity = [],
        ?array $settings = null,
    ): array {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $personId       = (int) ($personInfo->person_id ?? ($normalized['person_id'] ?? 0));
        $reference      = (string) ($normalized['reference'] ?? sprintf('EMP/%04d', max(0, $personId)));
        $fullName       = (string) ($normalized['full_name'] ?? 'Employee');
        $jobTitle       = trim((string) ($normalized['job_title'] ?? ''));
        $department     = trim((string) ($normalized['department_label'] ?? 'Unassigned'));
        $phone          = trim((string) ($normalized['phone_number'] ?? ''));
        $email          = trim((string) ($normalized['email'] ?? ''));
        $addressSummary = trim((string) ($normalized['address_summary'] ?? ''));

        $partyLines = [$fullName];
        if ($jobTitle !== '') {
            $partyLines[] = $jobTitle . ' — ' . $department;
        } else {
            $partyLines[] = 'Department: ' . $department;
        }
        if ($addressSummary !== '') {
            $partyLines[] = $addressSummary;
        }
        if ($phone !== '') {
            $partyLines[] = 'Phone: ' . $phone;
        }
        if ($email !== '') {
            $partyLines[] = 'Email: ' . $email;
        }

        $salary       = $activity['salary_structure'] ?? null;
        $basicSalary  = round((float) ($salary['basic_salary'] ?? ($normalized['basic_salary'] ?? 0.0)), 2);
        $hourlyRate   = round((float) ($normalized['hourly_rate'] ?? 0.0), 2);
        $statusText   = strtoupper((string) ($normalized['status_label'] ?? 'ACTIVE'));
        $statusTone   = ($normalized['status_key'] ?? 'active') === 'active' ? 'success' : 'warning';
        $hireDate     = trim((string) ($normalized['hire_date'] ?? ''));
        $username     = trim((string) ($normalized['username'] ?? ''));
        $payslips     = is_array($activity['payslips'] ?? null) ? $activity['payslips'] : [];
        $totalNetPaid = round((float) ($activity['total_net_paid'] ?? 0.0), 2);

        $metaRows = [
            ['label' => 'Employee #', 'value' => $reference],
            ['label' => 'Department', 'value' => $department],
            ['label' => 'Employment', 'value' => (string) ($normalized['employment_type_label'] ?? 'Unspecified')],
            ['label' => 'Hire Date', 'value' => $hireDate !== '' ? self::fmtDate($hireDate) : '-'],
            ['label' => 'System Login', 'value' => ! empty($normalized['has_login_account']) && $username !== '' ? $username : 'HR Only'],
        ];

        $docItems = [];

        foreach ($payslips as $ps) {
            $gross      = round((float) ($ps['gross_pay'] ?? 0.0), 2);
            $net        = round((float) ($ps['net_pay'] ?? 0.0), 2);
            $docItems[] = [
                'sku'         => 'PS-' . (int) ($ps['payslip_id'] ?? 0),
                'name'        => 'Payslip Period: ' . (string) ($ps['period_label'] ?? '-'),
                'description' => 'Status: ' . ucfirst((string) ($ps['status'] ?? 'draft')) . ' | Deductions: ' . self::fmtMoney((float) ($ps['total_deductions'] ?? 0.0)),
                'meta'        => '',
                'qty'         => '1',
                'price'       => self::fmtMoney($gross),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($net),
            ];
        }

        if ($docItems === []) {
            $docItems[] = [
                'sku'         => $reference,
                'name'        => 'Active Employment Record & Compensation Baseline',
                'description' => ($jobTitle !== '' ? $jobTitle . ' — ' : '') . $department,
                'meta'        => 'Hourly Rate: ' . self::fmtMoney($hourlyRate),
                'qty'         => '1',
                'price'       => self::fmtMoney($basicSalary),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($basicSalary),
            ];
        }

        $docTotals = [
            ['label' => 'Base Monthly Salary', 'value' => self::fmtMoney($basicSalary), 'is_grand' => false, 'tone' => null],
            ['label' => 'Recorded Net Payslips Total', 'value' => self::fmtMoney($totalNetPaid), 'is_grand' => true, 'tone' => 'primary'],
        ];

        $emergencyParts = array_values(array_filter([
            (string) ($normalized['emergency_contact_name'] ?? ''),
            (string) ($normalized['emergency_contact_relation'] ?? ''),
            (string) ($normalized['emergency_contact_phone'] ?? ''),
        ], static fn (string $v): bool => $v !== ''));

        return self::assembleDocument([
            'doc_kind'              => 'employee_profile',
            'title'                 => 'Employee HR Profile',
            'subtitle'              => 'Employment Record, Role Assignment & Payroll Summary',
            'number_label'          => 'Employee #',
            'number'                => $reference,
            'date_label'            => 'Issued Date',
            'date'                  => self::fmtDate(date('Y-m-d')),
            'status'                => $statusText,
            'status_tone'           => $statusTone,
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'EMPLOYEE',
            'party_info'            => implode("\n", $partyLines),
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => false,
            'show_ribbon'           => true,
            'payment_communication' => $reference,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => '',
            'hero_label'            => 'BASE SALARY',
            'hero_value'            => self::fmtMoney($basicSalary),
            'bank_details'          => $emergencyParts !== [] ? ('Emergency Contact: ' . implode(' · ', $emergencyParts)) : 'Emergency Contact: Not recorded',
            'terms'                 => 'Confidential Human Resources dossier issued by ' . $companyName . '.',
            'signatures'            => [
                ['role' => 'Human Resources', 'name' => '', 'caption' => 'HR Department'],
                ['role' => 'Employee', 'name' => $fullName, 'caption' => 'Staff Signature'],
            ],
        ], $cfg);
    }

    /**
     * Builds a Project Charter, Budget & Delivery Status printable document.
     *
     * @param array<string, mixed>       $project
     * @param list<array<string, mixed>> $wbsTasks
     * @param list<array<string, mixed>> $timesheets
     * @param list<array<string, mixed>> $expenses
     * @param array<string, mixed>|null  $settings
     *
     * @return array<string, mixed>
     */
    public static function fromProjectProfile(
        array $project,
        array $wbsTasks = [],
        array $timesheets = [],
        array $expenses = [],
        ?array $settings = null,
    ): array {
        $cfg            = self::settings($settings);
        $currencyCode   = strtoupper((string) ($cfg['currency_code'] ?? 'TZS'));
        $currencySymbol = (string) ($cfg['currency_symbol'] ?? 'TZS');
        $companyName    = trim((string) ($cfg['company'] ?? 'Company'));

        $projectId   = (int) ($project['project_id'] ?? 0);
        $projectNo   = trim((string) ($project['project_number'] ?? '')) ?: sprintf('PRJ-%04d', max(0, $projectId));
        $projectName = trim((string) ($project['project_name'] ?? 'Project'));
        $customer    = trim((string) ($project['customer_name'] ?? '')) ?: 'Internal';
        $manager     = trim((string) ($project['manager_name'] ?? '')) ?: 'Unassigned';
        $budget      = round((float) ($project['budget_amount'] ?? 0.0), 2);
        $laborCost   = round((float) ($project['labor_cost'] ?? 0.0), 2);
        $expenseCost = round((float) ($project['expense_cost'] ?? 0.0), 2);
        $actualSpend = round((float) ($project['actual_spend'] ?? ($laborCost + $expenseCost)), 2);
        $margin      = round($budget - $actualSpend, 2);
        $statusText  = strtoupper((string) ($project['status_label'] ?? 'ACTIVE'));
        $statusTone  = ($project['status_tone'] ?? 'done') === 'warning' ? 'warning' : 'success';

        $partyLines = [$customer, 'Project: ' . $projectName, 'Manager: ' . $manager];
        if (! empty($project['start_date']) || ! empty($project['end_date'])) {
            $partyLines[] = 'Schedule: ' . ($project['start_date'] ?: 'TBD') . ' to ' . ($project['end_date'] ?: 'TBD');
        }

        $metaRows = [
            ['label' => 'Project Code', 'value' => $projectNo],
            ['label' => 'Manager', 'value' => $manager],
            ['label' => 'Tasks', 'value' => (string) count($wbsTasks)],
            ['label' => 'Logged Hours', 'value' => number_format((float) ($project['hours_logged'] ?? 0.0), 2) . ' hrs'],
            ['label' => 'Burn Rate', 'value' => number_format((float) ($project['burn_rate'] ?? 0.0), 1) . '%'],
        ];

        $docItems = [];

        foreach ($wbsTasks as $task) {
            $estHrs     = round((float) ($task['estimated_hours'] ?? 0.0), 2);
            $rate       = round((float) ($task['hourly_rate'] ?? 0.0), 2);
            $estValue   = round($estHrs * $rate, 2);
            $taskTitle  = trim((string) ($task['title'] ?? '')) ?: trim((string) ($task['task_name'] ?? 'WBS Task'));
            $docItems[] = [
                'sku'         => 'TSK-' . (int) ($task['task_id'] ?? 0),
                'name'        => $taskTitle,
                'description' => 'Stage: ' . ($task['stage'] ?? 'Inbox') . ' | Status: ' . ucfirst(str_replace('_', ' ', (string) ($task['status'] ?? 'open'))),
                'meta'        => trim((string) ($task['description'] ?? '')),
                'qty'         => number_format($estHrs > 0 ? $estHrs : 1, 2),
                'price'       => self::fmtMoney($rate),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($estValue),
            ];
        }

        if ($docItems === []) {
            $docItems[] = [
                'sku'         => $projectNo,
                'name'        => $projectName . ' — Project Scope & Budget Baseline',
                'description' => trim((string) ($project['description'] ?? '')) ?: 'Approved project budget and cost baseline',
                'meta'        => count($timesheets) . ' timesheet(s) · ' . count($expenses) . ' expense(s)',
                'qty'         => '1',
                'price'       => self::fmtMoney($budget),
                'discount'    => '-',
                'tax'         => '-',
                'total'       => self::fmtMoney($budget),
            ];
        }

        $docTotals = [
            ['label' => 'Approved Budget', 'value' => self::fmtMoney($budget), 'is_grand' => false, 'tone' => null],
            ['label' => 'Labor Cost (' . count($timesheets) . ' entries)', 'value' => self::fmtMoney($laborCost), 'is_grand' => false, 'tone' => null],
            ['label' => 'Direct Expenses (' . count($expenses) . ' bills)', 'value' => self::fmtMoney($expenseCost), 'is_grand' => false, 'tone' => null],
            ['label' => 'Remaining Budget / Margin', 'value' => self::fmtMoney($margin), 'is_grand' => true, 'tone' => $margin < 0 ? 'warning' : 'primary'],
        ];

        return self::assembleDocument([
            'doc_kind'              => 'project_profile',
            'title'                 => 'Project Dossier & Financial Summary',
            'subtitle'              => 'Charter, WBS Tasks, Timesheets & Cost Control',
            'number_label'          => 'Project #',
            'number'                => $projectNo,
            'date_label'            => 'As Of Date',
            'date'                  => self::fmtDate(date('Y-m-d')),
            'status'                => $statusText,
            'status_tone'           => $statusTone,
            'currency_code'         => $currencyCode,
            'currency_symbol'       => $currencySymbol,
            'party_label'           => 'CLIENT / SPONSOR',
            'party_info'            => implode("\n", $partyLines),
            'meta_rows'             => $metaRows,
            'show_prices'           => true,
            'show_sku'              => false,
            'show_discount'         => false,
            'show_tax'              => false,
            'show_ribbon'           => true,
            'payment_communication' => $projectNo,
            'qty_columns'           => 'single',
            'items'                 => $docItems,
            'totals'                => $docTotals,
            'amount_in_words'       => '',
            'hero_label'            => 'PROJECT BUDGET',
            'hero_value'            => self::fmtMoney($budget),
            'bank_details'          => 'Unbilled Billable Value: ' . self::fmtMoney((float) ($project['unbilled_value'] ?? 0.0)),
            'terms'                 => 'Project management summary issued by ' . $companyName . '.',
            'signatures'            => [
                ['role' => 'Project Manager', 'name' => $manager, 'caption' => 'Delivery Lead'],
                ['role' => 'Client / Sponsor', 'name' => $customer, 'caption' => 'Stakeholder Approval'],
            ],
        ], $cfg);
    }

    public static function amountToWords(float $amount, string $currencyCode = 'USD'): string
    {
        $amount = round(abs($amount), 2);
        $whole  = (int) floor($amount);
        $cents  = (int) round(($amount - $whole) * 100);
        if ($cents === 100) {
            $whole++;
            $cents = 0;
        }

        $code                                            = strtoupper($currencyCode);
        [$majorSing, $majorPlur, $minorSing, $minorPlur] = self::CURRENCY_WORDS[$code] ?? [$code, $code, 'Cent', 'Cents'];

        $majorLabel = $whole === 1 ? $majorSing : $majorPlur;
        $words      = self::integerToWords($whole) . ' ' . $majorLabel;

        if ($cents > 0) {
            $minorLabel = $cents === 1 ? $minorSing : $minorPlur;
            $words .= ' and ' . self::integerToWords($cents) . ' ' . $minorLabel;
        }

        return $words . ' Only';
    }

    private static function integerToWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
            'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens   = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $scales = ['', 'Thousand', 'Million', 'Billion', 'Trillion'];

        $chunks = [];
        $scale  = 0;

        while ($number > 0) {
            $chunk = $number % 1000;
            if ($chunk > 0) {
                $parts    = [];
                $hundreds = intdiv($chunk, 100);
                $rem      = $chunk % 100;
                if ($hundreds > 0) {
                    $parts[] = $ones[$hundreds] . ' Hundred';
                }
                if ($rem >= 20) {
                    $tenPart = $tens[intdiv($rem, 10)];
                    $onePart = $ones[$rem % 10];
                    $parts[] = $onePart !== '' ? ($tenPart . '-' . $onePart) : $tenPart;
                } elseif ($rem > 0) {
                    $parts[] = $ones[$rem];
                }
                if ($scales[$scale] !== '') {
                    $parts[] = $scales[$scale];
                }
                array_unshift($chunks, implode(' ', $parts));
            }
            $number = intdiv($number, 1000);
            $scale++;
        }

        return implode(' ', $chunks);
    }

    private static function assembleDocument(array $doc, array $cfg): array
    {
        $logoFile    = trim((string) ($cfg['company_logo'] ?? ''));
        $logoUrl     = '';
        $logoDataUri = '';

        if ($logoFile !== '') {
            $logoUrl = function_exists('base_url') ? base_url('uploads/' . rawurlencode($logoFile)) : ('uploads/' . $logoFile);
            $fsPath  = (defined('FCPATH') ? FCPATH : (defined('ROOTPATH') ? ROOTPATH . 'public/' : '')) . 'uploads/' . $logoFile;
            if ($fsPath !== '' && is_file($fsPath) && is_readable($fsPath)) {
                $ext  = strtolower(pathinfo($fsPath, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif'         => 'image/gif',
                    'svg'         => 'image/svg+xml',
                    'webp'        => 'image/webp',
                    default       => 'image/png',
                };
                $raw = @file_get_contents($fsPath);
                if ($raw !== false) {
                    $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            }
        }

        $companyName = trim((string) ($doc['company_name'] ?? ($cfg['company'] ?? 'Enterprise Organization')));

        return array_merge([
            'doc_kind'        => 'invoice',
            'title'           => 'COMMERCIAL DOCUMENT',
            'subtitle'        => '',
            'number_label'    => 'Ref #',
            'number'          => '',
            'date_label'      => 'Date',
            'date'            => date('Y-m-d'),
            'due_label'       => null,
            'valid_until'     => '',
            'status'          => 'ISSUED',
            'status_tone'     => 'info',
            'currency_code'   => strtoupper((string) ($cfg['currency_code'] ?? 'TZS')),
            'currency_symbol' => (string) ($cfg['currency_symbol'] ?? 'TZS'),
            'company_name'    => $companyName,
            'company_address' => self::formatCompanyAddress($cfg),
            'company_phone'   => trim((string) ($cfg['phone'] ?? '')),
            'company_email'   => trim((string) ($cfg['email'] ?? '')),
            'company_website' => trim((string) ($cfg['website'] ?? '')),
            'company_tax_id'  => trim((string) ($cfg['tax_id'] ?? '')),
            'company_reg_no'  => trim((string) ($cfg['account_number'] ?? '')),
            'logo_url'        => $logoUrl,
            'logo_data_uri'   => $logoDataUri,
            'party_label'     => 'BILL TO',
            'party_info'      => '',
            'secondary_label' => 'DOCUMENT DETAILS',
            'secondary_lines' => [],
            'meta_rows'       => [],
            'show_prices'     => true,
            'show_sku'        => false,
            'show_discount'   => false,
            'show_tax'        => false,
            'qty_columns'     => 'single',
            'items'           => [],
            'totals'          => [],
            'amount_in_words' => '',
            'hero_label'      => '',
            'hero_value'      => '',
            'comments'        => '',
            'bank_details'    => self::defaultBankDetails($cfg),
            'terms'           => '',
            'barcode_html'    => '',
            'barcode_label'   => '',
            'signatures'      => [],
            'footer_note'     => 'Official computer-generated commercial document — ' . $companyName,
        ], $doc);
    }

    private static function formatCompanyAddress(array $cfg): string
    {
        $lines = [];
        if (! empty($cfg['address'])) {
            $lines[] = trim((string) $cfg['address']);
        }
        $cityLine = trim((string) (($cfg['city'] ?? '') . ' ' . ($cfg['state'] ?? '') . ' ' . ($cfg['zip'] ?? '')));
        if ($cityLine !== '') {
            $lines[] = $cityLine;
        }
        if (! empty($cfg['country'])) {
            $lines[] = trim((string) $cfg['country']);
        }

        return implode("\n", $lines);
    }

    private static function defaultBankDetails(array $cfg): string
    {
        if (! empty($cfg['quote_payment_details'])) {
            return trim((string) $cfg['quote_payment_details']);
        }
        if (! empty($cfg['payment_message'])) {
            return trim((string) $cfg['payment_message']);
        }
        $lines = [];
        if (! empty($cfg['company'])) {
            $lines[] = 'Beneficiary: ' . trim((string) $cfg['company']);
        }
        if (! empty($cfg['account_number'])) {
            $lines[] = 'Account / Reg #: ' . trim((string) $cfg['account_number']);
        }
        if (! empty($cfg['tax_id'])) {
            $lines[] = 'TIN / VAT ID: ' . trim((string) $cfg['tax_id']);
        }

        return implode("\n", $lines);
    }

    private static function defaultTerms(string $docKind): string
    {
        return match ($docKind) {
            'quote', 'quotation' => "1. This quotation is valid until the expiry date indicated above.\n2. Prices are subject to confirmation upon issuance of an official Purchase Order.\n3. Please quote the quotation reference number on all correspondence and orders.",
            'purchase_order'     => "1. Acceptance of this Local Purchase Order (LPO) constitutes a binding supply agreement under these stated terms.\n2. The LPO number must appear clearly on all supplier invoices, packing lists, and delivery notes.\n3. All goods and services are subject to quality inspection upon receipt; non-conforming items will be rejected at supplier's cost.\n4. Payment is processed strictly upon 3-way matching of LPO, Goods Received Note, and valid Tax Invoice.",
            'delivery_note'      => "1. Please inspect all packages and quantities carefully at the time of delivery.\n2. Any shortages, damages, or discrepancies must be endorsed on this Delivery Note before signing.\n3. Signed Proof of Delivery confirms receipt of the listed goods in good order and condition.",
            'credit_note'        => "1. This Credit Note adjusts the customer account balance and may be applied against open or future invoices.\n2. Please retain this document for VAT / statutory tax reconciliation records.",
            'debit_note'         => "1. This Debit Note represents an approved supplementary charge against the referenced account/invoice.\n2. Please remit payment in accordance with the original invoice payment terms.",
            'payment_receipt'    => "1. Official acknowledgement of funds received; cheques and transfers remain subject to final bank clearance.\n2. Please retain this official receipt for your accounting and audit records.",
            'proforma_invoice'   => "1. This Proforma Invoice is issued for advance payment / budgetary approval and is not a statutory tax demand.\n2. A final Tax Invoice will be issued upon order confirmation or dispatch.",
            'sales_order'        => "1. Order fulfillment and delivery schedules are subject to confirmed credit/payment clearance.\n2. Please quote the Sales Order reference on all shipping and billing inquiries.",
            default              => "1. Payment is due in accordance with the agreed credit terms stated on this document.\n2. Please reference the Invoice Number on all electronic transfers and remittances.\n3. Goods remain the property of the company until full settlement is cleared.",
        };
    }

    private static function defaultSignatures(string $docKind, string $preparedBy = '', string $receivedBy = ''): array
    {
        return match ($docKind) {
            'quote', 'quotation' => [
                ['role' => 'Prepared By (Sales)', 'name' => $preparedBy, 'caption' => 'Authorized Representative & Date'],
                ['role' => 'Customer Acceptance', 'name' => '', 'caption' => 'Authorized Signatory, Date & Company Stamp'],
            ],
            'delivery_note' => [
                ['role' => 'Dispatched By (Warehouse)', 'name' => $preparedBy, 'caption' => 'Signature & Dispatch Time'],
                ['role' => 'Carrier / Driver', 'name' => '', 'caption' => 'Signature & Vehicle Plate'],
                ['role' => 'Received in Good Condition By', 'name' => $receivedBy, 'caption' => 'Name, Signature, Date & Stamp'],
            ],
            'credit_note', 'sales_return' => [
                ['role' => 'Prepared By', 'name' => $preparedBy, 'caption' => 'Accounts / Operations'],
                ['role' => 'Approved By', 'name' => '', 'caption' => 'Finance Controller & Stamp'],
                ['role' => 'Customer Acknowledgement', 'name' => '', 'caption' => 'Signature & Date'],
            ],
            default => [
                ['role' => 'Authorized Signatory', 'name' => $preparedBy, 'caption' => 'For & On Behalf of Company (Stamp)'],
                ['role' => 'Customer Acknowledgement', 'name' => '', 'caption' => 'Name, Signature & Date'],
            ],
        };
    }

    private static function htmlToPlainLines(string $html): string
    {
        $normalized = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $stripped   = trim(strip_tags($normalized));
        $lines      = array_filter(array_map('trim', explode("\n", $stripped)), static fn (string $line): bool => $line !== '');

        return implode("\n", $lines);
    }

    private static function fmtMoney(float $amount): string
    {
        if (function_exists('to_currency')) {
            return (string) to_currency($amount);
        }

        return number_format($amount, 2);
    }

    private static function fmtQty(float $qty): string
    {
        if (function_exists('to_quantity_decimals')) {
            return (string) to_quantity_decimals($qty);
        }

        return rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
    }

    private static function fmtNumber(float $val, int $decimals = 2): string
    {
        if (function_exists('to_decimals')) {
            return (string) to_decimals($val);
        }

        return number_format($val, $decimals);
    }

    public static function normalizeTaxLabel(string $rawGroup, float $rate = 0.0): string
    {
        $clean = trim($rawGroup);
        if (preg_match('/^X(\d+(?:\.\d+)?)%\s+(.+)$/', $clean, $m) === 1) {
            if ($rate <= 0.0) {
                $rate = (float) $m[1];
            }
            $clean = trim($m[2]);
        }

        if (preg_match('/\s*:\s*(\d+(?:\.\d+)?)%?\s*$/', $clean, $m) === 1) {
            if ($rate <= 0.0) {
                $rate = (float) $m[1];
            }
            $clean = trim((string) preg_replace('/\s*:\s*\d+(?:\.\d+)?%?\s*$/', '', $clean));
        }

        if (preg_match('/^(\d+(?:\.\d+)?)%\s+(.+)$/', $clean, $m) === 1) {
            if ($rate <= 0.0) {
                $rate = (float) $m[1];
            }
            $clean = trim($m[2]);
        }

        if ($clean === '') {
            $clean = 'VAT';
        }

        if ($rate > 0.0) {
            $rateStr = rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');

            return $rateStr . '% ' . $clean;
        }

        return $clean;
    }

    private static function fmtDate(string $date): string
    {
        if ($date === '') {
            return '';
        }
        if (function_exists('to_date')) {
            $ts = strtotime($date);
            if ($ts !== false) {
                return (string) to_date($ts);
            }
        }

        return $date;
    }
}

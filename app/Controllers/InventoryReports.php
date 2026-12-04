<?php

namespace App\Controllers;

use App\Models\Reports\Inventory_low;
use App\Models\Reports\Inventory_summary;
use App\Models\Stock_location;

class InventoryReports extends Secure_Controller
{
    private Inventory_summary $inventorySummary;
    private Stock_location $stockLocation;

    public function __construct()
    {
        parent::__construct('reports');

        $this->inventorySummary = model(Inventory_summary::class);
        $this->stockLocation    = model(Stock_location::class);
    }

    public function inventory_low(): string
    {
        $this->clearCache();

        $inputs        = [];
        $inventoryLow  = model(Inventory_low::class);
        $reportData    = $inventoryLow->getData($inputs);
        $tabularData   = [];

        foreach ($reportData as $row) {
            $tabularData[] = [
                'item_name'     => $row['name'],
                'item_number'   => $row['item_number'],
                'quantity'      => to_quantity_decimals($row['quantity']),
                'reorder_level' => to_quantity_decimals($row['reorder_level']),
                'location_name' => $row['location_name'],
            ];
        }

        return view('reports/tabular', [
            'title'        => lang('Reports.inventory_low_report'),
            'subtitle'     => '',
            'headers'      => $inventoryLow->getDataColumns(),
            'data'         => $tabularData,
            'summary_data' => $inventoryLow->getSummaryData($inputs),
        ]);
    }

    public function inventory_summary_input(): string
    {
        $this->clearCache();

        $stockLocations         = $this->stockLocation->get_allowed_locations();
        $stockLocations['all']  = lang('Reports.all');

        return view('reports/inventory_summary_input', [
            'item_count'      => $this->inventorySummary->getItemCountDropdownArray(),
            'stock_locations' => array_reverse($stockLocations, true),
        ]);
    }

    public function inventory_summary(string $locationId = 'all', string $itemCount = 'all'): string
    {
        $this->clearCache();

        $inputs      = ['location_id' => $locationId, 'item_count' => $itemCount];
        $reportData  = $this->inventorySummary->getData($inputs);
        $tabularData = [];

        foreach ($reportData as $row) {
            $tabularData[] = [
                'item_name'         => $row['name'],
                'item_number'       => $row['item_number'],
                'category'          => $row['category'],
                'quantity'          => to_quantity_decimals($row['quantity']),
                'low_sell_quantity' => to_quantity_decimals($row['low_sell_quantity']),
                'reorder_level'     => to_quantity_decimals($row['reorder_level']),
                'location_name'     => $row['location_name'],
                'cost_price'        => to_currency($row['cost_price']),
                'unit_price'        => to_currency($row['unit_price']),
                'subtotal'          => to_currency($row['sub_total_value']),
            ];
        }

        return view('reports/tabular', [
            'title'        => lang('Reports.inventory_summary_report'),
            'subtitle'     => '',
            'headers'      => $this->inventorySummary->getDataColumns(),
            'data'         => $tabularData,
            'summary_data' => $this->inventorySummary->getSummaryData($reportData),
        ]);
    }

    private function clearCache(): void
    {
        $this->response->setHeader('Expires', '0')
            ->setHeader('Cache-Control', 'must-revalidate, post-check=0, pre-check=0')
            ->setHeader('Pragma', 'public');
    }
}

<?php

namespace App\Controllers;

use App\Models\Attribute;
use App\Models\Stock_location;
use CodeIgniter\HTTP\DownloadResponse;

class ItemImports extends Secure_Controller
{
    private Attribute $attribute;
    private Stock_location $stockLocation;

    public function __construct()
    {
        parent::__construct('items');

        $this->attribute     = model(Attribute::class);
        $this->stockLocation = model(Stock_location::class);
    }

    public function getGenerateCsvFile(): DownloadResponse
    {
        helper('importfile');
        $name              = 'import_items.csv';
        $allowedLocations  = $this->stockLocation->get_allowed_locations();
        $allowedAttributes = $this->attribute->getDefinitionNames();
        $data              = generate_import_items_csv($allowedLocations, $allowedAttributes);

        return $this->response->download($name, $data);
    }

    public function getCsvImport(): string
    {
        return view('items/form_csv_import');
    }
}

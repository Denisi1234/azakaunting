<?php

namespace Tests\Models;

use App\Models\Item_quantity;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class Item_quantityTest extends CIUnitTestCase
{
    public function testChangeQuantity_RejectsSecondWithdrawalOfLastUnit(): void
    {
        $db = Database::connect([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
            'DBPrefix' => '',
            'DBDebug'  => true,
        ], false);

        try {
            $db->query('CREATE TABLE item_quantities (
                item_id INTEGER, location_id INTEGER, quantity DECIMAL(15,3),
                PRIMARY KEY (item_id, location_id)
            )');
            $db->query('INSERT INTO item_quantities VALUES (1, 1, 1), (1, 2, 8)');
            $stock = new Item_quantity($db);

            $this->assertTrue($stock->changeQuantity(1, 1, -1, true));
            $this->assertFalse($stock->changeQuantity(1, 1, -1, true));
            $this->assertFalse($stock->changeQuantity(1, 3, -1, true));
            $this->assertSame(0.0, (float) $stock->get_item_quantity(1, 1)->quantity);
            $this->assertSame(8.0, (float) $stock->get_item_quantity(1, 2)->quantity);
        } finally {
            $db->close();
        }
    }
}

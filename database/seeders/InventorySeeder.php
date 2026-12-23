<?php

namespace Database\Seeders;

use App\Models\InventoryFund;
use App\Models\InventoryItem;
use App\Models\InventorySupplier;
use App\Models\InventoryWarehouse;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        InventoryWarehouse::query()->firstOrCreate(
            ['code' => 'MAIN'],
            ['name' => 'Main store', 'location' => 'School campus', 'is_active' => true],
        );

        InventoryFund::query()->firstOrCreate(
            ['name' => 'Main inventory fund'],
            ['balance' => 100000, 'note' => 'Default purchase fund', 'is_active' => true],
        );

        InventorySupplier::query()->firstOrCreate(
            ['name' => 'General supplier'],
            ['company' => 'Local vendor', 'phone' => '01700000000', 'is_active' => true],
        );

        foreach ([
            ['sku' => 'NB-A4', 'name' => 'Notebook A4', 'category' => 'Stationery', 'unit' => 'pcs', 'reorder_level' => 50],
            ['sku' => 'PEN-BL', 'name' => 'Ball pen (blue)', 'category' => 'Stationery', 'unit' => 'pcs', 'reorder_level' => 100],
            ['sku' => 'CHALK', 'name' => 'Chalk box', 'category' => 'Classroom', 'unit' => 'box', 'reorder_level' => 20],
        ] as $row) {
            InventoryItem::query()->firstOrCreate(['sku' => $row['sku']], $row + ['is_active' => true]);
        }
    }
}

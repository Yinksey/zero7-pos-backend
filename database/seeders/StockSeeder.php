<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\StockItem;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    public function run(): void
    {
        // name, unit, quantity, reorder level, unit cost (pence)
        $items = [
            ['Rice', 'kg', 32, 10, 210],
            ['Chicken portions', 'pieces', 48, 15, 160],
            ['Palm oil', 'litres', 9, 5, 390],
            ['Nigerian Fanta', 'bottles', 8, 12, 180],
        ];

        foreach ($items as [$name, $unit, $quantity, $reorder, $cost]) {
            $item = StockItem::firstOrCreate(
                ['name' => $name],
                [
                    'unit' => $unit,
                    'quantity_on_hand' => $quantity,
                    'reorder_level' => $reorder,
                    'unit_cost' => $cost,
                    'is_active' => true,
                ],
            );

            // Opening balance goes in the ledger once, so quantity_on_hand always reconciles to movements.
            if ($item->wasRecentlyCreated) {
                $item->movements()->create([
                    'type' => StockMovementType::Opening->value,
                    'quantity_change' => $quantity,
                    'quantity_after' => $quantity,
                    'unit_cost' => $cost,
                    'reason' => 'Opening balance',
                ]);
            }
        }
    }
}

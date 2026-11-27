<?php

namespace Database\Seeders;

use App\Enums\SupplyContext;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\ProductTaxRule;
use App\Models\TaxRate;
use Illuminate\Database\Seeder;

/**
 * Sample Zero7 menu from the prototype. Prices are in pence and are sample values to be
 * replaced by the owner. Allergen text is a placeholder that needs a real recipe review.
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $standard = TaxRate::where('code', 'STD20')->firstOrFail();
        $zero = TaxRate::where('code', 'ZERO')->firstOrFail();
        $categories = Category::pluck('id', 'name');

        $groups = $this->seedModifierGroups();

        // name, category, price (pence), icon
        $menu = [
            ['Jollof rice', 'Mains', 1300, 'rice'],
            ['Fried rice', 'Mains', 1500, 'rice'],
            ['Egusi soup', 'Soups', 1800, 'soup'],
            ['Edikaikong', 'Soups', 2000, 'soup'],
            ['Fisherman soup', 'Soups', 1800, 'soup'],
            ['Banga soup', 'Soups', 1500, 'soup'],
            ['Asun', 'Small plates', 1500, 'plate'],
            ['Suya', 'Small plates', 1000, 'plate'],
            ['Plantain boat', 'Small plates', 1000, 'plate'],
            ['Coconut prawns', 'Small plates', 1000, 'plate'],
            ['Puff puff', 'Small plates', 450, 'plate'],
            ['Asun pizza', 'Pizza', 1800, 'pizza'],
            ['Chicken suya pizza', 'Pizza', 1500, 'pizza'],
            ['Chapman', 'Drinks', 700, 'drink'],
            ['Zobo', 'Drinks', 400, 'drink'],
            ['Nigerian Fanta', 'Drinks', 500, 'drink'],
            ['Palm wine', 'Drinks', 600, 'drink'],
            ['Jollof bowl 3L', 'Catering', 3000, 'bowl'],
            ['Fried rice bowl 3L', 'Catering', 4000, 'bowl'],
            ['Egusi bowl 3L', 'Catering', 9000, 'bowl'],
            // Demo item: zero-rated when taken away, to exercise mixed-rate receipts. Remove for production.
            ['Cold takeaway sample', 'Demo tax item', 600, 'plate'],
        ];

        foreach ($menu as $i => [$name, $categoryName, $price, $icon]) {
            $product = Product::updateOrCreate(
                ['category_id' => $categories[$categoryName], 'name' => $name],
                [
                    'price' => $price,
                    'icon' => $icon,
                    'allergens' => $this->allergensFor($name),
                    'sort_order' => $i,
                    'is_active' => true,
                    'is_available' => true,
                ],
            );

            // Tax matrix: every product gets a rule for every supply context.
            foreach (SupplyContext::cases() as $context) {
                $rate = ($name === 'Cold takeaway sample' && $context === SupplyContext::Takeaway) ? $zero : $standard;

                ProductTaxRule::updateOrCreate(
                    ['product_id' => $product->id, 'supply_context' => $context->value],
                    ['tax_rate_id' => $rate->id],
                );
            }

            // Modifier groups per category.
            $attach = match ($categoryName) {
                'Mains' => ['Protein', 'Spice level'],
                'Soups' => ['Protein', 'Swallow', 'Spice level'],
                'Drinks' => ['Drink preparation'],
                default => ['Spice level'],
            };

            foreach ($attach as $order => $groupName) {
                $product->modifierGroups()->syncWithoutDetaching([
                    $groups[$groupName]->id => ['sort_order' => $order],
                ]);
            }
        }
    }

    /** @return array<string, ModifierGroup> */
    private function seedModifierGroups(): array
    {
        // group => [min, max, [[name, price delta pence, default?], ...]]
        $definitions = [
            'Protein' => [1, 1, [
                ['Standard / included', 0, true],
                ['Chicken', 300, false],
                ['Turkey', 400, false],
                ['Assorted meat', 400, false],
            ]],
            'Swallow' => [1, 1, [
                ['No swallow', 0, true],
                ['Poundo', 300, false],
                ['Eba', 300, false],
                ['Amala', 300, false],
            ]],
            'Spice level' => [1, 1, [
                ['Regular', 0, true],
                ['Mild', 0, false],
                ['Extra spicy', 0, false],
            ]],
            'Drink preparation' => [1, 1, [
                ['Standard', 0, true],
                ['Less ice', 0, false],
                ['No ice', 0, false],
            ]],
        ];

        $groups = [];
        $groupOrder = 0;

        foreach ($definitions as $name => [$min, $max, $modifiers]) {
            $group = ModifierGroup::updateOrCreate(
                ['name' => $name],
                ['min_select' => $min, 'max_select' => $max, 'sort_order' => $groupOrder++, 'is_active' => true],
            );

            foreach ($modifiers as $i => [$modifierName, $delta, $default]) {
                Modifier::updateOrCreate(
                    ['modifier_group_id' => $group->id, 'name' => $modifierName],
                    ['price_delta' => $delta, 'is_default' => $default, 'sort_order' => $i, 'is_active' => true],
                );
            }

            $groups[$name] = $group;
        }

        return $groups;
    }

    private function allergensFor(string $name): string
    {
        return match (true) {
            str_contains($name, 'prawn') => 'Crustaceans; verify full recipe',
            str_contains($name, 'pizza') => 'Wheat, milk; verify full recipe',
            default => 'Recipe review required',
        };
    }
}

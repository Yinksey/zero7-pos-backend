<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('sku', 40)->nullable()->unique();
            $table->string('unit', 20);                               // kg, litres, pieces, bottles
            $table->decimal('quantity_on_hand', 12, 3)->default(0);   // cached; stock_movements is the source of truth
            $table->decimal('reorder_level', 12, 3)->default(0);
            $table->unsignedInteger('unit_cost')->default(0);         // pence per unit
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // opening | delivery | waste | staff_meal | stocktake_adjustment | sale_deduction | reversal
            $table->string('type', 30);
            $table->decimal('quantity_change', 12, 3);                // signed
            $table->decimal('quantity_after', 12, 3);
            $table->unsignedInteger('unit_cost')->nullable();         // cost snapshot
            $table->string('supplier', 150)->nullable();
            $table->string('reason');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reverses_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
            $table->timestamps();

            $table->index(['stock_item_id', 'created_at']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_items');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('sku', 40)->nullable()->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('price');                     // integer pence
            $table->string('icon', 30)->nullable();
            $table->string('station', 10)->nullable();            // null = inherit from category
            $table->text('allergens')->nullable();
            $table->boolean('is_available')->default(true);       // "sold out" toggle (kitchen can flip)
            $table->boolean('is_active')->default(true);          // on the menu at all
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'is_active']);
            $table->index('name');
        });

        // Tax matrix: one rate per product per supply context (dine_in, takeaway, catering).
        Schema::create('product_tax_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('supply_context', 20);                 // dine_in | takeaway | catering
            $table->foreignId('tax_rate_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['product_id', 'supply_context']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_tax_rules');
        Schema::dropIfExists('products');
    }
};

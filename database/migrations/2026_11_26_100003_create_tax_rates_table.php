<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 30)->unique();                 // e.g. STD20, ZERO
            $table->unsignedSmallInteger('rate_bps');             // basis points: 2000 = 20.00%
            $table->boolean('is_active')->default(true);
            $table->timestamp('approved_at')->nullable();         // accountant sign-off
            $table->string('approval_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
    }
};

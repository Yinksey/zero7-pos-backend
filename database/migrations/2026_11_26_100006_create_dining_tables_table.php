<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Named dining_tables to avoid confusion with database tables.
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('section', 50)->nullable();
            $table->unsignedTinyInteger('seats')->default(2);
            $table->smallInteger('pos_x')->nullable();               // floor-plan coordinates
            $table->smallInteger('pos_y')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dining_tables');
    }
};

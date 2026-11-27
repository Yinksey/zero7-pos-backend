<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('notes')->nullable();

            // Marketing consent kept separate, with evidence.
            $table->boolean('marketing_opt_in')->default(false);
            $table->timestamp('marketing_opt_in_at')->nullable();
            $table->string('marketing_consent_source', 100)->nullable();   // e.g. "till", "website form"
            $table->text('marketing_consent_evidence')->nullable();
            $table->timestamp('marketing_opted_out_at')->nullable();

            $table->timestamp('anonymised_at')->nullable();                // privacy deletion keeps order history
            $table->timestamps();
            $table->softDeletes();

            $table->index('email');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};

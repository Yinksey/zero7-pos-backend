<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reporting unit. business_date is the Europe/London trading date, so service past
        // midnight and DST changes stay on the correct day. All timestamps elsewhere are UTC.
        Schema::create('business_days', function (Blueprint $table) {
            $table->id();
            $table->date('business_date')->unique();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_day_id')->constrained()->restrictOnDelete();
            $table->string('drawer_name', 50)->default('Main');
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('opening_float')->default(0);
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('expected_amount')->nullable();           // calculated server-side at count time
            $table->unsignedInteger('counted_amount')->nullable();
            $table->integer('variance')->nullable();                  // counted - expected
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['business_day_id', 'drawer_name']);
        });

        // Manual cash in/out only. Cash from sales/refunds is derived from payments/refunds.
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);                               // pay_in | pay_out | drop | adjustment
            $table->integer('amount');                                // signed pence: negative = cash out
            $table->string('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_sessions');
        Schema::dropIfExists('business_days');
    }
};

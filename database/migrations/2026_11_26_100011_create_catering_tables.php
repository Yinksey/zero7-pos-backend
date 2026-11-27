<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catering_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('customer_name', 150)->nullable();
            $table->date('event_date');
            $table->unsignedSmallInteger('guests');
            $table->unsignedInteger('price_per_head');                // pence
            $table->unsignedInteger('planned_deposit')->default(0);   // planning figure, not a payment
            $table->string('status', 20)->default('enquiry');         // enquiry | quote_sent | confirmed | completed | cancelled
            $table->text('notes')->nullable();
            $table->foreignId('final_order_id')->nullable()->constrained('orders')->nullOnDelete(); // final invoice/order
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'event_date']);
        });

        // Real deposit ledger. Link the event to its final order so revenue isn't double-counted.
        Schema::create('catering_event_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catering_event_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('business_day_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);                               // deposit | balance | refund
            $table->string('method', 30);
            $table->unsignedInteger('amount');
            $table->string('reference', 120)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->timestamp('received_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('catering_event_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catering_event_payments');
        Schema::dropIfExists('catering_events');
    }
};

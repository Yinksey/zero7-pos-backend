<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('business_day_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_session_id')->nullable()->constrained()->nullOnDelete();

            $table->string('method', 30);                             // cash | card | bank_transfer | voucher | other
            $table->string('provider', 30)->nullable();               // payment provider / terminal
            $table->string('provider_reference', 120)->nullable();
            $table->string('idempotency_key', 100)->unique();         // blocks double-charge on retry

            $table->unsignedInteger('amount');                        // pence applied to the order
            $table->unsignedInteger('tendered_amount')->nullable();   // cash handed over
            $table->unsignedInteger('change_amount')->nullable();     // cash change given

            // pending | succeeded | failed | unknown. Only 'succeeded' reduces the balance.
            // 'unknown' (timeouts) must be reconciled with the provider, never assumed paid.
            $table->string('status', 20)->default('succeeded');
            $table->string('failure_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['business_day_id', 'method']);
            $table->unique(['provider', 'provider_reference']);
        });

        Schema::create('tips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // staff credited
            $table->string('method', 30);
            $table->unsignedInteger('amount');
            $table->timestamp('paid_out_at')->nullable();
            $table->timestamps();

            $table->index('order_id');
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();  // tender being refunded
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('business_day_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_session_id')->nullable()->constrained()->nullOnDelete();

            $table->string('method', 30);
            $table->unsignedInteger('amount');
            $table->unsignedInteger('vat_amount')->default(0);        // VAT reversed, from original item rates
            $table->string('reason');
            $table->string('status', 20)->default('succeeded');       // pending | succeeded | failed | unknown
            $table->string('provider_reference', 120)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index('business_day_id');
        });

        // Item-level refund lines so VAT reversal uses the original discounted values.
        Schema::create('refund_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refund_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->restrictOnDelete(); // null = service charge / goodwill
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('amount');
            $table->unsignedInteger('vat_amount')->default(0);
            $table->timestamps();
        });

        // Duplicate-callback protection for provider webhooks.
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('event_id', 120);
            $table->string('event_type', 80)->nullable();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('refund_items');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('tips');
        Schema::dropIfExists('payments');
    }
};

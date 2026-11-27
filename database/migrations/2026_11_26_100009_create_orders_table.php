<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();                           // client-generated: dedupes offline/retried submissions
            $table->unsignedInteger('order_number')->unique();        // human number, allocated under lock (starts at 1001)
            $table->foreignId('business_day_id')->constrained()->restrictOnDelete();

            $table->string('channel', 20);                            // dine_in | collection | delivery | telephone
            $table->string('source', 30)->default('pos');             // pos | website | uber_eats | just_eat ...
            $table->string('external_reference', 100)->nullable();    // aggregator/website order id

            $table->foreignId('dining_table_id')->nullable()->constrained('dining_tables')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 150)->nullable();
            $table->unsignedSmallInteger('guests')->default(0);
            $table->string('allergy_note', 500)->nullable();
            $table->text('notes')->nullable();

            $table->string('status', 20)->default('open');            // open | paid | void
            $table->unsignedSmallInteger('discount_bps')->default(0); // 1000 = 10.00%, max 10000
            $table->string('discount_reason')->nullable();
            $table->foreignId('discount_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('service_charge_bps')->default(0); // max 3000

            // Totals are snapshots calculated server-side at save time (integer pence).
            $table->unsignedInteger('subtotal_amount')->default(0);   // before discount
            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedInteger('service_charge_amount')->default(0);
            $table->unsignedInteger('service_charge_vat_amount')->default(0);
            $table->unsignedInteger('total_gross')->default(0);
            $table->unsignedInteger('total_vat')->default(0);
            $table->unsignedInteger('total_net')->default(0);

            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();

            $table->unsignedInteger('version')->default(1);           // optimistic locking for concurrent edits
            $table->timestamps();

            $table->index(['dining_table_id', 'status']);             // "is this table occupied?"
            $table->index(['business_day_id', 'status']);
            $table->index('channel');
            $table->index('created_at');
            $table->unique(['source', 'external_reference']);         // NULLs allowed; blocks duplicate aggregator imports
        });

        // One ticket per station per send/amendment, so kitchen and bar complete independently.
        Schema::create('kitchen_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('station', 10);                            // kitchen | bar
            $table->unsignedSmallInteger('revision')->default(1);
            $table->string('type', 20)->default('new');               // new | amendment | cancellation | reprint
            $table->string('status', 20)->default('received');        // received | preparing | ready | completed | cancelled
            $table->timestamp('sent_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('allergy_acknowledged_at')->nullable();
            $table->foreignId('allergy_acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('printed_at')->nullable();
            $table->unsignedTinyInteger('print_attempts')->default(0);
            $table->string('last_print_error')->nullable();
            $table->timestamps();

            $table->index(['station', 'status']);
            $table->index('order_id');
        });

        // Immutable snapshots of name, price and tax at time of sale.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('kitchen_ticket_id')->nullable()->constrained('kitchen_tickets')->nullOnDelete();

            $table->string('name', 150);                              // snapshot
            $table->string('station', 10);                            // snapshot
            $table->unsignedInteger('base_price');                    // snapshot of product price
            $table->integer('modifiers_total')->default(0);
            $table->unsignedInteger('unit_price');                    // base_price + modifiers_total
            $table->unsignedSmallInteger('quantity');
            $table->string('notes', 500)->nullable();

            $table->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
            $table->unsignedSmallInteger('tax_rate_bps')->default(0); // snapshot, so later rate edits never change history
            $table->unsignedInteger('line_amount');                   // unit_price * quantity, before discount
            $table->unsignedInteger('discount_amount')->default(0);   // allocated share of order discount
            $table->unsignedInteger('gross_amount');                  // line_amount - discount_amount
            $table->unsignedInteger('vat_amount');
            $table->unsignedInteger('net_amount');

            $table->string('status', 20)->default('active');          // active | voided
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->index('order_id');
        });

        Schema::create('order_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('modifier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('group_name', 100);                        // snapshot
            $table->string('name', 100);                              // snapshot
            $table->integer('price_delta')->default(0);               // snapshot
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_modifiers');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('kitchen_tickets');
        Schema::dropIfExists('orders');
    }
};

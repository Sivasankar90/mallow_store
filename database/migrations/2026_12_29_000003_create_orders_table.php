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
            $table->string('order_number', 32)->unique('orders_order_number_unique');
            $table->string('idempotency_key', 64)->nullable()->unique('orders_idempotency_key_unique');
            $table->unsignedBigInteger('customer_id');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax_total', 12, 2);
            $table->decimal('grand_total', 12, 2);
            $table->decimal('amount_paid', 12, 2)->nullable();
            $table->decimal('change_due', 12, 2)->nullable();
            $table->string('status', 20)->default('confirmed');
            $table->string('counter_name', 50)->nullable();
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'created_at'], 'orders_customer_created_at_idx');

            $table->index('created_at', 'orders_created_at_idx');

            $table->foreign('customer_id', 'orders_customer_id_fk')
                ->references('id')
                ->on('customers')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

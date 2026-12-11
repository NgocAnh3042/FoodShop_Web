<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settlement_periods')) {
            Schema::create('settlement_periods', function (Blueprint $t) {
                $t->id();
                $t->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
                $t->string('period_code', 40);
                $t->dateTime('period_start');
                $t->dateTime('period_end');
                $t->decimal('gross_shipping_fee', 12,2)->default(0);
                $t->decimal('driver_earning', 12,2)->default(0);
                $t->decimal('cod_collected', 12,2)->default(0);
                $t->decimal('cod_remitted', 12,2)->default(0);
                $t->decimal('platform_payable', 12,2)->default(0);
                $t->decimal('driver_payable', 12,2)->default(0);
                $t->decimal('adjustment_amount', 12,2)->default(0);
                $t->enum('status', ['open', 'pending_settlement', 'settled'])->default('open');
                $t->foreignId('settled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('settlement_reference', 180)->nullable();
                $t->string('note', 500)->nullable();
                $t->dateTime('settled_at')->nullable();
                $t->timestamps();
                $t->unique(['driver_id', 'period_code']);
            });
        }

        if (! Schema::hasTable('driver_ledger_entries')) {
            Schema::create('driver_ledger_entries', function (Blueprint $t) {
                $t->id();
                $t->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
                $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $t->foreignId('settlement_period_id')->nullable()->constrained('settlement_periods')->nullOnDelete();
                $t->string('idempotency_key', 120)->nullable();
                $t->char('payload_hash', 64)->nullable();
                $t->unsignedBigInteger('reversal_of_entry_id')->nullable();
                $t->enum('entry_type', ['delivery_earning', 'cod_collected', 'cod_remittance', 'platform_payout', 'adjustment', 'reversal'])->default('delivery_earning');
                $t->decimal('shipping_fee_paid_by_customer', 12,2)->default(0);
                $t->decimal('driver_earning_amount', 12,2)->default(0);
                $t->decimal('cod_collected_amount', 12,2)->default(0);
                $t->decimal('driver_payable_delta', 12,2)->default(0);
                $t->decimal('platform_payable_delta', 12,2)->default(0);
                $t->string('description', 500);
                $t->string('reference_code', 160)->nullable();
                $t->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('created_at')->useCurrent();
                $t->unique('idempotency_key');
            });
        }

        if (! Schema::hasTable('merchant_settlement_periods')) {
            Schema::create('merchant_settlement_periods', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->string('period_code', 40);
                $t->dateTime('period_start');
                $t->dateTime('period_end');
                $t->bigInteger('items_gross_vnd')->default(0);
                $t->bigInteger('merchant_discount_vnd')->default(0);
                $t->bigInteger('commission_vnd')->default(0);
                $t->bigInteger('refund_deduction_vnd')->default(0);
                $t->bigInteger('adjustment_vnd')->default(0);
                $t->bigInteger('net_payable_vnd')->default(0);
                $t->bigInteger('paid_amount_vnd')->default(0);
                $t->bigInteger('remaining_payable_vnd')->default(0);
                $t->enum('status', ['open', 'closed_pending_payout', 'partially_paid', 'paid'])->default('open');
                $t->foreignId('closed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->dateTime('closed_at')->nullable();
                $t->string('note', 500)->nullable();
                $t->timestamps();
                $t->unique(['store_id', 'period_code']);
            });
        }

        if (! Schema::hasTable('merchant_ledger_entries')) {
            Schema::create('merchant_ledger_entries', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $t->foreignId('settlement_period_id')->nullable()->constrained('merchant_settlement_periods')->nullOnDelete();
                $t->string('event_key', 140);
                $t->string('idempotency_key', 120)->nullable();
                $t->char('payload_hash', 64)->nullable();
                $t->unsignedBigInteger('reversal_of_entry_id')->nullable();
                $t->enum('entry_type', ['order_receivable', 'refund_chargeback', 'manual_adjustment', 'reversal'])->default('order_receivable');
                $t->bigInteger('items_gross_vnd')->default(0);
                $t->bigInteger('merchant_discount_vnd')->default(0);
                $t->bigInteger('commission_vnd')->default(0);
                $t->bigInteger('payable_delta_vnd')->default(0);
                $t->string('reference_code', 180)->nullable();
                $t->string('description', 500);
                $t->dateTime('effective_at')->useCurrent();
                $t->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('created_at')->useCurrent();
                $t->index('event_key');
                $t->unique('idempotency_key');
            });
        }

        if (! Schema::hasTable('merchant_payouts')) {
            Schema::create('merchant_payouts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->foreignId('settlement_period_id')->constrained('merchant_settlement_periods')->cascadeOnDelete();
                $t->string('idempotency_key', 120);
                $t->char('payload_hash', 64);
                $t->unsignedBigInteger('reversal_of_payout_id')->nullable();
                $t->bigInteger('amount_vnd')->default(0);
                $t->string('payout_method', 40);
                $t->string('reference_code', 180);
                $t->string('proof_note', 500);
                $t->enum('status', ['recorded_paid', 'reversed'])->default('recorded_paid');
                $t->dateTime('paid_at')->useCurrent();
                $t->foreignId('recorded_by_user_id')->constrained('users');
                $t->timestamps();
                $t->unique('idempotency_key');
            });
        }

        if (! Schema::hasTable('merchant_settlement_inquiries')) {
            Schema::create('merchant_settlement_inquiries', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->unsignedBigInteger('settlement_period_id')->nullable();
                $t->unsignedBigInteger('order_id')->nullable();
                $t->foreignId('created_by_user_id')->constrained('users');
                $t->string('idempotency_key', 120)->nullable();
                $t->string('subject', 200);
                $t->text('message');
                $t->enum('status', ['open', 'in_review', 'resolved'])->default('open');
                $t->text('admin_reply')->nullable();
                $t->unsignedBigInteger('replied_by_user_id')->nullable();
                $t->dateTime('replied_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('platform_financial_entries')) {
            Schema::create('platform_financial_entries', function (Blueprint $t) {
                $t->id();
                $t->string('event_key', 140);
                $t->string('idempotency_key', 120)->nullable();
                $t->char('payload_hash', 64)->nullable();
                $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $t->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $t->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
                $t->unsignedBigInteger('refund_request_id')->nullable();
                $t->unsignedBigInteger('reversal_of_entry_id')->nullable();
                $t->enum('entry_category', ['merchant_commission_rev', 'customer_service_fee_rev', 'delivery_spread_rev', 'fee_reversal', 'platform_promo_cost', 'payment_processing_cost', 'driver_incentive_cost', 'platform_refund_cost', 'other_variable_cost', 'cash_collected_online', 'cash_collected_cod_remit', 'cash_paid_merchant', 'cash_paid_driver', 'cash_paid_refund', 'manual_adjustment'])->default('merchant_commission_rev');
                $t->enum('direction', ['credit', 'debit'])->default('credit');
                $t->bigInteger('amount_vnd')->default(0);
                $t->bigInteger('signed_revenue_vnd')->default(0);
                $t->bigInteger('signed_cost_vnd')->default(0);
                $t->bigInteger('signed_cash_in_vnd')->default(0);
                $t->bigInteger('signed_cash_out_vnd')->default(0);
                $t->dateTime('effective_at')->useCurrent();
                $t->string('reference_code', 180)->nullable();
                $t->string('description', 500);
                $t->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('created_at')->useCurrent();
                $t->index('event_key');
            });
        }

        if (! Schema::hasTable('financial_audit_logs')) {
            Schema::create('financial_audit_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('actor_role', 32);
                $t->string('action_type', 64);
                $t->string('entity_type', 64);
                $t->string('entity_id', 64);
                $t->unsignedBigInteger('store_id')->nullable();
                $t->unsignedBigInteger('order_id')->nullable();
                $t->string('reason', 500);
                $t->mediumText('before_json')->nullable();
                $t->mediumText('after_json')->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->index(['entity_type', 'entity_id']);
            });
        }
    }

    public function down(): void
    {
        // Protect existing shared TiDB tables from accidental rollback outside testing.
        if (! app()->environment('testing')) {
            return;
        }

        foreach (['financial_audit_logs', 'platform_financial_entries', 'merchant_settlement_inquiries', 'merchant_payouts', 'merchant_ledger_entries', 'merchant_settlement_periods', 'driver_ledger_entries', 'settlement_periods'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

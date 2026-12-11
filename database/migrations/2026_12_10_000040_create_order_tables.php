<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $t) {
                $t->id();
                $t->string('code', 40);
                $t->foreignId('customer_id')->constrained('users');
                $t->foreignId('store_id')->constrained('stores');
                $t->enum('status', ['pending_payment', 'pending', 'processing', 'accepted', 'shipping', 'completed', 'cancelled'])->default('pending');
                $t->string('receiver_name', 160);
                $t->string('receiver_phone', 32);
                $t->string('delivery_address', 600);
                $t->string('delivery_ward', 120)->nullable();
                $t->string('delivery_district', 120)->nullable();
                $t->string('delivery_city', 120)->nullable();
                $t->decimal('delivery_lat', 10,7)->nullable();
                $t->decimal('delivery_lng', 10,7)->nullable();
                $t->string('customer_note', 1000)->nullable();
                $t->decimal('subtotal', 12,2)->default(0);
                $t->decimal('delivery_fee', 12,2)->default(0);
                $t->decimal('service_fee', 12,2)->default(0);
                $t->decimal('discount_amount', 12,2)->default(0);
                $t->decimal('total_amount', 12,2)->default(0);
                $t->enum('payment_method', ['cash', 'payos'])->default('cash');
                $t->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
                $t->dateTime('scheduled_for')->nullable();
                $t->dateTime('prep_reminded_at')->nullable();
                $t->dateTime('dispatch_opened_at')->nullable();
                $t->dateTime('placed_at')->useCurrent();
                $t->dateTime('accepted_at')->nullable();
                $t->dateTime('ready_at')->nullable();
                $t->dateTime('picked_up_at')->nullable();
                $t->dateTime('delivered_at')->nullable();
                $t->dateTime('cancelled_at')->nullable();
                $t->string('cancel_reason', 500)->nullable();
                $t->timestamps();
                $t->unsignedSmallInteger('prep_minutes')->nullable();
                $t->dateTime('estimated_ready_at')->nullable();
                $t->string('handover_code', 16)->nullable();
                $t->unsignedTinyInteger('handover_bag_count')->default(0);
                $t->dateTime('handover_confirmed_at')->nullable();
                $t->unsignedBigInteger('handover_confirmed_by_user_id')->nullable();
                $t->text('handover_checklist_json')->nullable();
                $t->unique('code');
                $t->index(['store_id', 'status']);
                $t->index(['customer_id', 'status']);
            });
        }

        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('dish_id')->nullable()->constrained('dishes')->nullOnDelete();
                $t->string('dish_name', 180);
                $t->decimal('unit_price', 12,2)->default(0);
                $t->unsignedSmallInteger('quantity')->default(1);
                $t->decimal('line_total', 12,2)->default(0);
                $t->string('note', 500)->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('order_item_options')) {
            Schema::create('order_item_options', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
                $t->foreignId('option_id')->nullable()->constrained('options')->nullOnDelete();
                $t->string('option_name', 120);
                $t->decimal('extra_price', 12,2)->default(0);
            });
        }

        if (! Schema::hasTable('order_status_logs')) {
            Schema::create('order_status_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->string('status', 32);
                $t->string('note', 500)->nullable();
                $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('order_vouchers')) {
            Schema::create('order_vouchers', function (Blueprint $t) {
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('voucher_id')->constrained('vouchers');
                $t->decimal('discount_amount', 12,2)->default(0);
                $t->enum('voucher_state', ['applied', 'restored'])->default('applied');
                $t->dateTime('restored_at')->nullable();
                $t->primary(['order_id', 'voucher_id']);
            });
        }

        if (! Schema::hasTable('order_idempotency')) {
            Schema::create('order_idempotency', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('idempotency_key', 120);
                $t->char('payload_hash', 64);
                $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $t->enum('status', ['processing', 'completed', 'failed'])->default('processing');
                $t->mediumText('response_json')->nullable();
                $t->timestamps();
                $t->unique(['user_id', 'idempotency_key']);
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders');
                $t->enum('provider', ['payos', 'cash'])->default('cash');
                $t->string('method', 40);
                $t->unsignedBigInteger('payos_order_code')->nullable();
                $t->string('payment_link_id', 120)->nullable();
                $t->string('gateway_txn_id', 160)->nullable();
                $t->decimal('amount', 12,2)->default(0);
                $t->enum('status', ['pending', 'processing', 'paid', 'failed', 'cancelled', 'refunded'])->default('pending');
                $t->string('checkout_url', 1500)->nullable();
                $t->dateTime('paid_at')->nullable();
                $t->dateTime('failed_at')->nullable();
                $t->timestamps();
                $t->index('payos_order_code');
            });
        }

        if (! Schema::hasTable('payment_webhook_events')) {
            Schema::create('payment_webhook_events', function (Blueprint $t) {
                $t->id();
                $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $t->string('provider_event_id', 180)->nullable();
                $t->char('payload_hash', 64);
                $t->string('event_type', 100);
                $t->dateTime('received_at')->useCurrent();
                $t->dateTime('processed_at')->nullable();
                $t->enum('process_status', ['received', 'processed', 'ignored', 'failed'])->default('received');
            });
        }

        if (! Schema::hasTable('webhook_events')) {
            Schema::create('webhook_events', function (Blueprint $t) {
                $t->id();
                $t->string('provider', 40);
                $t->string('event_key', 120)->nullable();
                $t->unsignedBigInteger('order_id')->nullable();
                $t->enum('status', ['processed', 'ignored', 'failed'])->default('processed');
                $t->unsignedSmallInteger('http_status')->default(0);
                $t->string('error_code', 80)->nullable();
                $t->string('error_message', 500)->nullable();
                $t->string('payload_summary', 500)->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('deliveries')) {
            Schema::create('deliveries', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
                $t->enum('status', ['unassigned', 'assigned', 'accepted', 'picked_up', 'delivered', 'cancelled'])->default('unassigned');
                $t->decimal('delivery_fee', 12,2)->default(0);
                $t->decimal('driver_earning', 12,2)->default(0);
                $t->decimal('estimated_distance_km', 8,2)->nullable();
                $t->decimal('route_distance_km', 8,2)->nullable();
                $t->unsignedSmallInteger('estimated_minutes')->nullable();
                $t->dateTime('assigned_at')->nullable();
                $t->dateTime('accepted_at')->nullable();
                $t->dateTime('picked_up_at')->nullable();
                $t->dateTime('delivered_at')->nullable();
                $t->string('otp_hash', 128)->nullable();
                $t->dateTime('otp_expires_at')->nullable();
                $t->unsignedSmallInteger('otp_attempts')->default(0);
                $t->dateTime('otp_verified_at')->nullable();
                $t->string('otp_override_reason', 255)->nullable();
                $t->string('proof_image_url', 1024)->nullable();
                $t->dateTime('proof_uploaded_at')->nullable();
                $t->timestamps();
                $t->dateTime('otp_last_failed_at')->nullable();
                $t->dateTime('otp_locked_until')->nullable();
                $t->enum('verification_status', ['none', 'pending_verification', 'customer_confirmed', 'admin_approved', 'rejected'])->default('none');
                $t->dateTime('verification_requested_at')->nullable();
                $t->unsignedBigInteger('verification_requested_by_user_id')->nullable();
                $t->dateTime('verification_resolved_at')->nullable();
                $t->unsignedBigInteger('verification_resolved_by_user_id')->nullable();
                $t->string('verification_resolution_note', 500)->nullable();
                $t->index('order_id');
            });
        }

        if (! Schema::hasTable('delivery_otp_attempts')) {
            Schema::create('delivery_otp_attempts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('actor_user_id')->constrained('users')->cascadeOnDelete();
                $t->dateTime('attempted_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('order_financial_snapshots')) {
            Schema::create('order_financial_snapshots', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('store_id')->constrained('stores');
                $t->foreignId('customer_id')->constrained('users');
                $t->enum('snapshot_source', ['checkout_regular', 'checkout_ai', 'legacy_unallocated'])->default('checkout_regular');
                $t->foreignId('fee_policy_id')->nullable()->constrained('fee_policy_versions')->nullOnDelete();
                $t->string('fee_policy_code', 64);
                $t->foreignId('store_agreement_id')->nullable()->constrained('store_commission_agreements')->nullOnDelete();
                $t->string('rounding_mode', 24)->default('half_up');
                $t->bigInteger('items_gross_vnd')->default(0);
                $t->bigInteger('merchant_funded_item_discount_vnd')->default(0);
                $t->bigInteger('merchant_funded_shipping_discount_vnd')->default(0);
                $t->bigInteger('platform_item_discount_vnd')->default(0);
                $t->bigInteger('platform_shipping_discount_vnd')->default(0);
                $t->bigInteger('platform_service_fee_discount_vnd')->default(0);
                $t->bigInteger('platform_funded_discount_vnd')->default(0);
                $t->unsignedBigInteger('voucher_id')->nullable();
                $t->string('voucher_code', 64)->nullable();
                $t->enum('voucher_funding_source', ['none', 'platform', 'merchant'])->default('none');
                $t->bigInteger('commission_base_vnd')->default(0);
                $t->unsignedInteger('commission_rate_bps')->default(0);
                $t->bigInteger('merchant_commission_vnd')->default(0);
                $t->bigInteger('merchant_other_deduction_vnd')->default(0);
                $t->bigInteger('merchant_payable_vnd')->default(0);
                $t->bigInteger('shipping_fee_gross_vnd')->default(0);
                $t->unsignedInteger('driver_payout_rate_bps')->default(0);
                $t->bigInteger('driver_payable_vnd')->default(0);
                $t->bigInteger('delivery_spread_vnd')->default(0);
                $t->bigInteger('customer_service_fee_gross_vnd')->default(0);
                $t->enum('tax_mode', ['none', 'exclusive', 'inclusive'])->default('none');
                $t->unsignedInteger('tax_rate_bps')->default(0);
                $t->bigInteger('tax_amount_vnd')->default(0);
                $t->bigInteger('customer_payable_vnd')->default(0);
                $t->enum('payment_method', ['cash', 'payos'])->default('cash');
                $t->enum('payment_cost_status', ['known', 'unknown'])->default('unknown');
                $t->bigInteger('payment_processing_cost_vnd')->nullable();
                $t->bigInteger('other_variable_cost_vnd')->default(0);
                $t->bigInteger('provisional_contribution_margin_vnd')->default(0);
                $t->bigInteger('final_contribution_margin_vnd')->nullable();
                $t->bigInteger('balance_check_delta_vnd')->default(0);
                $t->enum('recognition_state', ['quoted_obligation', 'recognized_completed', 'voided_cancelled', 'partially_refunded', 'fully_refunded', 'legacy_unallocated'])->default('quoted_obligation');
                $t->dateTime('locked_at')->useCurrent();
                $t->dateTime('recognized_at')->nullable();
                $t->dateTime('voided_at')->nullable();
                $t->timestamps();
                $t->unique('order_id');
            });
        }
    }

    public function down(): void
    {
        // Protect existing shared TiDB tables from accidental rollback outside testing.
        if (! app()->environment('testing')) {
            return;
        }

        foreach (['order_financial_snapshots', 'delivery_otp_attempts', 'deliveries', 'webhook_events', 'payment_webhook_events', 'payments', 'order_idempotency', 'order_vouchers', 'order_status_logs', 'order_item_options', 'order_items', 'orders'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

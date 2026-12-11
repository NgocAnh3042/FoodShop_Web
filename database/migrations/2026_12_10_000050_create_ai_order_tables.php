<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_order_drafts')) {
            Schema::create('ai_order_drafts', function (Blueprint $t) {
                $t->id();
                $t->string('draft_uid', 64);
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('conversation_id', 64);
                $t->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $t->string('state', 40);
                $t->mediumText('items_json');
                $t->foreignId('address_id')->nullable()->constrained('user_addresses')->nullOnDelete();
                $t->string('voucher_code', 64)->nullable();
                $t->boolean('voucher_auto')->default(0);
                $t->string('payment_method', 24)->nullable();
                $t->dateTime('scheduled_for')->nullable();
                $t->string('customer_note', 500)->nullable();
                $t->unsignedBigInteger('reordered_from_order_id')->nullable();
                $t->unsignedInteger('version')->default(1);
                $t->string('active_quote_id', 64)->nullable();
                $t->foreignId('submitted_order_id')->nullable()->constrained('orders')->nullOnDelete();
                $t->dateTime('expires_at');
                $t->timestamps();
                $t->unique('draft_uid');
            });
        }

        if (! Schema::hasTable('ai_order_quotes')) {
            Schema::create('ai_order_quotes', function (Blueprint $t) {
                $t->id();
                $t->string('quote_uid', 64);
                $t->foreignId('draft_id')->constrained('ai_order_drafts')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->unsignedInteger('draft_version')->default(0);
                $t->unsignedBigInteger('store_id')->default(0);
                $t->unsignedBigInteger('address_id')->default(0);
                $t->unsignedBigInteger('voucher_id')->nullable();
                $t->string('voucher_code', 64)->nullable();
                $t->enum('payment_method', ['cash', 'payos'])->default('cash');
                $t->dateTime('scheduled_for')->nullable();
                $t->bigInteger('subtotal_vnd')->default(0);
                $t->bigInteger('delivery_fee_vnd')->default(0);
                $t->bigInteger('discount_vnd')->default(0);
                $t->bigInteger('delivery_discount_vnd')->default(0);
                $t->bigInteger('service_fee_vnd')->default(0);
                $t->bigInteger('tax_vnd')->default(0);
                $t->bigInteger('total_vnd')->default(0);
                $t->integer('eta_min_minutes')->nullable();
                $t->integer('eta_max_minutes')->nullable();
                $t->mediumText('quote_payload_json');
                $t->char('confirmation_token', 64);
                $t->enum('status', ['active', 'superseded', 'expired', 'confirmed'])->default('active');
                $t->dateTime('expires_at');
                $t->dateTime('confirmed_at')->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->unique('quote_uid');
            });
        }

        if (! Schema::hasTable('ai_order_idempotency')) {
            Schema::create('ai_order_idempotency', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('idempotency_key', 120);
                $t->string('draft_uid', 64);
                $t->string('quote_uid', 64);
                $t->unsignedBigInteger('order_id')->nullable();
                $t->enum('status', ['processing', 'completed', 'failed'])->default('processing');
                $t->mediumText('response_json')->nullable();
                $t->timestamps();
                $t->unique(['user_id', 'idempotency_key']);
            });
        }

        if (! Schema::hasTable('ai_feedback')) {
            Schema::create('ai_feedback', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('conversation_id', 64);
                $t->string('message_id', 64);
                $t->enum('rating', ['positive', 'negative'])->default('positive');
                $t->string('reason', 48)->nullable();
                $t->string('prompt_version', 32);
                $t->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Protect existing shared TiDB tables from accidental rollback outside testing.
        if (! app()->environment('testing')) {
            return;
        }

        foreach (['ai_feedback', 'ai_order_idempotency', 'ai_order_quotes', 'ai_order_drafts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

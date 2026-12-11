<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('customer_id')->constrained('users');
                $t->foreignId('store_id')->constrained('stores');
                $t->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
                $t->unsignedTinyInteger('store_rating')->default(0);
                $t->unsignedTinyInteger('driver_rating')->nullable();
                $t->text('comment')->nullable();
                $t->text('driver_comment')->nullable();
                $t->text('images_json')->nullable();
                $t->text('seller_reply')->nullable();
                $t->dateTime('seller_replied_at')->nullable();
                $t->enum('moderation_status', ['visible', 'hidden'])->default('visible');
                $t->string('moderation_note', 500)->nullable();
                $t->foreignId('moderated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->dateTime('moderated_at')->nullable();
                $t->timestamps();
                $t->unique('order_id');
            });
        }

        if (! Schema::hasTable('dish_reviews')) {
            Schema::create('dish_reviews', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->unsignedBigInteger('order_item_id')->nullable();
                $t->foreignId('dish_id')->constrained('dishes')->cascadeOnDelete();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->foreignId('customer_id')->constrained('users');
                $t->unsignedTinyInteger('rating')->default(0);
                $t->text('comment')->nullable();
                $t->text('images_json')->nullable();
                $t->text('seller_reply')->nullable();
                $t->dateTime('seller_replied_at')->nullable();
                $t->enum('moderation_status', ['visible', 'hidden'])->default('visible');
                $t->string('moderation_note', 500)->nullable();
                $t->foreignId('moderated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->dateTime('moderated_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('refund_requests')) {
            Schema::create('refund_requests', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $t->foreignId('customer_id')->constrained('users');
                $t->unsignedBigInteger('requested_by_user_id')->nullable();
                $t->decimal('amount', 12,2)->default(0);
                $t->enum('refund_scope', ['full', 'partial'])->default('full');
                $t->bigInteger('merchant_borne_vnd')->default(0);
                $t->bigInteger('platform_borne_vnd')->default(0);
                $t->bigInteger('driver_borne_vnd')->default(0);
                $t->bigInteger('commission_reversed_vnd')->default(0);
                $t->bigInteger('service_fee_reversed_vnd')->default(0);
                $t->string('reason', 500);
                $t->enum('trigger_source', ['customer_cancel', 'seller_cancel', 'admin_cancel', 'late_webhook_after_cancel', 'manual_admin', 'customer_request'])->default('customer_request');
                $t->enum('status', ['pending_review', 'approved', 'refunded', 'rejected'])->default('pending_review');
                $t->string('refund_reference', 180)->nullable();
                $t->string('resolution_note', 500)->nullable();
                $t->unsignedBigInteger('processed_by_user_id')->nullable();
                $t->dateTime('processed_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('refund_request_logs')) {
            Schema::create('refund_request_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('refund_request_id')->constrained('refund_requests')->cascadeOnDelete();
                $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('from_status', 32)->nullable();
                $t->string('to_status', 32);
                $t->string('note', 500)->nullable();
                $t->string('reference_code', 180)->nullable();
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

        foreach (['refund_request_logs', 'refund_requests', 'dish_reviews', 'reviews'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

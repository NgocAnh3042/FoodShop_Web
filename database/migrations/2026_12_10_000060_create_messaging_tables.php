<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('conversations')) {
            Schema::create('conversations', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $t->enum('type', ['customer_store', 'customer_driver', 'support'])->default('customer_store');
                $t->foreignId('created_by')->constrained('users');
                $t->enum('status', ['open', 'closed'])->default('open');
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('conversation_participants')) {
            Schema::create('conversation_participants', function (Blueprint $t) {
                $t->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->dateTime('joined_at')->useCurrent();
                $t->dateTime('last_read_at')->nullable();
                $t->primary(['conversation_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('messages')) {
            Schema::create('messages', function (Blueprint $t) {
                $t->id();
                $t->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
                $t->foreignId('sender_user_id')->constrained('users');
                $t->enum('message_type', ['text', 'image'])->default('text');
                $t->text('content')->nullable();
                $t->string('image_url', 1500)->nullable();
                $t->boolean('is_seen')->default(0);
                $t->boolean('is_delivered')->default(0);
                $t->timestamp('created_at')->useCurrent();
                $t->dateTime('deleted_at')->nullable();
                $t->index(['conversation_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('complaints')) {
            Schema::create('complaints', function (Blueprint $t) {
                $t->id();
                $t->string('code', 40);
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('customer_id')->constrained('users');
                $t->foreignId('store_id')->constrained('stores');
                $t->foreignId('assigned_admin_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
                $t->string('idempotency_key', 120)->nullable();
                $t->enum('category', ['missing_item', 'wrong_item', 'food_quality', 'late_delivery', 'driver_behavior', 'payment_issue', 'other'])->default('other');
                $t->string('title', 180);
                $t->text('description');
                $t->text('images_json')->nullable();
                $t->enum('status', ['open', 'in_review', 'responded', 'resolved', 'closed', 'reopened'])->default('open');
                $t->enum('resolution_type', ['explanation', 'voucher_compensation', 'refund_requested', 'rejected', 'other'])->nullable();
                $t->string('resolution_note', 600)->nullable();
                $t->dateTime('resolved_at')->nullable();
                $t->dateTime('closed_at')->nullable();
                $t->unsignedSmallInteger('reopened_count')->default(0);
                $t->timestamps();
                $t->unique('code');
            });
        }

        if (! Schema::hasTable('complaint_logs')) {
            Schema::create('complaint_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
                $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('actor_role', 32);
                $t->string('action', 40);
                $t->string('from_status', 32)->nullable();
                $t->string('to_status', 32);
                $t->text('message')->nullable();
                $t->text('attachments_json')->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('type', 60);
                $t->string('title', 180);
                $t->string('body', 1000);
                $t->foreignId('related_order_id')->nullable()->constrained('orders')->nullOnDelete();
                $t->boolean('is_read')->default(0);
                $t->timestamp('created_at')->useCurrent();
                $t->dateTime('read_at')->nullable();
                $t->index(['user_id', 'is_read']);
            });
        }

        if (! Schema::hasTable('notification_delivery_jobs')) {
            Schema::create('notification_delivery_jobs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('notification_id')->nullable();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->unsignedBigInteger('related_order_id')->nullable();
                $t->string('type', 64);
                $t->string('title', 200);
                $t->text('body');
                $t->string('event_id', 64)->nullable();
                $t->enum('status', ['pending', 'processing', 'sent', 'retry', 'dead_letter'])->default('pending');
                $t->unsignedTinyInteger('attempts')->default(0);
                $t->unsignedTinyInteger('max_attempts')->default(5);
                $t->dateTime('next_attempt_at')->useCurrent();
                $t->dateTime('locked_at')->nullable();
                $t->string('locked_by', 64)->nullable();
                $t->dateTime('sent_at')->nullable();
                $t->string('last_error', 500)->nullable();
                $t->unsignedSmallInteger('tokens_sent')->default(0);
                $t->unsignedSmallInteger('tokens_failed')->default(0);
                $t->timestamps();
                $t->index(['status', 'next_attempt_at']);
            });
        }

        if (! Schema::hasTable('notification_delivery_attempts')) {
            Schema::create('notification_delivery_attempts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('job_id')->constrained('notification_delivery_jobs')->cascadeOnDelete();
                $t->char('token_hash', 64);
                $t->string('fcm_token', 512);
                $t->enum('status', ['sent', 'retry', 'permanent_failed'])->default('sent');
                $t->unsignedTinyInteger('attempts')->default(0);
                $t->unsignedSmallInteger('http_status')->nullable();
                $t->string('last_error', 500)->nullable();
                $t->dateTime('sent_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $t->string('type', 60);
                $t->string('title', 180);
                $t->string('description', 1000)->nullable();
                $t->text('details')->nullable();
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

        foreach (['activity_logs', 'notification_delivery_attempts', 'notification_delivery_jobs', 'notifications', 'complaint_logs', 'complaints', 'messages', 'conversation_participants', 'conversations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

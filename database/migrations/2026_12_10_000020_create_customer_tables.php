<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_addresses')) {
            Schema::create('user_addresses', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('label', 60);
                $t->string('receiver_name', 160);
                $t->string('receiver_phone', 32);
                $t->string('address_line', 500);
                $t->string('ward', 120)->nullable();
                $t->string('district', 120)->nullable();
                $t->string('city', 120)->nullable();
                $t->decimal('latitude', 10,7)->nullable();
                $t->decimal('longitude', 10,7)->nullable();
                $t->boolean('is_default')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->nullable()->constrained('stores')->cascadeOnDelete();
                $t->enum('funding_source', ['platform', 'merchant'])->nullable();
                $t->string('code', 64);
                $t->string('title', 180);
                $t->text('description')->nullable();
                $t->enum('discount_type', ['percentage', 'fixed', 'free_shipping'])->default('percentage');
                $t->decimal('discount_value', 12,2)->default(0);
                $t->decimal('max_discount', 12,2)->nullable();
                $t->decimal('min_order_amount', 12,2)->default(0);
                $t->unsignedInteger('usage_limit')->nullable();
                $t->unsignedInteger('used_count')->default(0);
                $t->dateTime('starts_at')->nullable();
                $t->dateTime('ends_at')->nullable();
                $t->boolean('is_active')->default(1);
                $t->timestamps();
                $t->string('image_url', 1500)->nullable();
                $t->unique('code');
            });
        }

        if (! Schema::hasTable('favorites')) {
            Schema::create('favorites', function (Blueprint $t) {
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->timestamp('created_at')->useCurrent();
                $t->primary(['user_id', 'store_id']);
            });
        }

        if (! Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->foreignId('store_id')->constrained('stores');
                $t->foreignId('address_id')->nullable()->constrained('user_addresses')->nullOnDelete();
                $t->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
                $t->enum('payment_method', ['cash', 'payos'])->default('cash');
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('cart_items')) {
            Schema::create('cart_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
                $t->foreignId('dish_id')->constrained('dishes');
                $t->unsignedSmallInteger('quantity')->default(1);
                $t->string('note', 500)->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('cart_item_options')) {
            Schema::create('cart_item_options', function (Blueprint $t) {
                $t->foreignId('cart_item_id')->constrained('cart_items')->cascadeOnDelete();
                $t->foreignId('option_id')->constrained('options');
                $t->primary(['cart_item_id', 'option_id']);
            });
        }

        if (! Schema::hasTable('user_device_tokens')) {
            Schema::create('user_device_tokens', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('fcm_token', 512);
                $t->enum('platform', ['android', 'ios', 'web'])->default('android');
                $t->dateTime('last_seen_at')->useCurrent();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('user_search_history')) {
            Schema::create('user_search_history', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('search_query', 255);
                $t->string('normalized_query', 255);
                $t->dateTime('searched_at')->useCurrent();
                $t->index(['user_id', 'normalized_query']);
            });
        }

        if (! Schema::hasTable('user_recommendation_preferences')) {
            Schema::create('user_recommendation_preferences', function (Blueprint $t) {
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->boolean('search_personalization_enabled')->default(1);
                $t->unsignedSmallInteger('retention_days')->default(90);
                $t->dateTime('updated_at')->useCurrent();
                $t->primary('user_id');
            });
        }

        if (! Schema::hasTable('user_ai_preferences')) {
            Schema::create('user_ai_preferences', function (Blueprint $t) {
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->boolean('personalization_enabled')->default(0);
                $t->boolean('use_food_preferences')->default(0);
                $t->boolean('remember_communication')->default(0);
                $t->string('consent_version', 32)->default('v1');
                $t->dateTime('consent_updated_at')->nullable();
                $t->string('preferred_language', 10)->default('vi');
                $t->string('preferred_pronoun', 16)->default('auto');
                $t->string('communication_style', 24)->default('friendly');
                $t->string('response_length', 16)->default('balanced');
                $t->string('emoji_preference', 16)->default('auto');
                $t->text('food_preferences_json')->nullable();
                $t->integer('schema_version')->default(1);
                $t->dateTime('updated_at')->useCurrent();
                $t->primary('user_id');
            });
        }
    }

    public function down(): void
    {
        // Protect existing shared TiDB tables from accidental rollback outside testing.
        if (! app()->environment('testing')) {
            return;
        }

        foreach (['user_ai_preferences', 'user_recommendation_preferences', 'user_search_history', 'user_device_tokens', 'cart_item_options', 'cart_items', 'carts', 'favorites', 'vouchers', 'user_addresses'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

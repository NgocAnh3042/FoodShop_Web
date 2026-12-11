<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_categories')) {
            Schema::create('platform_categories', function (Blueprint $t) {
                $t->id();
                $t->string('name', 100);
                $t->string('slug', 120);
                $t->string('icon_url', 1024)->nullable();
                $t->integer('sort_order')->default(0);
                $t->boolean('is_active')->default(1);
                $t->timestamps();
                $t->unique('slug');
            });
        }

        if (! Schema::hasTable('merchants')) {
            Schema::create('merchants', function (Blueprint $t) {
                $t->id();
                $t->foreignId('owner_user_id')->constrained('users');
                $t->string('brand_name', 180);
                $t->string('hotline', 32)->nullable();
                $t->text('description')->nullable();
                $t->enum('status', ['pending', 'active', 'suspended'])->default('pending');
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('stores')) {
            Schema::create('stores', function (Blueprint $t) {
                $t->id();
                $t->foreignId('merchant_id')->constrained('merchants');
                $t->string('name', 180);
                $t->text('description')->nullable();
                $t->string('logo_url', 1024)->nullable();
                $t->string('cover_url', 1024)->nullable();
                $t->string('address_line', 500)->nullable();
                $t->string('district', 120)->nullable();
                $t->string('city', 120)->nullable();
                $t->decimal('latitude', 10,7)->nullable();
                $t->decimal('longitude', 10,7)->nullable();
                $t->string('phone', 32)->nullable();
                $t->string('email', 254)->nullable();
                $t->boolean('is_open')->default(1);
                $t->dateTime('closed_until')->nullable();
                $t->string('closure_reason', 255)->nullable();
                $t->enum('status', ['active', 'paused', 'pending'])->default('pending');
                $t->decimal('rating_avg', 3,2)->default(0);
                $t->unsignedInteger('rating_count')->default(0);
                $t->unsignedSmallInteger('avg_prep_minutes')->nullable();
                $t->time('open_time')->nullable();
                $t->time('close_time')->nullable();
                $t->boolean('order_notify')->default(1);
                $t->boolean('sound_notify')->default(1);
                $t->boolean('push_notify')->default(1);
                $t->boolean('email_notify')->default(0);
                $t->boolean('promo_notify')->default(0);
                $t->timestamps();
                $t->softDeletes();
            });
        }

        if (! Schema::hasTable('store_opening_hours')) {
            Schema::create('store_opening_hours', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->unsignedTinyInteger('weekday')->default(0);
                $t->boolean('is_closed')->default(0);
                $t->time('open_time');
                $t->time('close_time');
                $t->time('break_start')->nullable();
                $t->time('break_end')->nullable();
                $t->timestamps();
                $t->unique(['store_id', 'weekday']);
            });
        }

        if (! Schema::hasTable('store_staff')) {
            Schema::create('store_staff', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->enum('staff_role', ['owner', 'manager', 'staff'])->default('staff');
                $t->boolean('is_active')->default(1);
                $t->timestamp('created_at')->useCurrent();
                $t->boolean('can_manage_orders')->nullable();
                $t->boolean('can_manage_menu')->nullable();
                $t->boolean('can_view_finance')->nullable();
                $t->boolean('can_manage_staff')->nullable();
                $t->unique(['store_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('menu_categories')) {
            Schema::create('menu_categories', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->string('name', 120);
                $t->integer('sort_order')->default(0);
                $t->boolean('is_active')->default(1);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('dishes')) {
            Schema::create('dishes', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores');
                $t->foreignId('menu_category_id')->nullable()->constrained('menu_categories')->nullOnDelete();
                $t->foreignId('platform_category_id')->nullable()->constrained('platform_categories')->nullOnDelete();
                $t->string('name', 180);
                $t->text('description')->nullable();
                $t->string('image_url', 1024)->nullable();
                $t->string('cloudinary_public_id', 255)->nullable();
                $t->decimal('price', 12,2)->default(0);
                $t->decimal('original_price', 12,2)->nullable();
                $t->boolean('is_available')->default(1);
                $t->unsignedInteger('stock_quantity')->nullable();
                $t->unsignedSmallInteger('prep_minutes')->nullable();
                $t->decimal('rating_avg', 3,2)->default(0);
                $t->unsignedInteger('rating_count')->default(0);
                $t->timestamps();
                $t->softDeletes();
                $t->dateTime('paused_until')->nullable();
                $t->boolean('is_hidden')->default(0);
                $t->integer('sort_order')->default(0);
            });
        }

        if (! Schema::hasTable('option_groups')) {
            Schema::create('option_groups', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores');
                $t->string('name', 120);
                $t->unsignedSmallInteger('min_select')->default(0);
                $t->unsignedSmallInteger('max_select')->default(1);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('options')) {
            Schema::create('options', function (Blueprint $t) {
                $t->id();
                $t->foreignId('option_group_id')->constrained('option_groups')->cascadeOnDelete();
                $t->string('name', 120);
                $t->decimal('extra_price', 12,2)->default(0);
                $t->boolean('is_available')->default(1);
                $t->integer('sort_order')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('dish_option_groups')) {
            Schema::create('dish_option_groups', function (Blueprint $t) {
                $t->foreignId('dish_id')->constrained('dishes')->cascadeOnDelete();
                $t->foreignId('option_group_id')->constrained('option_groups')->cascadeOnDelete();
                $t->integer('sort_order')->default(0);
                $t->primary(['dish_id', 'option_group_id']);
            });
        }
    }

    public function down(): void
    {
        // Protect existing shared TiDB tables from accidental rollback outside testing.
        if (! app()->environment('testing')) {
            return;
        }

        foreach (['dish_option_groups', 'options', 'option_groups', 'dishes', 'menu_categories', 'store_staff', 'store_opening_hours', 'stores', 'merchants', 'platform_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

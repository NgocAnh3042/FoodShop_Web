<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('drivers')) {
            Schema::create('drivers', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('vehicle_type', 60)->nullable();
                $t->string('vehicle_model', 120)->nullable();
                $t->string('license_plate', 32)->nullable();
                $t->enum('work_status', ['offline', 'available', 'busy'])->default('offline');
                $t->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending');
                $t->unsignedBigInteger('approved_by_user_id')->nullable();
                $t->dateTime('approved_at')->nullable();
                $t->decimal('rating_avg', 3,2)->default(0);
                $t->unsignedInteger('completed_trips')->default(0);
                $t->timestamps();
                $t->unique('user_id');
            });
        }

        if (! Schema::hasTable('fee_policy_versions')) {
            Schema::create('fee_policy_versions', function (Blueprint $t) {
                $t->id();
                $t->string('policy_code', 64);
                $t->string('title', 180);
                $t->unsignedInteger('commission_rate_bps')->default(0);
                $t->bigInteger('customer_service_fee_vnd')->default(0);
                $t->unsignedInteger('driver_payout_rate_bps')->default(0);
                $t->enum('tax_mode', ['none', 'exclusive', 'inclusive'])->default('none');
                $t->unsignedInteger('tax_rate_bps')->default(0);
                $t->string('rounding_mode', 24)->default('half_up');
                $t->enum('status', ['draft', 'pending_approval', 'active', 'superseded', 'archived'])->default('draft');
                $t->dateTime('effective_from')->useCurrent();
                $t->dateTime('effective_to')->nullable();
                $t->string('change_reason', 500);
                $t->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->dateTime('approved_at')->nullable();
                $t->boolean('is_locked')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('store_commission_agreements')) {
            Schema::create('store_commission_agreements', function (Blueprint $t) {
                $t->id();
                $t->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $t->string('agreement_code', 64);
                $t->unsignedInteger('commission_rate_bps')->default(0);
                $t->bigInteger('custom_service_fee_vnd')->nullable();
                $t->enum('status', ['draft', 'pending_confirmation', 'active', 'superseded', 'terminated'])->default('draft');
                $t->dateTime('effective_from')->useCurrent();
                $t->dateTime('effective_to')->nullable();
                $t->foreignId('merchant_confirmed_by_user_id')->nullable()->constrained('users', indexName: 'store_commission_agreements_merchant_confirmed_by_user__633c0c')->nullOnDelete();
                $t->dateTime('merchant_confirmed_at')->nullable();
                $t->foreignId('admin_approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->dateTime('admin_approved_at')->nullable();
                $t->string('reason', 500);
                $t->boolean('is_locked')->default(0);
                $t->unsignedBigInteger('created_by_user_id')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Protect existing shared TiDB tables from accidental rollback outside testing.
        if (! app()->environment('testing')) {
            return;
        }

        foreach (['store_commission_agreements', 'fee_policy_versions', 'drivers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

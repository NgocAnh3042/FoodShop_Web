<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the fields needed to map Firebase Authentication users to FoodHub users.
     * Nullable firebase_uid supports gradual linking of any pre-existing accounts;
     * new Firebase registrations must always populate it in the application layer.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'firebase_uid')) {
                $table->string('firebase_uid', 128)->nullable()->unique();
            }

            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 32)->nullable();
            }

            if (! Schema::hasColumn('users', 'avatar_url')) {
                $table->string('avatar_url', 1024)->nullable();
            }

            if (! Schema::hasColumn('users', 'status')) {
                $table->string('status', 20)->default('active');
            }

            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'password')) {
                $table->string('password')->nullable();
            }

            if (! Schema::hasColumn('users', 'remember_token')) {
                $table->rememberToken();
            }
        });

        if (Schema::hasColumn('users', 'email')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('email')->nullable()->change();
            });
        }

        if (Schema::hasColumn('users', 'password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('password')->nullable()->change();
            });
        }
    }

    /**
     * Keep Firebase-linked data intact on rollback. This migration is deliberately
     * forward-only because removing identity mappings could orphan user accounts.
     */
    public function down(): void
    {
        // No-op: dropping Firebase identity fields would discard account mappings.
    }
};

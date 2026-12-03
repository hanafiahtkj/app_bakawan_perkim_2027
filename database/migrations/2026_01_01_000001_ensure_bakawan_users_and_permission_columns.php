<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensure legacy and GuacPanel columns exist on users, roles, and permissions tables.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'username')) {
                    $table->string('username')->nullable()->after('name');
                }
                if (! Schema::hasColumn('users', 'user_slug')) {
                    $table->string('user_slug')->nullable()->unique()->after('name');
                }
                if (! Schema::hasColumn('users', 'id_kecamatan')) {
                    $table->char('id_kecamatan', 10)->nullable();
                }
                if (! Schema::hasColumn('users', 'id_kelurahan')) {
                    $table->char('id_kelurahan', 10)->nullable();
                }
                if (! Schema::hasColumn('users', 'fcm_token')) {
                    $table->longText('fcm_token')->nullable();
                }
                if (! Schema::hasColumn('users', 'no_wa')) {
                    $table->string('no_wa')->nullable();
                }
                if (! Schema::hasColumn('users', 'pekerjaan')) {
                    $table->string('pekerjaan')->nullable();
                }
                if (! Schema::hasColumn('users', 'foto')) {
                    $table->string('foto')->nullable();
                }
                if (! Schema::hasColumn('users', 'location')) {
                    $table->string('location')->nullable();
                }
                if (! Schema::hasColumn('users', 'force_password_change')) {
                    $table->boolean('force_password_change')->default(false);
                }
                if (! Schema::hasColumn('users', 'disable_account')) {
                    $table->boolean('disable_account')->default(false);
                }
                if (! Schema::hasColumn('users', 'account_locked')) {
                    $table->boolean('account_locked')->default(false);
                }
                if (! Schema::hasColumn('users', 'profile_image_type')) {
                    $table->string('profile_image_type')->default('avatar')->nullable();
                }
                if (! Schema::hasColumn('users', 'restore_token')) {
                    $table->string('restore_token')->nullable();
                }
                if (! Schema::hasColumn('users', 'auto_destroy')) {
                    $table->boolean('auto_destroy')->default(true);
                }
                if (! Schema::hasColumn('users', 'locale')) {
                    $table->string('locale')->default('id');
                }
                if (! Schema::hasColumn('users', 'last_login_at')) {
                    $table->timestamp('last_login_at')->nullable();
                }
                if (! Schema::hasColumn('users', 'last_login_ip')) {
                    $table->string('last_login_ip')->nullable();
                }
                if (! Schema::hasColumn('users', 'password_changed_at')) {
                    $table->timestamp('password_changed_at')->nullable();
                }
                if (! Schema::hasColumn('users', 'password_expiry_at')) {
                    $table->timestamp('password_expiry_at')->nullable();
                }
                if (! Schema::hasColumn('users', 'two_factor_secret')) {
                    $table->text('two_factor_secret')->nullable();
                }
                if (! Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                    $table->text('two_factor_recovery_codes')->nullable();
                }
                if (! Schema::hasColumn('users', 'two_factor_confirmed_at')) {
                    $table->timestamp('two_factor_confirmed_at')->nullable();
                }
                if (! Schema::hasColumn('users', 'deleted_at')) {
                    $table->softDeletes();
                }
                if (! Schema::hasColumn('users', 'restore_date')) {
                    $table->dateTime('restore_date')->nullable();
                }
            });

            // Normalize empty email strings to NULL and ensure email is nullable
            DB::table('users')->where('email', '')->update(['email' => null]);

            if (! Schema::hasIndex('users', 'users_username_unique')) {
                $hasDuplicates = DB::table('users')
                    ->whereNotNull('username')
                    ->where('username', '!=', '')
                    ->select('username')
                    ->groupBy('username')
                    ->havingRaw('COUNT(*) > 1')
                    ->exists();

                if (! $hasDuplicates) {
                    Schema::table('users', function (Blueprint $table) {
                        $table->unique('username', 'users_username_unique');
                    });
                }
            }
        }

        if (Schema::hasTable('roles') && ! Schema::hasColumn('roles', 'description')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('description')->nullable()->after('guard_name');
            });
        }

        if (Schema::hasTable('permissions') && ! Schema::hasColumn('permissions', 'description')) {
            Schema::table('permissions', function (Blueprint $table) {
                $table->string('description')->nullable()->after('guard_name');
            });
        }
    }

    public function down(): void
    {
        // Non-destructive additive compatibility migration.
    }
};

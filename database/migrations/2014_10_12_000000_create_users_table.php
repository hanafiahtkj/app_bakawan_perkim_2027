<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('username')->nullable()->unique();
                $table->string('user_slug')->nullable()->unique();
                $table->string('email')->nullable()->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password')->nullable();
                $table->char('id_kecamatan', 10)->nullable();
                $table->char('id_kelurahan', 10)->nullable();
                $table->longText('fcm_token')->nullable();
                $table->string('no_wa')->nullable();
                $table->string('pekerjaan')->nullable();
                $table->string('foto')->nullable();
                $table->string('location')->nullable();
                $table->boolean('force_password_change')->default(false);
                $table->boolean('disable_account')->default(false);
                $table->string('locale')->default('id');
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip')->nullable();
                $table->timestamp('password_changed_at')->nullable();
                $table->timestamp('password_expiry_at')->nullable();
                $table->rememberToken();
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};

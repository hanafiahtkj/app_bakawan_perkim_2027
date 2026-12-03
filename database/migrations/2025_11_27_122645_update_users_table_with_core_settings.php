<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'profile_image_type')) {
            Schema::table('users', function (Blueprint $table) {
                $col = $table->string('profile_image_type')->default('avatar')->nullable();
                if (Schema::hasColumn('users', 'disable_account')) {
                    $col->after('disable_account');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'profile_image_type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('profile_image_type');
            });
        }
    }
};

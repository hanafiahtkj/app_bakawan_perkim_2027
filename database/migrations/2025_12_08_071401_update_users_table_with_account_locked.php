<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'account_locked')) {
            Schema::table('users', function (Blueprint $table) {
                $col = $table->boolean('account_locked')->default(0);
                if (Schema::hasColumn('users', 'disable_account')) {
                    $col->after('disable_account');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'account_locked')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('account_locked');
            });
        }
    }
};

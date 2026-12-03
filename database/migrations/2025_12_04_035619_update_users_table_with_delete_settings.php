<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'restore_token')) {
                $col = $table->string('restore_token')->nullable();
                if (Schema::hasColumn('users', 'profile_image_type')) {
                    $col->after('profile_image_type');
                }
            }

            if (! Schema::hasColumn('users', 'auto_destroy')) {
                $col = $table->boolean('auto_destroy')->default(1);
                if (Schema::hasColumn('users', 'restore_token')) {
                    $col->after('restore_token');
                }
            }

            if (! Schema::hasColumn('users', 'restore_date')) {
                $col = $table->datetime('restore_date')->nullable();
                if (Schema::hasColumn('users', 'deleted_at')) {
                    $col->after('deleted_at');
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['restore_token', 'auto_destroy', 'restore_date'],
                fn ($col) => Schema::hasColumn('users', $col),
            );
            if ($columns !== []) {
                $table->dropColumn(array_values($columns));
            }
        });
    }
};

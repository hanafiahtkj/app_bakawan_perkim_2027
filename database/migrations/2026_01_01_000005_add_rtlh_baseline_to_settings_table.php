<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (! Schema::hasColumn('settings', 'rtlh_baseline_offset')) {
                    $table->unsignedInteger('rtlh_baseline_offset')->default(0);
                }

                if (! Schema::hasColumn('settings', 'rtlh_baseline_label')) {
                    $table->string('rtlh_baseline_label', 150)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('settings', 'rtlh_baseline_offset')) {
                    $columns[] = 'rtlh_baseline_offset';
                }
                if (Schema::hasColumn('settings', 'rtlh_baseline_label')) {
                    $columns[] = 'rtlh_baseline_label';
                }

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};

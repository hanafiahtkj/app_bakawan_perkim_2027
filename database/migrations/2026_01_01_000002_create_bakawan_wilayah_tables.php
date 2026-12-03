<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create local Indonesia regional tables matching legacy laravolt/indonesia schema.
     */
    public function up(): void
    {
        if (! Schema::hasTable('indonesia_provinces')) {
            Schema::create('indonesia_provinces', function (Blueprint $table) {
                $table->char('id', 2)->primary();
                $table->string('name', 255);
                $table->text('meta')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('indonesia_cities')) {
            Schema::create('indonesia_cities', function (Blueprint $table) {
                $table->char('id', 4)->primary();
                $table->char('province_id', 2);
                $table->string('name', 255);
                $table->text('meta')->nullable();
                $table->timestamps();

                $table
                    ->foreign('province_id')
                    ->references('id')
                    ->on('indonesia_provinces')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
            });
        }

        if (! Schema::hasTable('indonesia_districts')) {
            Schema::create('indonesia_districts', function (Blueprint $table) {
                $table->char('id', 7)->primary();
                $table->char('city_id', 4);
                $table->string('name', 255);
                $table->text('meta')->nullable();
                $table->timestamps();

                $table
                    ->foreign('city_id')
                    ->references('id')
                    ->on('indonesia_cities')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
            });
        }

        if (! Schema::hasTable('indonesia_villages')) {
            Schema::create('indonesia_villages', function (Blueprint $table) {
                $table->char('id', 10)->primary();
                $table->char('district_id', 7);
                $table->string('name', 255);
                $table->text('meta')->nullable();
                $table->timestamps();

                $table
                    ->foreign('district_id')
                    ->references('id')
                    ->on('indonesia_districts')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('indonesia_villages');
        Schema::dropIfExists('indonesia_districts');
        Schema::dropIfExists('indonesia_cities');
        Schema::dropIfExists('indonesia_provinces');
    }
};

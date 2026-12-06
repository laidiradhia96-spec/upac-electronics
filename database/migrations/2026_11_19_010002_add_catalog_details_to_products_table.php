<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('warranty', 100)->nullable()->after('meta_description');
            $table->text('sav_info')->nullable()->after('warranty');
            $table->string('datasheet_path', 255)->nullable()->after('sav_info');
            $table->json('manual_badges')->nullable()->after('datasheet_path');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['warranty', 'sav_info', 'datasheet_path', 'manual_badges']);
        });
    }
};

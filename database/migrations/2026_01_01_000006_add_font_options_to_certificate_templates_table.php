<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->string('name_font_family', 50)->default('poppins')->after('name_color');
            $table->string('name_font_weight', 10)->default('bold')->after('name_font_family');
            $table->string('name_font_style', 10)->default('normal')->after('name_font_weight');

            $table->string('number_font_family', 50)->default('poppins')->after('number_color');
            $table->string('number_font_weight', 10)->default('normal')->after('number_font_family');
            $table->string('number_font_style', 10)->default('normal')->after('number_font_weight');

            $table->string('custom_font_path')->nullable()->after('number_font_style');
            $table->string('custom_font_name', 100)->nullable()->after('custom_font_path');
        });
    }

    public function down(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->dropColumn([
                'name_font_family',
                'name_font_weight',
                'name_font_style',
                'number_font_family',
                'number_font_weight',
                'number_font_style',
                'custom_font_path',
                'custom_font_name',
            ]);
        });
    }
};

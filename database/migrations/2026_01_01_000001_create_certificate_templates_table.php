<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('image_path');
            $table->decimal('name_x', 6, 3)->default(50.000);
            $table->decimal('name_y', 6, 3)->default(50.000);
            $table->unsignedSmallInteger('name_font_size')->default(32);
            $table->string('name_color', 7)->default('#000000');
            $table->decimal('number_x', 6, 3)->default(50.000);
            $table->decimal('number_y', 6, 3)->default(40.000);
            $table->unsignedSmallInteger('number_font_size')->default(16);
            $table->string('number_color', 7)->default('#333333');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_templates');
    }
};

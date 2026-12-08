<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_participants', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('event_role_id')
                ->constrained('event_roles')
                ->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('email', 150)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['event_role_id', 'name'], 'event_participants_role_name_unique');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_participants');
    }
};

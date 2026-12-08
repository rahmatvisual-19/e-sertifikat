<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            // Pastikan event_role_id memiliki index sendiri sebelum unique composite dihapus (dibutuhkan FK MySQL)
            $table->index('event_role_id', 'certificates_event_role_id_index');
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique('certificates_event_role_id_participant_email_unique');

            $table->foreignId('event_participant_id')
                ->nullable()
                ->after('event_role_id')
                ->unique()
                ->constrained('event_participants')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropForeign(['event_participant_id']);
            $table->dropUnique(['event_participant_id']);
            $table->dropColumn('event_participant_id');

            $table->unique(['event_role_id', 'participant_email'], 'certificates_event_role_id_participant_email_unique');
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropIndex('certificates_event_role_id_index');
        });
    }
};

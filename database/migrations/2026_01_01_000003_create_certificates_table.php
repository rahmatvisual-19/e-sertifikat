<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_role_id')
                ->constrained('event_roles')
                ->restrictOnDelete();
            $table->string('certificate_number')->unique();
            $table->string('participant_name');
            $table->string('participant_email');
            $table->string('pdf_path')->nullable();
            $table->enum('email_status', ['pending', 'sent', 'failed'])->default('pending');
            $table->text('email_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['event_role_id', 'participant_email']);
            $table->index('participant_email');
            $table->index('email_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};

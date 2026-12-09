<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_roles', function (Blueprint $table) {
            $table->string('email_subject', 200)->nullable()->after('is_active');
            $table->text('email_message')->nullable()->after('email_subject');
        });
    }

    public function down(): void
    {
        Schema::table('event_roles', function (Blueprint $table) {
            $table->dropColumn(['email_subject', 'email_message']);
        });
    }
};

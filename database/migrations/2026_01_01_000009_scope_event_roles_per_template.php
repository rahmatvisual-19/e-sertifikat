<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->string('slug', 160)->nullable()->unique()->after('title');
        });

        // Isi slug untuk template yang sudah ada
        $templates = DB::table('certificate_templates')->select('id', 'title')->get();
        $usedSlugs = [];
        foreach ($templates as $tpl) {
            $base = Str::slug((string) $tpl->title) ?: 'sertifikat';
            $slug = $base;
            $i = 2;
            while (in_array($slug, $usedSlugs, true)) {
                $slug = $base . '-' . $i;
                $i++;
            }
            $usedSlugs[] = $slug;
            DB::table('certificate_templates')->where('id', $tpl->id)->update(['slug' => $slug]);
        }

        // Ubah unique global name & code_prefix di event_roles menjadi unique per certificate_template_id
        Schema::table('event_roles', function (Blueprint $table) {
            $table->dropUnique('event_roles_name_unique');
            $table->dropUnique('event_roles_code_prefix_unique');

            $table->unique(['certificate_template_id', 'name'], 'event_roles_template_name_unique');
            $table->unique(['certificate_template_id', 'code_prefix'], 'event_roles_template_prefix_unique');
        });
    }

    public function down(): void
    {
        Schema::table('event_roles', function (Blueprint $table) {
            $table->dropUnique('event_roles_template_name_unique');
            $table->dropUnique('event_roles_template_prefix_unique');

            $table->unique('name', 'event_roles_name_unique');
            $table->unique('code_prefix', 'event_roles_code_prefix_unique');
        });

        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};

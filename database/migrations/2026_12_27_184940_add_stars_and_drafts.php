<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            $table->boolean('starred')->default(false)->after('abandoned');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('is_draft')->default(false)->after('body');
            $table->unsignedSmallInteger('year')->nullable()->after('is_draft');
        });

        foreach (DB::table('posts')->get(['id', 'slug']) as $post) {
            if (preg_match('/^best-things-(\d{4})$/', $post->slug, $match)) {
                DB::table('posts')->where('id', $post->id)->update(['year' => (int) $match[1]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            $table->dropColumn('starred');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['is_draft', 'year']);
        });
    }
};

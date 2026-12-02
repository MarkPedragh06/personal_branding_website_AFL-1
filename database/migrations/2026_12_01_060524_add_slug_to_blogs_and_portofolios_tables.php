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
        Schema::table('blogs', function (Blueprint $table) {
            $table->string('slug')->nullable();
        });

        Schema::table('portofolios', function (Blueprint $table) {
            $table->string('slug')->nullable();
        });

        foreach (['blogs', 'portofolios'] as $tableName) {
            foreach (DB::table($tableName)->orderBy('id')->get(['id', 'title']) as $content) {
                $baseSlug = Str::slug($content->title);
                $baseSlug = $baseSlug !== '' ? $baseSlug : 'content';
                $slug = $baseSlug;
                $suffix = 2;

                while (DB::table($tableName)->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$suffix;
                    $suffix++;
                }

                DB::table($tableName)
                    ->where('id', $content->id)
                    ->update(['slug' => $slug]);
            }
        }

        Schema::table('blogs', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->unique()->change();
        });

        Schema::table('portofolios', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });

        Schema::table('portofolios', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};

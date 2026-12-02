<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->string('image_path')->nullable()->change();
        });

        Schema::table('portofolios', function (Blueprint $table) {
            $table->string('image_path')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('blogs')->whereNull('image_path')->update(['image_path' => '']);
        DB::table('portofolios')->whereNull('image_path')->update(['image_path' => '']);

        Schema::table('blogs', function (Blueprint $table) {
            $table->string('image_path')->nullable(false)->change();
        });

        Schema::table('portofolios', function (Blueprint $table) {
            $table->string('image_path')->nullable(false)->change();
        });
    }
};

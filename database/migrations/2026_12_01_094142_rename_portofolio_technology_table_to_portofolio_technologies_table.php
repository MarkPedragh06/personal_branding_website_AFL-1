<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::rename('portofolio_technology', 'portofolio_technologies');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('portofolio_technologies', 'portofolio_technology');
    }
};

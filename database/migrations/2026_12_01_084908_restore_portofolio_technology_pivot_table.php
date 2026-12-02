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
        Schema::create('portofolio_technology', function (Blueprint $table): void {
            $table->foreignId('portofolio_id')->constrained('portofolios')->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->primary(['portofolio_id', 'technology_id']);
        });

        DB::table('portofolios')
            ->whereNotNull('technology_id')
            ->orderBy('id')
            ->chunkById(500, function ($portofolios): void {
                DB::table('portofolio_technology')->insert(
                    $portofolios->map(fn (object $portofolio): array => [
                        'portofolio_id' => $portofolio->id,
                        'technology_id' => $portofolio->technology_id,
                    ])->all()
                );
            });

        Schema::table('portofolios', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('technology_id');
        });
    }

    /**
     * Restore one technology per portfolio; additional links cannot be recovered.
     */
    public function down(): void
    {
        Schema::table('portofolios', function (Blueprint $table): void {
            $table->foreignId('technology_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
        });

        DB::table('portofolio_technology')
            ->select('portofolio_id')
            ->selectRaw('MIN(technology_id) as technology_id')
            ->groupBy('portofolio_id')
            ->orderBy('portofolio_id')
            ->get()
            ->each(function (object $assignment): void {
                DB::table('portofolios')
                    ->where('id', $assignment->portofolio_id)
                    ->update(['technology_id' => $assignment->technology_id]);
            });

        Schema::dropIfExists('portofolio_technology');
    }
};

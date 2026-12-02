<?php

namespace Database\Seeders;

use App\Models\Portfolio;
use App\Models\Technology;
use Illuminate\Database\Seeder;

class PortfolioSeeder extends Seeder
{
    private const TECHNOLOGY_NAMES = [
        'Laravel',
        'Python',
        'Java',
        'C++',
        'Tailwind CSS',
        'Bootstrap',
        'React',
        'Django',
        'Flutter',
        'Swift',
        'Flask',
    ];

    public function run(): void
    {
        foreach (self::TECHNOLOGY_NAMES as $name) {
            Technology::query()->firstOrCreate(['name' => $name]);
        }

        $technologies = Technology::query()
            ->whereIn('name', self::TECHNOLOGY_NAMES)
            ->orderBy('name')
            ->get();

        $unsupportedTechnologyIds = Technology::query()
            ->whereNotIn('name', self::TECHNOLOGY_NAMES)
            ->pluck('id');
        $supportedTechnologyIds = $technologies->modelKeys();
        $assignTechnologies = function (Portfolio $portfolio) use ($supportedTechnologyIds): void {
            $existingTechnologyIds = array_values(array_intersect(
                $portfolio->technologies->modelKeys(),
                $supportedTechnologyIds
            ));
            $targetTechnologyCount = max(
                count($existingTechnologyIds),
                fake()->numberBetween(1, min(3, count($supportedTechnologyIds)))
            );
            $availableTechnologyIds = array_values(array_diff($supportedTechnologyIds, $existingTechnologyIds));
            $additionalTechnologyCount = $targetTechnologyCount - count($existingTechnologyIds);
            $additionalTechnologyIds = $additionalTechnologyCount > 0
                ? fake()->randomElements($availableTechnologyIds, $additionalTechnologyCount, false)
                : [];

            $portfolio->technologies()->sync(array_merge($existingTechnologyIds, $additionalTechnologyIds));
        };
        $hasUnusedTechnologies = Technology::query()
            ->whereIn('name', self::TECHNOLOGY_NAMES)
            ->whereDoesntHave('portfolios')
            ->exists();

        if ($unsupportedTechnologyIds->isNotEmpty() || $hasUnusedTechnologies) {
            Portfolio::query()->with('technologies')->get()->each($assignTechnologies);

            Technology::query()->whereIn('id', $unsupportedTechnologyIds)->delete();
        }

        $numberOfPortfoliosToCreate = max(0, 48 - Portfolio::query()->count());

        if ($numberOfPortfoliosToCreate === 0) {
            return;
        }

        $portfolios = Portfolio::factory()->count($numberOfPortfoliosToCreate)->create();
        $portfolios->each($assignTechnologies);
    }
}

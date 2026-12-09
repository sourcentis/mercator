<?php

namespace App\Factories;

use App\Models\ApplicationBlock;
use App\Models\Entity;
use App\Support\FakerPatterns;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class ApplicationBlockFactory extends Factory
{
    protected $model = ApplicationBlock::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->regexify(FakerPatterns::ORG_NAME),
            'description' => $this->faker->text(),
            'responsible_id' => Entity::factory(),

            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}

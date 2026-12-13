<?php

namespace App\Factories;

use App\Models\Graph;
use App\Services\Cairn\CairnSelection;
use App\Support\FakerPatterns;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class GraphFactory extends Factory
{
    protected $model = Graph::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->regexify(FakerPatterns::ORG_NAME),
            // Map (class 1); see the cairn() state for Cairn diagrams.
            'class' => 1,
            'type' => $this->faker->word(),
            'content' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }

    /** BPMN diagram (class 2). */
    public function bpmn(): static
    {
        return $this->state(fn () => ['class' => 2]);
    }

    /**
     * Cairn diagram (class 3) whose content is the given selection.
     *
     * @param  list<array{type: string, id: int}>  $selection
     */
    public function cairn(array $selection = []): static
    {
        return $this->state(fn () => [
            'class' => Graph::CLASS_CAIRN,
            'content' => CairnSelection::fromArray($selection)->toContent(),
        ]);
    }
}

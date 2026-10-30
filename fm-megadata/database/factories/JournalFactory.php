<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Journal>
 */
class JournalFactory extends Factory
{
    public function definition(): array
    {
        $date = $this->faker->dateTimeBetween('-1 year', 'now');

        return [
            'journal_no' => 'J-'.($date->format('Y')).'-'.str_pad((string) $this->faker->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'period_id' => Period::factory(),
            'transaction_date' => $date,
            'type' => 'transaction',
            'status' => 'draft',
            'description' => $this->faker->sentence(),
            'total_debit' => 0,
            'total_credit' => 0,
            'created_by' => User::factory(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'approved_by' => User::factory()->admin(),
            'approved_at' => now(),
        ]);
    }
}

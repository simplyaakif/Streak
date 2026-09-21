<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->company().' '.$this->faker->randomElement(['Account', 'Wallet']),
            'account_number' => $this->faker->bankAccountNumber(),
            'amount' => $this->faker->randomFloat(2, 0, 100000),
            'oversee_by_id' => (string) $this->faker->numberBetween(1, 10),
            'type' => $this->faker->randomElement(array_keys(Account::TYPES)),
            'is_active' => true,
        ];
    }
}

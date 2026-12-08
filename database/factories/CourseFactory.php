<?php

    namespace Database\Factories;

    use App\Models\Course;
    use Illuminate\Database\Eloquent\Factories\Factory;
    use Illuminate\Support\Carbon;

    class CourseFactory extends Factory {

        protected $model = Course::class;

        public function definition(): array
        {
            return [
                'title'       => $this->faker->word(),
                'description' => $this->faker->text(),
                'price'       => $this->faker->numberBetween(10, 100) * 1000,
                'duration'    => $this->faker->randomElement(['1 Month', '2 Months', '3 Months']),
                'created_at'  => Carbon::now(),
                'updated_at'  => Carbon::now(),
            ];
        }

        public function withoutInstallments(): static
        {
            return $this->state(['allow_installments' => false]);
        }

        public function withoutDiscount(): static
        {
            return $this->state(['allow_discount' => false]);
        }
    }

<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyInfo>
 */
class CompanyInfoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'      => 'Sandy Beauty',
            'tagline'   => fake()->sentence(),
            'phone_1'   => '+229 01 23 45 67',
            'phone_2'   => '+229 09 87 65 43',
            'email'     => fake()->companyEmail(),
            'website'   => 'https://sandybeauty.test',
            'address'   => fake()->address(),
            'copyright' => '© ' . date('Y') . ' Sandy Beauty',
        ];
    }
}

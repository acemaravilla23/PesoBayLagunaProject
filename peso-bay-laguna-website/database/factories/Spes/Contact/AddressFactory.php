<?php

namespace Database\Factories\Spes\Contact;

use App\Models\Spes\Contact\Address;
use App\Models\Spes\Core\SpesInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class AddressFactory extends Factory
{
    protected $model = Address::class;

    public function definition(): array
    {
        return [
            'spes_info_id' => SpesInfo::factory(),
            'address_type' => $this->faker->randomElement(['Permanent', 'Present']),
            'house_no' => DataHelper::houseNumber(),
            'barangay' => $this->faker->randomElement(DataHelper::$barangays),
            'municipality' => 'Bay',
            'province' => 'Laguna',
            'postal_code' => '4033',
            'region' => 'Region IV-A',
            'country' => 'Philippines',
        ];
    }
}


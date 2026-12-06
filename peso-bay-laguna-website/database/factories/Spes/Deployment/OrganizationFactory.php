<?php

namespace Database\Factories\Spes\Deployment;

use App\Models\Spes\Deployment\Organization;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        $orgType = $this->faker->randomElement(['Government', 'Private', 'NGO', 'School', 'Other']);

        $govOrgs = [
            'Municipal Hall of Bay', 'Barangay Hall - Bitin', 'Barangay Hall - Calo',
            'Bay Police Station', 'Bay Health Center', 'Laguna Provincial Capitol'
        ];

        $privateOrgs = [
            'SM City Calamba', 'Robinsons Place Calamba', 'Jollibee Bay', 'Pure Gold Bay',
            'Bay Water District', 'Laguna Water District', 'Bay Electric Cooperative'
        ];

        $schools = [
            'Bay Central Elementary School', 'Laguna State Polytechnic University',
            'Bay National High School'
        ];

        $orgName = match($orgType) {
            'Government' => $this->faker->randomElement($govOrgs),
            'Private' => $this->faker->randomElement($privateOrgs),
            'School' => $this->faker->randomElement($schools),
            default => $this->faker->company() . ' ' . $orgType
        };

        return [
            'org_name' => $orgName,
            'org_type' => $orgType,
            'contact_person' => $this->faker->name(),
            'contact_number' => DataHelper::randomPhone(),
            'email' => $this->faker->companyEmail(),
            'address' => $this->faker->randomElement(DataHelper::$barangays) . ', Bay, Laguna',
            'status' => $this->faker->randomElement(['Active', 'Inactive']),
        ];
    }
}


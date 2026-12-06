<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected static $maleFirstNames = [
        "Juan", "Jose", "Antonio", "Miguel", "Paolo", "Carlo", "Andres", "Gabriel", "Daniel", "Ramon",
        "John", "Mark", "James", "Michael", "Christian", "Joseph", "Patrick", "Kenneth", "Bryan", "Adrian",
        "Francis", "Kevin", "Nathan", "Vincent", "Joshua", "Angelo", "Ryan", "Albert", "Arnold", "Richard"
    ];

    protected static $femaleFirstNames = [
        "Maria", "Ana", "Luz", "Rosa", "Isabel", "Carmen", "Sofia", "Mae", "Anne", "Grace",
        "Rose", "Joy", "Angel", "Kristine", "Michelle", "Patricia", "Andrea", "Hannah", "Camille", "Janine",
        "Jessa", "Lorraine", "Nicole", "Pauline", "Bianca", "Abigail", "Cheska", "Denise", "Elaine", "Ella"
    ];

    protected static $surnames = [
        "Abad", "Abalos", "Abella", "Acosta", "Aguilar", "Alvarez", "Aquino", "Bautista", "Cruz", "Dela Cruz",
        "Del Rosario", "Flores", "Garcia", "Gonzales", "Hernandez", "Reyes", "Ramos", "Santos", "Torres", "Villanueva"
    ];

    public function definition(): array
    {
        $sex = $this->faker->randomElement(['Male', 'Female']);
        $firstname = $sex === 'Male'
            ? $this->faker->randomElement(self::$maleFirstNames)
            : $this->faker->randomElement(self::$femaleFirstNames);
        $lastname = $this->faker->randomElement(self::$surnames);

        return [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => strtolower($firstname . '.' . $lastname . $this->faker->numberBetween(1, 999) . '@gmail.com'),
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => $this->faker->randomElement(['Admin', 'Applicant', 'SPES']),
            'status' => 'Active',
            'remember_token' => Str::random(10),
        ];
    }

    public function admin()
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'Admin',
        ]);
    }

    public function spes()
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'SPES',
        ]);
    }

    public function applicant()
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'Applicant',
        ]);
    }
}

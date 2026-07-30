<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds one admin account plus 100 employees, so the app has realistic data
 * to exercise the User CRUD and certificate generation flows immediately
 * after `php artisan migrate --seed`.
 */
class UserSeeder extends Seeder
{
    /**
     * Employees explicitly named in the project spec, seeded first for demo fidelity.
     */
    private const EXAMPLE_EMPLOYEES = [
        ['name' => 'John Smith', 'department' => 'IT', 'email' => 'john@example.com'],
        ['name' => 'Sarah Khan', 'department' => 'HR', 'email' => 'sarah@example.com'],
        ['name' => 'David Miller', 'department' => 'Finance', 'email' => 'david@example.com'],
        ['name' => 'Alex Johnson', 'department' => 'Marketing', 'email' => 'alex@example.com'],
        ['name' => 'Emily Brown', 'department' => 'Support', 'email' => 'emily@example.com'],
    ];

    /**
     * Create the admin@example.com account, the five example employees
     * named in the spec, then fill the rest with random Faker data up to
     * a total of 100 employees.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        foreach (self::EXAMPLE_EMPLOYEES as $employee) {
            User::factory()->create($employee);
        }

        User::factory()->count(100 - count(self::EXAMPLE_EMPLOYEES))->create();
    }
}

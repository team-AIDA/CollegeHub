<?php

namespace Database\Factories;

use App\Models\College;
use App\Models\CollegeMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CollegeMembership> */
class CollegeMembershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'college_id' => College::factory(),
            'user_id' => User::factory(),
            'status' => 'active',
        ];
    }

    public function student(): static
    {
        return $this->withRole('student');
    }

    public function teacher(): static
    {
        return $this->withRole('teacher');
    }

    private function withRole(string $role): static
    {
        return $this->afterCreating(function (CollegeMembership $membership) use ($role) {
            $membership->roles()->forceCreate([
                'college_id' => $membership->college_id,
                'role' => $role,
            ]);
        });
    }
}

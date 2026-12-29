<?php

namespace Database\Seeders;

use App\Models\College;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class CollegeAccessSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Демоданные разрешены только локально и в тестах.');
        }

        DB::transaction(function () {
            $first = College::firstOrCreate(['code' => 'demo-a'], ['name' => 'Колледж А']);
            $second = College::firstOrCreate(['code' => 'demo-b'], ['name' => 'Колледж Б']);

            // C02 не вводит общий пароль. Повторный запуск сохраняет существующие пароли.
            $ivan = User::firstOrCreate(['email' => 'ivan@example.test'], [
                'name' => 'Иван', 'password' => Str::random(40),
            ]);
            $teacher = User::firstOrCreate(['email' => 'teacher@example.test'], [
                'name' => 'Мария', 'password' => Str::random(40),
            ]);

            $this->assign($first, $ivan, 'student');
            $this->assign($first, $teacher, 'teacher');
            $this->assign($second, $ivan, 'teacher');
        });
    }

    private function assign(College $college, User $user, string $role): void
    {
        $membership = $college->memberships()->firstOrCreate(['user_id' => $user->id]);
        $membership->roles()->firstOrCreate(['college_id' => $college->id, 'role' => $role]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\ClassRoom;
use Illuminate\Database\Seeder;

class ClassRoomSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Juniors (5-8)', 'min_age' => 5, 'max_age' => 8, 'fees' => '6.99'],
            ['name' => 'Seniors (9-12)', 'min_age' => 9, 'max_age' => 12, 'fees' => '7.99'],
            ['name' => 'Teens (13+)', 'min_age' => 13, 'max_age' => 16, 'fees' => '8.99'],
        ] as $class) {
            ClassRoom::query()->updateOrCreate(
                ['name' => $class['name']],
                array_diff_key($class, ['name' => true]),
            );
        }
    }
}

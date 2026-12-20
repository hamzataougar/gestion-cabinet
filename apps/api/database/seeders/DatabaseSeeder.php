<?php

namespace Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguarded(function () {
            $this->call([ReferenceSeeder::class, RolesSeeder::class]);
            if (app()->environment('local')) {
                $this->call(DemoSeeder::class);
            }
        });
    }
}

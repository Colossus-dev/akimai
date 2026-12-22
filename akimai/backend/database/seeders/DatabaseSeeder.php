<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndDepartmentsSeeder::class, UsersSeeder::class]);
        if (config('akimai.demo_documents') > 0) {
            $this->call(DemoDataSeeder::class);
        }
    }
}

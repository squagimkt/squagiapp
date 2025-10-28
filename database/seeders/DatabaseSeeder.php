<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Insert the two initial users
        User::create([
            'first_name' => 'César',
            'last_name' => 'Augusto',
            'email' => 'cesar@squagi.com.br',
            'phone' => '31993625358',
            'password' => bcrypt('CESAR587'),
            'role' => 'admin',
            'status' => true,
        ]);

        User::create([
            'first_name' => 'César',
            'last_name' => 'Augusto',
            'email' => 'cesar1e@outlook.com',
            'phone' => '31993625359',
            'password' => bcrypt('CESAR587'),
            'role' => 'user',
            'status' => true,
        ]);

        // Seed default expense categories
        $this->call(ExpenseCategoriesSeeder::class);
    }
}

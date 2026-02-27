<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Company;
use App\Models\CompanyUser;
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

        // 1) Create default admin user (idempotent)
        $admin = User::firstOrCreate(
            ['email' => 'cesar@squagi.com.br'],
            [
                'first_name' => 'César',
                'last_name' => 'Augusto',
                'phone' => '31993625358',
                'password' => bcrypt('CESAR587'),
                'role' => 'admin',
                'status' => true,
            ]
        );

        // 2) Create default collaborator user (idempotent)
        $colab = User::firstOrCreate(
            ['email' => 'desinger@squagi.com.br'],
            [
                'first_name' => 'Designer',
                'last_name' => 'Padrão',
                'phone' => '31990000000',
                'password' => bcrypt('CESAR587'),
                'role' => 'designer',
                'status' => true,
            ]
        );

        // 3) Create a default company and link both users
        $company = Company::firstOrCreate(
            ['name' => 'Squagi Ltda.'],
            [
                'document' => '00.000.000/0001-00',
                'email' => 'contato@squagi.com.br',
                'phone' => '3199999-9999',
                'website' => 'https://squagi.com.br',
                'niche' => 'Tecnologia',
                'country' => 'BR',
                'state' => 'Minas Gerais',
                'city' => 'Belo Horizonte',
                'status' => 1,
            ]
        );

        // Link admin to company (role owner)
        CompanyUser::firstOrCreate([
            'user_id' => $admin->id,
            'company_id' => $company->id,
        ], [
            'role' => 'owner',
            'status' => true,
        ]);

        // Link collaborator to company (role designer)
        CompanyUser::firstOrCreate([
            'user_id' => $colab->id,
            'company_id' => $company->id,
        ], [
            'role' => 'designer',
            'status' => true,
        ]);

        // Seed default expense categories
        $this->call(ExpenseCategoriesSeeder::class);
        // Seed default service categories (items_categories)
        $this->call(ServiceCategoriesSeeder::class);
        // Seed default lead sources
        $this->call(LeadSourcesSeeder::class);
        // Seed default lead stages
        $this->call(LeadStagesSeeder::class);
        // Seed default service art models
        $this->call(ServiceArtModelSeeder::class);
    }
}

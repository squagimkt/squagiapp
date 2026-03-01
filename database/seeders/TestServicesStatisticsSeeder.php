<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Company;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\ServiceArt;
use Illuminate\Database\Seeder;

class TestServicesStatisticsSeeder extends Seeder
{
    public function run(): void
    {
        // Get or create a test company
        $company = Company::first() ?? Company::create([
            'name' => 'Test Company',
            'cnpj' => '00.000.000/0000-00',
            'email' => 'test@company.com',
            'phone' => '11999999999',
        ]);

        // Get or create a collaborator user
        $collaborator = User::where('email', 'collaborator@test.com')->first() 
            ?? User::create([
                'first_name' => 'Test',
                'last_name' => 'Collaborator',
                'email' => 'collaborator@test.com',
                'phone' => '11999999999',
                'password' => bcrypt('password'),
                'role' => 'designer',
            ]);

        // Get an admin user (required for Service creation)
        $admin = User::where('role', 'admin')->first() 
            ?? User::create([
                'first_name' => 'Admin',
                'last_name' => 'User',
                'email' => 'admin@test.com',
                'phone' => '11988888888',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]);

        // Create test services with different statuses for LOGO
        $logoStatuses = ['pending', 'in_progress', 'completed', 'completed', 'completed'];
        
        foreach ($logoStatuses as $index => $status) {
            $service = Service::create([
                'type' => 'logo',
                'company_id' => $company->id,
                'collaborator_id' => $collaborator->id,
                'user_id' => $admin->id,
                'status' => 'in_progress',
            ]);

            ServiceLogo::create([
                'service_id' => $service->id,
                'status' => $status,
                'priority' => ['urgent', 'high', 'medium', 'low', 'low'][$index],
            ]);
        }

        // Create test services with different statuses for ART
        $artStatuses = ['pending', 'in_progress', 'completed', 'completed', 'completed'];
        
        foreach ($artStatuses as $index => $artStatus) {
            $service = Service::create([
                'type' => 'art',
                'company_id' => $company->id,
                'collaborator_id' => $collaborator->id,
                'user_id' => $admin->id,
                'status' => 'in_progress',
            ]);

            ServiceArt::create([
                'service_id' => $service->id,
                'type' => 'story',
                'status' => $artStatus,
                'priority' => ['low', 'medium', 'high', 'urgent', 'low'][$index],
            ]);
        }

        echo "\n✅ Test services created successfully!\n";
        echo "   - 5 Logo services (1 pending, 1 in_progress, 3 completed)\n";
        echo "   - 5 Art services (1 pending, 1 in_progress, 3 completed)\n";
        echo "\nExpected Statistics:\n";
        echo "   - Total: 10\n";
        echo "   - Pending: 2\n";
        echo "   - In Progress: 2\n";
        echo "   - Completed: 6 (3 logos + 3 arts)\n";
    }
}

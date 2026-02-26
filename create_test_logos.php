<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Models\User;

// service_logos.status aceita: pending, in_progress, awaiting_review, rejected, completed, canceled
$statuses = ['pending', 'in_progress', 'awaiting_review', 'rejected', 'completed'];
// Alternativamente, maps para services.status se precisar
$serviceStatuses = ['pending', 'in_progress', 'in_progress', 'pending', 'completed'];

$priorities = ['urgent', 'high', 'medium', 'low'];
$types = ['development', 'vectorization'];

$company = Company::first();
if (!$company) {
    $company = Company::create([
        'name' => 'Empresa Teste',
        'slug' => 'empresa-teste',
        'email' => 'teste@empresa.com',
    ]);
}

$user = User::first();
if (!$user) {
    $user = User::create([
        'first_name' => 'Admin',
        'last_name' => 'Teste',
        'email' => 'admin@teste.com',
        'password' => bcrypt('password'),
    ]);
}

echo "Criando logos de teste com company_id: {$company->id} | user_id: {$user->id}\n";
echo str_repeat("=", 80) . "\n\n";

$count = 0;

foreach ($statuses as $idx => $logoStatus) {
    foreach ($priorities as $priority) {
        foreach ($types as $type) {
            $serviceStatus = $serviceStatuses[$idx];
            
            $service = Service::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'type' => 'logo',
                'status' => $serviceStatus,
            ]);

            ServiceLogo::create([
                'service_id' => $service->id,
                'type' => $type,
                'status' => $logoStatus,
                'priority' => $priority,
                'logo_elements' => json_encode(['Elemento teste']),
            ]);

            $count++;
            echo "✓ Created: #{$service->id} - Status: $logoStatus | Priority: $priority | Type: $type\n";
        }
    }
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "✅ Total created: $count logos de teste\n";
echo "Acesse: http://localhost:8000/admin/logos para ver os dados agrupados por status e prioridade\n";




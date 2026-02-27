#!/bin/bash
php artisan tinker << 'EOF'
$statuses = ['rejected', 'pending', 'awaiting_review', 'completed', 'canceled'];
$priorities = ['urgent', 'high', 'medium', 'low'];
$types = ['development', 'vectorization'];

$company = \App\Models\Company::first();
if (!$company) {
    $company = \App\Models\Company::create([
        'name' => 'Empresa Teste',
        'slug' => 'empresa-teste',
        'email' => 'teste@empresa.com',
    ]);
}

echo "Criando logos de teste com company_id: {$company->id}\n";
echo str_repeat("=", 50) . "\n\n";

$count = 0;

foreach ($statuses as $status) {
    foreach ($priorities as $priority) {
        foreach ($types as $type) {
            $service = \App\Models\Service::create([
                'company_id' => $company->id,
                'type' => 'logo',
                'status' => $status,
            ]);

            \App\Models\ServiceLogo::create([
                'service_id' => $service->id,
                'type' => $type,
                'status' => $status,
                'priority' => $priority,
                'logo_elements' => json_encode(['Elemento teste']),
            ]);

            $count++;
            echo "✓ Criado: #{$service->id} - Status: $status | Prioridade: $priority | Tipo: $type\n";
        }
    }
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "Total criado: $count logos de teste\n";
echo "Acesse: http://localhost:8000/admin/logos\n";
EOF

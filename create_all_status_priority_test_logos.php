<?php

require __DIR__ . '/vendor/autoload.php';

use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Models\User;

// Inicializar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "🚀 Criando logos de teste com TODAS as combinações de status e prioridade...\n\n";

// Status possíveis para SERVICE LOGOS
$statuses = [
    'rejected',
    'pending',
    'in_progress',
    'awaiting_review',
    'waiting_payment',
    'completed',
    'canceled'
];

// Prioridades possíveis
$priorities = ['urgent', 'high', 'medium', 'low'];

// Tipos de serviço (de acordo com services table)
$serviceTypes = ['logo', 'art'];

// Tipos de logo (de acordo com service_logos table)
$logoTypes = ['development', 'vectorization'];

// Pegar uma empresa e um usuário para teste
$company = Company::first() ?? Company::create(['name' => 'Empresa Teste']);
$user = User::first();

if (!$user) {
    echo "❌ Erro: Nenhum usuário encontrado no banco de dados!\n";
    exit(1);
}

$createdCount = 0;
$totalCombinations = count($statuses) * count($priorities) * count($serviceTypes);

echo "📊 Criando combinações:\n";
echo "   - Status: " . count($statuses) . " opções\n";
echo "   - Prioridades: " . count($priorities) . " opções\n";
echo "   - Tipos de Serviço: " . count($serviceTypes) . " opções\n";
echo "   - Total de combinações: {$totalCombinations}\n\n";

$combinationIndex = 1;

foreach ($statuses as $status) {
    foreach ($priorities as $priority) {
        foreach ($serviceTypes as $serviceType) {
            foreach ($logoTypes as $logoType) {
                try {
                    // Criar serviço
                    $service = Service::create([
                        'type' => $serviceType,
                        'status' => 'pending',
                        'company_id' => $company->id,
                        'user_id' => $user->id,
                        'description' => "Serviço {$serviceType} - Status: {$status}, Prioridade: {$priority}",
                    ]);

                    // Criar logo com o status e prioridade específicos
                    $logo = ServiceLogo::create([
                        'service_id' => $service->id,
                        'type' => $logoType,
                        'status' => $status,
                        'priority' => $priority,
                        'description' => "Logo teste - {$status} / {$priority}",
                    ]);

                    echo "✅ Combinação $combinationIndex criada:\n";
                    echo "   - Service ID: #{$service->id}\n";
                    echo "   - Status: {$status}\n";
                    echo "   - Prioridade: {$priority}\n";
                    echo "   - Serviço Type: {$serviceType}\n";
                    echo "   - Logo Type: {$logoType}\n\n";

                    $createdCount++;

                } catch (\Exception $e) {
                    echo "❌ Erro ao criar combinação: " . $e->getMessage() . "\n";
                }

                $combinationIndex++;
            }
        }
    }
}

echo "════════════════════════════════════════════\n";
echo "✨ Resumo Final:\n";
echo "   - Total de combinações criadas: $createdCount\n";
echo "   - Total planejado: $totalCombinations\n";
echo "════════════════════════════════════════════\n";

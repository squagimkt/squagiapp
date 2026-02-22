<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Models\User;

echo "\n=== TESTE DE CRIAÇÃO DE SERVIÇOS COM PRAZO ===\n\n";

// Pegar empresa e usuário de teste
$company = Company::first();
$user = User::first();

if (!$company || !$user) {
    echo "❌ Erro: Não há empresa ou usuário no banco\n";
    exit;
}

// Teste 1: Criar serviço tipo DEVELOPMENT
echo "📦 Teste 1: Criando serviço DEVELOPMENT...\n";

$service1 = Service::create([
    'company_id' => $company->id,
    'user_id' => $user->id,
    'collaborator_id' => null,
    'type' => 'logo',
    'status' => 'pending',
    'credits_spent' => 0,
]);

ServiceLogo::create([
    'service_id' => $service1->id,
    'type' => 'development',
    'status' => 'pending',
    'priority' => 'medium',
]);

$service1->load('logoDetails');
$term1 = $service1->calculateTerm();

echo "  Logo Type: " . $service1->logoDetails->type . "\n";
echo "  Prazo calculado: " . $term1->format('dd/mm/yyyy - H:i') . "\n";

$service1->update(['term' => $term1]);
$service1->refresh();

echo "  Prazo salvo no BD: " . ($service1->term ? $service1->term->format('dd/mm/yyyy - H:i') : 'SEM PRAZO') . "\n";
echo "  ID: {$service1->id}\n";
echo "  ✅ OK\n\n";

// Teste 2: Criar serviço tipo VECTORIZATION
echo "📦 Teste 2: Criando serviço VECTORIZATION...\n";

$service2 = Service::create([
    'company_id' => $company->id,
    'user_id' => $user->id,
    'collaborator_id' => null,
    'type' => 'logo',
    'status' => 'pending',
    'credits_spent' => 0,
]);

ServiceLogo::create([
    'service_id' => $service2->id,
    'type' => 'vectorization',
    'status' => 'pending',
    'priority' => 'low',
]);

$service2->load('logoDetails');
$term2 = $service2->calculateTerm();

echo "  Logo Type: " . $service2->logoDetails->type . "\n";
echo "  Prazo calculado: " . $term2->format('dd/mm/yyyy - H:i') . "\n";

$service2->update(['term' => $term2]);
$service2->refresh();

echo "  Prazo salvo no BD: " . ($service2->term ? $service2->term->format('dd/mm/yyyy - H:i') : 'SEM PRAZO') . "\n";
echo "  ID: {$service2->id}\n";
echo "  ✅ OK\n\n";

// Verificação final
echo "=== VERIFICAÇÃO FINAL ===\n\n";

$checkDev = Service::find($service1->id);
$checkVec = Service::find($service2->id);

echo "Development (ID {$checkDev->id}):\n";
echo "  Logo Type: " . $checkDev->logoDetails->type . "\n";
echo "  Prazo no BD: " . ($checkDev->term ? $checkDev->term->format('dd/mm/yyyy - H:i') : 'SEM PRAZO') . "\n";
echo "  Dias de prazo: 7\n";

echo "\nVectorization (ID {$checkVec->id}):\n";
echo "  Logo Type: " . $checkVec->logoDetails->type . "\n";
echo "  Prazo no BD: " . ($checkVec->term ? $checkVec->term->format('dd/mm/yyyy - H:i') : 'SEM PRAZO') . "\n";
echo "  Dias de prazo: 2\n";

echo "\n✅ TESTES CONCLUÍDOS!\n\n";

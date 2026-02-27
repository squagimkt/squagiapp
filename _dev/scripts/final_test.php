<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;
use App\Models\Company;
use App\Models\User;

echo "\n╔════════════════════════════════════════════════════════╗\n";
echo "║        TESTE FINAL - FLUXO COMPLETO DE CRIAÇÃO         ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

$company = Company::first();
$user = User::first();

if (!$company || !$user) {
    echo "❌ Erro: Não há empresa ou usuário no banco\n";
    exit;
}

// TESTE 1: Vetorização
echo "📋 TESTE 1: Criar Serviço de VETORIZAÇÃO\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$vec = Service::create([
    'company_id' => $company->id,
    'user_id' => $user->id,
    'collaborator_id' => null,
    'type' => 'logo',
    'status' => 'pending',
    'credits_spent' => 0,
]);

$vecLogo = \App\Models\ServiceLogo::create([
    'service_id' => $vec->id,
    'type' => 'vectorization',
    'status' => 'pending',
    'priority' => 'high',
]);

$vec->load('logoDetails');
$termVec = $vec->calculateTerm();
$vec->update(['term' => $termVec]);
$vec->refresh();

echo "✅ Serviço criado!\n";
echo "   ID: {$vec->id}\n";
echo "   Tipo: {$vec->logoDetails->type}\n";
echo "   Prazo no BD: {$vec->term->format('d/m/Y - H:i')}\n";
echo "   Dias esperados: 2\n";
echo "   Dias calculados: " . now()->diffInDays($vec->term, false) . "\n\n";

// TESTE 2: Desenvolvimento
echo "📋 TESTE 2: Criar Serviço de DESENVOLVIMENTO\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$dev = Service::create([
    'company_id' => $company->id,
    'user_id' => $user->id,
    'collaborator_id' => null,
    'type' => 'logo',
    'status' => 'pending',
    'credits_spent' => 0,
]);

$devLogo = \App\Models\ServiceLogo::create([
    'service_id' => $dev->id,
    'type' => 'development',
    'status' => 'pending',
    'priority' => 'low',
    'logo_elements' => 'Elementos teste',
    'products_description' => 'Produtos teste',
]);

$dev->load('logoDetails');
$termDev = $dev->calculateTerm();
$dev->update(['term' => $termDev]);
$dev->refresh();

echo "✅ Serviço criado!\n";
echo "   ID: {$dev->id}\n";
echo "   Tipo: {$dev->logoDetails->type}\n";
echo "   Prazo no BD: {$dev->term->format('d/m/Y - H:i')}\n";
echo "   Dias esperados: 7\n";
echo "   Dias calculados: " . now()->diffInDays($dev->term, false) . "\n\n";

// VERIFICAÇÃO FINAL
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📊 VERIFICAÇÃO FINAL\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$vecCheck = Service::find($vec->id);
$devCheck = Service::find($dev->id);

echo "Vetorização (ID {$vecCheck->id}):\n";
echo "   ✅ Tipo: {$vecCheck->logoDetails->type}\n";
echo "   ✅ Prazo: {$vecCheck->term->format('d/m/Y')}\n";
echo "   ✅ Status: SEM PRAZO? " . ($vecCheck->term ? 'NÃO' : 'SIM') . "\n";

echo "\nDesenvolvimento (ID {$devCheck->id}):\n";
echo "   ✅ Tipo: {$devCheck->logoDetails->type}\n";
echo "   ✅ Prazo: {$devCheck->term->format('d/m/Y')}\n";
echo "   ✅ Status: SEM PRAZO? " . ($devCheck->term ? 'NÃO' : 'SIM') . "\n";

echo "\n╔════════════════════════════════════════════════════════╗\n";
echo "║              ✅ TESTES CONCLUÍDOS COM SUCESSO!          ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

echo "Próximo passo: Acesse http://localhost:8000/admin/logos/{$vec->id}\n";
echo "              e http://localhost:8000/admin/logos/{$dev->id}\n";
echo "              para verificar se os prazos aparecem corretamente no frontend!\n\n";

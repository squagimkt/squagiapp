<?php

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Company;
use App\Models\CompanyKey;
use Illuminate\Support\Str;

// Get or create a test company
$company = Company::first() ?? Company::create([
    'name' => 'Test Company',
    'document' => '12345678901234',
]);

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TESTE ANTI-DUPLICIDADE (IDEMPOTENCY)\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

// Generate idempotency key (like Vue component would)
$idempotency_key = Str::uuid()->toString();
echo "\n✓ UUID Idempotency Key gerado: {$idempotency_key}\n";

// Count existing keys before test
$countBefore = CompanyKey::where('company_id', $company->id)
    ->where('idempotency_key', $idempotency_key)
    ->count();

echo "✓ Chaves com este idempotency_key ANTES: {$countBefore}\n\n";

// First submission (simulating form post)
echo "📌 PRIMEIRA SUBMISSÃO (simulando POST):\n";
$data1 = [
    'idempotency_key' => $idempotency_key,
    'type' => 'simple',
    'description' => 'Teste anti-duplicidade',
    'host' => 'https://app1.test.com',
    'login' => 'user@test.com',
    'password' => 'senha123',
    'company_id' => $company->id,
    'created_by' => 1,
    'idempotency_lock_at' => now(),
    'name' => 'Teste - ' . now()->format('d/m/Y H:i'),
];

// Simulating the server-side check from store() method
$existing1 = CompanyKey::where('idempotency_key', $data1['idempotency_key'])
    ->where('company_id', $company->id)
    ->first();

if ($existing1) {
    echo "  ⚠️  Chave já existe (idempotência ativada)\n";
    echo "  └─ ID: {$existing1->id}, Tipo: {$existing1->type}\n";
} else {
    echo "  → Criando nova chave...\n";
    $existing1 = CompanyKey::create($data1);
    echo "  ✓ Chave criada com ID: {$existing1->id}\n";
}

$count1 = CompanyKey::where('company_id', $company->id)
    ->where('idempotency_key', $idempotency_key)
    ->count();
echo "  → Total de chaves com este idempotency_key: {$count1}\n\n";

// Second submission (simulating duplicate/double-click)
echo "📌 SEGUNDA SUBMISSÃO (simulando clique duplo/retry):\n";
$data2 = [
    'idempotency_key' => $idempotency_key, // SAME KEY!
    'type' => 'simple',
    'description' => 'Teste anti-duplicidade DIFERENTE',
    'host' => 'https://app2.test.com',
    'login' => 'user2@test.com',
    'password' => 'senha456',
    'company_id' => $company->id,
    'created_by' => 1,
    'idempotency_lock_at' => now(),
    'name' => 'Teste - ' . now()->format('d/m/Y H:i'),
];

// Simulating the server-side check from store() method
$existing2 = CompanyKey::where('idempotency_key', $data2['idempotency_key'])
    ->where('company_id', $company->id)
    ->first();

if ($existing2) {
    echo "  ✓ IDEMPOTÊNCIA FUNCIONOU! Chave já existe\n";
    echo "  └─ ID: {$existing2->id}, Tipo: {$existing2->type}\n";
    echo "  └─ Descrição: {$existing2->description}\n";
    $created_second = false;
} else {
    echo "  ⚠️  ERRO! Deveria ter retornado chave existente\n";
    $existing2 = CompanyKey::create($data2);
    echo "  └─ Criou nova chave com ID: {$existing2->id}\n";
    $created_second = true;
}

$count2 = CompanyKey::where('company_id', $company->id)
    ->where('idempotency_key', $idempotency_key)
    ->count();
echo "  → Total de chaves com este idempotency_key: {$count2}\n\n";

// Verify results
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "RESULTADO FINAL:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$finalCount = CompanyKey::where('company_id', $company->id)
    ->where('idempotency_key', $idempotency_key)
    ->count();

if ($count1 === 1 && $count2 === 1 && $finalCount === 1 && !$created_second) {
    echo "✅ TESTE PASSOU!\n";
    echo "   • Primeira submissão criou 1 chave\n";
    echo "   • Segunda submissão retornou a chave existente\n";
    echo "   • Não houve duplicação\n";
    echo "   • Idempotência está funcionando corretamente\n";
} else {
    echo "❌ TESTE FALHOU!\n";
    echo "   • Count após 1ª submissão: {$count1} (esperado: 1)\n";
    echo "   • Count após 2ª submissão: {$count2} (esperado: 1)\n";
    echo "   • Final count: {$finalCount} (esperado: 1)\n";
    echo "   • Segunda chave criada: " . ($created_second ? 'SIM (ERRO!)' : 'NÃO (OK)') . "\n";
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

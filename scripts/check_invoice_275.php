<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\CompanyUser;

echo "\n🔍 VERIFICANDO FATURA 275...\n";
echo "═══════════════════════════════════════════════════════════\n\n";

$invoice = Invoice::with('company')->find(275);

if (!$invoice) {
    echo "❌ ERRO: Fatura 275 não encontrada\n\n";
    exit(1);
}

echo "✅ Fatura #275 encontrada\n";
echo "   Company ID: {$invoice->company_id}\n";
echo "   Company: {$invoice->company?->name}\n";
echo "   Status: {$invoice->status}\n";
echo "   Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
echo "\n";

if (!$invoice->company_id) {
    echo "❌ ERRO: Fatura não tem company_id definido!\n\n";
    exit(1);
}

echo "🔎 Buscando usuários da empresa ID {$invoice->company_id}...\n";
echo "───────────────────────────────────────────────────────────\n";

$companyUsers = CompanyUser::where('company_id', $invoice->company_id)
    ->with('user')
    ->get();

echo "Total de registros CompanyUser: " . $companyUsers->count() . "\n\n";

if ($companyUsers->count() === 0) {
    echo "⚠️  AVISO: Nenhum usuário vinculado a esta empresa!\n\n";
} else {
    echo "✅ Usuários vinculados à empresa:\n";
    foreach ($companyUsers as $i => $cu) {
        echo "   " . ($i + 1) . ". ID: {$cu->user->id}\n";
        echo "      Nome: {$cu->user->name}\n";
        echo "      Email: {$cu->user->email}\n";
        echo "      Role: {$cu->role}\n";
        echo "      Status: " . ($cu->status ? 'Ativo' : 'Inativo') . "\n";
        echo "\n";
    }
}

echo "═══════════════════════════════════════════════════════════\n\n";
echo "✅ Verificação completa!\n\n";

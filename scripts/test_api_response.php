<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\CompanyUser;

echo "\n🎯 TESTE COMPLETO - SIMULANDO API RESPONSE PARA FATURA #275\n";
echo "═══════════════════════════════════════════════════════════\n\n";

$invoice = Invoice::with('company')->find(275);

if (!$invoice) {
    echo "❌ Fatura 275 não encontrada\n";
    exit(1);
}

echo "Fatura Selecionada: #" . $invoice->id . "\n";
echo "Empresa: " . $invoice->company->name . " (ID: " . $invoice->company->id . ")\n";
echo "Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n\n";

// Simular o que a API retorna
echo "📡 Resposta da API: GET /admin/companies/{$invoice->company->id}/users\n";
echo "───────────────────────────────────────────────────────────\n\n";

$companyUsers = CompanyUser::where('company_id', $invoice->company->id)
    ->with('user')
    ->get();

$responseData = [
    'data' => $companyUsers->map(function($cu) {
        return [
            'id' => $cu->id,
            'role' => $cu->role,
            'user' => [
                'id' => $cu->user->id,
                'name' => $cu->user->name,
                'email' => $cu->user->email,
                'phone' => $cu->user->phone
            ]
        ];
    })->toArray()
];

echo json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
echo "\n\n";

// Simular o que o JavaScript faz
echo "🔄 Processamento no JavaScript (Vue):\n";
echo "───────────────────────────────────────────────────────────\n\n";

echo "Função: loadCompanyUsersForSelect(" . $invoice->company->id . ")\n\n";

// Mapear como o código faz
$mappedUsers = [];
foreach ($responseData['data'] as $item) {
    $mappedUsers[] = [
        'id' => $item['user']['id'],
        'name' => (trim($item['user']['name']) ?: $item['user']['email'] ?: 'Sem nome'),
        'email' => $item['user']['email']
    ];
}

echo "companyUsers.value = " . json_encode($mappedUsers, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
echo "\n\n";

// Simular o select HTML
echo "📋 Resultado no Select HTML:\n";
echo "───────────────────────────────────────────────────────────\n\n";

echo "<select v-model=\"form.payer_user_id\" class=\"...\">\n";
if (count($mappedUsers) === 0) {
    echo "  <option value=\"\">Nenhum usuário disponível</option>\n";
} else {
    echo "  <option value=\"\">Selecione o usuário...</option>\n";
    foreach ($mappedUsers as $user) {
        echo "  <option value=\"{$user['id']}\">{$user['name']} ({$user['email']})</option>\n";
    }
}
echo "</select>\n\n";

echo "═══════════════════════════════════════════════════════════\n\n";

if (count($mappedUsers) > 0) {
    echo "✅ SUCESSO!\n";
    echo "   O select agora mostrará " . count($mappedUsers) . " usuário(s) disponível(is).\n";
    echo "   Mensagem de aviso desaparecerá.\n";
} else {
    echo "⚠️  AVISO\n";
    echo "   Nenhum usuário vinculado à empresa.\n";
    echo "   Select mostrará: 'Nenhum usuário disponível'\n";
}

echo "\n";

<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Autenticar como user 1
auth()->setUser(\App\Models\User::find(1));

$company = \App\Models\Company::find(2);
$key = \App\Models\CompanyKey::find(22);

if (!$company || !$key) {
    echo "❌ Company or Key not found\n";
    exit;
}

// Checar se pode fazer update
try {
    auth()->user()->can('update', $key);
    echo "✅ Authorization: PASSED\n\n";
} catch (\Exception $e) {
    echo "❌ Authorization: FAILED\n";
    echo $e->getMessage() . "\n";
    exit;
}

// Preparar dados exatamente como o controller faz
$keyData = [
    'id' => $key->id,
    'company_id' => $key->company_id,
    'type' => $key->type,
    'description' => $key->description,
    'host' => $key->host,
    'port' => $key->port,
    'login' => $key->login,
    'password' => '',
    'credentials' => [],
    'is_active' => $key->is_active,
    'created_at' => $key->created_at,
    'updated_at' => $key->updated_at,
];

echo "📋 KEY DATA THAT WOULD BE SENT:\n";
echo json_encode($keyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

// Simulando o Inertia render
$types = [
    'simple' => 'Simples (URL + Login + Senha)',
    'ftps' => 'FTPS',
    'ssh' => 'SSH',
    'smtp' => 'SMTP',
    'api' => 'API',
    'database' => 'Banco de Dados',
    'custom' => 'Customizado',
];

$inertiaProps = [
    'company' => $company,
    'key' => $keyData,
    'types' => $types,
];

echo "🎯 PROPS THAT INERTIA WOULD RENDER:\n";
echo json_encode([
    'component' => 'admin/company/keys/edit',
    'props' => $inertiaProps,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

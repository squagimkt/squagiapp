<?php
// Script to create a test company via Laravel Eloquent
// Usage: php scripts/create_test_company.php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Criando empresa de teste...\n";

$now = date('Y-m-d H:i:s');

$data = [
    'name' => 'Empresa Teste Automática',
    'document' => preg_replace('/[^0-9]/', '', '123.456.789-09'),
    'email' => 'test-company@example.com',
    'phone' => preg_replace('/[^0-9]/', '', '11999999999'),
    'country' => 'Brazil',
    'state' => 'SP',
    'city' => 'São Paulo',
    'niche' => 'Tecnologia',
    'status' => 1,
    'created_at' => $now,
    'updated_at' => $now,
];

try {
    $id = DB::table('companies')->insertGetId($data);
    $row = DB::table('companies')->where('id', $id)->first();
    echo "Empresa criada com sucesso:\n";
    echo "id: {$row->id}\n";
    echo "name: {$row->name}\n";
    echo "document: {$row->document}\n";
    echo "email: {$row->email}\n";
    echo "phone: {$row->phone}\n";
} catch (Exception $e) {
    echo "Erro ao criar empresa: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Pronto.\n";

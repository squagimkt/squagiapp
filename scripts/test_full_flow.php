<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\AsaasClient;

// Dados de teste similares aos da imagem
$companyData = [
    'name' => 'SQUAGI LTDA',
    'email' => 'teste@squagi.com',
    'document' => '30.375.461/0001-00', // CNPJ da imagem
    'phone' => '(31) 97306-2380', // Telefone da imagem
    'city' => 'Belo Horizonte',
    'state' => 'MG',
    'country' => 'Brasil',
];

$client = new AsaasClient();

echo "1. Tentando buscar por CNPJ...\n";
$search = $client->findCustomerByDocument($companyData['document']);
print_r($search);

if (empty($search['success']) || empty($search['data']['data'][0]['id'])) {
    echo "\n2. Cliente não encontrado, criando...\n";
    $created = $client->createCustomer($companyData);
    print_r($created);

    if (!empty($created['success']) && !empty($created['data']['id'])) {
        $customerId = $created['data']['id'];
        
        echo "\n3. Cliente criado! Criando pagamento de teste...\n";
        $payment = $client->createPaymentLink(
            $customerId,
            80.00,
            'FAT-3',
            date('Y-m-d', strtotime('+1 day'))
        );
        print_r($payment);
    }
}
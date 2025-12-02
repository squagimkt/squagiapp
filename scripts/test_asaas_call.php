<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\AsaasClient;

$client = new AsaasClient();
$email = 'test-company@example.com';
$ret = $client->findCustomerByEmail($email);
print_r($ret);

$create = $client->createCustomer([
    'name' => 'Cliente Teste ASaas',
    'email' => 'cliente-asaas@example.com',
    'document' => '12345678909',
    'phone' => '11999999999',
]);
print_r($create);

$client2 = new AsaasClient();
$pay = $client2->createPaymentLink('cus_000000000', 1.23, 'Teste payment', null);
print_r($pay);

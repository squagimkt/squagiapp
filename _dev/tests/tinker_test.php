$company = \App\Models\Company::find(2);
$key = \App\Models\CompanyKey::find(22);
echo "Company: " . $company?->uuid . "\n";
echo "Key Type: " . $key?->type . "\n";
echo "Key Host: " . $key?->host . "\n";

// Dados a enviar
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
];

echo "\nKeyData JSON:\n";
echo json_encode($keyData, JSON_PRETTY_PRINT) . "\n";

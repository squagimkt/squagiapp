<?php

$url = 'http://localhost:8000/cron/index';

echo "🔍 Testando rota: $url\n";
echo str_repeat("=", 60) . "\n\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

if ($error) {
    echo "❌ Erro de conexão: $error\n";
    exit(1);
}

if ($httpCode === 200 || $httpCode === '200') {
    echo "✅ Status HTTP: $httpCode\n\n";
    
    $data = json_decode($response, true);
    
    if ($data) {
        echo "📊 Resultado:\n";
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    } else {
        echo "📄 Resposta:\n";
        echo $response . "\n";
    }
} else {
    echo "❌ Status HTTP: $httpCode\n";
    echo "📄 Resposta:\n";
    echo $response . "\n";
}
?>

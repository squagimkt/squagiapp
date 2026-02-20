<?php
/**
 * Teste de upload do PDF - Versão simplificada
 */

// Carrega o arquivo
$pdfPath = 'p:\\SQUAGI\\Logo\\Manual\\manual squagi.pdf';

if (!file_exists($pdfPath)) {
    die("❌ Arquivo não encontrado: $pdfPath\n");
}

$fileSize = filesize($pdfPath);
$fileSizeMB = $fileSize / 1024 / 1024;
$extension = strtolower(pathinfo($pdfPath, PATHINFO_EXTENSION));
$fileName = basename($pdfPath);

echo "📄 Arquivo: $fileName\n";
echo "📊 Tamanho: " . round($fileSizeMB, 2) . " MB\n";
echo "🏷️  Extensão: $extension\n\n";

// Testa validação de extensão
$allowedExtensions = ['pdf', 'png', 'jpg', 'jpeg', 'webp'];
echo "Extensões permitidas: " . implode(', ', $allowedExtensions) . "\n";

if (!in_array($extension, $allowedExtensions)) {
    die("❌ Extensão NÃO permitida!\n");
}

echo "✅ Extensão OK!\n\n";

// Testa validação de tamanho (1 GB)
$maxSizeBytes = 1 * 1024 * 1024 * 1024;
$maxSizeMB = $maxSizeBytes / 1024 / 1024 / 1024;

echo "Tamanho máximo permitido: " . round($maxSizeMB, 0) . " GB\n";

if ($fileSize > $maxSizeBytes) {
    die("❌ Arquivo muito grande! (" . round($fileSizeMB, 2) . " MB > " . round($maxSizeMB, 0) . " GB)\n");
}

echo "✅ Tamanho OK!\n\n";

// Agora testa a cópia do arquivo (simulando o upload)
echo "=== TESTANDO CÓPIA DO ARQUIVO ===\n\n";

$storagePath = 'storage/app/public/logotipo/test-upload';
@mkdir($storagePath, 0777, true);

$destination = $storagePath . '/' . $fileName;

if (copy($pdfPath, $destination)) {
    $copiedFileSize = filesize($destination);
    echo "✅ Arquivo copiado com sucesso!\n";
    echo "📁 Localização: $destination\n";
    echo "📊 Tamanho da cópia: " . round($copiedFileSize / 1024 / 1024, 2) . " MB\n\n";
    
    // Compara tamanhos
    if ($copiedFileSize === $fileSize) {
        echo "✅ Verificação de tamanho: OK (arquivo idêntico)\n";
    } else {
        echo "⚠️  Verificação de tamanho: FALHOU (Original: $fileSize, Cópia: $copiedFileSize)\n";
    }
    
    // Limpa
    unlink($destination);
    @rmdir($storagePath);
    
    echo "\n=== ✅ SUCESSO! ===\n";
    echo "O arquivo pode ser carregado sem problemas!\n";
    
} else {
    die("❌ Erro ao copiar arquivo!\n");
}
?>

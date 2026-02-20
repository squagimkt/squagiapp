<?php
// Teste simplificado de upload do PDF
echo "=== TESTE DE UPLOAD DO PDF ===\n\n";

require_once __DIR__ . '/vendor/autoload.php';

// Configuração mínima
define('LARAVEL_START', microtime(true));

try {
    $app = require_once __DIR__ . '/bootstrap/app.php';
    
    // Boot the application
    $kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
    
    // Get first company
    $company = \App\Models\Company::first();
    if (!$company) {
        echo "❌ Nenhuma empresa encontrada\n";
        exit(1);
    }
    
    echo "✅ Empresa encontrada: {$company->name} (ID: {$company->id})\n\n";
    
    // Test file path
    $pdfPath = 'p:\\SQUAGI\\Logo\\Manual\\manual squagi.pdf';
    $fileName = basename($pdfPath);
    $fileSize = filesize($pdfPath);
    $fileSizeMB = $fileSize / 1024 / 1024;
    
    echo "📄 Arquivo: {$fileName}\n";
    echo "📊 Tamanho: " . round($fileSizeMB, 2) . " MB\n\n";
    
    if (!file_exists($pdfPath)) {
        echo "❌ Arquivo não encontrado: {$pdfPath}\n";
        exit(1);
    }
    
    // Test extension validation
    echo "=== TESTANDO VALIDAÇÃO ===\n\n";
    
    $extension = strtolower(pathinfo($pdfPath, PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf', 'png', 'jpg', 'jpeg', 'webp'];
    
    echo "Extensão detectada: {$extension}\n";
    echo "Extensões permitidas: " . implode(', ', $allowedExtensions) . "\n";
    
    if (!in_array($extension, $allowedExtensions)) {
        echo "❌ Extensão NÃO permitida!\n";
        exit(1);
    }
    
    echo "✅ Extensão OK!\n\n";
    
    // Test file size
    $maxSizeBytes = 1 * 1024 * 1024 * 1024; // 1 GB
    echo "Tamanho máximo permitido: " . ($maxSizeBytes / 1024 / 1024 / 1024) . " GB\n";
    echo "Tamanho do arquivo: " . round($fileSizeMB, 2) . " MB\n";
    
    if ($fileSize > $maxSizeBytes) {
        echo "❌ Arquivo muito grande!\n";
        exit(1);
    }
    
    echo "✅ Tamanho OK!\n\n";
    
    // Now perform the actual upload
    echo "=== INICIANDO UPLOAD ===\n\n";
    
    $uploadedFile = new \Illuminate\Http\UploadedFile(
        $pdfPath,
        $fileName,
        'application/pdf',
        null,
        true // test=true
    );
    
    // Get or create logo
    $logo = $company->logo()->firstOrCreate(['company_id' => $company->id]);
    
    // Delete old file if exists
    if ($logo->identidade_logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($logo->identidade_logo)) {
        echo "🗑️  Removendo arquivo anterior...\n";
        \Illuminate\Support\Facades\Storage::disk('public')->delete($logo->identidade_logo);
    }
    
    // Store file
    $storagePath = $uploadedFile->store("logotipo/{$company->id}", 'public');
    
    echo "✅ Arquivo armazenado em: {$storagePath}\n";
    
    // Save to database
    $logo->identidade_logo = $storagePath;
    $logo->save();
    
    echo "✅ Registro salvo no banco de dados!\n\n";
    
    // Verify file exists
    $diskPath = 'logotipo/' . $company->id . '/' . $fileName;
    if (\Illuminate\Support\Facades\Storage::disk('public')->exists($diskPath)) {
        echo "✅ Arquivo verificado no storage!\n";
        echo "📁 Localização: storage/app/public/{$diskPath}\n";
        echo "🌐 URL: /storage/{$storagePath}\n";
    } else {
        echo "❌ Arquivo NÃO encontrado no storage!\n";
        exit(1);
    }
    
    echo "\n=== ✅ SUCESSO! ===\n";
    echo "O upload funcionou perfeitamente!\n";
    
} catch (\Throwable $e) {
    echo "\n❌ ERRO: {$e->getMessage()}\n";
    echo "Arquivo: {$e->getFile()}\n";
    echo "Linha: {$e->getLine()}\n";
    echo "\nStack:\n{$e->getTraceAsString()}\n";
    exit(1);
}

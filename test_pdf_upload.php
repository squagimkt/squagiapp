<?php
/**
 * Teste de upload de PDF para Logo
 */

require_once __DIR__ . '/bootstrap/app.php';

use App\Models\Company;
use App\Models\CompanyLogo;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

// Make sure we have a company to test with
$company = Company::first();

if (!$company) {
    echo "❌ Nenhuma empresa encontrada. Crie uma empresa primeiro.\n";
    exit(1);
}

echo "✅ Usando empresa: {$company->name} (ID: {$company->id})\n";

// Path to the PDF file
$pdfPath = 'p:\\SQUAGI\\Logo\\Manual\\manual squagi.pdf';

if (!file_exists($pdfPath)) {
    echo "❌ Arquivo PDF não encontrado em: {$pdfPath}\n";
    exit(1);
}

// Get file info
$fileSize = filesize($pdfPath);
$fileSizeMB = $fileSize / 1024 / 1024;
$fileName = basename($pdfPath);

echo "📄 Arquivo: {$fileName}\n";
echo "📊 Tamanho: " . round($fileSizeMB, 2) . " MB ({$fileSize} bytes)\n";

// Check max size for identidade_logo (should be 50 MB now)
$maxSizeBytes = 50 * 1024 * 1024;
echo "📏 Limite permitido: 50 MB ({$maxSizeBytes} bytes)\n";

if ($fileSize > $maxSizeBytes) {
    echo "❌ ERRO: Arquivo excede tamanho máximo!\n";
    exit(1);
} else {
    echo "✅ Tamanho OK!\n";
}

// Check extension
$extension = strtolower(pathinfo($pdfPath, PATHINFO_EXTENSION));
$allowedExtensions = ['pdf', 'png', 'jpg', 'jpeg', 'webp'];

echo "🏷️  Extensão: {$extension}\n";
echo "✅ Extensões permitidas: " . implode(', ', array_map('strtoupper', $allowedExtensions)) . "\n";

if (!in_array($extension, $allowedExtensions)) {
    echo "❌ ERRO: Extensão não permitida!\n";
    exit(1);
} else {
    echo "✅ Extensão OK!\n";
}

echo "\n------- INICIANDO TESTE DE UPLOAD -------\n\n";

try {
    // Create UploadedFile instance
    $uploadedFile = new UploadedFile(
        $pdfPath,
        $fileName,
        'application/pdf',
        null,
        true // test=true (file already exists)
    );

    echo "📤 Copiando arquivo para storage...\n";
    
    // Check if logo exists
    $logo = $company->logo()->first();
    
    if (!$logo) {
        echo "📝 Criando registro de logo...\n";
        $logo = CompanyLogo::create([
            'company_id' => $company->id,
        ]);
    }

    // Delete old file if exists
    if ($logo->identidade_logo && Storage::disk('public')->exists($logo->identidade_logo)) {
        echo "🗑️  Removendo arquivo anterior...\n";
        Storage::disk('public')->delete($logo->identidade_logo);
    }

    // Store new file
    $storagePath = $uploadedFile->store("logotipo/{$company->id}", 'public');
    
    echo "✅ Arquivo armazenado em: {$storagePath}\n";

    // Save to database
    $logo->identidade_logo = $storagePath;
    $logo->save();

    echo "✅ Registro salvo no banco de dados!\n";

    echo "\n------- SUCESSO ✅ -------\n";
    echo "Logo atualizado com sucesso!\n";
    echo "Caminho de storage: {$storagePath}\n";
    echo "URL de acesso: /storage/{$storagePath}\n";

} catch (\Throwable $e) {
    echo "\n❌ ERRO: {$e->getMessage()}\n";
    echo "Stack: {$e->getTraceAsString()}\n";
    exit(1);
}

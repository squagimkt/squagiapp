<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Company;
use App\Models\ServiceLogo;
use App\Models\CompanyLogo;
use App\Models\Service;
use App\Models\ServiceArt;
use App\Models\ServiceArtFile;
use App\Models\ServiceComment;
use Illuminate\Support\Facades\Storage;

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║     TESTE DO SISTEMA DE LIMPEZA AUTOMÁTICA DE STORAGE         ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

// Configurações
$disk = Storage::disk('public');
$testDir = 'tests-cleanup-' . time();
$filesCreated = [];
$filesDeleted = [];
$testsFailed = [];

echo "📋 PREPARANDO TESTES...\n";
echo str_repeat("─", 65) . "\n\n";

// 1. TESTAR ServiceLogo
echo "1️⃣  TESTANDO ServiceLogo Observer\n";
try {
    $company = Company::first();
    if (!$company) {
        throw new Exception("Nenhuma empresa encontrada");
    }

    // Criar serviço
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => 1,
        'type' => 'logo',
        'status' => 'pending',
    ]);

    // Criar pasta para teste
    if (!$disk->exists($testDir)) {
        $disk->makeDirectory($testDir);
    }

    // Criar arquivo fake
    $logoPath = "$testDir/test_logo_" . time() . ".txt";
    $disk->put($logoPath, "Teste logo file");
    $filesCreated[] = $logoPath;

    // Criar ServiceLogo com arquivo
    $serviceLogo = ServiceLogo::create([
        'service_id' => $service->id,
        'type' => 'development',
        'status' => 'pending',
        'priority' => 'high',
        'favicon' => $logoPath,
    ]);

    echo "   ✓ ServiceLogo criado (ID: {$serviceLogo->id})\n";
    echo "   ✓ Arquivo criado em: $logoPath\n";

    // Verificar arquivo existe
    $existsBefore = $disk->exists($logoPath);
    echo "   ✓ Arquivo existe no storage: " . ($existsBefore ? "SIM" : "NÃO") . "\n";

    // Deletar ServiceLogo
    $serviceLogo->delete();
    echo "   ✓ ServiceLogo deletado\n";

    // Verificar se arquivo foi removido
    $existsAfter = $disk->exists($logoPath);
    if ($existsAfter) {
        echo "   ❌ FALHA: Arquivo não foi removido!\n";
        $testsFailed[] = "ServiceLogo não removeu arquivo";
    } else {
        echo "   ✅ SUCESSO: Arquivo foi removido do storage!\n";
        $filesDeleted[] = $logoPath;
    }

    // Limpeza
    $service->delete();
    echo "\n";
} catch (\Exception $e) {
    echo "   ❌ ERRO: " . $e->getMessage() . "\n\n";
    $testsFailed[] = "ServiceLogo: " . $e->getMessage();
}

// 2. TESTAR CompanyLogo
echo "2️⃣  TESTANDO CompanyLogo Observer\n";
try {
    $company = Company::first();

    // Criar arquivo fake
    $companyLogoPath = "$testDir/test_company_logo_" . time() . ".txt";
    $disk->put($companyLogoPath, "Teste company logo file");
    $filesCreated[] = $companyLogoPath;

    // Criar ou obter CompanyLogo
    $companyLogo = CompanyLogo::firstOrCreate(
        ['company_id' => $company->id],
        ['company_id' => $company->id, 'colored' => $companyLogoPath]
    );

    // Atualizar se não foi criado novo
    if (!$companyLogo->wasRecentlyCreated) {
        $companyLogo->update(['colored' => $companyLogoPath]);
    }

    echo "   ✓ CompanyLogo criado/atualizado (ID: {$companyLogo->id})\n";
    echo "   ✓ Arquivo criado em: $companyLogoPath\n";

    // Verificar arquivo existe
    $existsBefore = $disk->exists($companyLogoPath);
    echo "   ✓ Arquivo existe no storage: " . ($existsBefore ? "SIM" : "NÃO") . "\n";

    // Deletar CompanyLogo
    $companyLogo->delete();
    echo "   ✓ CompanyLogo deletado\n";

    // Verificar se arquivo foi removido
    $existsAfter = $disk->exists($companyLogoPath);
    if ($existsAfter) {
        echo "   ❌ FALHA: Arquivo não foi removido!\n";
        $testsFailed[] = "CompanyLogo não removeu arquivo";
    } else {
        echo "   ✅ SUCESSO: Arquivo foi removido do storage!\n";
        $filesDeleted[] = $companyLogoPath;
    }

    echo "\n";
} catch (\Exception $e) {
    echo "   ❌ ERRO: " . $e->getMessage() . "\n\n";
    $testsFailed[] = "CompanyLogo: " . $e->getMessage();
}

// 3. TESTAR ServiceArtFile
echo "3️⃣  TESTANDO ServiceArtFile Observer\n";
try {
    $company = Company::first();
    if (!$company) {
        throw new Exception("Nenhuma empresa encontrada");
    }

    // Criar serviço de arte
    $artService = Service::create([
        'company_id' => $company->id,
        'user_id' => 1,
        'type' => 'art',
        'status' => 'pending',
    ]);

    // Criar ServiceArt
    $serviceArt = ServiceArt::create([
        'service_id' => $artService->id,
        'title' => 'Test Art ' . time(),
        'status' => 'pending',
    ]);

    // Criar arquivo fake
    $artFilePath = "$testDir/test_art_file_" . time() . ".txt";
    $disk->put($artFilePath, "Teste art file");
    $filesCreated[] = $artFilePath;

    // Criar ServiceArtFile
    $serviceArtFile = ServiceArtFile::create([
        'service_art_id' => $serviceArt->id,
        'file' => $artFilePath,
        'type_file' => 'image',
        'type' => 'feed',
        'privacy' => true,
    ]);

    echo "   ✓ ServiceArtFile criado (ID: {$serviceArtFile->id})\n";
    echo "   ✓ Arquivo criado em: $artFilePath\n";

    // Verificar arquivo existe
    $existsBefore = $disk->exists($artFilePath);
    echo "   ✓ Arquivo existe no storage: " . ($existsBefore ? "SIM" : "NÃO") . "\n";

    // Deletar ServiceArtFile
    $serviceArtFile->delete();
    echo "   ✓ ServiceArtFile deletado\n";

    // Verificar se arquivo foi removido
    $existsAfter = $disk->exists($artFilePath);
    if ($existsAfter) {
        echo "   ❌ FALHA: Arquivo não foi removido!\n";
        $testsFailed[] = "ServiceArtFile não removeu arquivo";
    } else {
        echo "   ✅ SUCESSO: Arquivo foi removido do storage!\n";
        $filesDeleted[] = $artFilePath;
    }

    // Limpeza
    $serviceArt->delete();
    $artService->delete();
    echo "\n";
} catch (\Exception $e) {
    echo "   ❌ ERRO: " . $e->getMessage() . "\n\n";
    $testsFailed[] = "ServiceArtFile: " . $e->getMessage();
}

// 4. TESTAR ServiceComment
echo "4️⃣  TESTANDO ServiceComment Observer\n";
try {
    $company = Company::first();
    $user = \App\Models\User::first();

    // Criar serviço
    $commentService = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'logo',
        'status' => 'awaiting_review',
    ]);

    // Criar arquivo de áudio fake
    $audioPath = "$testDir/test_audio_" . time() . ".webm";
    $disk->put($audioPath, "Fake audio content");
    $filesCreated[] = $audioPath;

    // Criar ServiceComment com áudio
    $serviceComment = ServiceComment::create([
        'service_id' => $commentService->id,
        'user_id' => $user->id,
        'comment_text' => 'Test comment',
        'audio_path' => $audioPath,
    ]);

    echo "   ✓ ServiceComment criado (ID: {$serviceComment->id})\n";
    echo "   ✓ Arquivo de áudio criado em: $audioPath\n";

    // Verificar arquivo existe
    $existsBefore = $disk->exists($audioPath);
    echo "   ✓ Arquivo de áudio existe no storage: " . ($existsBefore ? "SIM" : "NÃO") . "\n";

    // Deletar ServiceComment
    $serviceComment->delete();
    echo "   ✓ ServiceComment deletado\n";

    // Verificar se arquivo foi removido
    $existsAfter = $disk->exists($audioPath);
    if ($existsAfter) {
        echo "   ❌ FALHA: Arquivo de áudio não foi removido!\n";
        $testsFailed[] = "ServiceComment não removeu áudio";
    } else {
        echo "   ✅ SUCESSO: Arquivo de áudio foi removido do storage!\n";
        $filesDeleted[] = $audioPath;
    }

    // Limpeza
    $commentService->delete();
    echo "\n";
} catch (\Exception $e) {
    echo "   ❌ ERRO: " . $e->getMessage() . "\n\n";
    $testsFailed[] = "ServiceComment: " . $e->getMessage();
}

// RESUMO FINAL
echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║                      RESUMO DOS TESTES                         ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";

echo "📊 ESTATÍSTICAS:\n";
echo "   • Arquivos criados: " . count($filesCreated) . "\n";
echo "   • Arquivos deletados com sucesso: " . count($filesDeleted) . "\n";
echo "   • Testes falhados: " . count($testsFailed) . "\n";
echo "\n";

if (count($testsFailed) > 0) {
    echo "❌ FALHAS DETECTADAS:\n";
    foreach ($testsFailed as $failure) {
        echo "   • $failure\n";
    }
    echo "\n";
} else {
    echo "✅ TODOS OS TESTES PASSARAM COM SUCESSO!\n\n";
}

// Mostrar logs
echo "📋 VERIFICANDO LOGS DE LIMPEZA:\n";
echo str_repeat("─", 65) . "\n";

$logFile = storage_path('logs/laravel.log');
if (file_exists($logFile)) {
    $logs = shell_exec("tail -20 " . escapeshellarg($logFile) . " | grep -i \"file deleted\\|failed to delete\" 2>/dev/null || echo \"Nenhum log de deleção encontrado\"");
    echo $logs ?: "Nenhum log de deleção encontrado\n";
} else {
    echo "Arquivo de log não encontrado\n";
}

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";

if (count($testsFailed) === 0) {
    echo "║            ✅ TESTES CONCLUÍDOS COM SUCESSO! ✅               ║\n";
} else {
    echo "║              ⚠️  ALGUNS TESTES FALHARAM ⚠️                   ║\n";
}

echo "╚════════════════════════════════════════════════════════════════╝\n\n";

// Limpar diretório de testes
if ($disk->exists($testDir)) {
    $disk->deleteDirectory($testDir);
    echo "🧹 Diretório de testes limpo\n\n";
}

exit(count($testsFailed) > 0 ? 1 : 0);

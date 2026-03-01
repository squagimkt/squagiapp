<?php

// Teste para validar o movimento de arquivos de logo e atualização do banco

// Carregar autoload do Laravel
require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use Illuminate\Support\Facades\DB;

$serviceId = 3;
$companyId = 1;

echo "=== TESTE DE CÓPIA DE ARQUIVOS DE LOGO E ATUALIZAÇÃO DO BANCO ===\n\n";

$storagePath = 'P:\Estudo\squagi-app\public\storage';

// ============= VALIDAÇÃO DO FILESYSTEM =============
echo "1. VERIFICANDO FILESYSTEM:\n";

$servicePath = $storagePath . DIRECTORY_SEPARATOR . 'service' . DIRECTORY_SEPARATOR . $serviceId;
$referenceSubPath = $servicePath . DIRECTORY_SEPARATOR . 'reference';
$logoPath = $storagePath . DIRECTORY_SEPARATOR . 'logotipo' . DIRECTORY_SEPARATOR . $companyId;

echo "   📁 Service path (service/$serviceId):\n";
if (is_dir($servicePath)) {
    $files = array_diff(scandir($servicePath), ['.', '..']);
    echo "      ✓ Pasta encontrada\n";
    echo "      Arquivos: " . count($files) . "\n";
    foreach ($files as $file) {
        $fullPath = $servicePath . DIRECTORY_SEPARATOR . $file;
        if (is_file($fullPath)) {
            $size = filesize($fullPath);
            echo "         • $file ({$size} bytes)\n";
        }
    }
} else {
    echo "      ❌ Pasta não encontrada\n";
}

echo "\n   📁 Company logo path (logotipo/$companyId):\n";
if (is_dir($logoPath)) {
    $files = array_diff(scandir($logoPath), ['.', '..']);
    echo "      ✓ Pasta encontrada\n";
    echo "      Arquivos: " . count($files) . "\n";
    foreach ($files as $file) {
        $fullPath = $logoPath . DIRECTORY_SEPARATOR . $file;
        if (is_file($fullPath)) {
            $size = filesize($fullPath);
            echo "         • $file ({$size} bytes)\n";
        }
    }
} else {
    echo "      ❌ Pasta não encontrada\n";
}

echo "\n   📁 Reference path (service/$serviceId/reference):\n";
if (is_dir($referenceSubPath)) {
    $files = array_diff(scandir($referenceSubPath), ['.', '..']);
    if (empty($files)) {
        echo "      ✓ Pasta vazia (correto)\n";
    } else {
        echo "      ⚠ Pasta contém " . count($files) . " arquivo(s) (deveria estar vazia)\n";
    }
} else {
    echo "      ✓ Pasta não existe (correto)\n";
}

// ============= VALIDAÇÃO DO BANCO DE DADOS =============
echo "\n2. VERIFICANDO BANCO DE DADOS:\n";

try {
    // Verificar service_logos
    $serviceLogo = DB::table('service_logos')
        ->where('service_id', $serviceId)
        ->first();
    
    if ($serviceLogo) {
        echo "   📊 service_logos (service_id=$serviceId):\n";
        echo "      • reference_file_path: " . ($serviceLogo->reference_file_path ? $serviceLogo->reference_file_path : "NULL ✓") . "\n";
        echo "      • favicon: " . ($serviceLogo->favicon ? "✓ {$serviceLogo->favicon}" : "NULL") . "\n";
        echo "      • colored: " . ($serviceLogo->colored ? "✓ {$serviceLogo->colored}" : "NULL") . "\n";
        echo "      • white: " . ($serviceLogo->white ? "✓ {$serviceLogo->white}" : "NULL") . "\n";
        echo "      • black_white: " . ($serviceLogo->black_white ? "✓ {$serviceLogo->black_white}" : "NULL") . "\n";
        echo "      • brand_identity: " . ($serviceLogo->brand_identity ? "✓ {$serviceLogo->brand_identity}" : "NULL") . "\n";
        echo "      • vectorized: " . ($serviceLogo->vectorized ? "✓ {$serviceLogo->vectorized}" : "NULL") . "\n";
        echo "      • logo_file: " . ($serviceLogo->logo_file ? "✓ {$serviceLogo->logo_file}" : "NULL") . "\n";
    } else {
        echo "   ❌ Nenhum registro encontrado em service_logos\n";
    }
    
    // Verificar company_logotipos
    echo "\n   📊 company_logotipos (company_id=$companyId):\n";
    $companyLogo = DB::table('company_logotipos')
        ->where('company_id', $companyId)
        ->first();
    
    if ($companyLogo) {
        echo "      ✓ Registro encontrado\n";
        echo "      • favicon: " . ($companyLogo->favicon ? "✓ {$companyLogo->favicon}" : "NULL") . "\n";
        echo "      • colored: " . ($companyLogo->colored ? "✓ {$companyLogo->colored}" : "NULL") . "\n";
        echo "      • white: " . ($companyLogo->white ? "✓ {$companyLogo->white}" : "NULL") . "\n";
        echo "      • black_white: " . ($companyLogo->black_white ? "✓ {$companyLogo->black_white}" : "NULL") . "\n";
        echo "      • brand_identity: " . ($companyLogo->brand_identity ? "✓ {$companyLogo->brand_identity}" : "NULL") . "\n";
        echo "      • vectorized: " . ($companyLogo->vectorized ? "✓ {$companyLogo->vectorized}" : "NULL") . "\n";
        echo "      • logo_file: " . ($companyLogo->logo_file ? "✓ {$companyLogo->logo_file}" : "NULL") . "\n";
    } else {
        echo "      ❌ Nenhum registro encontrado em company_logotipos\n";
    }

} catch (\Exception $e) {
    echo "   ❌ Erro ao conectar ao banco de dados: " . $e->getMessage() . "\n";
}

echo "\n";


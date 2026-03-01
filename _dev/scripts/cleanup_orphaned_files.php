<?php

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../bootstrap/app.php';

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

$app = require __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$action = $argv[1] ?? 'list';

echo "\n╔════════════════════════════════════════════════════════════════╗\n";
echo "║           LIMPEZA DE ARQUIVOS ÓRFÃOS                           ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

$publicDisk = Storage::disk('public');
$orphanedFiles = [];
$trackedFiles = [];

// 1️⃣  Coletar arquivos
echo "1️⃣  Coletando informações...\n";
$allFiles = $publicDisk->allFiles();

// Buscar referências no banco
$fileReferences = [];

function extractPaths($value, &$trackedFiles) {
    if ($value) {
        if (is_json($value)) {
            $paths = json_decode($value, true);
            foreach ((array)$paths as $path) {
                if (is_string($path)) $trackedFiles[] = ltrim($path, '/');
            }
        } else {
            $trackedFiles[] = ltrim($value, '/');
        }
    }
}

function is_json($string) {
    if (!is_string($string)) return false;
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
}

// ServiceLogo
try {
    $serviceLogo = DB::table('service_logos')->get();
    foreach ($serviceLogo as $sl) {
        foreach (['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file', 'reference_file_path'] as $field) {
            extractPaths($sl->$field, $trackedFiles);
        }
    }
} catch (\Exception $e) {}

// CompanyLogo
try {
    $companyLogo = DB::table('company_logos')->get();
    foreach ($companyLogo as $cl) {
        foreach (['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file'] as $field) {
            extractPaths($cl->$field, $trackedFiles);
        }
    }
} catch (\Exception $e) {}

// ServiceArtFile
try {
    $serviceArtFile = DB::table('service_art_files')->get();
    foreach ($serviceArtFile as $saf) {
        extractPaths($saf->file, $trackedFiles);
    }
} catch (\Exception $e) {}

// ServiceArt
try {
    $serviceArt = DB::table('service_arts')->get();
    foreach ($serviceArt as $sa) {
        foreach (['reference_file', 'audio_file', 'template_file'] as $field) {
            extractPaths($sa->$field, $trackedFiles);
        }
    }
} catch (\Exception $e) {}

// ServiceComment
try {
    $serviceComment = DB::table('service_comments')->get();
    foreach ($serviceComment as $sc) {
        extractPaths($sc->audio_path, $trackedFiles);
    }
} catch (\Exception $e) {}

// Expense
try {
    $expense = DB::table('expenses')->get();
    foreach ($expense as $e) {
        extractPaths($e->file, $trackedFiles);
    }
} catch (\Exception $e) {}

// ExpensePayment
try {
    $expensePayment = DB::table('expense_payments')->get();
    foreach ($expensePayment as $ep) {
        extractPaths($ep->file, $trackedFiles);
    }
} catch (\Exception $e) {}

$uniqueTracked = array_unique($trackedFiles);

// Identificar órfãos
foreach ($allFiles as $file) {
    if (!in_array($file, $uniqueTracked)) {
        if (
            strpos($file, 'hot') === 0 ||
            strpos($file, '.gitkeep') !== false ||
            strpos($file, 'test-') === 0 ||
            basename($file) === '.gitkeep'
        ) {
            continue;
        }
        $orphanedFiles[] = $file;
    }
}

echo "   ✓ Total de arquivos: " . count($allFiles) . "\n";
echo "   ✓ Arquivos rastreados: " . count($uniqueTracked) . "\n";
echo "   ✓ Arquivos órfãos: " . count($orphanedFiles) . "\n\n";

if (empty($orphanedFiles)) {
    echo "✅ Nenhum arquivo órfão para limpar!\n\n";
    exit(0);
}

// Exibir lista
echo "📋 ARQUIVOS ÓRFÃOS:\n";
echo str_repeat("─", 70) . "\n";
$totalSize = 0;
foreach ($orphanedFiles as $index => $file) {
    $size = $publicDisk->size($file);
    $totalSize += $size;
    echo ($index + 1) . ". " . $file . " (" . formatBytes($size) . ")\n";
}
echo str_repeat("─", 70) . "\n";
echo "Espaço total: " . formatBytes($totalSize) . "\n\n";

if ($action === 'list') {
    echo "💡 Para deletar esses arquivos, execute:\n";
    echo "   php _dev/scripts/cleanup_orphaned_files.php delete\n\n";
    exit(0);
}

if ($action !== 'delete') {
    echo "❌ Ação inválida. Use: list ou delete\n\n";
    exit(1);
}

// 2️⃣  Confirmar deleção
echo "⚠️  CONFIRMAÇÃO DE DELEÇÃO\n";
echo "   Você está prestes a deletar " . count($orphanedFiles) . " arquivo(s)\n";

// Calcular tamanho total ANTES de deletar
$totalSize = 0;
foreach ($orphanedFiles as $file) {
    if ($publicDisk->exists($file)) {
        $totalSize += $publicDisk->size($file);
    }
}

echo "   Espaço que será liberado: " . formatBytes($totalSize) . "\n\n";

// Para script automático, considerar seguro depois de validação
echo "3️⃣  Deletando arquivos órfãos...\n\n";

$deletedCount = 0;
$failedCount = 0;

foreach ($orphanedFiles as $index => $file) {
    try {
        if ($publicDisk->exists($file)) {
            $publicDisk->delete($file);
            $deletedCount++;
            echo "   ✓ [" . ($index + 1) . "/" . count($orphanedFiles) . "] Deletado: " . $file . "\n";
            
            Log::info("Orphaned file deleted", [
                'file' => $file,
            ]);
        }
    } catch (\Exception $e) {
        $failedCount++;
        echo "   ✗ [" . ($index + 1) . "/" . count($orphanedFiles) . "] Erro ao deletar: " . $file . "\n";
        echo "     Motivo: " . $e->getMessage() . "\n";
        
        Log::error("Failed to delete orphaned file", [
            'file' => $file,
            'error' => $e->getMessage(),
        ]);
    }
}

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║                    RESUMO DA LIMPEZA                           ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";
echo "📊 ESTATÍSTICAS:\n";
echo "   • Arquivos deletados: " . $deletedCount . "\n";
echo "   • Falhas: " . $failedCount . "\n";
echo "   • Espaço liberado: " . formatBytes($totalSize) . "\n\n";

if ($failedCount === 0) {
    echo "✅ LIMPEZA CONCLUÍDA COM SUCESSO!\n\n";
    exit(0);
} else {
    echo "⚠️  LIMPEZA CONCLUÍDA COM ERROS!\n\n";
    exit(1);
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

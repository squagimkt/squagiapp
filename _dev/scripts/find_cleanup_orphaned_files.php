<?php

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../bootstrap/app.php';

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

$app = require __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "\n╔════════════════════════════════════════════════════════════════╗\n";
echo "║           IDENTIFICADOR DE ARQUIVOS ÓRFÃOS                      ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

$publicDisk = Storage::disk('public');
$orphanedFiles = [];
$trackedFiles = [];

// 1️⃣  Coletar todos os arquivos da storage
echo "1️⃣  Varrendo storage/app/public...\n";
$allFiles = $publicDisk->allFiles();
echo "   ✓ Total de arquivos encontrados: " . count($allFiles) . "\n\n";

// 2️⃣  Buscar referências no banco de dados
echo "2️⃣  Coletando referências do banco de dados...\n";

$fileReferences = [];

// Helper function para extrair arquivos
function extractPaths($value, &$trackedFiles) {
    if ($value) {
        if (is_json($value)) {
            $paths = json_decode($value, true);
            if (is_array($paths)) {
                foreach ($paths as $path) {
                    if (is_string($path) && $path) {
                        $trackedFiles[] = ltrim($path, '/');
                    }
                }
            }
        } else {
            $trackedFiles[] = ltrim($value, '/');
        }
    }
}

// ServiceLogo files
try {
    $serviceLogo = DB::table('service_logos')->get();
    foreach ($serviceLogo as $sl) {
        foreach (['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file', 'reference_file_path'] as $field) {
            extractPaths($sl->$field, $trackedFiles);
        }
    }
} catch (\Exception $e) {
    echo "   ⚠️  Tabela service_logos não encontrada\n";
}

// CompanyLogo files
try {
    $companyLogo = DB::table('company_logos')->get();
    foreach ($companyLogo as $cl) {
        foreach (['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file'] as $field) {
            extractPaths($cl->$field, $trackedFiles);
        }
    }
} catch (\Exception $e) {
    echo "   ⚠️  Tabela company_logos não encontrada\n";
}

// ServiceArtFile
try {
    $serviceArtFile = DB::table('service_art_files')->get();
    foreach ($serviceArtFile as $saf) {
        extractPaths($saf->file, $trackedFiles);
    }
} catch (\Exception $e) {
    echo "   ⚠️  Tabela service_art_files não encontrada\n";
}

// ServiceArt
try {
    $serviceArt = DB::table('service_arts')->get();
    foreach ($serviceArt as $sa) {
        foreach (['reference_file', 'audio_file', 'template_file'] as $field) {
            extractPaths($sa->$field, $trackedFiles);
        }
    }
} catch (\Exception $e) {
    echo "   ⚠️  Tabela service_arts não encontrada\n";
}

// ServiceComment
try {
    $serviceComment = DB::table('service_comments')->get();
    foreach ($serviceComment as $sc) {
        extractPaths($sc->audio_path, $trackedFiles);
    }
} catch (\Exception $e) {
    echo "   ⚠️  Tabela service_comments não encontrada\n";
}

// Expense
try {
    $expense = DB::table('expenses')->get();
    foreach ($expense as $e) {
        extractPaths($e->file, $trackedFiles);
    }
} catch (\Exception $e) {
    echo "   ⚠️  Tabela expenses não encontrada\n";
}

// ExpensePayment
try {
    $expensePayment = DB::table('expense_payments')->get();
    foreach ($expensePayment as $ep) {
        extractPaths($ep->file, $trackedFiles);
    }
} catch (\Exception $e) {
    echo "   ⚠️  Tabela expense_payments não encontrada\n";
}

$uniqueTracked = array_unique($trackedFiles);
echo "   ✓ Referências encontradas no banco: " . count($uniqueTracked) . "\n\n";

// 3️⃣  Identificar órfãos
echo "3️⃣  Identificando arquivos órfãos...\n";

foreach ($allFiles as $file) {
    if (!in_array($file, $uniqueTracked)) {
        // Ignorar certos padrões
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

// 4️⃣  Exibir resultados
if (empty($orphanedFiles)) {
    echo "   ✅ Nenhum arquivo órfão encontrado!\n\n";
} else {
    echo "   ⚠️  Arquivos órfãos encontrados: " . count($orphanedFiles) . "\n\n";
    
    echo "📋 LISTA DE ARQUIVOS ÓRFÃOS:\n";
    echo str_repeat("─", 70) . "\n";
    
    $totalSize = 0;
    foreach ($orphanedFiles as $index => $file) {
        $size = $publicDisk->size($file);
        $totalSize += $size;
        $sizeFormatted = formatBytes($size);
        echo ($index + 1) . ". " . $file . " (" . $sizeFormatted . ")\n";
    }
    
    echo str_repeat("─", 70) . "\n";
    echo "Espaço total ocupado: " . formatBytes($totalSize) . "\n\n";
}

// 5️⃣  Pergunta sobre limpeza
if (!empty($orphanedFiles)) {
    echo "⚠️  AÇÃO RECOMENDADA:\n";
    echo "   Para remover esses arquivos, execute:\n";
    echo "   php php _dev/scripts/cleanup_orphaned_files.php delete\n\n";
}

echo "✅ Verificação concluída!\n\n";

function is_json($string) {
    if (!is_string($string)) {
        return false;
    }
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

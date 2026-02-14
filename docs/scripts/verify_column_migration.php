<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Lead;

echo "\n=== VERIFICAÇÃO DE CONVERSÃO DE COLUNAS ===\n\n";

// Verificar que Lead.php não tenta usar colunas removidas
$lead = Lead::first();
if ($lead) {
    echo "✓ Lead encontrado: {$lead->first_name} {$lead->last_name}\n";
    echo "  - Coluna 'converted': " . ($lead->converted ? 'true' : 'false') . "\n";
    echo "  - Coluna 'company_id': " . ($lead->company_id ?? 'null') . "\n";
    
    // Verificar que os campos antigos NÃO tem valor
    echo "\n--- Verificando remoção de colunas antigas ---\n";
    
    // Tentar acessar attributes não deve retornar nada
    if (isset($lead->attributes['full_data_filled'])) {
        echo "❌ ERRO: 'full_data_filled' ainda está em attributes!\n";
    } else {
        echo "✓ 'full_data_filled' não está mais em attributes\n";
    }
    
    if (isset($lead->attributes['accepted_at'])) {
        echo "❌ ERRO: 'accepted_at' ainda está em attributes!\n";
    } else {
        echo "✓ 'accepted_at' não está mais em attributes\n";
    }
    
    if (isset($lead->attributes['converted_at'])) {
        echo "❌ ERRO: 'converted_at' ainda está em attributes!\n";
    } else {
        echo "✓ 'converted_at' não está mais em attributes\n";
    }
} else {
    echo "⚠️ Nenhum lead encontrado. Rode: php artisan db:seed\n";
}

echo "\n--- Verificando Fillable ---\n";
$fillable = (new Lead())->getFillable();
if (in_array('full_data_filled', $fillable)) {
    echo "❌ ERRO: 'full_data_filled' ainda está em fillable!\n";
} else {
    echo "✓ 'full_data_filled' removido de fillable\n";
}

if (in_array('converted', $fillable)) {
    echo "✓ 'converted' está em fillable\n";
} else {
    echo "❌ ERRO: 'converted' não está em fillable!\n";
}

echo "\n--- Verificando Casts ---\n";
$casts = (new Lead())->getCasts();
if (isset($casts['full_data_filled'])) {
    echo "❌ ERRO: 'full_data_filled' ainda está em casts!\n";
} else {
    echo "✓ 'full_data_filled' removido de casts\n";
}

if (isset($casts['converted'])) {
    echo "✓ 'converted' está em casts como " . $casts['converted'] . "\n";
} else {
    echo "❌ ERRO: 'converted' não está em casts!\n";
}

echo "\n✅ Verificação concluída!\n\n";

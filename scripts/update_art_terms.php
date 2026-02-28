<?php

/**
 * Script para atualizar a coluna 'term' de todos os serviços de arte (type='art')
 * Define o term como D+2 (data de criação + 2 dias)
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bootstrap/app.php';

use App\Models\Service;
use Illuminate\Support\Facades\DB;

try {
    echo "🔄 Iniciando atualização de prazos para serviços de arte...\n\n";

    // Get all art services
    $artServices = Service::where('type', 'art')->get();
    
    if ($artServices->isEmpty()) {
        echo "❌ Nenhum serviço de arte encontrado.\n";
        exit(1);
    }

    echo "📊 Total de serviços de arte encontrados: " . $artServices->count() . "\n\n";

    $updated = 0;
    $skipped = 0;

    foreach ($artServices as $service) {
        if (!$service->created_at) {
            echo "⏭️  Serviço #{$service->id}: Sem data de criação, pulando...\n";
            $skipped++;
            continue;
        }

        // Calculate D+2
        $termDate = $service->created_at->copy()->addDays(2);

        // Update the service
        $service->update(['term' => $termDate]);

        echo "✅ Serviço #{$service->id}: Prazo atualizado para " . $termDate->format('d/m/Y') . "\n";
        $updated++;
    }

    echo "\n" . str_repeat("─", 50) . "\n";
    echo "📈 Resumo da operação:\n";
    echo "  • Atualizados: {$updated}\n";
    echo "  • Pulados: {$skipped}\n";
    echo "  • Total processado: " . ($updated + $skipped) . "\n";
    echo str_repeat("─", 50) . "\n\n";

    echo "✨ Atualização concluída com sucesso!\n";
    exit(0);

} catch (\Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    echo "Arquivo: " . $e->getFile() . "\n";
    echo "Linha: " . $e->getLine() . "\n";
    exit(1);
}

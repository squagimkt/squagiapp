<?php

namespace App\Console\Commands;

use App\Models\Service;
use Illuminate\Console\Command;

class UpdateArtTerms extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update:art-terms';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Atualiza a coluna term de todos os serviços de arte para D+2 (data de criação + 2 dias)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Iniciando atualização de prazos para serviços de arte...');
        $this->newLine();

        // Get all art services
        $artServices = Service::where('type', 'art')->get();

        if ($artServices->isEmpty()) {
            $this->error('❌ Nenhum serviço de arte encontrado.');
            return 1;
        }

        $this->info('📊 Total de serviços de arte encontrados: ' . $artServices->count());
        $this->newLine();

        $updated = 0;
        $skipped = 0;

        foreach ($artServices as $service) {
            if (!$service->created_at) {
                $this->warn("⏭️  Serviço #{$service->id}: Sem data de criação, pulando...");
                $skipped++;
                continue;
            }

            // Calculate D+2
            $termDate = $service->created_at->copy()->addDays(2);

            // Update the service
            $service->update(['term' => $termDate]);

            $this->line("✅ Serviço #{$service->id}: Prazo atualizado para " . $termDate->format('d/m/Y'));
            $updated++;
        }

        $this->newLine();
        $this->line(str_repeat("─", 50));
        $this->info('📈 Resumo da operação:');
        $this->line("  • Atualizados: {$updated}");
        $this->line("  • Pulados: {$skipped}");
        $this->line("  • Total processado: " . ($updated + $skipped));
        $this->line(str_repeat("─", 50));
        $this->newLine();

        $this->info('✨ Atualização concluída com sucesso!');
        return 0;
    }
}

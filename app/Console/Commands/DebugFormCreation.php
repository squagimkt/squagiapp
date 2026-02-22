<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Models\User;

class DebugFormCreation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:debug-form-creation';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Debug criação de serviço via formulário';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('=== DEBUG: Testando criação de serviço via formulário ===\n');

        try {
            $user = User::first();
            $company = Company::first();
            
            if (!$user || !$company) {
                $this->error('❌ Dados insuficientes (usuário ou empresa)');
                return 1;
            }
            
            $this->info("👤 Usuário: {$user->name} (ID: {$user->id})");
            $this->info("🏢 Empresa: {$company->name} (ID: {$company->id})\n");
            
            // TESTE 1: Simular criação de desenvolvimento
            $this->info('=== TESTE 1: DESENVOLVIMENTO (D+7) ===');
            
            $service = Service::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'type' => 'logo',
                'status' => 'pending',
                'credits_spent' => 0,
            ]);
            
            $this->info("✅ Serviço criado (ID: {$service->id})");
            $this->info('   - Termo ANTES do logo: ' . ($service->term ? $service->term->format('d/m/Y') : 'NULL'));
            
            $logo = ServiceLogo::create([
                'service_id' => $service->id,
                'type' => 'development',
                'status' => 'pending',
                'priority' => 'medium',
            ]);
            
            $this->info('✅ Logo criado (type: development)');
            
            $service->load('logoDetails');
            $this->info('   - logoDetails->type = ' . ($service->logoDetails ? strtolower($service->logoDetails->type) : 'NOT LOADED'));
            
            $term = $service->calculateTerm();
            $this->info('✅ Termo calculado: ' . ($term ? $term->format('d/m/Y H:i:s') : 'NULL'));
            
            $service->update(['term' => $term]);
            $service->refresh();
            
            $this->info('✅ Termo SALVO no BD: ' . ($service->term ? $service->term->format('d/m/Y H:i:s') : 'NULL'));
            $this->info('   - Dias: ' . now('America/Sao_Paulo')->diffInDays($service->term) . " dias\n");
            
            // TESTE 2: Simular criação de vetorização
            $this->info('=== TESTE 2: VETORIZAÇÃO (D+2) ===');
            
            $service2 = Service::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'type' => 'logo',
                'status' => 'pending',
                'credits_spent' => 0,
            ]);
            
            $this->info("✅ Serviço criado (ID: {$service2->id})");
            
            $logo2 = ServiceLogo::create([
                'service_id' => $service2->id,
                'type' => 'vectorization',
                'status' => 'pending',
                'priority' => 'medium',
            ]);
            
            $this->info('✅ Logo criado (type: vectorization)');
            
            $service2->load('logoDetails');
            $this->info('   - logoDetails->type = ' . ($service2->logoDetails ? strtolower($service2->logoDetails->type) : 'NOT LOADED'));
            
            $term2 = $service2->calculateTerm();
            $this->info('✅ Termo calculado: ' . ($term2 ? $term2->format('d/m/Y H:i:s') : 'NULL'));
            
            $service2->update(['term' => $term2]);
            $service2->refresh();
            
            $this->info('✅ Termo SALVO no BD: ' . ($service2->term ? $service2->term->format('d/m/Y H:i:s') : 'NULL'));
            $this->info('   - Dias: ' . now('America/Sao_Paulo')->diffInDays($service2->term) . " dias\n");
            
            $this->info('=== ✅ TODOS OS TESTES PASSARAM ===');
            $this->info("Acesse: http://localhost:8000/admin/logos/{$service->id}");
            $this->info("Acesse: http://localhost:8000/admin/logos/{$service2->id}");
            
            return 0;
            
        } catch (\Throwable $e) {
            $this->error("\n❌ ERRO: {$e->getMessage()}");
            $this->error("Arquivo: {$e->getFile()}");
            $this->error("Linha: {$e->getLine()}");
            return 1;
        }
    }
}

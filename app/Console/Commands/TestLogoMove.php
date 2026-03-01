<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestLogoMove extends Command
{
    protected $signature = 'logo:test-move {serviceId=3} {companyId=1}';
    protected $description = 'Test logo file copy and database update';

    public function handle()
    {
        $serviceId = $this->argument('serviceId');
        $companyId = $this->argument('companyId');

        $this->info("=== TESTE DE CÓPIA DE LOGO (Service: $serviceId, Company: $companyId) ===\n");

        // Verificar service_logos
        $this->line("1. Verificando service_logos:");
        $serviceLogo = DB::table('service_logos')
            ->where('service_id', $serviceId)
            ->first();
        
        if ($serviceLogo) {
            $this->line("   ✓ Registro encontrado");
            $this->line("   • reference_file_path: " . ($serviceLogo->reference_file_path ? $serviceLogo->reference_file_path : "NULL ✓"));
            $this->line("   • favicon: " . ($serviceLogo->favicon ? "✓ " . basename($serviceLogo->favicon) : "NULL"));
            $this->line("   • colored: " . ($serviceLogo->colored ? "✓ " . basename($serviceLogo->colored) : "NULL"));
            $this->line("   • white: " . ($serviceLogo->white ? "✓ " . basename($serviceLogo->white) : "NULL"));
            $this->line("   • black_white: " . ($serviceLogo->black_white ? "✓ " . basename($serviceLogo->black_white) : "NULL"));
            $this->line("   • brand_identity: " . ($serviceLogo->brand_identity ? "✓ " . basename($serviceLogo->brand_identity) : "NULL"));
            $this->line("   • vectorized: " . ($serviceLogo->vectorized ? "✓ " . basename($serviceLogo->vectorized) : "NULL"));
            $this->line("   • logo_file: " . ($serviceLogo->logo_file ? "✓ " . basename($serviceLogo->logo_file) : "NULL"));
        } else {
            $this->error("   ❌ Nenhum registro encontrado");
        }
        
        // Verificar company_logotipos
        $this->line("\n2. Verificando company_logotipos:");
        $companyLogo = DB::table('company_logotipos')
            ->where('company_id', $companyId)
            ->first();
        
        if ($companyLogo) {
            $this->line("   ✓ Registro encontrado");
            $this->line("   • favicon: " . ($companyLogo->favicon ? "✓ {$companyLogo->favicon}" : "NULL"));
            $this->line("   • colored: " . ($companyLogo->colored ? "✓ {$companyLogo->colored}" : "NULL"));
            $this->line("   • white: " . ($companyLogo->white ? "✓ {$companyLogo->white}" : "NULL"));
            $this->line("   • black_white: " . ($companyLogo->black_white ? "✓ {$companyLogo->black_white}" : "NULL"));
            $this->line("   • brand_identity: " . ($companyLogo->brand_identity ? "✓ {$companyLogo->brand_identity}" : "NULL"));
            $this->line("   • vectorized: " . ($companyLogo->vectorized ? "✓ {$companyLogo->vectorized}" : "NULL"));
            $this->line("   • logo_file: " . ($companyLogo->logo_file ? "✓ {$companyLogo->logo_file}" : "NULL"));
            
            // Validar se caminhos apontam para logotipo/{company_id}
            $this->line("\n3. Validando caminhos:");
            $invalidPaths = [];
            
            foreach (['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file'] as $field) {
                if (!empty($companyLogo->$field)) {
                    if (!str_starts_with($companyLogo->$field, "logotipo/$companyId/")) {
                        $invalidPaths[] = "$field: {$companyLogo->$field}";
                    } else {
                        $this->line("   ✓ $field aponta corretamente para logotipo/$companyId/");
                    }
                }
            }
            
            if (!empty($invalidPaths)) {
                $this->error("   ❌ Caminhos incorretos encontrados:");
                foreach ($invalidPaths as $path) {
                    $this->error("      • $path");
                }
            }
        } else {
            $this->error("   ❌ Nenhum registro encontrado");
        }

        $this->info("\n✓ Teste concluído!");
    }
}

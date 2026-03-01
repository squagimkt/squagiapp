#!/usr/bin/env php
<?php

/**
 * TESTE DE CARGA E NAVEGAÇÃO DO SISTEMA SQUAGI
 * Script executável que testa criação, edição e deleção de dados
 * 
 * Uso: php scripts/test-system-load.php
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../bootstrap/app.php';

use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Support\Facades\Artisan;

class SystemLoadTest
{
    private $report = [
        'inicio' => '',
        'fim' => '',
        'total_testes' => 0,
        'passou' => 0,
        'falhou' => 0,
        'taxa_sucesso' => 0,
        'testes_executados' => [],
        'erros' => [],
    ];

    private $adminUser;
    private $collaboratorUser;
    private $company;
    private $lead;
    private $service;
    private $serviceArt;
    private $estimate;

    public function run()
    {
        $this->report['inicio'] = now()->format('Y-m-d H:i:s');

        echo "\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║     TESTE DE CARGA E NAVEGAÇÃO - SISTEMA SQUAGI            ║\n";
        echo "║     Simulando navegação completa do usuário                ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n\n";

        // ==================== SETUP ====================
        echo "📋 FASE 1: Setup Inicial\n";
        echo "─────────────────────────────────────────────────────────────\n\n";

        $this->criarAdmin();
        $this->criarColaborador();

        // ==================== EMPRESAS ====================
        echo "\n\n📋 FASE 2: Gestão de Empresas\n";
        echo "─────────────────────────────────────────────────────────────\n\n";

        $this->criarEmpresa();
        $this->editarEmpresa();
        $this->visualizarEmpresa();

        // ==================== LEADS ====================
        echo "\n\n📋 FASE 3: Gestão de Leads\n";
        echo "─────────────────────────────────────────────────────────────\n\n";

        $this->criarLead();
        $this->editarLead();

        // ==================== SERVIÇOS ====================
        echo "\n\n📋 FASE 4: Gestão de Serviços e Artes\n";
        echo "─────────────────────────────────────────────────────────────\n\n";

        $this->criarServico();
        $this->criarArte();
        $this->editarArte();
        $this->visualizarArte();

        // ==================== ORÇAMENTOS ====================
        echo "\n\n📋 FASE 5: Gestão de Orçamentos\n";
        echo "─────────────────────────────────────────────────────────────\n\n";

        $this->criarOrcamento();
        $this->editarOrcamento();

        // ==================== PAGAMENTOS ====================
        echo "\n\n📋 FASE 6: Gestão de Pagamentos de Colaboradores\n";
        echo "─────────────────────────────────────────────────────────────\n\n";

        $this->criarPagamento();
        $this->editarPagamento();

        // ==================== DELEÇÕES ====================
        echo "\n\n📋 FASE 7: Testes de Deleção\n";
        echo "─────────────────────────────────────────────────────────────\n\n";

        $this->deletarArte();
        $this->deletarServico();
        $this->deletarOrcamento();
        $this->deletarLead();
        $this->deletarEmpresa();

        // ==================== RELATÓRIO ====================
        $this->report['fim'] = now()->format('Y-m-d H:i:s');
        $this->gerarRelatorio();
    }

    // ==================== TESTES ====================

    private function criarAdmin()
    {
        try {
            $this->adminUser = \App\Models\User::factory()->create([
                'role' => 'admin',
                'email' => 'admin-test-' . uniqid() . '@test.com',
                'name' => 'Admin Teste',
            ]);

            $this->registrarTeste('Criar Admin', true);
            echo "   ✅ ID: {$this->adminUser->id}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Admin', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function criarColaborador()
    {
        try {
            $this->collaboratorUser = \App\Models\User::factory()->create([
                'role' => 'collaborator',
                'email' => 'collab-test-' . uniqid() . '@test.com',
                'name' => 'Colaborador Teste',
            ]);

            $this->registrarTeste('Criar Colaborador', true);
            echo "   ✅ ID: {$this->collaboratorUser->id}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Colaborador', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function criarEmpresa()
    {
        try {
            $this->company = \App\Models\Company::factory()->create([
                'name' => 'Empresa Teste ' . uniqid(),
                'email' => 'empresa-test-' . uniqid() . '@test.com',
                'cnpj' => '12345678000190',
            ]);

            $this->registrarTeste('Criar Empresa', true);
            echo "   ✅ ID: {$this->company->id}, Nome: {$this->company->name}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Empresa', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function editarEmpresa()
    {
        try {
            $novoNome = 'Empresa Atualizada ' . uniqid();
            $this->company->update(['name' => $novoNome]);
            $this->company->refresh();

            $this->registrarTeste('Editar Empresa', true);
            echo "   ✅ Novo nome: {$this->company->name}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Empresa', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function visualizarEmpresa()
    {
        try {
            $company = \App\Models\Company::find($this->company->id);

            if ($company) {
                $this->registrarTeste('Visualizar Empresa', true);
                echo "   ✅ Empresa recuperada: {$company->name}\n";
            } else {
                throw new \Exception('Empresa não encontrada');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Visualizar Empresa', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function criarLead()
    {
        try {
            $this->lead = \App\Models\Lead::factory()->create([
                'company_id' => $this->company->id,
                'created_by' => $this->adminUser->id,
                'name' => 'Lead Teste ' . uniqid(),
                'email' => 'lead-test-' . uniqid() . '@test.com',
            ]);

            $this->registrarTeste('Criar Lead', true);
            echo "   ✅ ID: {$this->lead->id}, Nome: {$this->lead->name}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Lead', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function editarLead()
    {
        try {
            $novoNome = 'Lead Atualizado ' . uniqid();
            $this->lead->update(['name' => $novoNome]);
            $this->lead->refresh();

            $this->registrarTeste('Editar Lead', true);
            echo "   ✅ Novo nome: {$this->lead->name}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Lead', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function criarServico()
    {
        try {
            $this->service = \App\Models\Service::factory()->create([
                'company_id' => $this->company->id,
                'lead_id' => $this->lead->id,
                'created_by' => $this->adminUser->id,
                'status' => 'pending',
                'title' => 'Serviço Teste ' . uniqid(),
            ]);

            $this->registrarTeste('Criar Serviço', true);
            echo "   ✅ ID: {$this->service->id}, Título: {$this->service->title}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Serviço', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function criarArte()
    {
        try {
            $this->serviceArt = $this->service->arts()->create([
                'type' => 'custom',
                'status' => 'pending',
                'priority' => 'normal',
                'width' => 100,
                'height' => 100,
                'unit' => 'mm',
                'art_quantity' => 2,
            ]);

            $this->registrarTeste('Criar Arte do Serviço', true);
            echo "   ✅ ID: {$this->serviceArt->id}, Tipo: {$this->serviceArt->type}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Arte do Serviço', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function editarArte()
    {
        try {
            $this->serviceArt->update([
                'width' => 150,
                'height' => 150,
                'priority' => 'high',
                'status' => 'in_progress',
            ]);

            $this->serviceArt->refresh();

            $this->registrarTeste('Editar Arte', true);
            echo "   ✅ Dimensões: {$this->serviceArt->width}x{$this->serviceArt->height}, Status: {$this->serviceArt->status}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Arte', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function visualizarArte()
    {
        try {
            $art = \App\Models\ServiceArt::find($this->serviceArt->id);

            if ($art) {
                $this->registrarTeste('Visualizar Arte', true);
                echo "   ✅ Arte recuperada: ID {$art->id}\n";
            } else {
                throw new \Exception('Arte não encontrada');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Visualizar Arte', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function criarOrcamento()
    {
        try {
            $this->estimate = \App\Models\Estimate::factory()->create([
                'company_id' => $this->company->id,
                'lead_id' => $this->lead->id,
                'created_by' => $this->adminUser->id,
                'status' => 'draft',
                'total' => 1500.00,
            ]);

            $this->registrarTeste('Criar Orçamento', true);
            echo "   ✅ ID: {$this->estimate->id}, Total: R$ {$this->estimate->total}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Orçamento', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function editarOrcamento()
    {
        try {
            $this->estimate->update([
                'status' => 'sent',
                'total' => 2000.00,
            ]);

            $this->estimate->refresh();

            $this->registrarTeste('Editar Orçamento', true);
            echo "   ✅ Status: {$this->estimate->status}, Novo Total: R$ {$this->estimate->total}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Orçamento', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function criarPagamento()
    {
        try {
            $payment = \App\Models\ColabPayment::create([
                'user_id' => $this->collaboratorUser->id,
                'service_id' => $this->service->id,
                'service_art_id' => $this->serviceArt->id,
                'value' => 500.00,
                'status' => 'pending',
            ]);

            $this->registrarTeste('Criar Pagamento Colaborador', true);
            echo "   ✅ ID: {$payment->id}, Valor: R$ {$payment->value}\n";
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Pagamento Colaborador', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function editarPagamento()
    {
        try {
            $payment = \App\Models\ColabPayment::latest()->first();

            if ($payment) {
                $payment->update([
                    'value' => 600.00,
                    'status' => 'approved',
                ]);

                $payment->refresh();

                $this->registrarTeste('Editar Pagamento Colaborador', true);
                echo "   ✅ Novo Valor: R$ {$payment->value}, Status: {$payment->status}\n";
            } else {
                throw new \Exception('Nenhum pagamento encontrado');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Pagamento Colaborador', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function deletarArte()
    {
        try {
            $artId = $this->serviceArt->id;
            $this->serviceArt->delete();

            $encontrada = \App\Models\ServiceArt::find($artId);

            if (!$encontrada) {
                $this->registrarTeste('Deletar Arte', true);
                echo "   ✅ Arte deletada com sucesso\n";
            } else {
                throw new \Exception('Arte não foi deletada');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Arte', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function deletarServico()
    {
        try {
            $serviceId = $this->service->id;
            $this->service->delete();

            $encontrado = \App\Models\Service::find($serviceId);

            if (!$encontrado) {
                $this->registrarTeste('Deletar Serviço', true);
                echo "   ✅ Serviço deletado com sucesso\n";
            } else {
                throw new \Exception('Serviço não foi deletado');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Serviço', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function deletarOrcamento()
    {
        try {
            $estimateId = $this->estimate->id;
            $this->estimate->delete();

            $encontrado = \App\Models\Estimate::find($estimateId);

            if (!$encontrado) {
                $this->registrarTeste('Deletar Orçamento', true);
                echo "   ✅ Orçamento deletado com sucesso\n";
            } else {
                throw new \Exception('Orçamento não foi deletado');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Orçamento', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function deletarLead()
    {
        try {
            $leadId = $this->lead->id;
            $this->lead->delete();

            $encontrado = \App\Models\Lead::find($leadId);

            if (!$encontrado) {
                $this->registrarTeste('Deletar Lead', true);
                echo "   ✅ Lead deletado com sucesso\n";
            } else {
                throw new \Exception('Lead não foi deletado');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Lead', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    private function deletarEmpresa()
    {
        try {
            $companyId = $this->company->id;
            $this->company->delete();

            $encontrada = \App\Models\Company::find($companyId);

            if (!$encontrada) {
                $this->registrarTeste('Deletar Empresa', true);
                echo "   ✅ Empresa deletada com sucesso\n";
            } else {
                throw new \Exception('Empresa não foi deletada');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Empresa', false, $e->getMessage());
            echo "   ❌ Erro: {$e->getMessage()}\n";
        }
    }

    // ==================== UTILITÁRIOS ====================

    private function registrarTeste($nome, $passou, $erro = null)
    {
        $this->report['total_testes']++;

        if ($passou) {
            $this->report['passou']++;
            $this->report['testes_executados'][] = [
                'nome' => $nome,
                'status' => 'PASSOU',
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ];
        } else {
            $this->report['falhou']++;
            $this->report['erros'][] = [
                'teste' => $nome,
                'erro' => $erro,
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ];
            $this->report['testes_executados'][] = [
                'nome' => $nome,
                'status' => 'FALHOU',
                'erro' => $erro,
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ];
        }
    }

    private function gerarRelatorio()
    {
        $this->report['taxa_sucesso'] = round(($this->report['passou'] / $this->report['total_testes']) * 100, 2);

        $caminhoRelatorio = storage_path('logs/test-report-' . now()->format('Y-m-d-H-i-s') . '.json');

        file_put_contents(
            $caminhoRelatorio,
            json_encode($this->report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        echo "\n\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║                   RELATÓRIO FINAL DOS TESTES               ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n\n";
        echo "📊 RESUMO DOS TESTES:\n";
        echo "───────────────────────────────────────────────────────────\n";
        echo "   Início:        {$this->report['inicio']}\n";
        echo "   Fim:           {$this->report['fim']}\n";
        echo "   Total:         {$this->report['total_testes']} testes\n";
        echo "   ✅ Passou:     {$this->report['passou']} ({$this->report['taxa_sucesso']}%)\n";
        echo "   ❌ Falhou:     {$this->report['falhou']} (" . (100 - $this->report['taxa_sucesso']) . "%)\n";
        echo "───────────────────────────────────────────────────────────\n\n";

        if (!empty($this->report['erros'])) {
            echo "⚠️  ERROS ENCONTRADOS:\n";
            echo "───────────────────────────────────────────────────────────\n";
            foreach ($this->report['erros'] as $index => $erro) {
                echo ($index + 1) . ". {$erro['teste']}\n";
                echo "   └─ {$erro['erro']}\n";
                echo "   └─ Horário: {$erro['timestamp']}\n\n";
            }
        } else {
            echo "✅ NENHUM ERRO ENCONTRADO!\n";
            echo "   Todas as operações foram executadas com sucesso.\n\n";
        }

        echo "📁 RELATÓRIO COMPLETO:\n";
        echo "───────────────────────────────────────────────────────────\n";
        echo "   Salvo em: {$caminhoRelatorio}\n";
        echo "───────────────────────────────────────────────────────────\n\n";
    }
}

// ==================== EXECUÇÃO ====================

try {
    $tester = new SystemLoadTest();
    $tester->run();
} catch (\Exception $e) {
    echo "\n❌ ERRO CRÍTICO: {$e->getMessage()}\n\n";
    exit(1);
}

exit(0);

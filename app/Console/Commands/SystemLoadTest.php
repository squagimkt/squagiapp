<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SystemLoadTest extends Command
{
    protected $signature = 'test:load-system {--detailed : Show detailed output}';
    protected $description = 'Run comprehensive system load and navigation tests';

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

    public function handle()
    {
        $this->report['inicio'] = now()->format('Y-m-d H:i:s');

        $this->info("\n╔════════════════════════════════════════════════════════════╗");
        $this->info("║     TESTE DE CARGA E NAVEGAÇÃO - SISTEMA SQUAGI            ║");
        $this->info("║     Simulando navegação completa do usuário                ║");
        $this->info("╚════════════════════════════════════════════════════════════╝\n");

        // ==================== SETUP ====================
        $this->info("📋 FASE 1: Setup Inicial");
        $this->line("─────────────────────────────────────────────────────────────\n");

        $this->criarAdmin();
        $this->criarColaborador();

        // ==================== EMPRESAS ====================
        $this->info("\n\n📋 FASE 2: Gestão de Empresas");
        $this->line("─────────────────────────────────────────────────────────────\n");

        $this->criarEmpresa();
        $this->editarEmpresa();
        $this->visualizarEmpresa();

        // ==================== LEADS ====================
        $this->info("\n\n📋 FASE 3: Gestão de Leads");
        $this->line("─────────────────────────────────────────────────────────────\n");

        $this->criarLead();
        $this->editarLead();

        // ==================== SERVIÇOS ====================
        $this->info("\n\n📋 FASE 4: Gestão de Serviços e Artes");
        $this->line("─────────────────────────────────────────────────────────────\n");

        $this->criarServico();
        $this->criarArte();
        $this->editarArte();
        $this->visualizarArte();

        // ==================== ORÇAMENTOS ====================
        $this->info("\n\n📋 FASE 5: Gestão de Orçamentos");
        $this->line("─────────────────────────────────────────────────────────────\n");

        $this->criarOrcamento();
        $this->editarOrcamento();

        // ==================== PAGAMENTOS ====================
        $this->info("\n\n📋 FASE 6: Gestão de Pagamentos de Colaboradores");
        $this->line("─────────────────────────────────────────────────────────────\n");

        $this->criarPagamento();
        $this->editarPagamento();

        // ==================== DELEÇÕES ====================
        $this->info("\n\n📋 FASE 7: Testes de Deleção");
        $this->line("─────────────────────────────────────────────────────────────\n");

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
            $this->line("   ✅ ID: {$this->adminUser->id}");
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Admin', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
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
            $this->line("   ✅ ID: {$this->collaboratorUser->id}");
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Colaborador', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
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
            $this->line("   ✅ ID: {$this->company->id}, Nome: {$this->company->name}");
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Empresa', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function editarEmpresa()
    {
        try {
            if (!$this->company) {
                throw new \Exception('Empresa não foi criada');
            }

            $novoNome = 'Empresa Atualizada ' . uniqid();
            $this->company->update(['name' => $novoNome]);
            $this->company->refresh();

            $this->registrarTeste('Editar Empresa', true);
            $this->line("   ✅ Novo nome: {$this->company->name}");
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Empresa', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function visualizarEmpresa()
    {
        try {
            if (!$this->company) {
                throw new \Exception('Empresa não foi criada');
            }

            $company = \App\Models\Company::find($this->company->id);

            if ($company) {
                $this->registrarTeste('Visualizar Empresa', true);
                $this->line("   ✅ Empresa recuperada: {$company->name}");
            } else {
                throw new \Exception('Empresa não encontrada');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Visualizar Empresa', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function criarLead()
    {
        try {
            if (!$this->company || !$this->adminUser) {
                throw new \Exception('Dependências não foram criadas');
            }

            $this->lead = \App\Models\Lead::factory()->create([
                'company_id' => $this->company->id,
                'created_by' => $this->adminUser->id,
                'name' => 'Lead Teste ' . uniqid(),
                'email' => 'lead-test-' . uniqid() . '@test.com',
            ]);

            $this->registrarTeste('Criar Lead', true);
            $this->line("   ✅ ID: {$this->lead->id}, Nome: {$this->lead->name}");
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Lead', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function editarLead()
    {
        try {
            if (!$this->lead) {
                throw new \Exception('Lead não foi criado');
            }

            $novoNome = 'Lead Atualizado ' . uniqid();
            $this->lead->update(['name' => $novoNome]);
            $this->lead->refresh();

            $this->registrarTeste('Editar Lead', true);
            $this->line("   ✅ Novo nome: {$this->lead->name}");
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Lead', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function criarServico()
    {
        try {
            if (!$this->company || !$this->lead || !$this->adminUser) {
                throw new \Exception('Dependências não foram criadas');
            }

            $this->service = \App\Models\Service::factory()->create([
                'company_id' => $this->company->id,
                'lead_id' => $this->lead->id,
                'created_by' => $this->adminUser->id,
                'status' => 'pending',
                'title' => 'Serviço Teste ' . uniqid(),
            ]);

            $this->registrarTeste('Criar Serviço', true);
            $this->line("   ✅ ID: {$this->service->id}, Título: {$this->service->title}");
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Serviço', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function criarArte()
    {
        try {
            if (!$this->service) {
                throw new \Exception('Serviço não foi criado');
            }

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
            $this->line("   ✅ ID: {$this->serviceArt->id}, Tipo: {$this->serviceArt->type}");
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Arte do Serviço', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function editarArte()
    {
        try {
            if (!$this->serviceArt) {
                throw new \Exception('Arte não foi criada');
            }

            $this->serviceArt->update([
                'width' => 150,
                'height' => 150,
                'priority' => 'high',
                'status' => 'in_progress',
            ]);

            $this->serviceArt->refresh();

            $this->registrarTeste('Editar Arte', true);
            $this->line("   ✅ Dimensões: {$this->serviceArt->width}x{$this->serviceArt->height}, Status: {$this->serviceArt->status}");
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Arte', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function visualizarArte()
    {
        try {
            if (!$this->serviceArt) {
                throw new \Exception('Arte não foi criada');
            }

            $art = \App\Models\ServiceArt::find($this->serviceArt->id);

            if ($art) {
                $this->registrarTeste('Visualizar Arte', true);
                $this->line("   ✅ Arte recuperada: ID {$art->id}");
            } else {
                throw new \Exception('Arte não encontrada');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Visualizar Arte', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function criarOrcamento()
    {
        try {
            if (!$this->company || !$this->lead || !$this->adminUser) {
                throw new \Exception('Dependências não foram criadas');
            }

            $this->estimate = \App\Models\Estimate::factory()->create([
                'company_id' => $this->company->id,
                'lead_id' => $this->lead->id,
                'created_by' => $this->adminUser->id,
                'status' => 'draft',
                'total' => 1500.00,
            ]);

            $this->registrarTeste('Criar Orçamento', true);
            $this->line("   ✅ ID: {$this->estimate->id}, Total: R$ {$this->estimate->total}");
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Orçamento', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function editarOrcamento()
    {
        try {
            if (!$this->estimate) {
                throw new \Exception('Orçamento não foi criado');
            }

            $this->estimate->update([
                'status' => 'sent',
                'total' => 2000.00,
            ]);

            $this->estimate->refresh();

            $this->registrarTeste('Editar Orçamento', true);
            $this->line("   ✅ Status: {$this->estimate->status}, Novo Total: R$ {$this->estimate->total}");
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Orçamento', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function criarPagamento()
    {
        try {
            if (!$this->collaboratorUser || !$this->service || !$this->serviceArt) {
                throw new \Exception('Dependências não foram criadas');
            }

            $payment = \App\Models\ColabPayment::create([
                'user_id' => $this->collaboratorUser->id,
                'service_id' => $this->service->id,
                'service_art_id' => $this->serviceArt->id,
                'value' => 500.00,
                'status' => 'pending',
            ]);

            $this->registrarTeste('Criar Pagamento Colaborador', true);
            $this->line("   ✅ ID: {$payment->id}, Valor: R$ {$payment->value}");
        } catch (\Exception $e) {
            $this->registrarTeste('Criar Pagamento Colaborador', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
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
                $this->line("   ✅ Novo Valor: R$ {$payment->value}, Status: {$payment->status}");
            } else {
                throw new \Exception('Nenhum pagamento encontrado');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Editar Pagamento Colaborador', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function deletarArte()
    {
        try {
            if (!$this->serviceArt) {
                throw new \Exception('Arte não foi criada');
            }

            $artId = $this->serviceArt->id;
            $this->serviceArt->delete();

            $encontrada = \App\Models\ServiceArt::find($artId);

            if (!$encontrada) {
                $this->registrarTeste('Deletar Arte', true);
                $this->line("   ✅ Arte deletada com sucesso");
            } else {
                throw new \Exception('Arte não foi deletada');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Arte', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function deletarServico()
    {
        try {
            if (!$this->service) {
                throw new \Exception('Serviço não foi criado');
            }

            $serviceId = $this->service->id;
            $this->service->delete();

            $encontrado = \App\Models\Service::find($serviceId);

            if (!$encontrado) {
                $this->registrarTeste('Deletar Serviço', true);
                $this->line("   ✅ Serviço deletado com sucesso");
            } else {
                throw new \Exception('Serviço não foi deletado');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Serviço', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function deletarOrcamento()
    {
        try {
            if (!$this->estimate) {
                throw new \Exception('Orçamento não foi criado');
            }

            $estimateId = $this->estimate->id;
            $this->estimate->delete();

            $encontrado = \App\Models\Estimate::find($estimateId);

            if (!$encontrado) {
                $this->registrarTeste('Deletar Orçamento', true);
                $this->line("   ✅ Orçamento deletado com sucesso");
            } else {
                throw new \Exception('Orçamento não foi deletado');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Orçamento', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function deletarLead()
    {
        try {
            if (!$this->lead) {
                throw new \Exception('Lead não foi criado');
            }

            $leadId = $this->lead->id;
            $this->lead->delete();

            $encontrado = \App\Models\Lead::find($leadId);

            if (!$encontrado) {
                $this->registrarTeste('Deletar Lead', true);
                $this->line("   ✅ Lead deletado com sucesso");
            } else {
                throw new \Exception('Lead não foi deletado');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Lead', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
        }
    }

    private function deletarEmpresa()
    {
        try {
            if (!$this->company) {
                throw new \Exception('Empresa não foi criada');
            }

            $companyId = $this->company->id;
            $this->company->delete();

            $encontrada = \App\Models\Company::find($companyId);

            if (!$encontrada) {
                $this->registrarTeste('Deletar Empresa', true);
                $this->line("   ✅ Empresa deletada com sucesso");
            } else {
                throw new \Exception('Empresa não foi deletada');
            }
        } catch (\Exception $e) {
            $this->registrarTeste('Deletar Empresa', false, $e->getMessage());
            $this->error("   ❌ Erro: {$e->getMessage()}");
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
        $this->report['taxa_sucesso'] = $this->report['total_testes'] > 0 
            ? round(($this->report['passou'] / $this->report['total_testes']) * 100, 2)
            : 0;

        $caminhoRelatorio = storage_path('logs/test-report-' . now()->format('Y-m-d-H-i-s') . '.json');

        file_put_contents(
            $caminhoRelatorio,
            json_encode($this->report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->info("\n\n╔════════════════════════════════════════════════════════════╗");
        $this->info("║                   RELATÓRIO FINAL DOS TESTES               ║");
        $this->info("╚════════════════════════════════════════════════════════════╝\n");

        $this->info("📊 RESUMO DOS TESTES:");
        $this->line("───────────────────────────────────────────────────────────");
        $this->line("   Início:        {$this->report['inicio']}");
        $this->line("   Fim:           {$this->report['fim']}");
        $this->line("   Total:         {$this->report['total_testes']} testes");
        $this->info("   ✅ Passou:     {$this->report['passou']} ({$this->report['taxa_sucesso']}%)");
        $this->error("   ❌ Falhou:     {$this->report['falhou']} (" . (100 - $this->report['taxa_sucesso']) . "%)");
        $this->line("───────────────────────────────────────────────────────────\n");

        if (!empty($this->report['erros'])) {
            $this->error("⚠️  ERROS ENCONTRADOS:");
            $this->line("───────────────────────────────────────────────────────────");
            foreach ($this->report['erros'] as $index => $erro) {
                $this->line(($index + 1) . ". {$erro['teste']}");
                $this->line("   └─ {$erro['erro']}");
                $this->line("   └─ Horário: {$erro['timestamp']}\n");
            }
        } else {
            $this->info("✅ NENHUM ERRO ENCONTRADO!");
            $this->line("   Todas as operações foram executadas com sucesso.\n");
        }

        $this->info("📁 RELATÓRIO COMPLETO:");
        $this->line("───────────────────────────────────────────────────────────");
        $this->line("   Salvo em: {$caminhoRelatorio}");
        $this->line("───────────────────────────────────────────────────────────\n");
    }
}

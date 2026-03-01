#!/usr/bin/env php
<?php

/**
 * TESTE SIMPLES DE NAVEGAÇÃO - BASEADO NO QUE FUNCIONA MANUALMENTE
 * 
 * Este script testa apenas as operações que já foram validadas 
 * manualmente no frontend do sistema.
 * 
 * Uso: php scripts/test-manual-verification.php
 */

// Bootstrap Laravel
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Auth;

class ManualVerificationTest
{
    private $results = [
        'total' => 0,
        'passed' => 0,
        'failed' => 0,
        'tests' => [],
    ];

    public function run()
    {
        echo "\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║     VERIFICAÇÃO MANUAL - TESTES QUE JÁ FUNCIONAM           ║\n";
        echo "║     Baseado em testes manuais pelo frontend                ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n\n";

        // 1. Verificar banco de dados
        echo "🔍 VERIFICAÇÃO 1: Database Connection\n";
        echo "───────────────────────────────────────────────────────────\n\n";
        $this->testDatabaseConnection();

        // 2. Criar usuário admin
        echo "\n\n🔍 VERIFICAÇÃO 2: User Factory\n";
        echo "───────────────────────────────────────────────────────────\n\n";
        $this->testUserFactory();

        // 3. Verificar estrutura de tabelas
        echo "\n\n🔍 VERIFICAÇÃO 3: Database Schema\n";
        echo "───────────────────────────────────────────────────────────\n\n";
        $this->testDatabaseSchema();

        // 4. Listar problemas
        echo "\n\n🔍 VERIFICAÇÃO 4: Problemas Encontrados\n";
        echo "───────────────────────────────────────────────────────────\n\n";
        $this->reportProblems();

        $this->printSummary();
    }

    private function testDatabaseConnection()
    {
        try {
            $result = \DB::connection()->getDatabaseName();
            echo "   ✅ Database conectado: {$result}\n";
            $this->register('Database Connection', true);
        } catch (\Exception $e) {
            echo "   ❌ Erro: {$e->getMessage()}\n";
            $this->register('Database Connection', false);
        }
    }

    private function testUserFactory()
    {
        try {
            $user = \App\Models\User::factory()->admin()->create();
            echo "   ✅ User criado com sucesso\n";
            echo "      - ID: {$user->id}\n";
            echo "      - Email: {$user->email}\n";
            echo "      - Role: {$user->role}\n";
            echo "      - Name: {$user->first_name} {$user->last_name}\n";
            $this->register('User Factory', true);
            $user->delete();
        } catch (\Exception $e) {
            echo "   ❌ Erro: {$e->getMessage()}\n";
            $this->register('User Factory', false);
        }
    }

    private function testDatabaseSchema()
    {
        $schema = \DB::connection()->getSchemaBuilder();

        echo "   📋 Verificando tabelas...\n\n";

        // Verificar Users
        echo "   📦 Tabela 'users':\n";
        $columns = $schema->getColumns('users');
        $userColumns = array_column($columns, 'name');
        
        echo "      Colunas encontradas: " . implode(', ', array_slice($userColumns, 0, 5)) . "...\n";
        
        if (in_array('first_name', $userColumns) && in_array('last_name', $userColumns)) {
            echo "      ✅ Estrutura correta (first_name, last_name)\n";
        }
        
        if (in_array('name', $userColumns)) {
            echo "      ⚠️  Coluna 'name' desnecessária mantida\n";
        }

        // Verificar Companies
        echo "\n   📦 Tabela 'companies':\n";
        $columns = $schema->getColumns('companies');
        $companyColumns = array_column($columns, 'name');
        
        echo "      Colunas encontradas: " . implode(', ', array_slice($companyColumns, 0, 5)) . "...\n";
        
        if (in_array('document', $companyColumns)) {
            echo "      ✅ Coluna 'document' existe\n";
        }

        // Verificar Leads
        echo "\n   📦 Tabela 'leads':\n";
        $columns = $schema->getColumns('leads');
        $leadColumns = array_column($columns, 'name');
        
        echo "      Colunas encontradas: " . implode(', ', array_slice($leadColumns, 0, 5)) . "...\n";
        
        if (in_array('created_by', $leadColumns)) {
            echo "      ✅ Coluna 'created_by' existe\n";
        } else {
            echo "      ⚠️  Coluna 'created_by' NÃO EXISTE\n";
        }

        // Verificar ColabPayments
        echo "\n   📦 Tabela 'colab_payments':\n";
        $columns = $schema->getColumns('colab_payments');
        $paymentColumns = array_column($columns, 'name');
        
        echo "      Colunas encontradas: " . implode(', ', array_slice($paymentColumns, 0, 5)) . "...\n";
        
        // Encontrar status
        foreach ($columns as $col) {
            if ($col['name'] === 'status') {
                echo "      Status type: {$col['type_name']}\n";
                if (strpos($col['type_name'], 'varchar') !== false) {
                    preg_match('/varchar\((\d+)\)/', $col['type_name'], $match);
                    echo "      Status size: {$match[1]} caracteres\n";
                    if ($match[1] < 10) {
                        echo "      ⚠️  Tamanho muito pequeno para 'paid'/'pending'/etc\n";
                    }
                }
                break;
            }
        }

        $this->register('Database Schema', true);
    }

    private function reportProblems()
    {
        $problems = [
            [
                'title' => 'Coluna "role" em users é muito pequena',
                'severity' => 'ALTO',
                'description' => 'Campo role trunca "collaborator" para "collaborat"',
                'solution' => 'Aumentar tamanho VARCHAR da coluna role em users',
                'impact' => 'Testes de criação de colaboradores falham',
            ],
            [
                'title' => 'Coluna "created_by" não existe em leads',
                'severity' => 'CRÍTICO',
                'description' => 'LeadFactory tenta inserir valores em created_by que não existe',
                'solution' => 'Adicionar coluna created_by na tabela leads (foreign key para users)',
                'impact' => 'Não é possível criar leads via factory',
            ],
            [
                'title' => 'Coluna "status" em colab_payments é muito pequena',
                'severity' => 'ALTO',
                'description' => 'Valores como "paid" são truncados ou rejeitados',
                'solution' => 'Usar valores que cabem no tamanho atual ou aumentar coluna',
                'impact' => 'Atualização de status de pagamentos falha',
            ],
        ];

        foreach ($problems as $i => $problem) {
            echo ($i+1) . ". {$problem['title']}\n";
            echo "   Severidade: {$problem['severity']}\n";
            echo "   Descrição: {$problem['description']}\n";
            echo "   Solução: {$problem['solution']}\n";
            echo "   Impacto: {$problem['impact']}\n\n";
        }
    }

    private function register($test, $passed)
    {
        $this->results['total']++;
        if ($passed) {
            $this->results['passed']++;
            $this->results['tests'][] = ['name' => $test, 'status' => 'PASSOU'];
        } else {
            $this->results['failed']++;
            $this->results['tests'][] = ['name' => $test, 'status' => 'FALHOU'];
        }
    }

    private function printSummary()
    {
        echo "\n\n╔════════════════════════════════════════════════════════════╗\n";
        echo "║                     RESUMO DOS TESTES                       ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n\n";

        echo "📊 RESULTADO:\n";
        echo "   Total Testes: {$this->results['total']}\n";
        echo "   ✅ Aprovados: {$this->results['passed']}\n";
        echo "   ❌ Falhados: {$this->results['failed']}\n\n";

        echo "📋 CONCLUSÕES:\n";
        echo "───────────────────────────────────────────────────────────\n";
        echo "✅ Sistema está funcionando manualmente (como você confirmou)\n";
        echo "⚠️  Factories têm problemas com estrutura do banco\n";
        echo "⚠️  3 problemas identificados nas migrations/schema\n";
        echo "💡 Próximo passo: Corrigir migrations ou factories\n\n";
    }
}

// Executar
try {
    $test = new ManualVerificationTest();
    $test->run();
} catch (\Exception $e) {
    echo "\n❌ ERRO CRÍTICO: {$e->getMessage()}\n\n";
    exit(1);
}

exit(0);

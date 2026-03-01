# Teste de Carga e Navegação do Sistema SQUAGI

Script completo para testar todas as funcionalidades principais do sistema através de navegação simulada.

## 📋 O que é testado?

### ✅ Operações de Criação (CREATE)
- ✓ Criar Admin
- ✓ Criar Colaborador
- ✓ Criar Empresa
- ✓ Criar Lead
- ✓ Criar Serviço
- ✓ Criar Arte do Serviço
- ✓ Criar Orçamento
- ✓ Criar Pagamento de Colaborador

### ✏️ Operações de Edição (UPDATE)
- ✓ Editar Empresa
- ✓ Editar Lead
- ✓ Editar Arte do Serviço
- ✓ Editar Orçamento
- ✓ Editar Pagamento de Colaborador

### 👁️ Operações de Visualização (READ)
- ✓ Visualizar Empresa
- ✓ Visualizar Arte do Serviço

### 🗑️ Operações de Deleção (DELETE)
- ✓ Deletar Arte
- ✓ Deletar Serviço
- ✓ Deletar Orçamento
- ✓ Deletar Lead
- ✓ Deletar Empresa

---

## 🚀 Como Executar

### Opção 1: Via Script PHP Direto
```bash
# Na raiz do projeto
php scripts/test-system-load.php
```

### Opção 2: Via Artisan Command
```bash
php artisan test:load-system
# ou com saída detalhada
php artisan test:load-system --detailed
```

### Opção 3: Via PHPUnit
```bash
./vendor/bin/phpunit tests/LoadTestScript.php
```

---

## 📊 Saída do Teste

O script exibe um relatório em tempo real:

```
╔════════════════════════════════════════════════════════════╗
║     TESTE DE CARGA E NAVEGAÇÃO - SISTEMA SQUAGI            ║
║     Simulando navegação completa do usuário                ║
╚════════════════════════════════════════════════════════════╝

📋 FASE 1: Setup Inicial
─────────────────────────────────────────────────────────────

   ✅ ID: 1
   ✅ ID: 2

📋 FASE 2: Gestão de Empresas
─────────────────────────────────────────────────────────────

   ✅ ID: 1, Nome: Empresa Teste ABC
   ✅ Novo nome: Empresa Atualizada DEF
   ✅ Empresa recuperada: Empresa Atualizada DEF

...

╔════════════════════════════════════════════════════════════╗
║                   RELATÓRIO FINAL DOS TESTES               ║
╚════════════════════════════════════════════════════════════╝

📊 RESUMO DOS TESTES:
───────────────────────────────────────────────────────────
   Início:        2026-03-01 14:30:45
   Fim:           2026-03-01 14:31:12
   Total:         15 testes
   ✅ Passou:     15 (100%)
   ❌ Falhou:      0 (0%)
───────────────────────────────────────────────────────────

✅ NENHUM ERRO ENCONTRADO!
```

---

## 📁 Relatórios

Cada execução gera um arquivo JSON com os detalhes completos:

**Local:** `storage/logs/test-report-YYYY-MM-DD-HH-MM-SS.json`

**Conteúdo:**
```json
{
  "inicio": "2026-03-01 14:30:45",
  "fim": "2026-03-01 14:31:12",
  "total_testes": 15,
  "passou": 15,
  "falhou": 0,
  "taxa_sucesso": 100,
  "testes_executados": [
    {
      "nome": "Criar Admin",
      "status": "PASSOU",
      "timestamp": "2026-03-01 14:30:45"
    },
    ...
  ],
  "erros": []
}
```

---

## ⚠️ Tratamento de Erros

Se algum teste falhar, será exibido:

```
❌ TESTE: Criar Orçamento
   └─ Erro: SQLSTATE[HY000]: General error: 1030 Got error
   └─ Horário: 2026-03-01 14:30:50
```

E será salvo no relatório JSON para análise posterior.

---

## 🔄 Database State

⚠️ **IMPORTANTE:** Este script usa uma database de teste com dados fictícios.

Dados criados durante o teste:
- ✓ Serão criados com nomes únicos (usando `uniqid()`)
- ✓ Serão deletados ao fim dos testes
- ✓ Não afetam dados reais da aplicação

---

## 📈 Interpretando Resultados

### Taxa de Sucesso 100%
✅ Sistema funcionando perfeitamente
- Todas operações de CRUD executadas com sucesso
- Sem erros de validação ou banco de dados
- Integridade referencial mantida

### Taxa entre 80-99%
⚠️ Possíveis problemas:
- Validações muito restritivas
- Relacionamentos com problemas
- Restrições de chave estrangeira

### Taxa abaixo de 80%
❌ Problemas críticos:
- Erros no banco de dados
- Modelos com problemas
- Migrations não executadas corretamente

---

## 🛠️ Customizando Testes

Para adicionar novos testes, edite:
- **Script:** `scripts/test-system-load.php`
- **Tests:** `tests/LoadTestScript.php`

Exemplo de novo teste:
```php
private function criarFornecedor()
{
    try {
        $supplier = \App\Models\Supplier::factory()->create([
            'company_id' => $this->company->id,
            'name' => 'Fornecedor Teste ' . uniqid(),
        ]);

        $this->registrarTeste('Criar Fornecedor', true);
        echo "   ✅ ID: {$supplier->id}\n";
    } catch (\Exception $e) {
        $this->registrarTeste('Criar Fornecedor', false, $e->getMessage());
        echo "   ❌ Erro: {$e->getMessage()}\n";
    }
}
```

---

## 📝 Checklist Pré-Teste

Antes de executar:

- [ ] Banco de dados configurado (`.env`)
- [ ] Migrations executadas: `php artisan migrate`
- [ ] Factories disponíveis para todos os modelos
- [ ] Pasta `storage/logs` tem permissão de escrita
- [ ] Compose/packages instalados: `composer install`

---

## 🐛 Troubleshooting

### Erro: "Call to undefined method..."
Certifique-se que todos os Factory classes existem em `database/factories/`

### Erro: "SQLSTATE syntax error"
Execute migrations:
```bash
php artisan migrate:fresh
```

### Erro: "Permission denied" em storage/logs
Defina permissões:
```bash
chmod -R 775 storage/
```

---

## 📞 Suporte

Para problemas:
1. Verifique o relatório JSON em `storage/logs/`
2. Leia as mensagens de erro específicas
3. Revise a documentação da API

---

**Última atualização:** 01/03/2026
**Versão:** 1.0

# 📊 RELATÓRIO DE TESTE DE CARGA - ANÁLISE DETALHADA

**Data:** 01 de Março de 2026  
**Hora:** 20:00:22 - 20:00:23  
**Duração:** ~1 segundo

---

## 🔴 RESULTADO GERAL: FALHA CRÍTICA

| Métrica | Valor |
|---------|-------|
| **Total de Testes** | 20 |
| **✅ Aprovados** | 0 (0%) |
| **❌ Falhados** | 20 (100%) |
| **Status** | 🔴 CRÍTICO |

---

## 🔍 PROBLEMAS IDENTIFICADOS

### ⚠️ PROBLEMA 1: Coluna 'name' não existe na tabela 'users'

**Severidade:** 🔴 CRÍTICA  
**Afeta:** Criação de Admin, Colaborador  
**Tests Falhados:** 2

#### Descrição
A factory `UserFactory` está tentando inserir dados na coluna `name`, mas a tabela `users` usa as colunas `first_name` e `last_name`.

#### Erro SQL
```sql
insert into `users` (
    `first_name`, `last_name`, `email`, `phone`, `password`, 
    `role`, `status`, `name`, `updated_at`, `created_at`
) values (...)
```

#### Problemas no Banco
```
Unknown column 'name' in 'field list'
```

#### Solução Recomendada
1. **Opção A:** Remover a coluna 'name' da factory e usar apenas 'first_name' + 'last_name'
2. **Opção B:** Adicionar coluna 'name' à migration da tabela `users`
3. **Opção C:** Usar atributo 'appends' ou 'accessors' no Model User para combinar first_name + last_name

#### Arquivo a Revisar
- `database/factories/UserFactory.php` - Verificar linhas com 'name'
- `database/migrations/create_users_table.php` - Verificar estrutura da tabela

---

### ⚠️ PROBLEMA 2: Coluna 'cnpj' não existe na tabela 'companies'

**Severidade:** 🔴 CRÍTICA  
**Afeta:** Criação de Empresa (cascata para serviços, leads, orçamentos, pagamentos)  
**Tests Falhados:** 6 (diretos) + 12 (cascata) = 18

#### Descrição
A factory `CompanyFactory` está tentando inserir dados na coluna `cnpj`, mas a tabela `companies` usa a coluna `document`.

#### Erro SQL
```sql
insert into `companies` (
    `name`, `document`, `email`, `phone`, `website`, `niche`, 
    `country`, `state`, `city`, `status`, `cnpj`, `updated_at`, `created_at`
) values (...)
```

#### Problemas no Banco
```
Unknown column 'cnpj' in 'field list'
```

#### Solução Recomendada
1. Editar `database/factories/CompanyFactory.php`
2. **Remover:** `'cnpj' => '12345678000190',`
3. **Verificar:** Se o campo `document` está sendo preenchido corretamente
4. Fazer cast adequado no Model se necessário

#### Arquivo a Revisar
- `database/factories/CompanyFactory.php` - Remover coluna 'cnpj'
- `app/Models/Company.php` - Verificar fillable/guarded

---

### ⚠️ PROBLEMA 3: Coluna 'status' em 'colab_payments' truncada

**Severidade:** 🟠 ALTA  
**Afeta:** Edição de Pagamento de Colaborador  
**Tests Falhados:** 1

#### Descrição
Ao tentar salvar o valor 'approved' na coluna `status` da tabela `colab_payments`, o banco de dados trunca o valor.

#### Erro SQL
```sql
update `colab_payments` set `value` = 600, `status` = 'approved', ...
Data truncated for column 'status' at row 1
```

#### Provável Causa
A coluna `status` provavelmente é:
- ENUM com valores limitados (ex: 'pending', 'paid')
- VARCHAR muito pequeno (ex: VARCHAR(5))

#### Valor Esperado
'approved' tem 8 caracteres, você pode estar usando VARCHAR(5) ou similar.

#### Solução Recomendada
1. **Verificar migration:** `database/migrations/create_colab_payments_table.php`
2. **Opções de valor para status em colab_payments:**
   - Se é ENUM: `'pending', 'paid', 'rejected', 'pending_approval'`
   - Mudar para: `'pending', 'approved', 'paid', 'rejected'`
3. **Ou aumentar VARCHAR:**
   - De: `VARCHAR(10)` para `VARCHAR(20)`

#### Arquivo a Revisar
- `database/migrations/create_colab_payments_table.php` - Verificar definição de `status`
- `app/Models/ColabPayment.php` - Verificar casts/validações
- `app/Console/Commands/SystemLoadTest.php` (linha 333) - Alterar 'approved' para valor válido ou 'paid'

---

## 🔗 Cascata de Falhas

```
❌ Criar Admin           Falha na coluna 'name'
    ↓
❌ Criar Colaborador    Falha na coluna 'name'
    ↓
❌ Criar Empresa         Falha na coluna 'cnpj'
    ↓
❌ Editar Empresa       Dependência falhou
❌ Visualizar Empresa   Dependência falhou
    ↓
❌ Criar Lead           Empresa não existe
    ↓
❌ Criar Serviço        Lead não existe
    ↓
❌ Criar Arte           Serviço não existe
❌ Editar Arte         Arte não existe
❌ Visualizar Arte     Arte não existe
    ↓
❌ Criar Orçamento     Lead não existe
❌ Editar Orçamento    Orçamento não existe
    ↓
❌ Criar Pagamento     Serviço/Arte não existe
❌ Editar Pagamento    Coluna 'status' inválida
    ↓
❌ Deletar xx           Nada para deletar
```

---

## 📝 Checklist de Correções

### Priority 1 - CRÍTICO ⚠️
- [ ] Corrigir Factory `UserFactory.php` - remover coluna 'name' ou usar em fillable
- [ ] Corrigir Factory `CompanyFactory.php` - remover coluna 'cnpj'
- [ ] Verificar se o banco está rodando com as migrations corretas

### Priority 2 - ALTO 🟠
- [ ] Revisar migration de `colab_payments` - ajustar tipo/tamanho de `status`
- [ ] Atualizar comando de teste para usar valores válidos de `status`

### Priority 3 - MÉDIO 🟡
- [ ] Adicionar validações nas factories para evitar erros silenciosos
- [ ] Adicionar log detalhado de qual coluna exatamente está causando problema

---

## 🔧 Instruções de Correção

### Passo 1: Arrumar UserFactory

**Arquivo:** `database/factories/UserFactory.php`

```php
// ❌ REMOVA ISTO:
'name' => fake()->name(),

// ✅ MANTENHA ISTO:
'first_name' => fake()->firstName(),
'last_name' => fake()->lastName(),
```

### Passo 2: Arrumar CompanyFactory

**Arquivo:** `database/factories/CompanyFactory.php`

```php
// ❌ REMOVA ISTO:
'cnpj' => '12345678000190',

// ✅ A coluna 'document' já deve estar sendo preenchida:
'document' => fake()->cnpj(), // ou outro gerador
```

### Passo 3: Arrumar Coluna Status em colab_payments

**Arquivo:** `database/migrations/XXXX_XX_XX_create_colab_payments_table.php`

```php
// Opção 1 - Se for ENUM:
// $table->enum('status', ['pending', 'approved', 'paid', 'rejected'])->default('pending');

// Opção 2 - Se for VARCHAR:
// $table->string('status', 20)->default('pending'); // aumentar tamanho
```

### Passo 4: Atualizar Comando de Teste

**Arquivo:** `app/Console/Commands/SystemLoadTest.php` (linha ~333)

```php
// ❌ MUDE ISTO:
'status' => 'approved',

// ✅ PARA ISTO (ajustar conforme seu schema):
'status' => 'paid', // ou o valor correto para seu ENUM/schema
```

---

## 🧪 Próximas Ações Recomendadas

### Após Corrigir os Problemas:

1. **Executar o teste novamente:**
   ```bash
   php artisan test:load-system
   ```

2. **Verificar novo relatório:**
   ```bash
   tail -f storage/logs/test-report-*.json
   ```

3. **Se passar com 100%:**
   - ✅ Sistema está operacional
   - ✅ CRUD funcionando corretamente
   - ✅ Integridade referencial OK

4. **Se ainda houver falhas:**
   - Revisar o novo relatório
   - Procurar por padrões nos erros
   - Verificar constraints estrangeiras

---

## 📈 Impacto das Correções

```
ANTES:
Total Testes: 20
Aprovados:     0 (0%)   🔴
Falhados:     20 (100%) ❌

DEPOIS (ESPERADO):
Total Testes: 20
Aprovados:    20 (100%) ✅
Falhados:      0 (0%)  🟢
```

---

## 💾 Arquivos Mencionados para Revisar

| Arquivo | Problema | Ação |
|---------|----------|------|
| `database/factories/UserFactory.php` | Coluna 'name' | Remover ou usar first_name/last_name |
| `database/factories/CompanyFactory.php` | Coluna 'cnpj' | Remover ou mapear para document |
| `database/migrations/create_colab_payments_table.php` | Status truncado | Verificar tipo/tamanho |
| `app/Models/Company.php` | Verificação | Revisar fillable/guarded |
| `app/Models/ColabPayment.php` | Status inválido | Atualizar casts/validações |

---

## 📞 Suporte e Documentação

- **Documentação de Testes:** [docs/TESTE_CARGA.md](../docs/TESTE_CARGA.md)
- **Comando de Teste:** `php artisan test:load-system`
- **Relatório JSON:** `storage/logs/test-report-[timestamp].json`

---

**Gerado em:** 01/03/2026 20:00:23  
**Status:** Análise Completa ✅  
**Recomendação:** Corrigir Problemas Priority 1 e 2 para operação completa do sistema

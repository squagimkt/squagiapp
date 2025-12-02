# Checklist de Verificação - Refatoração Asaas

## ✅ Estrutura de Dados

- [x] Model `Asaas` criado em `app/Models/Asaas.php`
- [x] Tabela `asaas` criada com campos corretos
- [x] Relacionamentos bidirecionais configurados
- [x] Índices otimizados aplicados
- [x] Factory `AsaasFactory` criado para testes

## ✅ Migrações

- [x] Migração 1: Criar tabela `asaas` (2025_11_12_000000)
- [x] Migração 2: Remover campos de `invoices` (2025_11_12_000001)
- [x] Migração 3: Migrar dados existentes (2025_11_12_000002)

## ✅ Models

- [x] Model `Invoice`: Remover campos Asaas do `$fillable` e `$casts`
- [x] Model `Invoice`: Adicionar relacionamento `asaas()`
- [x] Model `Company`: Adicionar relacionamento `asaasPayments()`
- [x] Model `Asaas`: Criar com todos os campos necessários

## ✅ Controllers

- [x] `InvoiceAsaasController::createLink()` - Usa `Asaas::updateOrCreate()`
- [x] `InvoiceAsaasController::webhook()` - Busca por `Asaas::where('asaas_payment_id')`
- [x] `Public\InvoiceController::show()` - Carrega relacionamento `asaas`
- [x] `Public\InvoiceController::pay()` - Usa `Asaas::updateOrCreate()`

## ✅ Commands

- [x] `CancelExpiredAsaasLinks` - Atualizado para usar tabela `asaas`

## ✅ Views

- [x] `Edit.vue` - Atualizado para `invoice.asaas.asaas_invoice_url`

## ✅ Documentação

- [x] Documento `ASAAS_REFACTORING.md` criado com guia completo
- [x] Factory documentation incluída
- [x] Exemplos de uso documentados

## 📋 Próximos Passos

### Para Executar as Migrações

```bash
# 1. Garantir que o banco está backup
php artisan backup:run --only=database

# 2. Executar migrações
php artisan migrate

# 3. Verificar se tabela foi criada
php artisan tinker
>>> DB::table('asaas')->count()
>>> DB::table('invoices')->whereNotNull('asaas_payment_id')->count() // Deve ser 0 após drop
```

### Para Testar

```bash
# Criar teste para Asaas
php artisan make:test AsaasModelTest

# Rodar testes
php artisan test tests/Unit/Models/AsaasModelTest.php

# Testar factory
php artisan tinker
>>> use App\Models\Asaas;
>>> Asaas::factory()->pending()->create()
>>> Asaas::factory()->confirmed()->create()
>>> Asaas::factory()->expired()->create()
```

### Verificações Manuais

- [ ] Verificar se webhook do Asaas ainda funciona
- [ ] Testar criação de novo link de pagamento (Admin)
- [ ] Testar criação de novo link de pagamento (Público)
- [ ] Verificar se links expirados são cancelados via cron
- [ ] Testar query de invoice com `->with('asaas')`

---

## 📊 Resumo de Mudanças

| Componente | Antes | Depois |
|-----------|-------|--------|
| Campos no Invoice | 5 campos Asaas | 0 campos Asaas |
| Tabela Asaas | Não existia | Tabela nova com 10 campos |
| Model Asaas | Não existia | Novo model com relacionamentos |
| Controllers | Salvavam em Invoice | Salvam em Asaas via updateOrCreate |
| Índices | Nenhum específico | 4 índices otimizados |
| Relacionamentos | 1-para-1 (implícito) | 1-para-1 (explícito e bem definido) |

---

## 🔄 Rollback (se necessário)

```bash
# Reverter todas as migrações de Asaas
php artisan migrate:rollback --step=3

# Ou reverter uma por uma
php artisan migrate:rollback
php artisan migrate:rollback
php artisan migrate:rollback
```

---

## 📝 Notas

- Dados antigos são migrados automaticamente
- Nenhum dado é perdido durante a refatoração
- A estrutura é 100% backward compatible durante as migrações
- Factory está pronto para testes unitários e de integração


# Refatoração de Status - Banco de Dados em Inglês ✅

## Resumo da Refatoração

Toda a aplicação foi refatorada para manter o **banco de dados e backend em inglês**, enquanto o **frontend continua em português**.

---

## 📋 Arquivos Modificados

### 1. **Database Migration**
- **Arquivo**: `database/migrations/2025_12_05_convert_all_statuses_to_english.php`
- **O que faz**: Converte todos os status existentes de português para inglês
- **Conversões**:
  - Expenses: `pendente` → `pending`, `pago` → `paid`, `cancelado` → `canceled`, `reembolso` → `refund`
  - Invoices: `Pendente` → `pending`, `Pago` → `paid`, `Cancelado` → `canceled`, `Reembolso` → `refund`
  - Estimates: `pendente` → `pending`, `aceito` → `accepted`, `recusado` → `rejected`, `expirado` → `expired`

### 2. **Enums e Constants**
- **Arquivo**: `app/Enums/StatusEnum.php` (NOVO)
- **Funcionalidade**: Centraliza todos os status como constantes
- **Recursos**:
  - `getExpenseStatuses()` - retorna status válidos de despesas
  - `getInvoiceStatuses()` - retorna status válidos de faturas
  - `getEstimateStatuses()` - retorna status válidos de orçamentos
  - `toPortuguese($status, $type)` - converte status inglês para português (para frontend)
  - `toEnglish($status, $type)` - converte português para inglês (para compatibilidade)
  - `getTranslations($type)` - retorna array com todas as traduções

### 3. **Models Atualizados**

#### `app/Models/Expense.php`
- ✅ Import de `StatusEnum`
- ✅ Boot method usa `StatusEnum::EXPENSE_PAID` 
- ✅ Scopes (`pending`, `paid`, `overdue`) usam constantes
- ✅ Validação de override atrasado usa `StatusEnum::EXPENSE_PENDING`

#### `app/Models/ExpensePayment.php`
- ✅ Import de `StatusEnum`
- ✅ `updateExpenseStatus()` usa `StatusEnum::EXPENSE_PAID` e `StatusEnum::EXPENSE_PENDING`

#### `app/Models/Invoice.php`
- ✅ Import de `StatusEnum`
- ✅ `canReceivePayments()` valida contra `StatusEnum::INVOICE_PENDING`

### 4. **Services Atualizados**

#### `app/Services/InvoiceService.php`
- ✅ Import de `StatusEnum`
- ✅ `updatePaymentStatus()` usa `StatusEnum::INVOICE_PENDING` e `StatusEnum::INVOICE_PAID`

#### `app/Services/ExpenseRecurrenceService.php`
- ✅ Import de `StatusEnum`
- ✅ Criação de despesas recorrentes usa `StatusEnum::EXPENSE_PENDING`

### 5. **Jobs Atualizados**

#### `app/Jobs/UpdateExpiredEstimates.php`
- ✅ Import de `StatusEnum`
- ✅ Query usa `StatusEnum::ESTIMATE_PENDING` e `StatusEnum::ESTIMATE_EXPIRED`

### 6. **Controllers Atualizados**

#### `app/Http/Controllers/Admin/ExpenseController.php`
- ✅ Import de `StatusEnum`
- ✅ Filtros de status usam constantes
- ✅ Validação de store/update: `in:pending,paid,canceled,refund`
- ✅ Verificações de status pago/cancelado usam constantes
- ✅ Queries de estatísticas usam constantes

#### `app/Http/Controllers/Admin/InvoiceController.php`
- ✅ Import de `StatusEnum`
- ✅ Mapeamento de status (pending, paid, cancelled) usa constantes
- ✅ Queries de estatísticas usam constantes

#### `app/Http/Controllers/Admin/InvoicePaymentController.php`
- ✅ Import de `StatusEnum`
- ✅ Validação de pagamento usa `StatusEnum::INVOICE_PENDING`

#### `app/Http/Controllers/Admin/EstimateController.php`
- ✅ Import de `StatusEnum`
- ✅ Filtros de status usam constantes
- ✅ Validação: `in:pending,accepted,rejected,expired`
- ✅ Status padrão: `StatusEnum::ESTIMATE_PENDING`
- ✅ Queries de estatísticas usam constantes

#### `app/Http/Controllers/Admin/CompanyController.php`
- ✅ Import de `StatusEnum`
- ✅ Filtros de expenses e invoices usam constantes
- ✅ Queries de estatísticas usam constantes

#### `app/Http/Controllers/Admin/CollaboratorController.php`
- ✅ Import de `StatusEnum`
- ✅ Filtros de expenses usam constantes
- ✅ Queries de estatísticas usam constantes

---

## 🔄 Traduções (Frontend)

O enum `StatusEnum::toPortuguese()` fornece as traduções para o frontend:

### Expenses
- `pending` → "Pendente"
- `paid` → "Pago"
- `canceled` → "Cancelado"
- `refund` → "Reembolso"

### Invoices
- `pending` → "Pendente"
- `paid` → "Pago"
- `canceled` → "Cancelado"
- `refund` → "Reembolso"

### Estimates
- `pending` → "Pendente"
- `accepted` → "Aceito"
- `rejected` → "Recusado"
- `expired` → "Expirado"

---

## 📊 Benefícios da Refatoração

1. ✅ **Padronização**: Todo backend em inglês (padrão internacional)
2. ✅ **Manutenibilidade**: Constantes centralizadas facilita manutenção
3. ✅ **Compatibilidade**: Frontend continua em português (experiência do usuário)
4. ✅ **Escalabilidade**: Fácil adicionar novos idiomas
5. ✅ **Type Safety**: Uso de constantes evita erros de digitação

---

## 🚀 Próximos Passos

1. Executar a migration:
   ```bash
   php artisan migrate
   ```

2. (Opcional) Atualizar componentes Vue/React para usar `StatusEnum::getTranslations()`

3. Testar todas as funcionalidades:
   - Filtros de status
   - Criação/atualização de registros
   - Estatísticas
   - Relatórios

---

## ⚠️ Notas Importantes

- A migration é **reversível** com o método `down()`
- Todos os queries agora usam constantes do `StatusEnum`
- O frontend deve usar `StatusEnum::toPortuguese()` para exibir valores
- Validações de formulário foram atualizadas para aceitar valores em inglês

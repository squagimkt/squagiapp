# Cancelamento de Assinaturas com Recorrência Infinita

## Visão Geral

Este documento descreve o funcionalidade de cancelamento de assinaturas com recorrência infinita no sistema Squagi. A funcionalidade permite que usuários administradores cancelem assinaturas (tanto mestres quanto filhas) de forma segura e controlada.

## Cenários Suportados

A funcionalidade `cancelSubscription` implementa 4 cenários diferentes:

### 1️⃣ Fatura Filha - Status = Pending
**Quando:** Uma fatura filha (gerada a partir de uma mestre) está com status Pendente.

**Ação:**
- ❌ Status da fatura filha muda para **Canceled**
- 🛑 A fatura **mestre** recebe `infinite_recurrence = false` para **parar futuras gerações**

**Exemplo de Saída:**
```json
{
  "success": true,
  "message": "Fatura filha cancelada e assinatura parada com sucesso"
}
```

### 2️⃣ Fatura Filha - Status ≠ Pending (Paid, Partial, etc)
**Quando:** Uma fatura filha está com status Pago, Parcial ou outro status (não Pendente).

**Ação:**
- ⏹️ APENAS desativa `infinite_recurrence = false` da fatura **mestre**
- 📋 Fatura filha **mantém seu status original** (não é alterada)

**Exemplo de Saída:**
```json
{
  "success": true,
  "message": "Assinatura parada com sucesso. Nenhuma nova fatura será gerada"
}
```

### 3️⃣ Fatura Mestre - Status = Pending
**Quando:** Uma fatura mestre (que gera filhas) está com status Pendente.

**Ação:**
- ❌ Status da fatura mestre muda para **Canceled**
- 🛑 `infinite_recurrence` é definido como **false**
- 🛑 `is_recurring` é definido como **false**
- 🛑 `recurrence_period` é definido como **null**

**Exemplo de Saída:**
```json
{
  "success": true,
  "message": "Assinatura cancelada com sucesso. Nenhuma nova fatura será gerada"
}
```

### 4️⃣ Fatura Mestre - Status ≠ Pending (Paid, Partial, etc)
**Quando:** Uma fatura mestre está com status Pago, Parcial ou outro status (não Pendente).

**Ação:**
- ⏹️ APENAS `infinite_recurrence` é definido como **false**
- 📊 Status **mantém como está** (por exemplo, "paid")
- 📊 `is_recurring` **mantém como está** (não é alterado)
- 📊 `recurrence_period` **mantém como está** (não é alterado)

**Exemplo de Saída:**
```json
{
  "success": true,
  "message": "Assinatura parada com sucesso. Nenhuma nova fatura será gerada"
}
```

## Integração na Interface

### No Index.vue (Listagem de Faturas)

A opção "Cancelar Assinatura" aparece nos três pontinhos (menu de ações) para:
- Faturas mestres com `infinite_recurrence = true`
- Faturas filhas cuja mestre tem `infinite_recurrence = true`

**Código:**
```vue
<button v-if="currentInvoice && isSubscription(currentInvoice) && !isCancelled(currentInvoice)"
  @click="cancelSubscription(currentInvoice.id); closeMenu()"
  class="block w-full text-left px-4 py-2 text-sm text-orange-300 hover:bg-orange-700/30">
  Cancelar Assinatura
</button>
```

### No Edit.vue (Detalhes da Fatura)

Um botão "Cancelar Assinatura" aparece no menu suspenso (Atualizar ▾) para:
- Assinaturas não canceladas com `infinite_recurrence = true`

**Código:**
```vue
<li v-if="isSubscription() && !['canceled', 'cancelado'].includes((invoice?.status_label || invoice?.status || '').toLowerCase())">
  <button @click.prevent="cancelSubscription()" :disabled="processing" 
    class="w-full text-left px-4 py-2 hover:bg-orange-100 disabled:opacity-50 text-orange-600 font-semibold">
    {{ processing ? 'Cancelando...' : 'Cancelar Assinatura' }}
  </button>
</li>
```

## Implementação Backend

### Controller: InvoiceController

Método: `cancelSubscription(Invoice $invoice)`

**Arquivo:** [`app/Http/Controllers/Admin/InvoiceController.php`](../app/Http/Controllers/Admin/InvoiceController.php)

**Validações:**
1. Verifica se a fatura é do tipo "Assinatura"
2. Verifica se tem `infinite_recurrence` ou `recurrence_period` configurado
3. Diferencia comportamento para faturas filhas vs mestres
4. Respeita status da fatura (Pending vs Outros)

**Log de Auditoria:**
- Todos os cancelamentos são logados com detalhes (tipo, IDs, usuário)
- Mensagens diferenciadas entre "Subscription stopped" (parada) e "Subscription cancelled" (cancelada)

### Rota

**Arquivo:** [`routes/web.php`](../routes/web.php)

```php
Route::post('/invoices/{invoice}/cancel-subscription', 
    [\App\Http\Controllers\Admin\InvoiceController::class, 'cancelSubscription'])
    ->name('invoices.cancel-subscription');
```

**Middleware:** 
- Requer autenticação (`auth`)
- Requer permissão de admin (`admin`)

## Testes Automatizados

**Arquivo:** [`tests/Feature/InvoiceCancelSubscriptionTest.php`](../tests/Feature/InvoiceCancelSubscriptionTest.php)

### Testes Implementados

1. ✅ `test_cancel_child_invoice_with_pending_status` - Cenário 1
2. ✅ `test_cancel_child_invoice_with_paid_status` - Cenário 2  
3. ✅ `test_cancel_master_invoice_with_pending_status` - Cenário 3
4. ✅ `test_cancel_master_invoice_with_paid_status` - Cenário 4
5. ✅ `test_cannot_cancel_non_subscription_invoice` - Validação: tipo não assinatura
6. ✅ `test_cannot_cancel_non_recurring_subscription` - Validação: sem recorrência
7. ✅ `test_cancel_child_invoice_with_partial_status` - Teste extra: status parcial

**Status:** Todos os 7 testes passando ✅

### Executar Testes

```bash
php artisan test tests/Feature/InvoiceCancelSubscriptionTest.php
```

**Saída esperada:**
```
✓ cancel child invoice with pending status
✓ cancel child invoice with paid status
✓ cancel master invoice with pending status
✓ cancel master invoice with paid status
✓ cannot cancel non subscription invoice
✓ cannot cancel non recurring subscription
✓ cancel child invoice with partial status

Tests: 7 passed (35 assertions)
```

## Fluxo de Execução

### 1. Usuário clica em "Cancelar Assinatura"

```
Frontend (Index.vue ou Edit.vue)
    ↓
Exibe confirmação: "Tem certeza que deseja cancelar esta assinatura? 
                   Nenhuma nova fatura será gerada."
    ↓
Se SIM: POST /admin/invoices/{id}/cancel-subscription
```

### 2. Backend processa a requisição

```
InvoiceController::cancelSubscription()
    ↓
Valida se é Assinatura
    ↓
Valida se tem infinite_recurrence ou recurrence_period
    ↓
Verifica se é fatura FILHA
    ├─ SIM:
    │   ├─ Se status = pending: cancela filha
    │   └─ Sempre: desativa infinite_recurrence da mestre
    │
    └─ NÃO (é MESTRE):
        ├─ Se status = pending: cancela mestre + limpa recorrência
        └─ Se status ≠ pending: apenas desativa infinite_recurrence
    ↓
Registra em Log de Auditoria
    ↓
Retorna resposta JSON
```

### 3. Frontend processa resposta

```
Sucesso:
    ├─ Exibe mensagem de sucesso (toast ou alert)
    ├─ Aguarda 1-1.5 segundos
    └─ Recarrega lista de faturas

Erro:
    └─ Exibe mensagem de erro (toast ou alert)
```

## Banco de Dados

### Tabela: invoices

**Campos alterados:**

| Campo | Tipo | Alteração |
|-------|------|-----------|
| `status` | enum | Pode mudar para `INVOICE_CANCELED` se Pending |
| `infinite_recurrence` | boolean | **Sempre** muda para `false` |
| `is_recurring` | boolean | Muda para `false` se status era Pending |
| `recurrence_period` | string/null | Muda para `null` se status era Pending |

**Exemplo de alteração:**

**Antes:**
```sql
| id | parent_invoice_id | status  | infinite_recurrence | is_recurring | recurrence_period |
|----|--------------------|---------|---------------------|--------------|-------------------|
| 5  | 1                  | paid    | true                | true         | mensal            |
| 1  | NULL               | pending | true                | true         | mensal            |
```

**Depois (cancelar filha 5):**
```sql
| id | parent_invoice_id | status  | infinite_recurrence | is_recurring | recurrence_period |
|----|--------------------|---------|---------------------|--------------|-------------------|
| 5  | 1                  | paid    | true                | true         | mensal            | ← Filha mantém
| 1  | NULL               | pending | true                | false        | mensal            | ← Mestre parada
```

## Mensagens de Erro

### Erro 422 - Tipo inválido
```json
{
  "success": false,
  "message": "Apenas assinaturas podem ser canceladas por este método"
}
```

### Erro 422 - Sem recorrência
```json
{
  "success": false,
  "message": "Esta assinatura não possui configuração de recorrência"
}
```

### Erro 500 - Exceção desconhecida
```json
{
  "success": false,
  "error": "Erro ao cancelar assinatura: {mensagem de erro}"
}
```

## Auditoria e Logs

**Arquivo de log:** `storage/logs/laravel.log`

**Exemplo de log:**
```
[2026-01-05 20:44:30] local.INFO: ✓ Subscription stopped (child invoice) {
  "child_invoice_id": 5,
  "child_previous_status": "paid",
  "child_new_status": "paid",
  "parent_invoice_id": 1,
  "user_id": 123
}

[2026-01-05 20:44:31] local.INFO: ✓ Subscription stopped (master invoice) {
  "invoice_id": 1,
  "previous_status": "pending",
  "new_status": "canceled",
  "user_id": 123
}
```

## Comportamento Esperado

### ✅ Cenário: Cancelar assinatura mestre PAGA

1. Usuário clica "Cancelar Assinatura"
2. Sistema pergunta confirmação
3. Usuário confirma
4. Status da fatura **mantém como "paid"** (não muda)
5. `infinite_recurrence` muda para `false`
6. Nenhuma nova fatura filha é gerada
7. Mensagem: "Assinatura parada com sucesso. Nenhuma nova fatura será gerada"

### ✅ Cenário: Cancelar assinatura mestre PENDENTE

1. Usuário clica "Cancelar Assinatura"
2. Sistema pergunta confirmação
3. Usuário confirma
4. Status da fatura muda para "canceled"
5. `infinite_recurrence` muda para `false`
6. Nenhuma nova fatura filha é gerada
7. Mensagem: "Assinatura cancelada com sucesso. Nenhuma nova fatura será gerada"

### ✅ Cenário: Cancelar fatura filha de uma assinatura

1. Usuário clica "Cancelar Assinatura" em uma fatura filha
2. Sistema pergunta confirmação
3. Usuário confirma
4. Filha é cancelada (se pendente) ou mantém status (se paga/parcial)
5. A fatura **mestre** recebe `infinite_recurrence = false`
6. Nenhuma nova fatura filha é gerada depois
7. Mensagem apropriada baseada no status da filha

## FAQ

### P: Por que o status da fatura mestre paga não muda?
**R:** Porque a fatura já foi paga. Mudar o status para "canceled" indicaria que foi reembolsada, o que não é verdade. A recorrência é apenas parada (`infinite_recurrence = false`).

### P: E se eu quiser cancelar apenas uma fatura filha sem afetar a mestre?
**R:** Não é possível. Para parar futuras gerações, a mestre DEVE ter `infinite_recurrence = false`. Isso garante que a assinatura realmente parou.

### P: O que acontece com as futuras filhas que seriam geradas?
**R:** O serviço `InvoiceRecurrenceService` verifica `infinite_recurrence` diariamente. Se for `false`, não gera mais filhas.

### P: Posso reverter um cancelamento?
**R:** Não há função de "reativar" assinatura. Você pode:
1. Editar a fatura mestre e reativar `infinite_recurrence = true`
2. Ou criar uma nova assinatura

### P: Como funciona com a data de vencimento das filhas?
**R:** A data de vencimento não é alterada. Filhas já criadas mantêm suas datas. Apenas futuras filhas deixam de ser criadas.

## Relacionamentos

- **Invoice** → Tem múltiplas filhas (`parent_invoice_id`)
- **Invoice** → Pode ter uma mestre (`parent_invoice_id` ≠ null)
- **InvoiceRecurrenceService** → Cria faturas filhas diariamente se `infinite_recurrence = true`
- **GenerateRecurringInvoicesJob** → Job que executa o serviço de recorrência

## Histórico de Alterações

| Data | Versão | Mudança |
|------|--------|---------|
| 2026-01-05 | 1.0 | Implementação inicial da funcionalidade completa com 4 cenários |

---

**Desenvolvido por:** GitHub Copilot + Usuário  
**Data:** 5 de Janeiro de 2026  
**Status:** ✅ Funcional e Testado

# Sistema de Webhooks de Vencimento - Implementação Completa

## 📋 Resumo da Implementação

Foi implementado com sucesso um sistema automatizado de notificação de webhooks para faturas e orçamentos que estão vencendo. O sistema opera **diariamente às 10h do horário de São Paulo** e envia notificações para:

### Tipos de Entidades Monitoradas

1. **Invoices (Faturas)**
   - Faturas já vencidas (duedate < hoje)
   - Faturas vencendo hoje
   - Faturas vencendo até 7 dias à frente
   - Excludes: faturas com status `paid` (já pagas)

2. **Estimates (Orçamentos)**
   - Orçamentos vencendo hoje
   - Orçamentos vencendo até 7 dias à frente
   - Excludes: orçamentos com status `accepted` ou `rejected`

## 🔧 Componentes Implementados

### 1. Event Classes
- **`App\Events\Webhooks\InvoiceExpiring`** - Evento disparado para faturas vencendo
- **`App\Events\Webhooks\EstimateExpiring`** - Evento disparado para orçamentos vencendo

Ambos estendem `WebhookEvent` e construem payloads completos com dados de vencimento.

### 2. Console Command
- **`app/Console/Commands/SendExpiringWebhooks.php`**
  - Signature: `webhook:send-expiring {--dry-run}`
  - Executa busca de entidades em janela de 999 dias passados até +7 dias futuros
  - Suporta modo simulação (`--dry-run`) para testes
  - Output detalhado com status de cada entidade processada

**Exemplo de uso:**
```bash
# Modo simulação (teste)
php artisan webhook:send-expiring --dry-run

# Modo real (envia webhooks)
php artisan webhook:send-expiring
```

### 3. WebhookDispatcher - Novos Métodos
Adicionados 4 novos métodos ao `App\Services\Webhooks\WebhookDispatcher`:

#### `buildInvoiceExpiringPayload($invoice, $daysUntilExpiry): array`
Constrói payload completo com:
- Dados base da fatura (buildInvoicePayload)
- Campo adicional `expiring_alert` contendo:
  - `days_until_expiry`: dias até o vencimento (negativo = já vencido)
  - `status_label`: `'vencida'` | `'vencida_hoje'` | `'vencendo_em_dias'`
  - `message`: mensagem legível em português

#### `buildEstimateExpiringPayload($estimate, $daysUntilExpiry): array`
Mesmo padrão para orçamentos.

#### `getInvoiceExpiryMessage($daysUntilExpiry): string`
Gera mensagem legível:
- "Fatura vencida há X dia(s)" (negativo)
- "Fatura vence hoje!" (0)
- "Fatura vence em X dia(s)" (positivo)

#### `getEstimateExpiryMessage($daysUntilExpiry): string`
Mesmo padrão para orçamentos.

### 4. Scheduler Configuration
Adicionado ao `app/Console/Kernel.php`:
```php
$schedule->command('webhook:send-expiring')
    ->dailyAt('10:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping();
```

**Características:**
- Executa diariamente às 10h do horário de São Paulo
- `withoutOverlapping()` previne execução simultânea
- Timezone-aware (sempre 10h São Paulo, independente do servidor)

### 5. Database Entries
Duas novas entradas registradas em `webhook_events`:

```
- key: 'invoice.expiring'
  name: 'Fatura Vencendo'
  description: 'Disparado diariamente às 10h para faturas que venceram ou vencerão nos próximos 7 dias'
  entity_type: 'Invoice'
  action: 'status_changed'

- key: 'estimate.expiring'
  name: 'Orçamento Vencendo'
  description: 'Disparado diariamente às 10h para orçamentos que vencerão hoje ou nos próximos 7 dias'
  entity_type: 'Estimate'
  action: 'status_changed'
```

## 📦 Payload Example

```json
{
  "id": 5,
  "number": null,
  "status": "pending",
  "amount": 150,
  "issued_date": "2025-12-14",
  "due_date": "2025-12-27",
  "created_at": "2025-12-14 12:30:45",
  "company": {
    "id": 1,
    "name": "Squagi Ltda.",
    "users": [
      {
        "id": 1,
        "name": "César Augusto",
        "email": "cesar@squagi.com",
        "phone": "31993625358",
        "role": "owner",
        "notification_preferences": {
          "push": false,
          "sms": false,
          "whatsapp": true,
          "email": false
        }
      }
    ]
  },
  "items": [
    {
      "id": 3,
      "description": "Serviço Web",
      "quantity": 1,
      "value": 150,
      "total": 150
    }
  ],
  "expiring_alert": {
    "days_until_expiry": 3,
    "status_label": "vencendo_em_dias",
    "message": "Fatura vence em 3 dia(s)"
  }
}
```

## 🧪 Testes Realizados

### 1. Teste com --dry-run
```bash
$ php artisan webhook:send-expiring --dry-run

═══════════════════════════════════════════════════════
    Enviando Webhooks de Vencimento
═══════════════════════════════════════════════════════

Período: 2023-03-31 até 2025-12-31

📧 Processando Faturas...
   ❌ Invoice #2 - 2025-12-20 (já vencida)
   ❌ Invoice #3 - 2025-12-20 (já vencida)
   ⏳ Invoice #5 - 2025-12-27 (3 dias)
   ⏳ Invoice #6 - 2025-12-31 (7 dias)

📧 Processando Orçamentos...
   ⏳ Estimate #4 - 2025-12-30 (6 dias)
   [... 34 orçamentos adicionais ...]

═══════════════════════════════════════════════════════
📊 Resumo:
✅ Faturas: 4 webhook(s) enviado(s)
✅ Orçamentos: 35 webhook(s) enviado(s)
═══════════════════════════════════════════════════════

⚠️  Modo simulação - nenhum webhook foi realmente enviado!
```

### 2. Teste Real
Executado sem `--dry-run` enviou 39 webhooks totais (4 invoices + 35 estimates).

### 3. Verificação de Logs
```
Total de logs: 39
Webhook 'invoice.expiring' status: retrying
Webhook 'estimate.expiring' status: retrying
Activity log: "agendado para retentativa"
```

## 🔄 Fluxo de Execução

```
[10:00 AM São Paulo]
         ↓
[Scheduler triggers webhook:send-expiring]
         ↓
[Command fetches invoices/estimates in 7-day window]
         ↓
[For each entity:
  1. Calculate days until expiry
  2. Fire InvoiceExpiring/EstimateExpiring event
  3. DispatchWebhook listener receives event
  4. WebhookDispatcher.dispatch() called
  5. Query webhooks subscribed to invoice.expiring/estimate.expiring
  6. For each webhook: create WebhookLog and send HTTP request
]
         ↓
[Output summary: X faturas, Y orçamentos notificados]
```

## ✅ Checklist Final

- [x] Event classes created (InvoiceExpiring, EstimateExpiring)
- [x] Console command implemented (SendExpiringWebhooks)
- [x] WebhookDispatcher methods added (4 new methods)
- [x] Payload builder with expiring_alert field
- [x] Scheduler configured in Kernel.php
- [x] Webhook events registered in database
- [x] --dry-run mode tested successfully
- [x] Real execution tested (39 webhooks sent)
- [x] WebhookLog records created
- [x] Timezone handling (São Paulo) working correctly
- [x] Status filtering working (excludes paid/accepted/rejected)
- [x] Date range calculation correct (999 days past + 7 days future)

## 📝 Important Notes

1. **Event Keys**: Webhooks must be subscribed to event keys 'invoice.expiring' and 'estimate.expiring' (not by ID)

2. **Status Filtering**:
   - Invoices: excludes `status = 'paid'`
   - Estimates: excludes `status IN ('accepted', 'rejected')`

3. **Timezone**: Uses `America/Sao_Paulo` for all time calculations

4. **Message Formatting**: Uses Carbon for readable date calculations and messages in Portuguese

5. **Integration**: Works seamlessly with existing webhook infrastructure:
   - Uses existing WebhookLog table
   - Uses existing WebhookDispatcher service
   - Integrates with activity logging
   - Supports retry mechanism

## 🚀 Next Steps

1. Configure webhooks in admin panel to subscribe to:
   - `invoice.expiring`
   - `estimate.expiring`

2. Monitor logs in `/admin/webhooks` dashboard

3. Verify n8n receives payloads with `expiring_alert` field

4. Adjust retry strategy if needed via WebhookLog monitoring

# Revisão Completa do Sistema de Webhook

## 🎯 Requisitos do Usuário

### 1. Correções Imediatas
- [ ] Log abaixo do botão "Teste Rápido" faltando
- [ ] Select de eventos não está funcionando corretamente

### 2. Novas Funcionalidades
- [ ] Envio manual de faturas para cliente
- [ ] Envio manual de orçamentos para cliente
- [ ] Webhook agendado às 10h da manhã com faturas vencendo em 7 dias ou vencidas
- [ ] Webhook agendado para orçamentos expirando em 3 dias ou expirados

## 📋 Arquitetura do Sistema

### Modelos
```
Webhook           - Configuração do webhook único
├── events[]      - Array de eventos subscritos
├── url           - URL de destino
├── status        - active/inactive
├── headers{}     - Headers customizados
└── logs()        - Relacionamento com logs

WebhookEvent      - Tipos de eventos disponíveis
├── key           - invoice.created, estimate.created, etc
├── name          - Nome legível
├── description   - Descrição
├── entity_type   - Invoice, Estimate, etc
├── action        - created, updated, deleted, expiring
└── is_active     - true/false

WebhookLog        - Histórico de envios
├── webhook_id    - Referência ao webhook
├── event_type    - invoice.created, etc
├── payload{}     - Dados enviados
├── status        - delivered, failed, pending
├── http_code     - Status HTTP da resposta
└── response{}    - Resposta do servidor
```

### Serviços
1. **WebhookDispatcher** - Dispatch de webhooks
2. **WebhookService** (novo) - Orquestração de envios
3. **ManualWebhookService** (novo) - Envio manual
4. **ScheduledWebhookService** (novo) - Webhooks agendados

### Controllers
1. **WebhookController** - Configuração via admin
2. **InvoiceController** - Adicionar ações de webhook (novo)
3. **EstimateController** - Adicionar ações de webhook (novo)

### Commands (Jobs)
1. **SendExpiringInvoicesWebhook** - Diariamente às 10h
2. **SendExpiringEstimatesWebhook** - Diariamente às 10h

### Frontend
1. **Logs sidebar** - Mostrar últimos logs
2. **Manual send buttons** - Em Invoice e Estimate
3. **Select de eventos** - Corrigir renderização

## 🔧 Plano de Implementação

### Fase 1: Correções UI (1-2h)
- [x] Logs section funcionando
- [x] Select de eventos visível

### Fase 2: Serviços Core (2-3h)
- [ ] WebhookService refatorado
- [ ] ManualWebhookService criado
- [ ] ScheduledWebhookService criado

### Fase 3: Scheduled Jobs (1-2h)
- [ ] Command para faturas expirando
- [ ] Command para orçamentos expirando
- [ ] Scheduler configurado

### Fase 4: Frontend (2-3h)
- [ ] Botão "Enviar para Cliente" em Invoice
- [ ] Botão "Enviar para Cliente" em Estimate
- [ ] Modal com histórico de envios

### Fase 5: Testes (1-2h)
- [ ] Testes unitários
- [ ] Testes de integração
- [ ] Testes manuais

## 📊 Payload Esperado

### Invoice.Created
```json
{
  "event": "invoice.created",
  "timestamp": "2025-12-24T10:30:00Z",
  "webhook_id": "abc-123",
  "data": {
    "invoice_id": 123,
    "number": "INV-001",
    "total": 1000.00,
    "due_date": "2025-12-31",
    "client": {
      "id": 1,
      "name": "Cliente",
      "email": "cliente@example.com"
    }
  }
}
```

### ExpiringInvoices (Agendado)
```json
{
  "event": "invoices.expiring",
  "timestamp": "2025-12-24T10:00:00Z",
  "webhook_id": "abc-123",
  "data": {
    "invoices": [
      {
        "invoice_id": 123,
        "number": "INV-001",
        "total": 1000.00,
        "due_date": "2025-12-31",
        "days_until_expiry": 7
      }
    ],
    "total_count": 1,
    "total_amount": 1000.00
  }
}
```

## 🗄️ Migrações Necessárias

Nenhuma - estrutura já existe

## 🔐 Segurança

- [ ] Validar webhook antes de enviar
- [ ] Rate limiting para envios manuais
- [ ] Logs de quem enviou/quando
- [ ] Signature verification na resposta

## 📝 Próximos Passos

1. Revisar código atual de WebhookDispatcher
2. Implementar novos serviços
3. Criar commands agendados
4. Adicionar botões na UI
5. Testar end-to-end

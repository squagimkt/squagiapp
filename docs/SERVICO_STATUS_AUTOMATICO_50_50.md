# Atualização de Status do Serviço quando Fatura 50/50 é Paga

## 📋 Resumo da Implementação

Quando uma fatura do tipo **50/50** (mestre) é paga, o status do serviço vinculado é automaticamente atualizado para **"pending"** em ambas as tabelas (`services` e `service_logos`).

Essa funcionalidade funciona para:
- ✅ Pagamentos registrados manualmente via formulário
- ✅ Pagamentos via webhook **Asaas**
- ✅ Pagamentos via webhook **Mercado Pago**

## 🔄 Fluxo de Funcionamento

```
┌─────────────────────────────────────────────────────────┐
│ Pagamento registrado (manual, Asaas ou Mercado Pago)   │
└──────────────────┬──────────────────────────────────────┘
                   │
                   ▼
        ┌──────────────────────┐
        │ InvoiceService::     │
        │ recordPayment()      │
        └──────────┬───────────┘
                   │
                   ▼
       ┌──────────────────────────┐
       │ updateInvoiceStatus()    │
       │ (atualiza status fatura) │
       └──────────┬───────────────┘
                   │
                   ▼
        ┌──────────────────────┐
        │ Dispara evento       │
        │ InvoicePaid          │
        └──────────┬───────────┘
                   │
                   ▼
  ┌────────────────────────────────────┐
  │ UpdateServiceStatusWhenInvoicePaid │ ← Novo Listener
  │ (processa fatura paga)             │
  └──────────┬─────────────────────────┘
             │
             ▼
  ┌─────────────────────────────────────────┐
  │ Verifica:                               │
  │ • É fatura tipo 50/50?                  │
  │ • É fatura mestre (não é filha)?        │
  │ • Tem serviço vinculado (service_id)?   │
  └──────────┬────────────────────────────┘
             │
             ▼ SIM para todas as condições
  ┌────────────────────────────────┐
  │ Atualiza status do serviço:    │
  │ • Service status → "pending"   │
  │ • ServiceLogo status → "pending"│
  └────────────────────────────────┘
```

## 📁 Arquivos Modificados/Criados

### 1. **Novo Listener** (criado)
```
app/Listeners/UpdateServiceStatusWhenInvoicePaid.php
```

**Responsabilidades:**
- Ouve o evento `InvoicePaid`
- Verifica se a fatura é 50/50 e mestre
- Atualiza o status do serviço vinculado para "pending"
- Atualiza o status do `ServiceLogo` também
- Registra logs de atividade

### 2. **EventServiceProvider** (modificado)
```
app/Providers/EventServiceProvider.php
```

**Alteração:**
- Adicionado o novo listener à lista de listeners do evento `InvoicePaid`

```php
protected $listen = [
    InvoicePaid::class => [
        ConvertLeadToCustomerListener::class,
        \App\Listeners\GenerateNextRecurringInvoice::class,
        \App\Listeners\LogInvoicePaidActivity::class,
        \App\Listeners\UpdateServiceStatusWhenInvoicePaid::class, // ← Novo
    ],
];
```

## 🧪 Testes Realizados

Foram criados testes para validar a implementação:

```bash
# Teste básico
php tests/test_service_status_update_on_invoice_paid.php

# Teste com mudança de status simulando caso real
php tests/test_service_status_50_50_update.php
```

**Resultado:** ✅ Ambos os testes passaram com sucesso!

## 📝 Exemplos de Cenários

### Cenário 1: Pagamento Manual
1. Criar serviço com status `in_progress`
2. Criar fatura 50/50 vinculada ao serviço
3. Registrar pagamento manualmente
4. ✅ Status do serviço muda para `pending` automaticamente

### Cenário 2: Webhook Asaas
1. Criar serviço com status `accepted`
2. Criar fatura 50/50 vinculada ao serviço
3. Asaas envia webhook com status `RECEIVED` (pago)
4. ✅ Status do serviço muda para `pending` automaticamente

### Cenário 3: Webhook Mercado Pago
1. Criar serviço com status `in_progress`
2. Criar fatura 50/50 vinculada ao serviço
3. Mercado Pago envia webhook com status `approved` (pago)
4. ✅ Status do serviço muda para `pending` automaticamente

## 🔍 Validações Implementadas

O listener valida:

```php
// Verificar se é uma fatura 50/50 mestre (não é filha)
if ($invoice->type !== '50/50' || $invoice->parent_invoice_id !== null) {
    return;
}

// Verificar se tem um serviço vinculado
if (!$invoice->service_id) {
    return;
}

// Buscar o serviço
$service = Service::find($invoice->service_id);
if (!$service) {
    return;
}

// Atualizar status para "pending"
$service->update(['status' => 'pending']);

// Atualizar service_logo também, se existir
if ($service->logoDetails) {
    $service->logoDetails()->update(['status' => 'pending']);
}
```

## 📊 Activity Log

Cada atualização é registrada com:
- ID do serviço
- ID da fatura que causou a mudança
- Número da fatura
- Status anterior
- Novo status
- Motivo da mudança (`invoice_50_50_paid`)

## 🚀 Como Funciona para Diferentes Métodos de Pagamento

### Pagamento Manual
- Usuário acessa formulário de pagamento
- Registra pagamento manualmente
- `InvoicePaymentController::store()` cria `InvoicePayment`
- `SendInvoicePaymentWebhook` listener processa em background
- Dispara `InvoicePaid` quando fatura fica paga
- ✅ Nosso listener executa

### Webhook Asaas/Mercado Pago
- Webhook entra em `InvoiceAsaasController::webhook()` ou `InvoiceMercadopagoController::webhook()`
- Chama `InvoiceService::recordPayment()`
- Que por sua vez dispara `InvoicePaid` quando fatura fica paga
- ✅ Nosso listener executa

## 📈 Logs Esperados

Quando tudo funciona corretamente, você verá nos logs:

```log
[INFO] Status do serviço atualizado para "pending" - Fatura 50/50 paga
service_id: 123
invoice_id: 456
invoice_number: #2024-001
old_status: in_progress
new_status: pending
trigger: invoice_50_50_paid
```

## ✅ Checklist de Verificação

- [x] Listener criado: `UpdateServiceStatusWhenInvoicePaid`
- [x] Listener registrado no `EventServiceProvider`
- [x] Valida que é fatura 50/50 mestre
- [x] Atualiza `services.status`
- [x] Atualiza `service_logos.status`
- [x] Registra activity logs
- [x] Funciona com pagamento manual
- [x] Funciona com webhook Asaas
- [x] Funciona com webhook Mercado Pago
- [x] Testes realizados e passando
- [x] Logs apropriados adicionados

## 🔗 Relacionamentos Envolvidos

```
Invoice (50/50 mestre)
  ├── service_id → Service
  │     ├── Service.status (atualizado para "pending")
  │     └── ServiceLogo (hasOne)
  │           └── ServiceLogo.status (atualizado para "pending")
  └── payments (InvoicePayment)
        └── RecordPayment → InvoiceService::recordPayment()
              └── updateInvoiceStatus()
                    └── Dispara InvoicePaid
```

## 🐛 Troubleshooting

Se o status não estiver sendo atualizado:

1. **Verificar logs:**
   ```bash
   tail -f storage/logs/laravel.log | grep 'Status do serviço'
   ```

2. **Verificar fatura:**
   - É tipo 50/50?
   - É uma fatura mestre (parent_invoice_id é NULL)?
   - Tem um service_id vinculado?

3. **Verificar serviço:**
   - Existe na tabela `services`?
   - Tem um `logoDetails` na tabela `service_logos`?

4. **Verificar evento:**
   - O evento `InvoicePaid` está sendo disparado?
   - O listener está registrado no `EventServiceProvider`?

## 📞 Suporte

Para mais informações sobre o fluxo de pagamento, consulte:
- `app/Services/InvoiceService.php`
- `app/Http/Controllers/Admin/InvoiceAsaasController.php`
- `app/Http/Controllers/Admin/InvoiceMercadopagoController.php`

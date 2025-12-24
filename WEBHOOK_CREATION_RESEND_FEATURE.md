# Webhooks - Opções de Criação e Reenvio

## 🎯 Funcionalidades Implementadas

### 1. Opção de Webhook ao Criar Fatura/Orçamento

Ao criar uma fatura ou orçamento, agora há uma **opção para decidir se envia webhook** ou não.

**Campo adicionado:**
- `send_webhook` (boolean, padrão: true)

**Comportamento:**
- Se `send_webhook = true` (padrão): envia webhook de criação normalmente
- Se `send_webhook = false`: NÃO envia webhook de criação

**Casos de uso:**
- Criar orçamento/fatura sem notificar o cliente
- Usar webhooks apenas para operações específicas
- Evitar envios duplicados em casos especiais

### 2. Reenviar Webhook Manualmente

Agora é possível **reenviar o webhook de uma fatura/orçamento já criado**.

**Endpoints adicionados:**
- `POST /admin/invoices/{invoice}/resend-webhook` (nome da rota: `invoices.resend-webhook`)
- `POST /admin/estimates/{estimate}/resend-webhook` (nome da rota: `estimates.resend-webhook`)

**Resposta esperada:**
```json
{
  "success": true,
  "message": "Webhook reenviado com sucesso"
}
```

**Casos de uso:**
- Fatura criada sem webhook, agora quer enviar
- Webhook falhou na primeira tentativa, reenviar manualmente
- Cliente perdeu a notificação, reenviar webhook
- Reprocessar webhook com dados atualizados

## 📝 Implementação Técnica

### Mudanças no InvoiceController

**Método `store()`:**
```php
// Adicionado na validação
'send_webhook' => 'nullable|boolean',

// Condição ao disparar evento
if ($data['send_webhook'] ?? true) {
    $invoice->load('items');
    event(new \App\Events\Webhooks\InvoiceCreated($invoice));
}
```

**Novo método `resendWebhook()`:**
```php
public function resendWebhook(Invoice $invoice)
{
    // Carrrega items e dispara evento de criação
    $invoice->load('items');
    event(new \App\Events\Webhooks\InvoiceCreated($invoice));
    return response()->json(['success' => true, 'message' => 'Webhook reenviado com sucesso']);
}
```

### Mudanças no EstimateController

**Método `store()`:**
- Mesmo padrão que Invoice
- Usa `estimateItems` em vez de `items`

**Novo método `resendWebhook()`:**
- Mesmo padrão que Invoice

### Rotas Adicionadas

```php
Route::post('/invoices/{invoice}/resend-webhook', [\App\Http\Controllers\Admin\InvoiceController::class, 'resendWebhook'])->name('invoices.resend-webhook');
Route::post('/estimates/{estimate}/resend-webhook', [\App\Http\Controllers\Admin\EstimateController::class, 'resendWebhook'])->name('estimates.resend-webhook');
```

## 🔌 Exemplo de Uso no Frontend

### Ao Criar Fatura (com opção de webhook)

```javascript
// Sem enviar webhook
const response = await fetch('/admin/invoices', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    company_id: 1,
    due_date: '2025-12-31',
    items: [...],
    send_webhook: false  // ← NÃO envia webhook
  })
});

// Enviando webhook (padrão)
const response = await fetch('/admin/invoices', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    company_id: 1,
    due_date: '2025-12-31',
    items: [...],
    send_webhook: true   // ← Envia webhook
  })
});
```

### Reenviar Webhook Manualmente

```javascript
// Reenviar webhook de uma fatura existente
const response = await fetch('/admin/invoices/123/resend-webhook', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' }
});

const data = await response.json();
if (data.success) {
  console.log('Webhook reenviado com sucesso!');
} else {
  console.error('Erro ao reenviar:', data.error);
}
```

## 🎨 Sugestões de UI

### Na Tela de Criação

Adicionar um **checkbox** no formulário:
```
☐ Enviar webhook de criação
```

Descrição: "Se marcado, notificará via webhook que a fatura/orçamento foi criado."

### Na Tela de Visualização

Adicionar um **botão** com ação:
```
[↻ Reenviar Webhook]
```

Posicionamento: Na seção de ações/detalhes

Comportamento ao clicar:
1. Mostrar loading
2. Enviar POST para `/invoices/{id}/resend-webhook`
3. Mostrar toast com resultado (sucesso/erro)

## ✅ Checklist de Implementação

- [x] Campo `send_webhook` adicionado à validação em InvoiceController
- [x] Campo `send_webhook` adicionado à validação em EstimateController
- [x] Dispatch condicional de evento em InvoiceController::store()
- [x] Dispatch condicional de evento em EstimateController::store()
- [x] Método `resendWebhook()` criado em InvoiceController
- [x] Método `resendWebhook()` criado em EstimateController
- [x] Rotas adicionadas em web.php
- [x] Documentação criada

## 🚀 Próximos Passos

1. Atualizar formulário de criação para exibir checkbox `send_webhook`
2. Adicionar botão "Reenviar Webhook" na tela de visualização
3. Testar com webhooks reais (n8n ou webhook.site)
4. Adicionar toast notifications para feedback visual
5. Considerar adicionar histórico de reenvios nos logs

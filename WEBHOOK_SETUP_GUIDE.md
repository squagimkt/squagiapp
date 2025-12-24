# 🚀 Guia de Setup - Sistema de Webhooks

## ⚡ Instalação Rápida

### 1. Executar Migrations
```bash
php artisan migrate
```

Isso irá criar:
- `webhooks` table
- `webhook_logs` table
- `webhook_events` table

### 2. Semear Eventos Padrão
```bash
php artisan webhooks:seed-events
```

Isso insere 12 eventos pré-configurados:
- 4 eventos de Fatura
- 5 eventos de Orçamento
- 3 eventos de Pagamento

### 3. Configurar Schedule para Retry
Editar `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // ... existing schedules ...
    
    // Retentar webhooks pendentes a cada minuto
    $schedule->command('webhooks:retry')->everyMinute();
}
```

### 4. Registrar Provider (se necessário)
Já está em `config/app.php` via:
```php
'providers' => [
    // ...
    App\Providers\EventServiceProvider::class,
]
```

## ✅ Verificação

### Testar Estrutura
```php
// Artisan Tinker
php artisan tinker

// Verificar webhooks foram criados
>>> App\Models\WebhookEvent::count()
=> 12

// Listar eventos
>>> App\Models\WebhookEvent::all()->pluck('key', 'name')
=> [...]
```

### Teste Manual
```bash
# Criar webhook de teste
curl -X POST http://localhost:8000/admin/webhooks \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test Webhook",
    "url": "https://webhook.site/unique-id",
    "events": ["invoice.created"],
    "max_retries": 3
  }'
```

## 🎯 Casos de Uso

### Case 1: Fatura Criada → n8n
```php
// Em InvoiceController::store()
$invoice = Invoice::create($data);
// Webhook disparado automaticamente via trait!
event(new InvoiceCreated($invoice));
```

### Case 2: Pagamento Recebido → Email
```php
// Em PaymentController
$payment = Payment::create($data);
$payment->dispatchPaymentReceivedEvent();

// n8n recebe:
// {
//   "event": "payment.received",
//   "data": {
//     "id": 1,
//     "amount": 1500,
//     "payable_type": "Invoice",
//     "related_data": { /* fatura completa */ }
//   }
// }
```

### Case 3: Orçamento Aceito → CRM
```php
$estimate = Estimate::find(1);
$estimate->update(['status' => 'accepted']);

// Automaticamente dispara InvoiceUpdated
// n8n pode criar contato no CRM
```

## 📊 Monitoramento

### Dashboard Webhook
```
Admin > Webhooks
├─ Listar todos
├─ Ver detalhes de cada um
├─ Histórico de logs
├─ Taxa de sucesso
└─ Opções: editar, testar, regenerar secret, reativar
```

### Ver Logs Programaticamente
```php
$webhook = App\Models\Webhook::first();

// Últimos 50 logs
$logs = $webhook->logs()->latest()->limit(50)->get();

foreach ($logs as $log) {
    echo "{$log->event}: {$log->status}";
    if ($log->error) echo " ({$log->error})";
}

// Estatísticas
$stats = $webhook->getDeliveryStats();
echo "Taxa de sucesso: {$stats['success_rate']}%";
```

## 🔐 Segurança em n8n

### Validar Assinatura (JavaScript)
```javascript
const crypto = require('crypto');

// Pegar header
const signature = $request.headers['x-webhook-signature']; // 'sha256=...'
const webhookSecret = $env.WEBHOOK_SECRET; // Guardar em secrets

// Pegar payload
const payload = JSON.stringify($request.body);

// Validar
const expected = 'sha256=' + 
  crypto
    .createHmac('sha256', webhookSecret)
    .update(payload)
    .digest('hex');

if (!crypto.timingSafeEqual(signature, expected)) {
  throw new Error('Invalid webhook signature');
}

// Sucesso - continuar com processamento
return { valid: true, data: $request.body };
```

### Validar Assinatura (Python)
```python
import hmac
import hashlib

signature = request.headers.get('X-Webhook-Signature', '')
secret = os.getenv('WEBHOOK_SECRET')
payload = request.get_data()

# Esperado: sha256=...
expected = 'sha256=' + hmac.new(
    secret.encode(),
    payload,
    hashlib.sha256
).hexdigest()

if not hmac.compare_digest(signature, expected):
    return {'error': 'Invalid signature'}, 401

# Continuar com processamento
```

## 🐛 Troubleshooting

### Problema: Webhook não está enviando

**Checklist:**
- [ ] Webhook status é 'active'?
  ```php
  App\Models\Webhook::where('status', 'active')->count()
  ```
- [ ] URL está correta?
  ```bash
  curl -X POST https://sua-url.com/webhook -d '{"test": true}'
  ```
- [ ] Eventos estão selecionados?
  ```php
  $webhook->events // Array de chaves
  ```
- [ ] Testar manualmente:
  ```bash
  POST /admin/webhooks/{id}/test
  ```

### Problema: Webhook desabilitado após falhas

**Solução:**
```bash
# Reativar webhook
POST /admin/webhooks/{id}/reactivate

# Ou programaticamente:
$webhook = App\Models\Webhook::find(1);
$webhook->reactivate();
```

### Problema: Validação de assinatura falhando

**Debug:**
```php
// Em n8n, logar headers e body
console.log('Headers:', $request.headers);
console.log('Body:', $request.body);

// Espera receber header: x-webhook-signature
// Formato: sha256=<hash>

// Validar signature
const sig = $request.headers['x-webhook-signature'];
const expected = crypto
  .createHmac('sha256', secret)
  .update(JSON.stringify($request.body))
  .digest('hex');
```

## 📱 Endpoints Disponíveis

| Método | Rota | Ação |
|--------|------|------|
| GET | `/admin/webhooks` | Listar webhooks |
| POST | `/admin/webhooks` | Criar webhook |
| GET | `/admin/webhooks/{id}` | Ver detalhes |
| PATCH | `/admin/webhooks/{id}` | Atualizar |
| DELETE | `/admin/webhooks/{id}` | Deletar |
| POST | `/admin/webhooks/{id}/test` | Enviar teste |
| POST | `/admin/webhooks/{id}/regenerate-secret` | Novo secret |
| POST | `/admin/webhooks/{id}/reactivate` | Reativar |
| GET | `/admin/webhooks/{id}/logs` | Ver logs |
| POST | `/admin/webhooks/logs/{id}/retry` | Retentar log |

## 🎓 Exemplo Completo n8n

### Workflow: Fatura Criada → Enviar Email

**Trigger:**
- Type: Webhook
- URL: https://seu-n8n.com/webhook/fatura

**Nodes:**
1. Webhook (trigger)
2. Validar Assinatura (se necessário)
3. Set (extract invoice data)
4. Send Email
   - To: lead.email (de $request.body.data.company.email)
   - Subject: "Nova Fatura: {{invoice.number}}"
   - Body: Usar template HTML

**Configuration:**
```javascript
// Node: Webhook
Method: POST
Authentication: None (validar signature no próprio webhook)

// Node: Set
invoice = $request.body.data
company = invoice.company

// Node: Email
Subject: `Nova Fatura: ${invoice.number}`
To: company.email
```

## 📈 Monitoramento em Produção

### Criar Dashboard
```php
// Em controller
$stats = [
    'total_webhooks' => Webhook::count(),
    'active_webhooks' => Webhook::where('status', 'active')->count(),
    'failed_webhooks' => Webhook::where('status', 'disabled')->count(),
    'total_deliveries' => WebhookLog::count(),
    'successful' => WebhookLog::where('status', 'delivered')->count(),
    'failed' => WebhookLog::where('status', 'failed')->count(),
    'pending_retries' => WebhookLog::pending()->count(),
];

return Inertia::render('admin/webhooks/Dashboard', ['stats' => $stats]);
```

### Alertas
```php
// Se muitos webhooks desabilitados
if (Webhook::where('status', 'disabled')->count() > 3) {
    // Enviar alerta ao admin
    Mail::send('emails.webhook-alert', [], 
        fn($m) => $m->to(config('mail.from.address')));
}
```

---

**Pronto para Produção! ✅**

Qualquer dúvida? Checar `WEBHOOK_SYSTEM_DOCUMENTATION.md`

# Configuração do Webhook Asaas

## Visão Geral

O webhook Asaas permite que a plataforma receba atualizações automáticas de status de pagamento diretamente do serviço Asaas. Quando um pagamento é confirmado, recusado ou alterado, o Asaas envia uma notificação para atualizar automaticamente o status da fatura.

## Configuração do Webhook na Asaas

### 1. Acesse o Dashboard Asaas

1. Faça login em https://app.asaas.com
2. Vá para **Configurações** → **Webhooks** (ou **Settings** → **Webhooks**)
3. Clique em **Adicionar Webhook** ou **Add Webhook**

### 2. Configure a URL do Webhook

**URL Webhook:**
```
https://seu-dominio.com/webhooks/asaas
```

**Método:** POST

**Eventos para ativar:**
- ✅ Pagamento recebido (Payment received)
- ✅ Pagamento confirmado (Payment confirmed)
- ✅ Pagamento vencido (Payment overdue)
- ✅ Pagamento cancelado (Payment cancelled)
- ✅ Pagamento reembolsado (Payment refunded)

### 3. Chave Secreta (Webhook Secret)

Ao criar o webhook, Asaas gera uma chave secreta. Adicione-a no seu arquivo `.env`:

```env
ASAAS_WEBHOOK_SECRET=sua_chave_secreta_aqui
```

## Variáveis de Ambiente

```env
# Configuração do Asaas
ASAAS_API_KEY=sua_chave_api
ASAAS_BASE_URL=https://api.asaas.com/v3
ASAAS_VERIFY=true
ASAAS_WEBHOOK_SECRET=sua_chave_webhook_secreta
```

## Estrutura do Payload

Quando Asaas envia uma notificação, ele segue esta estrutura:

```json
{
  "event": "payment_status_changed",
  "id": "evt_1234567890",
  "payment": {
    "id": "pay_1234567890",
    "status": "RECEIVED",
    "value": 100.00,
    "description": "Fatura #123",
    "invoiceUrl": "https://asaas.com/invoice/...",
    "creditDate": "2024-11-12",
    "confirmedDate": "2024-11-12T10:30:00",
    "originalDueDate": "2024-11-15",
    "dueDate": "2024-11-15",
    "originalValue": 100.00,
    "interestValue": 0.00,
    "originalInterestValue": 0.00
  }
}
```

## Fluxo de Processamento

### 1. Recebimento do Webhook
```
┌─────────────────┐
│  Asaas Servidor │
└────────┬────────┘
         │ POST /webhooks/asaas
         ▼
┌──────────────────────────────────┐
│ InvoiceAsaasController::webhook   │
└────────┬─────────────────────────┘
```

### 2. Validação da Assinatura
```
✓ Verifica X-Asaas-Signature (HMAC-SHA256)
✓ Fallback para X-Asaas-Webhook-Secret
✓ Logs de segurança mantidos
```

### 3. Processamento
```
┌─ Valida Payload
│
├─ Busca Asaas Record
│
├─ Busca Invoice
│
├─ Atualiza Status
│
└─ Registra Pagamento (se status = RECEIVED)
```

### 4. Estados de Pagamento Tratados

| Status | Ação |
|--------|------|
| **PENDING** | Link criado, aguardando pagamento |
| **CONFIRMED** | Pagamento confirmado → Registra pagamento |
| **RECEIVED** | Pagamento recebido → Registra pagamento |
| **RECEIVED_IN_CASH** | Pagamento em dinheiro → Registra pagamento |
| **RECEIVED_PIX** | Pagamento via PIX → Registra pagamento |
| **CREDITED** | Crédito processado → Registra pagamento |
| **OVERDUE** | Link expirado (aviso gerado) |
| **REFUNDED** | Pagamento reembolsado (reversão) |
| **CANCELLED** | Link cancelado |

## Monitoramento do Webhook

### Verificar Logs

```bash
# Tail logs em tempo real
tail -f storage/logs/laravel.log | grep "Asaas webhook"

# Buscar erros
grep "Asaas webhook" storage/logs/laravel.log | grep -i error
```

### Database

Verifique a tabela `asaas`:

```bash
php artisan tinker
```

```php
// Listar últimos webhooks recebidos
$asaas = Asaas::latest()->take(10)->get();
$asaas->map(fn($a) => [
    'id' => $a->id,
    'invoice_id' => $a->invoice_id,
    'status' => $a->status,
    'updated_at' => $a->updated_at,
]);
```

## Teste Manual do Webhook

### 1. Usando cURL

```bash
curl -X POST https://seu-dominio.com/webhooks/asaas \
  -H "Content-Type: application/json" \
  -H "X-Asaas-Webhook-Secret: sua_chave_secreta" \
  -d '{
    "event": "payment_status_changed",
    "id": "evt_123",
    "payment": {
      "id": "pay_teste_123",
      "status": "RECEIVED",
      "value": 100.00,
      "description": "Fatura #1"
    }
  }'
```

### 2. Usando o Tinker

```bash
php artisan tinker
```

```php
// Simular webhook
$payload = [
    'event' => 'payment_status_changed',
    'payment' => [
        'id' => 'pay_teste_123',
        'status' => 'RECEIVED',
        'value' => 100.00,
        'description' => 'Fatura #1'
    ]
];

// Fazer requisição POST
Http::post('http://localhost:8000/webhooks/asaas', $payload);
```

### 3. Verificar no Dashboard

1. Acesse `/admin/invoices`
2. Procure pela fatura de teste
3. Verifique se o status foi atualizado automaticamente
4. Confira se um pagamento foi registrado

## Tratamento de Erros

### Erros Comuns

| Erro | Causa | Solução |
|------|-------|---------|
| 401 Unauthorized | Assinatura inválida | Verifique ASAAS_WEBHOOK_SECRET |
| 404 Not Found | Fatura não existe | Verifique se a fatura foi criada |
| 422 Invalid Payload | Estrutura inválida | Verifique formato do JSON |
| 500 Server Error | Erro ao registrar pagamento | Verifique logs |

### Verificar Erros no Log

```bash
grep "Asaas webhook" storage/logs/laravel.log | grep -E "(error|Error|ERROR|failed|Failed)"
```

## Troubleshooting

### Webhook não está sendo chamado

1. **Verifique a URL:**
   ```bash
   ping seu-dominio.com
   curl https://seu-dominio.com/webhooks/asaas
   ```

2. **Verifique firewall:**
   - Certifique-se que IP Asaas está permitido
   - Asaas IPs: Veja documentação oficial

3. **Verifique DNS:**
   - `nslookup seu-dominio.com`

### Webhook está sendo recebido mas não atualiza

1. **Verifique logs:**
   ```bash
   tail -f storage/logs/laravel.log | grep "Asaas webhook"
   ```

2. **Verifique chave secreta:**
   ```bash
   echo $ASAAS_WEBHOOK_SECRET
   ```

3. **Verifique fatura:**
   - Certifique-se que a fatura existe no banco
   - Verifique se o `asaas_payment_id` está registrado

### Verificar Assinatura Manualmente

```php
$secret = config('services.asaas.webhook_secret');
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_ASAAS_SIGNATURE'] ?? null;

$computed = hash_hmac('sha256', $payload, $secret);
echo $computed === $signature ? 'Valid' : 'Invalid';
```

## Segurança

### Boas Práticas

1. **Sempre valide a assinatura** (implementado ✓)
2. **Use HTTPS** (obrigatório para produção)
3. **Guarde a chave secreta** em variável de ambiente
4. **Registre todos os webhooks** (implementado ✓)
5. **Implemente retry logic** (se necessário)
6. **Monitore latência** do webhook

### Rate Limiting

Asaas pode enviar múltiplas notificações para o mesmo evento. Implemente idempotência:

```php
// Já implementado através de validação de assinatura
// e atualização apenas se status mudou
```

## Fluxo Completo de Pagamento

```
1. Admin cria/edita Fatura
   ↓
2. Admin clica em "Gerar Link de Pagamento"
   ↓
3. Sistema cria Link Asaas (POST /payments)
   ├─ Cria ou encontra cliente Asaas
   ├─ Cria link de pagamento
   └─ Armazena em tabela `asaas`
   ↓
4. Sistema retorna URL do link
   ↓
5. Cliente clica no link e paga
   ↓
6. Asaas confirma pagamento
   ↓
7. Asaas envia webhook (POST /webhooks/asaas)
   ↓
8. Sistema:
   ├─ Valida assinatura
   ├─ Atualiza status em `asaas`
   ├─ Registra pagamento em `invoice_payments`
   ├─ Atualiza saldo da fatura
   └─ Envia notificação (opcional)
   ↓
9. Dashboard atualizado automaticamente
```

## Recursos Úteis

- [Documentação Asaas Webhooks](https://docs.asaas.com/webhooks)
- [Guia de Segurança](https://docs.asaas.com/reference/webhooks#autenticação)
- [Statuses de Pagamento](https://docs.asaas.com/reference/payment-statuses)

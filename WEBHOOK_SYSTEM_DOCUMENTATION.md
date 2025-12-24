# Documentação do Sistema de Webhooks

## Visão Geral

O sistema de Webhooks permite que eventos do Squagi (Faturas, Orçamentos e Pagamentos) sejam automaticamente enviados para endpoints externos via HTTP POST. Os dados são enviados para integração com n8n ou outros serviços.

## Estrutura do Banco de Dados

### Tabela: `webhooks`
Armazena configuração dos webhooks com as seguintes colunas principais:

- `id` - ID único
- `ulid` - Identificador único público para o webhook
- `name` - Nome descritivo
- `url` - URL de destino para POST
- `secret` - Chave secreta para validar assinatura HMAC-SHA256
- `status` - Estado (active, inactive, disabled)
- `events` - JSON array de eventos subscritos
- `max_retries` - Número máximo de tentativas (padrão: 3)
- `retry_delay` - Delay entre retentativas em segundos (padrão: 300)
- `total_delivered` - Contagem de entregas bem-sucedidas
- `total_failed` - Contagem de falhas
- `consecutive_failures` - Falhas consecutivas (webhook é desabilitado em 5+)
- `headers` - JSON com headers customizados
- `metadata` - JSON com dados adicionais customizados

### Tabela: `webhook_logs`
Rastreia cada envio de webhook com status e respostas.

- `webhook_id` - Relacionamento com webhook
- `event` - Chave do evento
- `event_type` - Tipo completo (invoice.created, etc)
- `payload` - JSON do payload enviado
- `status` - pending, delivered, failed, retrying
- `attempt` - Número da tentativa
- `http_code` - Código HTTP da resposta
- `response` - Resposta do endpoint
- `error` - Mensagem de erro se houver
- `entity_type` - Tipo da entidade (Invoice, Estimate, Payment)
- `entity_id` - ID da entidade

### Tabela: `webhook_events`
Catálogo de eventos disponíveis no sistema.

- `key` - Identificador único (invoice.created)
- `name` - Nome amigável
- `description` - Descrição do evento
- `entity_type` - Tipo de entidade
- `action` - Tipo de ação (created, updated, deleted, status_changed, payment_received)
- `is_active` - Se o evento pode ser usado

## Eventos Disponíveis

### Eventos de Fatura (Invoice)
- `invoice.created` - Fatura criada
- `invoice.updated` - Fatura atualizada
- `invoice.deleted` - Fatura deletada
- `invoice.status_changed` - Status alterado

### Eventos de Orçamento (Estimate)
- `estimate.created` - Orçamento criado
- `estimate.updated` - Orçamento atualizado
- `estimate.deleted` - Orçamento deletado
- `estimate.accepted` - Orçamento aceito
- `estimate.rejected` - Orçamento rejeitado

### Eventos de Pagamento (Payment)
- `payment.received` - Pagamento recebido
- `payment.failed` - Pagamento falhou
- `payment.refunded` - Pagamento reembolsado

## Formato do Payload

Todos os webhooks enviam um JSON com a seguinte estrutura:

```json
{
  "event": "invoice.created",
  "timestamp": "2025-12-23T10:30:45Z",
  "entity_type": "Invoice",
  "entity_id": 123,
  "webhook_id": "01ARZ3NDEKTSV4RRFFQ69G5FAV",
  "data": {
    "id": 123,
    "number": "INV-001",
    "status": "pending",
    "amount": 1500.00,
    "due_date": "2025-12-31",
    "issued_date": "2025-12-23",
    "company": {
      "id": 1,
      "name": "Minha Empresa",
      "email": "empresa@example.com",
      "phone": "11999999999"
    },
    "items": [
      {
        "id": 1,
        "description": "Serviço A",
        "quantity": 2,
        "unit_price": 750.00,
        "total": 1500.00
      }
    ],
    "payments": []
  }
}
```

## Assinatura de Segurança

Cada webhook é assinado com HMAC-SHA256 usando o secret do webhook.

### Validação:
```php
$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
$payload = file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $payload, $webhook->secret);
$isValid = hash_equals($signature, $expected);
```

### Headers enviados:
- `X-Webhook-ID` - ULID do webhook
- `X-Webhook-Signature` - Assinatura HMAC-SHA256
- `X-Delivery-ID` - ID único do envio
- `User-Agent` - Squagi-Webhooks/1.0

## Retry e Resiliência

- **Max Retries**: 3 tentativas por padrão (configurável)
- **Backoff Exponencial**: Delay = retry_delay * attempt_number
- **Auto-Desativação**: Webhook desativado após 5 falhas consecutivas
- **Manual Reactivation**: Use o endpoint `/admin/webhooks/{id}/reactivate`

## Uso via PHP/Laravel

### Disparar evento manualmente:
```php
use App\Events\Webhooks\InvoiceCreated;

$invoice = Invoice::find(1);
event(new InvoiceCreated($invoice));
```

### Com o trait automático:
```php
use App\Traits\DispatchesWebhookEvents;

class Invoice extends Model
{
    use DispatchesWebhookEvents;
}

// Events disparados automaticamente em created/updated/deleted
```

### Disparar evento de pagamento:
```php
$payment = Payment::find(1);
$payment->dispatchPaymentReceivedEvent();
// ou
$payment->dispatchPaymentFailedEvent();
```

## Comandos Disponíveis

### Semear eventos
```bash
php artisan webhooks:seed-events
```

### Retentar webhooks pendentes
```bash
php artisan webhooks:retry
```

Pode ser agendado no `kernel.php`:
```php
$schedule->command('webhooks:retry')->everyMinute();
```

## Integração com n8n

1. Criar webhook no n8n e obter a URL
2. Criar webhook no Squagi apontando para a URL do n8n
3. Selecionar os eventos desejados
4. n8n receberá os payloads e poderá processar automaticamente

Exemplo de workflow n8n:
- Trigger: Webhook (recebe POST)
- Processar payload
- Fazer ações (enviar email, atualizar CRM, etc)

## Monitoramento

### Acessar logs:
```php
$webhook = Webhook::find(1);
$logs = $webhook->logs()->paginate(20);

foreach ($logs as $log) {
    echo $log->event . ': ' . $log->status . "\n";
    if ($log->status === 'failed') {
        echo 'Erro: ' . $log->error . "\n";
    }
}
```

### Estatísticas:
```php
$webhook = Webhook::find(1);
$stats = $webhook->getDeliveryStats();

echo "Entregues: " . $stats['total_delivered'] . "\n";
echo "Falhados: " . $stats['total_failed'] . "\n";
echo "Taxa de sucesso: " . $stats['success_rate'] . "%\n";
```

## Troubleshooting

### Webhook Desabilitado
- Verificar logs em `webhook_logs`
- Usar `/admin/webhooks/{id}/reactivate` para reativar
- Testar com `POST /admin/webhooks/{id}/test`

### Não Recebe Payloads
- Verificar se webhook está com status `active`
- Verificar se URL está correta e acessível
- Testar manualmente com cURL ou Postman

### Validar Assinatura
- Comparar header `X-Webhook-Signature` com HMAC calculado
- Usar `hash_equals()` para comparação segura contra timing attacks

## Segurança

✓ Secret gerado automaticamente e único por webhook
✓ Assinatura HMAC-SHA256 em cada payload
✓ Headers customizados suportados
✓ Timeout de 30 segundos por envio
✓ Auto-desativação após falhas consecutivas
✓ Histórico completo de todas as entregas
✓ Suporte a soft-deletes para auditoria

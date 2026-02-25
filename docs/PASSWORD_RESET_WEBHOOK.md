# Password Reset Webhook

## Visão Geral

O sistema de redefinição de senha integra-se com o sistema de webhooks configurado em `/admin/webhooks`. Quando um usuário solicita recuperação de senha, o sistema dispara um evento **`password.reset.requested`** que é capturado pelos webhooks configurados.

## Como Funciona

1. Usuário solicita recuperação de senha
2. Sistema cria um token de reset
3. **Webhook é disparado** com email e link de recuperação
4. Email de notificação também é enviado (comportamento original mantido)
5. Logs de webhook são registrados em `/admin/webhooks/logs`

## Evento Webhook

### Nome do Evento
```
password.reset.requested
```

### Tipo de Entidade
```
password_reset
```

### Payload Recebido

O webhook receberá um POST com a seguinte estrutura:

```json
{
  "event": "password.reset.requested",
  "timestamp": "2026-02-23T22:30:00Z",
  "entity_type": "password_reset",
  "entity_id": 0,
  "webhook_id": "ulid-do-webhook",
  "data": {
    "event_type": "password.reset.requested",
    "email": "usuario@exemplo.com",
    "reset_link": "http://localhost:8000/reset-password?email=usuario@exemplo.com&token=ABCD1234...",
    "token": "ABCD1234...",
    "expires_in_minutes": 60
  }
}
```

### Campos

- **event**: Tipo de evento (`password.reset.requested`)
- **timestamp**: Data/hora do evento em ISO 8601
- **entity_type**: Tipo de entidade (`password_reset`)
- **entity_id**: ID da entidade (0 para password reset)
- **webhook_id**: ID único do webhook
- **data**: Dados do evento
  - **event_type**: Tipo de evento
  - **email**: E-mail do usuário
  - **reset_link**: Link completo para redefinir a senha
  - **token**: Token de redefinição
  - **expires_in_minutes**: Tempo de validade do token

## Configuração em `/admin/webhooks`

1. Acesse a área administrativa: `http://localhost:8000/admin`
2. Vá para **Webhooks**
3. Crie ou edite um webhook com:
   - **Nome**: Qualquer nome (use "Password Reset" ou similar)
   - **URL**: `http://seu-servidor.com/webhook/endpoint`
   - **Nome do webhook no dashboard**: Marque "Sistema" para receber todos os eventos

## Tratamento do Webhook

O webhook será enviado via **POST** com headers:

```
Content-Type: application/json
User-Agent: Squagi-Webhooks/1.0
X-Webhook-ID: {webhook_ulid}
X-Delivery-ID: {webhook_log_id}
```

## Exemplo de Implementação

### Node.js / Express

```javascript
app.post('/webhook/password-reset', (req, res) => {
  const { data } = req.body;
  const { email, reset_link, expires_in_minutes } = data;
  
  console.log(`Password reset solicitado para: ${email}`);
  console.log(`Link: ${reset_link}`);
  console.log(`Válido por: ${expires_in_minutes} minutos`);
  
  // Aqui você pode:
  // - Enviar email customizado
  // - Registrar em sistema externo
  // - Disparar notificações
  // - Integrar com serviços de terceiros
  
  res.status(200).json({ success: true });
});
```

### Python / Flask

```python
@app.route('/webhook/password-reset', methods=['POST'])
def password_reset_webhook():
    data = request.json.get('data', {})
    email = data.get('email')
    reset_link = data.get('reset_link')
    
    print(f"Password reset solicitado para: {email}")
    print(f"Link: {reset_link}")
    
    # Sua lógica aqui
    
    return jsonify({'success': True}), 200
```

### PHP

```php
<?php

$input = json_decode(file_get_contents('php://input'), true);
$data = $input['data'] ?? [];
$email = $data['email'] ?? null;
$reset_link = $data['reset_link'] ?? null;

if ($email && $reset_link) {
    // Sua lógica aqui
    echo json_encode(['success' => true]);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Dados inválidos']);
}
?>
```

## Monitorar Webhooks

### Ver Logs de Webhooks

1. Acesse: `http://localhost:8000/admin/webhooks`
2. Clique em um webhook
3. Vá para a aba "Logs"
4. Verifique o status, payload enviado e resposta

### Status Possíveis

- **pending**: Aguardando envio
- **delivered**: Entregue com sucesso (2xx status)
- **failed**: Falha na entrega

## Comportamento de Retry

O sistema tenta reenviar webhooks com falha automaticamente, conforme configurado. Verifique em `/admin/webhooks/settings` para ajustar a política de retry.

## Desabilitando Webhooks

Se não quiser disparar webhooks para password reset, você pode desativar o webhook em `/admin/webhooks` setando o status para "inativo".

O sistema continuará enviando emails normalmente.

## Segurança

- Todos os webhooks são enviados via HTTPS em produção
- Verificação de certificado SSL é opcional (configurável)
- Headers customizados podem ser adicionados por webhook
- Cada entrega é registrada com timestamp e resposta
- Timeout padrão: 30 segundos

## Logs

Verifique os logs da aplicação em `storage/logs/laravel.log`:

```
[2026-02-23 22:30:00] local.WARNING: Password reset webhook dispatched...
```

E também em `/admin/webhooks/logs` da interface web.

## Integração com Webhook.site

Para testar rapidamente:

1. Acesse https://webhook.site
2. Copie a URL única gerada
3. Crie um webhook em `/admin/webhooks` com essa URL
4. Solicite password reset e veja a requisição chegar em tempo real!


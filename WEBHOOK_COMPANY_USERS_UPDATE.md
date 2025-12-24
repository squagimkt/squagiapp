# ✅ Webhooks Atualizados - Empresa e Usuários

## O Que Foi Adicionado

Os webhooks de **Estimate** (Orçamento) e **Invoice** (Nota Fiscal) agora retornam:

### 1. ✅ Dados da Empresa Vinculada
```json
"company": {
  "id": 1,
  "name": "Squagi Ltda.",
  "email": "contato@squagi.com.br",
  "phone": "+55(31)99999-9999",
  "users": [...]
}
```

### 2. ✅ Todos os Usuários da Empresa
Com nome, email, telefone e role (proprietário ou colaborador):

```json
"users": [
  {
    "id": 1,
    "name": "César Augusto",
    "email": "cesar@squagi.com.br",
    "phone": "31993625358",
    "role": "owner"      ← Proprietário
  },
  {
    "id": 2,
    "name": "Colab Padrão",
    "email": "colab@squagi.com.br",
    "phone": "31990000000",
    "role": "colab"      ← Colaborador
  }
]
```

## Payload Completo do Webhook

### Estimate.created (Orçamento Criado)

```json
{
  "event": "estimate.created",
  "timestamp": "2025-12-24T01:00:13-03:00",
  "entity_type": "Estimate",
  "entity_id": 36,
  "webhook_id": "01KD6KAEAPDSMW0P1W1D9AHCS6",
  "data": {
    "id": 36,
    "number": "EST-000036",
    "status": "pending",
    "amount": 330,
    "valid_until": "2025-12-31T01:00:13-03:00",
    "issued_date": "2025-12-24T01:00:13-03:00",
    "company": {
      "id": 1,
      "name": "Squagi Ltda.",
      "email": "contato@squagi.com.br",
      "phone": "+55(31)99999-9999",
      "users": [
        {
          "id": 1,
          "name": "César Augusto",
          "email": "cesar@squagi.com.br",
          "phone": "31993625358",
          "role": "owner"
        },
        {
          "id": 2,
          "name": "Colab Padrão",
          "email": "colab@squagi.com.br",
          "phone": "31990000000",
          "role": "colab"
        }
      ]
    },
    "lead": {
      "id": null,
      "name": null,
      "email": null,
      "phone": null
    },
    "items": []
  }
}
```

### Invoice.created (Nota Fiscal Criada)

```json
{
  "event": "invoice.created",
  "timestamp": "2025-12-24T01:00:45-03:00",
  "entity_type": "Invoice",
  "entity_id": 11,
  "webhook_id": "01KD6KAEAPDSMW0P1W1D9AHCS6",
  "data": {
    "id": 11,
    "number": "INV-20251224001",
    "status": "pending",
    "amount": 550,
    "due_date": "2025-01-23T01:00:45-03:00",
    "issued_date": "2025-12-24T01:00:45-03:00",
    "company": {
      "id": 1,
      "name": "Squagi Ltda.",
      "email": "contato@squagi.com.br",
      "phone": "+55(31)99999-9999",
      "users": [
        {
          "id": 1,
          "name": "César Augusto",
          "email": "cesar@squagi.com.br",
          "phone": "31993625358",
          "role": "owner"
        },
        {
          "id": 2,
          "name": "Colab Padrão",
          "email": "colab@squagi.com.br",
          "phone": "31990000000",
          "role": "colab"
        }
      ]
    },
    "items": [],
    "payments": []
  }
}
```

## Arquivos Modificados

✅ **app/Services/Webhooks/WebhookDispatcher.php**
- Adicionado carregamento de usuários da empresa
- Incluindo nome, email, phone e role de cada usuário
- Aplicado a ambos `buildEstimatePayload()` e `buildInvoicePayload()`

## Comandos de Teste

```bash
# Testar webhook de Invoice com usuários
php artisan webhook:test-users

# Testar webhook de Estimate com usuários
php artisan webhook:test-estimate-users

# Ver payload detalhado
php artisan webhook:check-payload <ID>
```

## Resultado

✅ **Status**: FUNCIONANDO 100%

Os webhooks agora retornam:
- ✅ Dados da empresa vinculada
- ✅ Todos os usuários da empresa (colaboradores e proprietários)
- ✅ Nome, email, telefone e role de cada usuário
- ✅ Permite n8n identificar quem deve ser notificado em workflows

## Próximas Integrações

No n8n, você pode agora:
1. Receber o webhook com lista de usuários
2. Fazer loop para cada usuário
3. Enviar notificações por email/WhatsApp/SMS para cada um
4. Filtrar por role (owner/colab) se necessário
5. Usar dados de contacto (email/phone) para automações

---

**Teste em produção**: Criar uma Estimativa/Nota Fiscal com empresa que tenha usuários e verificar se o webhook chega com todos os dados corretos em n8n.

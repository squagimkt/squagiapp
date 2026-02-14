# 🔍 Webhook 500 Error - Investigation Checklist

## 📌 Problem
Webhook recebido em 14/02/2026 17:40 retornou erro 500, mesmo com melhorias de debug.

**Pagamento:** 
- ID: `pay_g2g2ffr36ejkvyrl`
- Amount: R$ 1,00
- Customer: `cus_000146211761`
- PIX QR Code: `SQUAGI0000000597240704ASA`

## ✅ Checklist de Investigação

### 1. **Verificar Configurações (.env)**
```bash
# Deve estar configurado
ASAAS_WEBHOOK_SECRET=seu_secret_aqui
ASAAS_API_KEY=sua_chave_api
ASAAS_DEFAULT_CUSTOMER_ID=cus_000146211761
```

Se algum desses não estiver, o webhook falhará!

### 2. **Verificar Dados em Produção**
```sql
-- Verificar se existe Asaas record
SELECT * FROM asaas 
WHERE asaas_payment_id = 'pay_g2g2ffr36ejkvyrl'
OR asaas_qrcode_id = 'SQUAGI0000000597240704ASA';

-- Verificar invoices abertas com lead
SELECT id, company_id, lead_id, status 
FROM invoices 
WHERE lead_id IS NOT NULL 
AND status NOT IN ('paid', 'cancelled')
LIMIT 10;

-- Verificar violações de constraint
SELECT id, company_id, lead_id 
FROM invoices 
WHERE company_id IS NULL AND lead_id IS NULL;
```

### 3. **Verificar Logs da Aplicação**
```bash
# No servidor de produção:
tail -100 /var/www/crm/storage/logs/laravel.log | grep -i "asaas\|webhook\|strategy"

# Procurar por padrões:
- "✓ Strategy X: Found"
- "Strategy X failed"
- "Error handling status change"
- "Failed to record payment"
```

### 4. **Possíveis Causas Específicas**

#### A. Webhook Secret não configurado
```
❌ If ASAAS_WEBHOOK_SECRET is empty:
   → validateWebhookSignature() returns false
   → Response: 401 Unauthorized (não 500)
```

#### B. Nenhuma invoices aberta com lead encontrada
```
❌ If no open lead invoice exists:
   → Strategy 6 fails to create Asaas record
   → asaasRecord remains null
   → Returns 200 "Payment record not found"
   → NÃO gera 500
```

#### C. Constraint violation na criação do Asaas
```
❌ Se tentar criar Asaas com dados inválidos:
   → Database constraint violation
   → Exception thrown
   → Log: "Strategy 6 failed: [SQL error]"
   → Response: 500
```

#### D. Erro em InvoiceService::recordPayment()
```
❌ Se o método falha ao registrar pagamento:
   → Exception na linha do service
   → Log: "Failed to record payment in service"
   → Response: 500
```

### 5. **Ferramentas para Testar Webhooks Público**

#### **Ngrok** (Recomendado)
```bash
# 1. Download: https://ngrok.com/download
# 2. Extract and run:
ngrok http 8000

# 3. Output será algo como:
# Forwarding: https://abc123-def456.ngrok.io -> http://localhost:8000

# 4. Colocar em Asaas: 
# https://abc123-def456.ngrok.io/api/webhooks/asaas
```

#### **Alternativas:**
- **Localtunnel:** `npm install -g localtunnel && lt --port 8000`
- **Exposé:** https://expose.dev/ (mais bonito que Ngrok)
- **Serveo:** `ssh -R 80:localhost:8000 serveo.net`

### 6. **Teste Local com Ngrok**

```bash
# Terminal 1: Start Ngrok
ngrok http 8000

# Terminal 2: Start Laravel (local development)
php artisan serve

# Terminal 3: Verificar logs em tempo real
php artisan tail
```

Então configura o webhook em Asaas com URL do Ngrok.

## 🎯 Next Steps

1. **Verificar logs em produção** - procure por "Strategy X failed"
2. **Executar queries SQL** - confirme dados em DB
3. **Testar com Ngrok** - simule webhook em ambiente local
4. **Verificar .env** - confirme ASAAS_WEBHOOK_SECRET está set

---

## 📋 Logs Esperados (Sucesso)

```
[2026-02-14 17:40:55] local.INFO: ✓ Asaas webhook received (valid signature)  
[2026-02-14 17:40:55] local.DEBUG: Webhook step 4: Extracted payment data  
[2026-02-14 17:40:55] local.DEBUG: Strategy 6: Attempting fallback - create new Asaas record  
[2026-02-14 17:40:55] local.DEBUG: Strategy 6: Found open lead invoice  
[2026-02-14 17:40:55] local.DEBUG: Strategy 6: Creating Asaas record with data  
[2026-02-14 17:40:55] local.INFO: ✓ Strategy 6: Created Asaas record from webhook  
[2026-02-14 17:40:56] local.INFO: Recording payment for invoice  
[2026-02-14 17:40:56] local.INFO: ✓ Payment recorded successfully  
[2026-02-14 17:40:56] local.INFO: ✓ Asaas webhook processed successfully  
```

## 📚 References

- Ngrok: https://ngrok.com/
- Asaas Webhooks: https://asaas.com/central/webhooks
- Laravel Webhook Testing: https://laravel.com/docs/testing#testing-webhooks

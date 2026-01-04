# 🔐 Safe Invoice Creation - Guia de Implementação

## ⚡ Início Rápido

### 1️⃣ Executar Migration

```bash
php artisan migrate
```

Cria os campos:
- `idempotency_key` (unique string)
- `idempotency_lock_at` (timestamp)

### 2️⃣ Iniciar Queue Worker

```bash
php artisan queue:work
```

Processa jobs de criação assíncrona de invoices.

### 3️⃣ Testar Endpoints

#### Opção A: Criação Síncrona (Imediata)

```bash
curl -X POST http://localhost:8000/api/invoices/sync \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "X-Idempotency-Key: test-key-123" \
  -d '{
    "company_id": 1,
    "type": "Avulso",
    "due_date": "2026-02-10",
    "invoice_date": "2026-01-03",
    "items": [
      {
        "name": "Produto A",
        "unit": 2,
        "value": "100,50"
      }
    ]
  }'
```

**Resposta (201 Created):**
```json
{
  "success": true,
  "message": "Fatura criada com sucesso",
  "id": 42,
  "idempotency_key": "test-key-123",
  "is_duplicate": false,
  "redirect": "http://localhost:8000/admin/invoices"
}
```

#### Opção B: Criação Assíncrona (Enfileirada)

```bash
curl -X POST http://localhost:8000/api/invoices/async \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "company_id": 1,
    "type": "Avulso",
    "due_date": "2026-02-10",
    "invoice_date": "2026-01-03"
  }'
```

**Resposta (202 Accepted):**
```json
{
  "success": true,
  "message": "Fatura será criada em breve",
  "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
  "status_url": "http://localhost:8000/api/invoices/status/550e8400-e29b-41d4-a716-446655440000",
  "polling_interval": 2000
}
```

#### Verificar Status

```bash
curl http://localhost:8000/api/invoices/status/550e8400-e29b-41d4-a716-446655440000 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Quando pronta (200 OK):**
```json
{
  "success": true,
  "status": "completed",
  "invoice_id": 42,
  "hash": "a1b2c3d4e5f6...",
  "total": 201.00
}
```

**Enquanto processa (202 Accepted):**
```json
{
  "success": false,
  "status": "processing",
  "message": "Fatura está sendo criada"
}
```

## 🛡️ Proteção Contra Duplicatas

### Múltiplos Cliques

```javascript
// Frontend envia mesmo idempotency_key em múltiplos cliques
const key = generateUUID();

// Clique 1
fetch('/api/invoices/async', {
  headers: { 'X-Idempotency-Key': key },
  body: JSON.stringify({...})
});

// Clique 2 (mesmo key)
fetch('/api/invoices/async', {
  headers: { 'X-Idempotency-Key': key },
  body: JSON.stringify({...})
});

// ✅ Resultado: UMA invoice
// ✅ Segundo clique retorna is_duplicate=true
```

### Requisições Simultâneas

```bash
# 3 requisições simultâneas com mesmo key
for i in {1..3}; do
  curl -X POST http://localhost:8000/api/invoices/sync \
    -H "X-Idempotency-Key: concurrent-test" \
    -d '{"company_id":1,"type":"Avulso","due_date":"2026-02-10"}' &
done
wait

# ✅ Resultado: UMA invoice criada
# ✅ Outras 2 detectadas como duplicatas
```

### Network Timeout

```
Requisição 1: POST /api/invoices/async
├─ Servidor responde "202 Accepted"
│
Cliente não recebe resposta...

Requisição 2 (retry): POST /api/invoices/async (MESMO key)
├─ Job já está processando
└─ Quando termina, retorna mesma invoice

✅ Resultado: UMA invoice
```

## 📊 Dados da Invoice

### Campos Validados

```php
[
    'company_id' => 'required|exists:companies,id',
    'user_company_id' => 'nullable|exists:companies,id',
    'type' => 'required|in:Avulso,50/50,Assinatura',
    'invoice_date' => 'nullable|date',
    'due_date' => 'required|date',
    'agent_id' => 'nullable|exists:users,id',
    'coupon_id' => 'nullable|exists:coupons,id',
    'discount_type' => 'nullable|in:none,percent,fixed,coupon',
    'discount_value' => 'nullable|numeric|min:0',
    'client_note' => 'nullable|string|max:1000',
    'admin_note' => 'nullable|string|max:1000',
    'items' => 'nullable|array',
    'items.*.name' => 'required_with:items|string|max:255',
    'items.*.unit' => 'nullable|numeric|min:0.01',
    'items.*.value' => 'required_with:items|numeric',
]
```

### Exemplo Completo

```json
{
  "company_id": 1,
  "user_company_id": null,
  "type": "Avulso",
  "invoice_date": "2026-01-03",
  "due_date": "2026-02-10",
  "agent_id": 5,
  "coupon_id": null,
  "discount_type": "percent",
  "discount_value": "10",
  "client_note": "Pagamento em 3x",
  "admin_note": "Cliente VIP",
  "infinite_recurrence": false,
  "recurrence_period": null,
  "total_cycles": null,
  "items": [
    {
      "name": "Desenvolvimento Frontend",
      "unit": 40,
      "value": "150,50",
      "tax_id": [1, 2]
    },
    {
      "name": "Deploy e Configuração",
      "unit": 8,
      "value": "100,00"
    }
  ]
}
```

**Resultado:**
- Subtotal: (150.50 × 40) + (100 × 8) = 6,820.00
- Desconto 10%: -682.00
- Total: 6,138.00

## 🧪 Testes

```bash
# Rodar testes de criação segura
php artisan test tests/Feature/SafeInvoiceCreationTest.php

# Teste específico
php artisan test tests/Feature/SafeInvoiceCreationTest.php::test_invoice_creation_is_idempotent

# Com saída detalhada
php artisan test --verbose
```

## 📈 Monitoramento

### Ver Jobs na Fila

```bash
# Jobs pendentes
php artisan queue:failed

# Contar jobs
SELECT COUNT(*) FROM jobs;

# Jobs falhados
SELECT COUNT(*) FROM failed_jobs;
```

### Logs em Tempo Real

```bash
# Terminal 1: Iniciar queue worker com logs
php artisan queue:work --verbose

# Terminal 2: Monitorar logs
tail -f storage/logs/laravel.log | grep SafeInvoiceCreationService

# Ou usar artisan pail
php artisan pail
```

### Verificar Duplicatas

```bash
# Via SQL
SELECT idempotency_key, COUNT(*) as count
FROM invoices
WHERE idempotency_key IS NOT NULL
GROUP BY idempotency_key
HAVING count > 1;

# Via Tinker
php artisan tinker

>>> Invoice::whereNotNull('idempotency_key')
    ->groupBy('idempotency_key')
    ->havingRaw('COUNT(*) > 1')
    ->get();
```

## 🔄 Fluxo de Retry

### Automático (Queue)

```
Job Tentativa 1 (falha)
  ↓ release(60)
  → Reprocessado em 60 segundos

Job Tentativa 2 (falha)
  ↓ release(60)
  → Reprocessado em 60 segundos

Job Tentativa 3 (falha)
  ↓
  → Logged como erro crítico
  → Movido para failed_jobs

✅ Idempotência garante que nenhuma duplicata é criada!
```

### Manual

```bash
curl -X POST http://localhost:8000/api/invoices/retry \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "company_id": 1,
    "type": "Avulso",
    "due_date": "2026-02-10"
  }'
```

**Retorna:**
- Novo `idempotency_key`
- Nova URL de status para polling

## 🚨 Tratamento de Erros

### Erro 422 (Validação)

```json
{
  "success": false,
  "error": "The given data was invalid",
  "errors": {
    "company_id": ["The company_id field is required."],
    "due_date": ["The due date field is required."]
  }
}
```

### Erro 500 (Servidor)

```json
{
  "success": false,
  "error": "Database connection timeout",
  "idempotency_key": "abc-123"
}
```

**O quê fazer:**
1. Verificar logs: `tail -f storage/logs/laravel.log`
2. Aguarde e retentar com MESMO `idempotency_key`
3. Sistema garantirá que não há duplicata

### Erro 202 Processing (Timeout)

```json
{
  "success": false,
  "status": "processing",
  "message": "Fatura está sendo criada"
}
```

**O quê fazer:**
1. Continuar pollingando com MESMO `idempotency_key`
2. Se continuar em timeout (> 5 minutos):
   - Usar endpoint de retry com NOVO `idempotency_key`

## 💡 Dicas

### 1. Geração de Idempotency Key

**Automática** (Recomendado):
```javascript
// Servidor gera via UUID
const response = await fetch('/api/invoices/async', {
  method: 'POST',
  // Sem X-Idempotency-Key header → servidor gera
  body: JSON.stringify({...})
});
```

**Via Header**:
```javascript
// Cliente gera e envia
const response = await fetch('/api/invoices/async', {
  method: 'POST',
  headers: {
    'X-Idempotency-Key': generateUUID()
  },
  body: JSON.stringify({...})
});
```

### 2. Escolher Síncrono vs Assíncrono

**Síncrono** (`/sync`):
- ✅ Resposta imediata
- ✅ Sem polling necessário
- ❌ Bloqueia por 50-200ms
- 📊 Limite: ~200 invoices/segundo

**Assíncrono** (`/async`):
- ✅ Resposta imediata (202)
- ✅ Escala infinitamente
- ✅ Melhor UX
- ❌ Requer polling

### 3. Valores Numéricos

Aceita múltiplos formatos:
```
100       → 100.00
100,00    → 100.00
100.50    → 100.50
100,50    → 100.50
1.000,00  → 1000.00
```

### 4. Batch de Invoices

```php
$invoices = [
    ['company_id' => 1, 'type' => 'Avulso', ...],
    ['company_id' => 2, 'type' => 'Avulso', ...],
    ['company_id' => 3, 'type' => 'Avulso', ...],
];

$service = new SafeInvoiceCreationService();

foreach ($invoices as $data) {
    $key = SafeInvoiceCreationService::generateIdempotencyKey($data);
    $result = $service->createInvoiceSafely($data, $key);
    // Processa resultado...
}
```

## 📚 Documentação Completa

Ver arquivo completo: `docs/SAFE_INVOICE_CREATION_COMPLETE.md`

## ✅ Checklist Pré-Produção

- [ ] Migration executada: `php artisan migrate`
- [ ] Queue worker em execução: `php artisan queue:work`
- [ ] Testes passando: `php artisan test`
- [ ] Logs configurados: `config/logging.php`
- [ ] Rate limiting ativo: `throttle:60,1`
- [ ] Autenticação obrigatória: `middleware(['auth:sanctum'])`
- [ ] Database backups configurados
- [ ] Monitoramento ativo (Sentry/DataDog)

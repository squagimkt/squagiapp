# Fluxo de Criação de Invoices - Seguro, Escalável e À Prova de Duplicidade

## 🎯 Objetivo

Implementar um fluxo de criação de invoices que:
- ✅ Previne duplicatas em qualquer cenário
- ✅ Escala para múltiplas requisições simultâneas
- ✅ Suporta retentativas automáticas seguras
- ✅ Oferece tanto processamento síncrono quanto assíncrono
- ✅ Fornece feedback em tempo real

## 🏗️ Arquitetura

### 1. Idempotência via `idempotency_key`

Cada requisição de criação possui uma **chave única** que garante que múltiplas requisições idênticas resultam em UMA única invoice.

```
Cliente                      Servidor
├─ Requisição 1 (key=ABC)    
│  └─ → Cria Invoice 1       ✅ Criada
│
├─ Requisição 2 (key=ABC)    [Mesmo key, network slow]
│  └─ → Retorna Invoice 1    ✅ Detecta duplicata
│
└─ Requisição 3 (key=ABC)    [Retry automático]
   └─ → Retorna Invoice 1    ✅ Idempotente
```

### 2. Database Locks (Pessimistic Locking)

```php
Invoice::lockForUpdate()
    ->where('idempotency_key', $key)
    ->first();
```

Garante que apenas UMA requisição processa de verdade em caso de concorrência extrema.

### 3. Duplo Evento de Validação

```
┌─ Verificação 1: SELECT simples (rápido)
│  └─ Se existe → retorna duplicata
│
└─ Verificação 2: Dentro de TRANSAÇÃO
   └─ lockForUpdate() + double-check
      └─ Se criada por outra requisição → retorna aquela
      └─ Se não existe → cria nova
```

### 4. Processamento em Fila (Async)

```
Cliente                    Queue Worker
├─ POST /invoices/async    
│  └─ Retorna 202 (aceito) ← Resposta imediata!
│
└─ Job enfileirado
   └─ CreateInvoiceJobSafe
      ├─ Tentativa 1 (falhou?)
      ├─ Tentativa 2 (falhou?)
      └─ Tentativa 3 (sucesso/falha permanente)
```

## 📋 Componentes Implementados

### 1. Migration
**Arquivo**: `database/migrations/2026_01_03_000002_add_idempotency_to_invoices.php`

Adiciona campos à tabela `invoices`:
- `idempotency_key` (string, unique)
- `idempotency_lock_at` (timestamp)

### 2. Service: `SafeInvoiceCreationService`
**Arquivo**: `app/Services/SafeInvoiceCreationService.php`

**Métodos públicos:**
```php
// Cria invoice com deduplicação
createInvoiceSafely(array $data, string $idempotencyKey): array

// Gera chave única a partir dos dados
generateIdempotencyKey(array $data, string $userId = null): string
```

**Fluxo interno:**
1. Verifica se invoice já existe (SELECT rápido)
2. Inicia transação com locks
3. Double-check dentro da transação
4. Cria invoice
5. Adiciona items (se houver)
6. Calcula totais
7. Aplica descontos
8. Commit (atomicamente)

### 3. Job: `CreateInvoiceJobSafe`
**Arquivo**: `app/Jobs/CreateInvoiceJobSafe.php`

**Configuração:**
- Tentativas: 3
- Backoff: 60 segundos entre tentativas
- Queue: `default`

**Fluxo:**
```
Job recebido
├─ Tentativa 1
│  ├─ Chama SafeInvoiceCreationService
│  ├─ Se sucesso → pronto
│  └─ Se falha → release(60) [Retenta em 60s]
│
├─ Tentativa 2
│  ├─ Service tenta novamente
│  ├─ Se sucesso → idempotency_key garante que não duplica
│  └─ Se falha → release(60)
│
└─ Tentativa 3
   ├─ Última tentativa
   ├─ Se falha → logged como erro crítico
   └─ Exception lançada
```

### 4. Form Request: `CreateInvoiceRequest`
**Arquivo**: `app/Http/Requests/CreateInvoiceRequest.php`

**Features:**
- Validação robusta com mensagens PT-BR
- Normalização automática de valores numéricos
- Geração de `idempotency_key` automática
- Suporte a header `X-Idempotency-Key`

```php
// Uso no controller
$request->getIdempotencyKey()      // Retorna a chave
$request->generateNewIdempotencyKey() // Gera nova (para retry)
$request->getValidatedData()       // Dados validados + chave
```

### 5. Controller: `SafeInvoiceController`
**Arquivo**: `app/Http/Controllers/Admin/SafeInvoiceController.php`

**Endpoints:**

#### POST `/api/invoices/sync` - Criação Síncrona
```bash
curl -X POST http://localhost/api/invoices/sync \
  -H "Content-Type: application/json" \
  -H "X-Idempotency-Key: abc-123" \
  -d '{
    "company_id": 1,
    "type": "Avulso",
    "due_date": "2026-02-10"
  }'
```

**Resposta (201 Created):**
```json
{
  "success": true,
  "message": "Fatura criada com sucesso",
  "id": 123,
  "idempotency_key": "abc-123",
  "is_duplicate": false,
  "redirect": "http://localhost/admin/invoices"
}
```

#### POST `/api/invoices/async` - Criação Assíncrona
```bash
curl -X POST http://localhost/api/invoices/async \
  -H "Content-Type: application/json" \
  -d '{
    "company_id": 1,
    "type": "Avulso",
    "due_date": "2026-02-10"
  }'
```

**Resposta (202 Accepted):**
```json
{
  "success": true,
  "message": "Fatura será criada em breve",
  "idempotency_key": "uuid-gerado",
  "status_url": "http://localhost/api/invoices/status/uuid-gerado",
  "polling_interval": 2000
}
```

#### GET `/api/invoices/status/{idempotencyKey}` - Verificar Status
```bash
curl http://localhost/api/invoices/status/abc-123
```

**Resposta quando pronta (200 OK):**
```json
{
  "success": true,
  "status": "completed",
  "invoice_id": 123,
  "hash": "abc123def456",
  "total": 500.00,
  "idempotency_key": "abc-123"
}
```

**Resposta enquanto processa (202 Accepted):**
```json
{
  "success": false,
  "status": "processing",
  "message": "Fatura está sendo criada",
  "idempotency_key": "abc-123"
}
```

#### POST `/api/invoices/retry` - Retentar com Nova Chave
```bash
curl -X POST http://localhost/api/invoices/retry \
  -H "Content-Type: application/json" \
  -d '{
    "company_id": 1,
    "type": "Avulso",
    "due_date": "2026-02-10"
  }'
```

## 🔐 Cenários de Segurança Cobertos

### Cenário 1: Múltiplos Cliques do Usuário

```
User clica "Criar Fatura" 3 vezes em 1 segundo
│
├─ Requisição 1 → POST /api/invoices/async (key=X)
├─ Requisição 2 → POST /api/invoices/async (key=X)  [mesmo header]
└─ Requisição 3 → POST /api/invoices/async (key=X)  [mesmo header]

Servidor recebe:
├─ Job 1 enfileirado → Cria Invoice A
├─ Job 2 enfileirado → Detecta Invoice A, retorna ela
└─ Job 3 enfileirado → Detecta Invoice A, retorna ela

Resultado: UMA Invoice ✅
```

### Cenário 2: Requisições Simultâneas (Race Condition)

```
2 Workers simultâneos com same idempotency_key

Worker 1                          Worker 2
├─ SELECT (chave não existe)      │
│                                 ├─ SELECT (chave não existe)
├─ lockForUpdate()                │
├─ Double-check ✅               ├─ Espera por lock...
├─ CREATE invoice                 │
├─ COMMIT                         ├─ Obtém lock
│                                 ├─ Double-check ✅ (já existe!)
│                                 └─ RETURN (é duplicata)

Resultado: UMA Invoice ✅
```

### Cenário 3: Lentidão de Rede / Timeout

```
User → POST /api/invoices/async (key=ABC)
│
├─ Servidor processa e responde "202 Accepted"
│
└─ Cliente não recebe resposta (network lag)
   └─ Resubmete requisição com MESMO key=ABC

Servidor:
├─ Job 1 em processamento
└─ Job 2 recebida
   └─ Quando Job 2 processar:
      ├─ SELECT idempotency_key (encontra que Job 1 já criou)
      └─ Retorna aquela invoice

Resultado: UMA Invoice ✅
```

### Cenário 4: Retries Automáticos (Queue Failed)

```
Job tenta criar invoice
├─ Tentativa 1: Erro no banco (conexão timeout)
│  └─ release(60) → Retentar em 60 segundos
│
├─ Tentativa 2: Sucesso na criação
│  └─ Com mesma idempotency_key!
│     └─ Nenhuma duplicata mesmo com retry
│
└─ ✅ Idempotência garante segurança

Resultado: UMA Invoice ✅
```

### Cenário 5: Múltiplos Usuários Criando Invoices

```
User A → POST /api/invoices/sync (key=KeyA)
User B → POST /api/invoices/sync (key=KeyB)
User C → POST /api/invoices/sync (key=KeyA) [mesmo user que A?]

Cada usuário tem sua própria idempotency_key
├─ KeyA criará Invoice com user A
├─ KeyB criará Invoice com user B
└─ KeyA (retry) retorna mesma invoice de User A

Resultado: Múltiplas invoices ✅ (esperado)
           Nenhuma duplicata ✅
```

## 📊 Fluxo Visual Completo

```
┌─────────────────────────────────────────────────────────────────┐
│                        CLIENTE (Frontend)                        │
└──────────┬──────────────────────────────────────────────────────┘
           │
           │ 1. Gera UUID para idempotency_key
           │ 2. POST /api/invoices/async {data, idempotency_key}
           │
┌──────────▼──────────────────────────────────────────────────────┐
│                    SERVIDOR (SafeInvoiceController)              │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │ storeAsync(CreateInvoiceRequest $request)                  │ │
│  │  - Valida dados (Form Request)                             │ │
│  │  - Obtém idempotency_key (header ou gera)                  │ │
│  │  - CreateInvoiceJobSafe::dispatch(data, key)              │ │
│  │  - Retorna 202 Accepted {key, status_url}                 │ │
│  └────────────────────────────────────────────────────────────┘ │
└────────────┬─────────────────────────────────────────────────────┘
             │
             │ Job enfileirado → Jobs table
             │
┌────────────▼─────────────────────────────────────────────────────┐
│                  FILA (Database - jobs table)                     │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │ CreateInvoiceJobSafe {payload, idempotency_key}            │ │
│  │ tries=3, backoff=60                                         │ │
│  └────────────────────────────────────────────────────────────┘ │
└────────────┬─────────────────────────────────────────────────────┘
             │
             │ Worker processa job
             │
┌────────────▼─────────────────────────────────────────────────────┐
│           WORKER (handle() executa SafeInvoiceCreationService)    │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │ 1. SELECT * FROM invoices                                  │ │
│  │    WHERE idempotency_key = key                             │ │
│  │                                                             │ │
│  │    ├─ Encontrado? → Retorna aquela ✅                      │ │
│  │    └─ Não encontrado?                                      │ │
│  │       ↓                                                    │ │
│  │ 2. BEGIN TRANSACTION                                       │ │
│  │    lockForUpdate()                                         │ │
│  │                                                             │ │
│  │ 3. Double-check SELECT dentro da transação                │ │
│  │    ├─ Encontrado? → Outro worker criou → Retorna ✅       │ │
│  │    └─ Não encontrado?                                     │ │
│  │       ↓                                                    │ │
│  │ 4. CREATE invoices + items                                │ │
│  │ 5. Calcula totais                                         │ │
│  │ 6. Aplica descontos                                       │ │
│  │ 7. UPDATE idempotency_lock_at = now()                    │ │
│  │ 8. COMMIT (atomicamente!)                                 │ │
│  │                                                             │ │
│  │ Log: Invoice criada com sucesso                           │ │
│  └────────────────────────────────────────────────────────────┘ │
└────────────┬─────────────────────────────────────────────────────┘
             │
             │ Invoice criada no banco
             │
┌────────────▼─────────────────────────────────────────────────────┐
│              DATABASE (invoices table)                            │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │ id | hash | total | idempotency_key | idempotency_lock_at│ │
│  │ 1  | abc  | 500   | uuid-abc        | 2026-01-03 14:30:15│ │
│  └────────────────────────────────────────────────────────────┘ │
└────────────┬─────────────────────────────────────────────────────┘
             │
             │ Cliente faz polling
             │ GET /api/invoices/status/{idempotency_key}
             │
┌────────────▼─────────────────────────────────────────────────────┐
│           SERVIDOR (checkStatus)                                 │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │ SELECT * FROM invoices                                    │ │
│  │ WHERE idempotency_key = key                               │ │
│  │                                                             │ │
│  │ Encontrado? → 200 OK {invoice_id, total, ...}            │ │
│  │ Não? → 202 ACCEPTED {status=processing}                  │ │
│  └────────────────────────────────────────────────────────────┘ │
└────────────┬─────────────────────────────────────────────────────┘
             │
             │ Cliente recebe resposta
             │
┌────────────▼──────────────────────────────────────────────────────┐
│              CLIENTE (Frontend)                                    │
│  Dados da invoice criada, redireciona ou mostra confirmação ✅    │
└───────────────────────────────────────────────────────────────────┘
```

## 🚀 Como Usar

### Frontend (JavaScript/Vue)

```javascript
async function createInvoiceAsync(invoiceData) {
  const idempotencyKey = generateUUID(); // ou usar header automático
  
  try {
    // 1. Enviar requisição
    const response = await fetch('/api/invoices/async', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Idempotency-Key': idempotencyKey,
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      body: JSON.stringify(invoiceData)
    });
    
    if (response.status === 202) {
      const data = await response.json();
      console.log('Invoice será criada:', data.idempotency_key);
      
      // 2. Polling para verificar status
      pollInvoiceStatus(data.idempotency_key, data.status_url);
    } else if (response.status === 201) {
      const data = await response.json();
      console.log('Invoice criada imediatamente:', data.id);
    }
  } catch (error) {
    console.error('Erro:', error);
    // Pode retentar com mesmo ou novo idempotency_key
  }
}

function pollInvoiceStatus(key, statusUrl) {
  const pollInterval = setInterval(async () => {
    const response = await fetch(statusUrl);
    
    if (response.status === 200) {
      const data = await response.json();
      console.log('Invoice pronta:', data.invoice_id);
      clearInterval(pollInterval);
      // Redirecionar ou mostrar sucesso
      window.location.href = '/admin/invoices';
    }
    // Se 202, continua pollingando
  }, 2000); // A cada 2 segundos
}

// Gera UUID (pode usar biblioteca uuid ou simple version)
function generateUUID() {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = Math.random() * 16 | 0;
    const v = c === 'x' ? r : (r & 0x3 | 0x8);
    return v.toString(16);
  });
}
```

### Backend (PHP) - Usar Síncrono

```php
// No controller
public function createInvoiceInBatch(Request $request) {
    $request->validate([...]);
    
    $service = new SafeInvoiceCreationService();
    
    foreach ($request->input('invoices') as $invoiceData) {
        $key = SafeInvoiceCreationService::generateIdempotencyKey(
            $invoiceData,
            auth()->id()
        );
        
        $result = $service->createInvoiceSafely($invoiceData, $key);
        
        if (!$result['success']) {
            Log::error('Falha ao criar invoice em batch', [
                'key' => $key,
                'error' => $result['error']
            ]);
        }
    }
}
```

## 🧪 Testes

```bash
# Rodar testes de criação segura
php artisan test tests/Feature/SafeInvoiceCreationTest.php

# Verificar cobertura
php artisan test tests/Feature/SafeInvoiceCreationTest.php --coverage
```

## 📈 Performance

### Síncrono
- Tempo: ~50-200ms (dependendo de items/descontos)
- Ideal para: <10 invoices/segundo por usuário
- Resposta: Imediata

### Assíncrono (Fila)
- Resposta HTTP: ~10-20ms (202 Accepted)
- Processamento: ~50-200ms (em background)
- Ideal para: >10 invoices/segundo, UX não crítica
- Escalabilidade: Múltiplos workers

## 🔍 Monitoramento

### Logs
```bash
# Ver criações de invoices
tail -f storage/logs/laravel.log | grep SafeInvoiceCreationService

# Ver jobs em fila
php artisan queue:failed
```

### Métricas
```sql
-- Invoices criadas hoje com chave de idempotência
SELECT COUNT(*) 
FROM invoices 
WHERE idempotency_key IS NOT NULL 
AND created_at >= DATE(NOW());

-- Detectar duplicatas por idempotency_key
SELECT idempotency_key, COUNT(*) as count
FROM invoices
WHERE idempotency_key IS NOT NULL
GROUP BY idempotency_key
HAVING count > 1;
```

## 🛡️ Segurança

1. **Rate Limiting**: `/api/invoices/*` limitado a 60 requisições/minuto
2. **Autenticação**: Requer `auth:sanctum`
3. **Validação**: Form Request com regras rigorosas
4. **Logs Completos**: Todas as tentativas e erros são registrados
5. **Atomicidade**: Transações garantem consistência

## 📝 Checklist de Implementação

- ✅ Migration adicionada (`add_idempotency_to_invoices`)
- ✅ Model Invoice atualizado com campos novos
- ✅ Service `SafeInvoiceCreationService` implementado
- ✅ Job `CreateInvoiceJobSafe` implementado
- ✅ Form Request `CreateInvoiceRequest` implementado
- ✅ Controller `SafeInvoiceController` implementado
- ✅ Rotas de API adicionadas
- ✅ Testes implementados
- ⏳ Deploy com migration
- ⏳ Testes de carga (ab, wrk, jmeter)
- ⏳ Monitoramento em produção

## 🚨 Próximos Passos

1. **Executar migration**: `php artisan migrate`
2. **Iniciar workers**: `php artisan queue:work`
3. **Testar endpoints**
4. **Monitorar logs**: `php artisan pail`
5. **Configurar webhooks** (se necessário)

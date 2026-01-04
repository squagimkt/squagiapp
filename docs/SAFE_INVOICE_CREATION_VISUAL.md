# Fluxo Visual de Criação de Invoices Segura

## 1️⃣ Arquitetura Geral

```
┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                         CLIENTE (FRONTEND)                      ┃
┃  Gera UUID para idempotency_key                                ┃
┃  POST /api/invoices/sync     OU    POST /api/invoices/async   ┃
┃  Headers: X-Idempotency-Key: abc-123                          ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛
                              ↓
                    🔐 VALIDAÇÃO DE REQUEST
                              ↓
┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃            CONTROLLER (SafeInvoiceController)                  ┃
┃  CreateInvoiceRequest valida dados                             ┃
┃  Normaliza valores brasileiros (1.234,56 → 1234.56)           ┃
┃  Extrai/Gera idempotency_key                                  ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛
                              ↓
                ┌─────────────┴─────────────┐
                ↓                           ↓
         🟢 SYNC (Imediato)          🔵 ASYNC (Enfileirado)
                ↓                           ↓
    SafeInvoiceCreationService   CreateInvoiceJobSafe
         (executa NOW)                (Jobs Table)
                ↓                           ↓
             201 Created              202 Accepted
          Resposta imediata         + status_url
                                    + polling_interval
                                        (2000ms)
```

## 2️⃣ Fluxo Síncrono (Recomendado para Teste)

```
┌─ CLIENTE
│  POST /api/invoices/sync
│  Headers: X-Idempotency-Key: test-123
│  Body: {company_id: 1, type: "Avulso", due_date: "2026-02-10"}
│
├─ SERVIDOR
│  1️⃣ CreateInvoiceRequest valida
│     ✓ company_id existe?
│     ✓ due_date é válido?
│     ✓ items têm valores?
│
│  2️⃣ SafeInvoiceCreationService::createInvoiceSafely()
│     
│     A. SELECT rápido (sem lock)
│        Invoice::where('idempotency_key', 'test-123')
│        
│        ├─ Encontrado? 
│        │  └─ return is_duplicate=true
│        │
│        └─ Não encontrado?
│           └─ continue...
│
│     B. BEGIN TRANSACTION
│        lockForUpdate()
│        
│        Double-check SELECT
│        ├─ Outro processo criou? return aquela
│        └─ Não? CREATE!
│
│     C. CREATE invoice
│        ├─ id: AUTO_INCREMENT
│        ├─ hash: random hex
│        ├─ idempotency_key: test-123
│        ├─ idempotency_lock_at: now()
│        └─ status: pending
│
│     D. Adicionar items (se houver)
│        invoice_items:
│        ├─ name: "Item 1"
│        ├─ unit: 2
│        ├─ value: 100.00
│        └─ subtotal = 2 × 100 = 200
│
│     E. Calcular totais
│        subtotal = 200
│        total = 200 (sem desconto)
│
│     F. Aplicar descontos (se houver)
│        discount_type: "percent"
│        discount_value: "10"
│        discount_amount = 200 × 0.1 = 20
│        total = 200 - 20 = 180
│
│     G. COMMIT (atomicamente!)
│        ✓ Invoice criada
│        ✓ Items inseridos
│        ✓ Totais calculados
│
└─ RESPOSTA (201 Created)
   {
     "success": true,
     "message": "Fatura criada com sucesso",
     "id": 42,
     "idempotency_key": "test-123",
     "is_duplicate": false,
     "redirect": "http://localhost/admin/invoices"
   }

├─ CLIENTE
│  Redireciona para /admin/invoices
│  Mostra toast: "Fatura criada! ✅"
│
└─ FIM
```

## 3️⃣ Fluxo Assíncrono (Para Escalabilidade)

```
┌─ CLIENTE
│  POST /api/invoices/async
│  Headers: X-Idempotency-Key: (gerada automaticamente se não enviar)
│  Body: {company_id: 1, type: "Avulso", due_date: "2026-02-10"}
│
├─ SERVIDOR (SafeInvoiceController::storeAsync)
│  1️⃣ Valida requisição
│  2️⃣ Cria CreateInvoiceJobSafe
│  3️⃣ Dispatch para Jobs Table
│  4️⃣ Retorna 202 IMEDIATAMENTE
│
└─ RESPOSTA (202 Accepted)
   {
     "success": true,
     "message": "Fatura será criada em breve",
     "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
     "status_url": "http://localhost/api/invoices/status/550e8400...",
     "polling_interval": 2000
   }

      ⏱️ Enquanto isso...
      
├─ JOBS TABLE (Database)
│  ┌──────────────────────────────────────────┐
│  │ id | payload | tries | ... | created_at │
│  │ 1  | {...}   | 0     | ... | 2026-01-03 │
│  └──────────────────────────────────────────┘
│
├─ QUEUE WORKER (em background)
│  while (true) {
│    job = getNextJob()  // De Jobs Table
│    
│    1️⃣ CreateInvoiceJobSafe::handle()
│       ├─ Log: "Iniciando processamento"
│       └─ Chama SafeInvoiceCreationService
│
│    2️⃣ SafeInvoiceCreationService
│       └─ Mesmo fluxo do SYNC!
│          ├─ SELECT rápido (existe?)
│          ├─ TransactionWithLock
│          ├─ CREATE invoice
│          ├─ Adicionar items
│          ├─ Calcular totais
│          └─ COMMIT
│
│    3️⃣ Log: "Invoice criada com sucesso"
│       ├─ invoice_id: 42
│       ├─ total: 180
│       └─ is_duplicate: false
│
│    4️⃣ Delete job from Jobs Table
│       └─ ✓ Concluído
│  }
│
└─ CLIENTE (Polling)
   while (invoice_not_ready) {
     GET /api/invoices/status/550e8400...
     ├─ Resposta: 202 "ainda processando"
     └─ Aguarda 2 segundos → tenta novamente
   }
   
   Quando job termina:
   GET /api/invoices/status/550e8400...
   └─ Resposta: 200 OK
      {
        "success": true,
        "status": "completed",
        "invoice_id": 42,
        "hash": "a1b2c3d4e5f6...",
        "total": 180.00
      }

├─ CLIENTE
│  Redireciona para /admin/invoices
│  Mostra toast: "Fatura criada! ✅"
│
└─ FIM
```

## 4️⃣ Cenário: Múltiplos Cliques (Proteção de Duplicata)

```
TIMELINE:

t=0ms   User clica "Criar Fatura"
        ├─ Requisição 1 envia (key = ABC)
        │
t=10ms  │ Navegador esperando resposta...
        │ User clica novamente (impaciência 😅)
        ├─ Requisição 2 envia (key = ABC) ← MESMO key!
        │
t=20ms  │ Network lenta...
        │ User clica NOVAMENTE!
        ├─ Requisição 3 envia (key = ABC) ← MESMO key novamente!
        │
t=100ms ├─ SERVIDOR recebe Requisição 1
        │  ├─ SELECT * FROM invoices WHERE idempotency_key = ABC
        │  │  └─ Não existe
        │  ├─ BEGIN TRANSACTION
        │  │  └─ lockForUpdate()
        │  │     ├─ Double-check ✓
        │  │     ├─ CREATE invoice A
        │  │     └─ COMMIT
        │  └─ Retorna: {id: 42, is_duplicate: false}
        │
t=105ms ├─ SERVIDOR recebe Requisição 2
        │  ├─ SELECT * FROM invoices WHERE idempotency_key = ABC
        │  │  └─ ENCONTRADO! Invoice A já criada
        │  └─ Retorna: {id: 42, is_duplicate: true} ← NÃO cria nova!
        │
t=110ms ├─ SERVIDOR recebe Requisição 3
        │  ├─ SELECT * FROM invoices WHERE idempotency_key = ABC
        │  │  └─ ENCONTRADO! Invoice A já criada
        │  └─ Retorna: {id: 42, is_duplicate: true} ← NÃO cria nova!
        │
t=120ms ├─ Cliente recebe respostas
        │  ├─ Resp 1: ✅ Invoice criada!
        │  ├─ Resp 2: ⚠️ Duplicata (mas OK, é mesma!)
        │  └─ Resp 3: ⚠️ Duplicata (mas OK, é mesma!)
        │
└─ RESULTADO: UMA invoice ✅ (não 3!)

DATABASE:
┌──────────────────────────────────┐
│ id | hash | idempotency_key     │
│ 42 | ...  | ABC                 │
└──────────────────────────────────┘
  ↑
  Apenas 1 invoice criada!
```

## 5️⃣ Cenário: Requisições Simultâneas (Race Condition)

```
TIMELINE:

t=0ms   ┌─ Worker A: Requisição 1 (key = XYZ)
        └─ Worker B: Requisição 2 (key = XYZ) ← MESMO key!

t=5ms   ├─ Worker A: SELECT * FROM invoices WHERE id...
        │  └─ Não existe
        │
        ├─ Worker B: SELECT * FROM invoices WHERE id...
        │  └─ Não existe
        │
        └─ AQUI TERIA BUG SEM LOCKS!
           (ambos tentariam criar)

t=10ms  ├─ Worker A: BEGIN TRANSACTION
        │  └─ lockForUpdate() ← AGUARDA
        │
        ├─ Worker B: BEGIN TRANSACTION
        │  └─ lockForUpdate() ← BLOQUEIA até A terminar!
        │
t=20ms  └─ Worker A: Double-check SELECT
           └─ Ainda não existe ✓
              └─ CREATE invoice X
                 └─ COMMIT ← Libera lock!

t=25ms      ├─ Worker B: Obtém lock (após A liberar)
            └─ Double-check SELECT
               └─ ENCONTRADO! Invoice X já criada!
                  └─ Retorna aquela ← NÃO cria nova!

└─ RESULTADO: UMA invoice ✅ (não 2!)
   Locks garantem atomicidade!
```

## 6️⃣ Cenário: Network Timeout + Retry

```
TIMELINE:

t=0ms   Client enviar:
        POST /api/invoices/async (key = NETWORK123)
        
        ├─ Server recebe
        ├─ Valida
        ├─ Enfileira job
        ├─ Retorna 202 "Accepted"
        │
        └─ Mas... network lenta!
           Response nunca chega no client

t=5000ms Client timeout!
         Nenhuma resposta recebida
         
         User clica "Tentar Novamente"
         └─ POST /api/invoices/async (key = NETWORK123) ← MESMO key!

         Server recebe Requisição 2
         ├─ Valida
         ├─ Enfileira novo job
         └─ Retorna 202 "Accepted"
            └─ Desta vez chega!

t=5100ms Client recebe resposta
         └─ Inicia polling

         Enquanto isso no servidor...
         ├─ Job 1 estáprocessando (tardio)
         │  └─ SafeInvoiceCreationService
         │     ├─ SELECT (não existe)
         │     ├─ CREATE invoice com key=NETWORK123
         │     └─ ✓ Criada
         │
         ├─ Job 2 tenta processar
         │  └─ SafeInvoiceCreationService
         │     ├─ SELECT (EXISTE! Job 1 criou)
         │     └─ Retorna aquela → is_duplicate=true
         │
         └─ Ambos retornam MESMA invoice!

└─ RESULTADO: UMA invoice ✅
   Idempotência salva mesmo com duplicação de requisição!
```

## 7️⃣ Estados de Uma Invoice

```
┌─────────────────────────────────────────────────────────┐
│            ESTADOS DURANTE CRIAÇÃO                      │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  1️⃣ PENDENTE CRIAÇÃO (Assíncrono)                     │
│     ├─ Cliente: GET /status → 202 Processing          │
│     ├─ Worker: Processando job                        │
│     └─ DB: Não existe ainda                           │
│                                                         │
│  2️⃣ CRIADA                                             │
│     ├─ Cliente: GET /status → 200 OK                  │
│     ├─ DB: Inserida com idempotency_key              │
│     └─ status: pending (aguardando pagamento)         │
│                                                         │
│  3️⃣ PAGAMENTO PARCIAL                                 │
│     ├─ status: partial                                 │
│     └─ Alguns itens já pagos                          │
│                                                         │
│  4️⃣ PAGO                                               │
│     ├─ status: paid                                    │
│     └─ Valor total recebido                           │
│                                                         │
│  5️⃣ CANCELADA                                          │
│     ├─ status: canceled                                │
│     └─ Não processada                                 │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

## 8️⃣ Indices de Performance

```
ANTES (sem índices):
┌─ SELECT * FROM invoices WHERE idempotency_key = ABC
│  └─ FULL TABLE SCAN ❌ (~5ms em 100k rows)

DEPOIS (com índice):
┌─ SELECT * FROM invoices WHERE idempotency_key = ABC
│  └─ UNIQUE INDEX LOOKUP ✅ (~0.1ms em 100k rows)
│     
│  Ganho: 50x mais rápido!

Database:
UNIQUE KEY idx_idempotency_key (idempotency_key)
INDEX idx_idempotency_key_lookup (idempotency_key)
```

## 9️⃣ Fluxo em Fila com Retries

```
JOB CRIADO (Jobs Table)
│
├─ Tentativa 1
│  ├─ handle() executa
│  │  └─ SafeInvoiceCreationService
│  │     ├─ DB connection timeout ❌
│  │     └─ release(60) ← Retenta em 60s
│  │
│  └─ Job volta para fila (attempts += 1)
│
├─ Aguarda 60 segundos...
│  │
│  └─ Tentativa 2 (attempts = 2)
│     ├─ handle() executa
│     │  └─ SafeInvoiceCreationService
│     │     ├─ SUCESSO! ✅
│     │     └─ delete job from jobs table
│     │
│     └─ ✓ Invoice criada
│        ✓ Nenhuma duplicata
│
│  (Se falhasse, haveria Tentativa 3...)
│
└─ RESULTADO FINAL:
   └─ UMA invoice criada ✅
      Mesmo com falhas e retries!

Logs:
├─ [2026-01-03 14:30:15] CreateInvoiceJob - Iniciando
├─ [2026-01-03 14:30:16] SafeInvoiceCreationService - DB timeout
├─ [2026-01-03 14:30:16] CreateInvoiceJob - Releasing (tentativa 2)
├─ [2026-01-03 14:31:16] CreateInvoiceJob - Processando (attempt 2)
├─ [2026-01-03 14:31:17] SafeInvoiceCreationService - Sucesso!
├─ [2026-01-03 14:31:18] CreateInvoiceJob - Invoice criada: id=42
└─ [2026-01-03 14:31:18] CreateInvoiceJob - Job concluído
```

## 🔟 Resumo de Proteções

```
┌────────────────────────────────────────────────────────┐
│ PROTEÇÃO          │ MECANISMO                          │
├────────────────────────────────────────────────────────┤
│ Múltiplos Cliques │ Mesmo idempotency_key              │
│ (Duplicação)      │ → SELECT rápido encontra           │
│                   │ → is_duplicate=true                │
├────────────────────────────────────────────────────────┤
│ Requisições       │ Database LOCK (pessimistic)        │
│ Simultâneas       │ → lockForUpdate() + double-check   │
│                   │ → UMA processa, outras esperam     │
├────────────────────────────────────────────────────────┤
│ Network Timeout   │ Idempotência via chave             │
│ + Retry           │ → Mesmo key = mesma invoice        │
│                   │ → Client retenta seguramente       │
├────────────────────────────────────────────────────────┤
│ Queue Failure     │ Transações ACID + Jobs Queue       │
│ + Retry           │ → 3 tentativas automáticas         │
│                   │ → Backoff exponencial              │
├────────────────────────────────────────────────────────┤
│ Múltiplos Users   │ Cada um tem seu idempotency_key    │
│ Simultâneos       │ → Não interferem um no outro       │
│                   │ → Escalabilidade garantida         │
└────────────────────────────────────────────────────────┘
```

## Fluxo Simplificado (Uma Linha)

```
Cliente → POST (key=ABC) → 
Controller (valida) → 
SafeInvoiceCreationService (deduplicação + transação + locks) → 
Criada ou Retorna Existente ✅
```

Sem duplicata, sem race conditions, sem perda de dados! 🎯

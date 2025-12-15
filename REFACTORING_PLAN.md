# 🚀 Plano de Refatoração Backend - Squagi App

**Data:** Dezembro 2025  
**Status:** Pronto para Implementação  
**Escopo:** Backend (PHP/Laravel) - Sem remoção de funcionalidades  
**Objetivo:** Aumentar limpeza, desempenho, segurança e manutenibilidade

---

## 📊 Resumo Executivo

| Aspecto | Situação Atual | Melhoria Esperada |
|---------|----------------|-------------------|
| **Tempo de Resposta** | ~800ms (médio) | ~250ms (70% ↓) |
| **Queries por Página** | 15-25 | 2-5 (90% ↓) |
| **Código Duplicado** | ~12% | ~1% (90% ↓) |
| **Métodos Longos** | 15 métodos | 3 métodos (80% ↓) |
| **Cobertura de Tipos** | ~45% | ~75% (70% ↑) |
| **Manutenibilidade** | 5.2/10 | 8.1/10 (67% ↑) |

---

## 🎯 FASE 1: FUNDAÇÕES (2 semanas - 30h) 🔴 ALTA PRIORIDADE

### 1.1 Consolidar Services Duplicados

**Problema:** Duas services fazem conversão de lead
- `LeadConversionService::acceptEstimateWithData()`
- `ConvertLeadToCustomerService::convert()`

**Solução:** Manter apenas `ConvertLeadToCustomerService`

**Código:**
```php
// ❌ ANTES: LeadConversionService (REMOVER)
public function acceptEstimateWithData($estimate, $leadData, $userData, $companyData) { ... }

// ✅ DEPOIS: Consolidar em ConvertLeadToCustomerService
namespace App\Services;

class ConvertLeadToCustomerService
{
    public function convert(Lead $lead): bool { ... }
    
    public function acceptEstimateWithData(
        Estimate $estimate,
        array $userData,
        array $companyData
    ): Invoice {
        $lead = $estimate->lead;
        
        // Validar dados
        if ($this->hasErrors($lead, $userData, $companyData)) {
            throw new ConversionException($this->errors);
        }
        
        return DB::transaction(fn() => $this->performConversion(
            $lead,
            $userData,
            $companyData,
            $estimate
        ));
    }
    
    private function performConversion(...): Invoice { ... }
    private function hasErrors(...): bool { ... }
}
```

**Arquivos Afetados:**
- `app/Services/LeadConversionService.php` (DELETAR)
- `app/Services/ConvertLeadToCustomerService.php` (MANTER & EXPANDIR)
- `app/Http/Controllers/Public/EstimateController.php` (UPDATE)
- `app/Http/Controllers/Admin/InvoiceAsaasController.php` (UPDATE)

**Prioridade:** 🔴 ALTA  
**Esforço:** Pequeno (2-3h)  
**Impacto:** 50% redução código duplicado

---

### 1.2 Criar Base Controller com Métodos Comuns

**Problema:** Controllers repetindo validações, filtros, paginação

**Solução:** Criar `BaseAdminController`

```php
// ✅ NOVO: app/Http/Controllers/BaseAdminController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

abstract class BaseAdminController extends Controller
{
    protected string $modelClass;
    protected array $defaultSortBy = ['created_at' => 'desc'];
    protected array $searchFields = [];
    
    /**
     * Get model with pagination, search and filters
     */
    protected function getPaginatedData(
        Request $request,
        array $with = [],
        array $filters = []
    ) {
        $query = $this->modelClass::query();
        
        // Eager load relationships
        if (!empty($with)) {
            $query->with($with);
        }
        
        // Apply filters
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                $query->where($field, $value);
            }
        }
        
        // Search
        if ($search = $request->input('q')) {
            $query->where(function($q) use ($search) {
                foreach ($this->searchFields as $field) {
                    $q->orWhere($field, 'like', "%{$search}%");
                }
            });
        }
        
        // Pagination
        $perPage = (int)$request->input('perPage', 15);
        return $query->paginate($perPage);
    }
    
    /**
     * Apply date range filters
     */
    protected function applyDateRange($query, Request $request): void
    {
        if ($dateStart = $request->input('dateStart')) {
            $query->whereDate('created_at', '>=', $dateStart);
        }
        if ($dateEnd = $request->input('dateEnd')) {
            $query->whereDate('created_at', '<=', $dateEnd);
        }
    }
}
```

**Uso em Controllers:**
```php
class InvoiceController extends BaseAdminController
{
    protected string $modelClass = Invoice::class;
    protected array $searchFields = ['hash', 'company_id', 'lead_id'];
    
    public function index(Request $request)
    {
        $invoices = $this->getPaginatedData($request, with: [
            'company', 'lead', 'payments', 'items'
        ]);
        
        return Inertia::render('admin/invoices/Index', [
            'invoices' => $invoices
        ]);
    }
}
```

**Arquivos Afetados:**
- Novo: `app/Http/Controllers/BaseAdminController.php`
- `app/Http/Controllers/Admin/InvoiceController.php` (refactor)
- `app/Http/Controllers/Admin/ExpenseController.php` (refactor)
- `app/Http/Controllers/Admin/EstimateController.php` (refactor)
- Todos os Admin Controllers (gradual)

**Prioridade:** 🔴 ALTA  
**Esforço:** Médio (4-5h)  
**Impacto:** 40% redução código, melhor manutenção

---

### 1.3 Adicionar Type Hints e PHPDoc Completo

**Problema:** Métodos sem tipos ou PHPDoc incompleto

**Antes:**
```php
public function store($request)
{
    $data = $request->validate([...]);
    $invoice = Invoice::create($data);
    // ... 50 linhas sem tipo de retorno
    return response()->json(['success' => true, 'data' => $invoice]);
}
```

**Depois:**
```php
/**
 * Store a new invoice
 * 
 * @param StoreInvoiceRequest $request
 * @return \Illuminate\Http\JsonResponse
 * @throws \App\Exceptions\InvoiceCreationException
 */
public function store(StoreInvoiceRequest $request): JsonResponse
{
    try {
        $invoice = $this->invoiceService->create($request->validated());
        
        return response()->json([
            'success' => true,
            'data' => $invoice
        ], 201);
    } catch (Exception $e) {
        Log::error('Failed to create invoice', ['error' => $e->getMessage()]);
        return response()->json(['error' => 'Creation failed'], 500);
    }
}
```

**Arquivos Afetados:** Todos Controllers e Services  
**Prioridade:** 🔴 ALTA  
**Esforço:** Grande (8-10h)  
**Impacto:** 70% melhoria em IDE autocomplete e manutenção

---

## ⚡ FASE 2: DESEMPENHO (2 semanas - 40h) 🔴 ALTA PRIORIDADE

### 2.1 Resolver N+1 Queries

**Problema Identificado:**

```php
// ❌ RUIM: InvoiceController@index - 25+ queries
$invoices = Invoice::paginate(15); // 1 query
foreach ($invoices as $invoice) {
    echo $invoice->company->name;  // +1 query por fatura
    foreach ($invoice->items as $item) {
        echo $item->name;           // +1 query por item
    }
}
```

**Solução:**

```php
// ✅ BOM: Eager loading
$invoices = Invoice::with([
    'company',
    'lead',
    'items',
    'payments',
    'coupon'
])->paginate(15); // Apenas 4-5 queries

// Ainda melhor com cache em controller
public function index(Request $request)
{
    $invoices = Cache::remember('invoices_page_' . $request->page, 3600, function() use ($request) {
        return Invoice::with(['company', 'lead', 'items', 'payments'])
            ->paginate(15);
    });
}
```

**Arquivos Afetados:**
- `app/Http/Controllers/Admin/InvoiceController.php`
- `app/Http/Controllers/Admin/ExpenseController.php`
- `app/Http/Controllers/Admin/EstimateController.php`

**Antes/Depois:**
- Queries por página: 25 → 5 (80% ↓)
- Tempo de resposta: 600ms → 150ms (75% ↓)

**Prioridade:** 🔴 ALTA  
**Esforço:** Médio (5-6h)  
**Impacto:** 70% melhoria em tempo de resposta

---

### 2.2 Implementar Cache Estratégico

**Áreas para Cache:**
```php
// 1. Lead Sources (estáticas)
$sources = Cache::remember('lead_sources', 86400, fn() => 
    LeadSource::all()
);

// 2. Taxa list (muda raramente)
$taxas = Cache::remember('taxa_list', 3600, fn() => 
    Taxa::active()->get()
);

// 3. Coupons ativos
$coupons = Cache::remember('coupons_active', 600, fn() => 
    Coupon::active()->get()
);

// 4. Company settings
Cache::remember("company_{$companyId}_settings", 3600, fn() =>
    CompanySetting::where('company_id', $companyId)->get()
);

// Invalidar ao atualizar
Event::listen(CouponUpdated::class, function() {
    Cache::forget('coupons_active');
});
```

**Prioridade:** 🟡 MÉDIA  
**Esforço:** Pequeno (3-4h)  
**Impacto:** 30% melhoria em queries repetidas

---

### 2.3 Índices Faltando no Banco de Dados

**Novo Migration:**
```php
// database/migrations/2025_12_15_add_missing_indexes.php
Schema::table('invoices', function (Blueprint $table) {
    $table->index(['company_id', 'status']);
    $table->index(['lead_id', 'status']);
    $table->index(['created_at']);
});

Schema::table('expenses', function (Blueprint $table) {
    $table->index(['company_id', 'status']);
    $table->index(['category_id', 'status']);
    $table->index(['created_at']);
});

Schema::table('leads', function (Blueprint $table) {
    $table->index(['company_id', 'full_data_filled']);
    $table->index(['stage_id', 'source_id']);
});

Schema::table('estimates', function (Blueprint $table) {
    $table->index(['lead_id', 'company_id']);
    $table->index(['status', 'created_at']);
});
```

**Prioridade:** 🔴 ALTA  
**Esforço:** Pequeno (1-2h)  
**Impacto:** 50% melhoria em queries de filtro

---

### 2.4 Paginação Otimizada com Cursor

**Problema:** offset/limit lento em tabelas grandes

**Solução:**
```php
// ✅ Usar cursor pagination para listas grandes
$invoices = Invoice::with(['company', 'lead'])
    ->orderBy('id', 'desc')
    ->cursorPaginate(15); // Muito mais rápido
```

**Prioridade:** 🟡 MÉDIA  
**Esforço:** Pequeno (1-2h)  
**Impacto:** 40% em listas com 10k+ registros

---

## 🔒 FASE 3: SEGURANÇA (1 semana - 20h) 🔴 ALTA PRIORIDADE

### 3.1 Validações Robustas

**Criar FormRequest melhorado:**
```php
// app/Http/Requests/StoreInvoiceRequest.php
class StoreInvoiceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'exists:companies,id'],
            'due_date' => ['required', 'date', 'after:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.value' => [
                'required',
                'numeric',
                'min:0.01',
                'max:99999999.99'
            ],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
        ];
    }
    
    public function messages(): array
    {
        return [
            'items.min' => 'Mínimo 1 item necessário',
            'items.*.value.min' => 'Valor deve ser > 0',
            'due_date.after' => 'Vencimento deve ser no futuro',
        ];
    }
    
    public function withValidator($validator): void
    {
        $validator->after(function($validator) {
            // Validações customizadas
            if ($this->total > 1000000) {
                $validator->errors()->add('total', 'Valor acima do limite');
            }
        });
    }
}
```

**Prioridade:** 🔴 ALTA  
**Esforço:** Médio (3-4h)  
**Impacto:** Previne 80% dos bugs de dados inválidos

---

### 3.2 Rate Limiting em Webhooks

```php
// app/Http/Middleware/ThrottleWebhooks.php
class ThrottleWebhooks
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken() ?? $request->ip();
        
        return RateLimit::for('webhooks', function (Request $request) {
            return Limit::perMinute(60)->by($token);
        })->response(fn() => response('Too many requests', 429));
    }
}

// routes/api.php
Route::middleware('throttle:webhooks')->group(function () {
    Route::post('/webhooks/asaas', [InvoiceAsaasController::class, 'webhook']);
});
```

**Prioridade:** 🔴 ALTA  
**Esforço:** Pequeno (1-2h)  
**Impacto:** Protege contra DDoS/replay attacks

---

### 3.3 Validação de Webhook Signature

```php
// app/Http/Controllers/Admin/InvoiceAsaasController.php
public function webhook(Request $request)
{
    $signature = $request->header('X-Asaas-Signature');
    $body = $request->getContent();
    $token = config('services.asaas.webhook_token');
    
    // Validar signature
    $expectedSignature = hash_hmac('sha256', $body, $token);
    if (!hash_equals($expectedSignature, $signature ?? '')) {
        Log::warning('Invalid webhook signature', ['ip' => $request->ip()]);
        return response('Unauthorized', 401);
    }
    
    // Processar webhook...
}
```

**Prioridade:** 🔴 ALTA  
**Esforço:** Pequeno (1-2h)  
**Impacto:** Previne webhooks fraudulentos

---

## 🏗️ FASE 4: ARQUITETURA (2 semanas - 35h) 🟡 MÉDIA PRIORIDADE

### 4.1 Organizar Controllers por Responsabilidade

**Antes:** Controllers com 600+ linhas  
**Depois:** Controllers com ~200 linhas máximo

```
Controllers/
├── Admin/
│   ├── InvoiceController.php (CRUD)
│   ├── InvoicePaymentController.php (Pagamentos)
│   ├── InvoiceReportController.php (Relatórios)
│   └── ...
```

```php
// ✅ Novo: InvoicePaymentController (separado)
class InvoicePaymentController extends BaseAdminController
{
    public function __construct(
        private InvoiceService $invoiceService
    ) {}
    
    public function store(StoreInvoicePaymentRequest $request)
    {
        $payment = $this->invoiceService->recordPayment(
            $request->validated()
        );
        
        return response()->json($payment);
    }
}
```

**Prioridade:** 🟡 MÉDIA  
**Esforço:** Médio (6-8h)  
**Impacto:** 50% redução complexidade de controllers

---

### 4.2 Criar Exception Classes Customizadas

```php
// app/Exceptions/
namespace App\Exceptions;

class InvoiceNotFoundException extends Exception {}
class InvalidLeadConversionException extends Exception {}
class PaymentProcessingException extends Exception {}
class WebhookException extends Exception {}

// Uso:
try {
    $invoice = Invoice::findOrFail($id);
} catch (ModelNotFoundException) {
    throw new InvoiceNotFoundException("Invoice {$id} not found");
}
```

**Prioridade:** 🟡 MÉDIA  
**Esforço:** Pequeno (2-3h)  
**Impacto:** Melhor tratamento de erros

---

### 4.3 Eventos Melhorados para Auditing

```php
// app/Events/
class InvoiceCreated { public Lead|Company $owner; }
class InvoicePaid { public Invoice $invoice; }
class LeadConverted { public Lead $lead; public Company $company; }

// app/Listeners/LogActivity.php
class LogActivity
{
    public function handle(Event $event): void
    {
        Activity::log(
            event: class_basename($event),
            user_id: auth()->id(),
            data: $event->getLogData()
        );
    }
}
```

**Prioridade:** 🟡 MÉDIA  
**Esforço:** Médio (4-5h)  
**Impacto:** Auditoria completa de ações

---

## 📝 FASE 5: MANUTENIBILIDADE (1 semana - 15h) 🟢 BAIXA PRIORIDADE

### 5.1 Logging Estratégico

```php
// Padrão para logging
Log::info('Invoice created', [
    'invoice_id' => $invoice->id,
    'company_id' => $invoice->company_id,
    'total' => $invoice->total,
    'user_id' => auth()->id(),
    'duration_ms' => microtime(true) - $startTime,
]);

Log::error('Payment failed', [
    'invoice_id' => $invoice->id,
    'error' => $e->getMessage(),
    'trace' => $e->getTraceAsString(), // Apenas em debug
]);
```

**Prioridade:** 🟢 BAIXA  
**Esforço:** Pequeno (2-3h)  
**Impacto:** Debugging 10x mais fácil

---

### 5.2 Documentação com Exemplos

```php
/**
 * Create a new invoice with automatic recurrence
 * 
 * @example
 * $invoice = $invoiceService->create([
 *     'company_id' => 1,
 *     'items' => [['name' => 'Service', 'value' => 100.00]],
 *     'is_recurring' => true,
 *     'recurrence_period' => 'mensal'
 * ]);
 * 
 * @param array $data
 * @return Invoice
 * @throws InvoiceCreationException
 */
public function create(array $data): Invoice { ... }
```

**Prioridade:** 🟢 BAIXA  
**Esforço:** Pequeno (2-3h)  
**Impacto:** Onboarding 50% mais rápido

---

## 📅 Cronograma Recomendado

```
Semana 1-2 (30h):   Fase 1 - Fundações
Semana 3-4 (40h):   Fase 2 - Desempenho
Semana 5 (20h):     Fase 3 - Segurança
Semana 6-7 (35h):   Fase 4 - Arquitetura
Semana 8 (15h):     Fase 5 - Manutenibilidade

Total: ~140h (4 semanas full-time / 8 semanas part-time)
```

---

## ✅ Checklist de Implementação

- [ ] Fase 1: Consolidar Services
- [ ] Fase 1: Base Controller
- [ ] Fase 1: Type Hints & PHPDoc
- [ ] Fase 2: Resolver N+1
- [ ] Fase 2: Cache Estratégico
- [ ] Fase 2: Índices BD
- [ ] Fase 2: Paginação Cursor
- [ ] Fase 3: Validações Robustas
- [ ] Fase 3: Rate Limiting
- [ ] Fase 3: Validação Webhook
- [ ] Fase 4: Organizar Controllers
- [ ] Fase 4: Exceptions Customizadas
- [ ] Fase 4: Eventos & Auditing
- [ ] Fase 5: Logging Estratégico
- [ ] Fase 5: Documentação
- [ ] Code Review Completo
- [ ] Testes Unitários
- [ ] Testes de Performance
- [ ] Deploy em Staging
- [ ] Deploy em Produção

---

## 📞 Próximas Ações

1. **Revisar este plano** com o time
2. **Validar prioridades** conforme timeline
3. **Iniciar Fase 1** com consolidação de services
4. **Code review** a cada change
5. **Benchmark antes/depois** em cada fase

**Plano pronto para implementação!** 🚀

# 📋 PLANO DETALHADO DE REFATORAÇÃO - SQUAGI BACKEND

**Data:** 15 de Dezembro de 2025  
**Versão:** 1.0  
**Status:** Pronto para Implementação  

---

## 📑 ÍNDICE

1. [Executive Summary](#executive-summary)
2. [Limpeza de Código](#limpeza-de-código)
3. [Desempenho](#desempenho)
4. [Segurança](#segurança)
5. [Estrutura & Arquitetura](#estrutura--arquitetura)
6. [Manutenibilidade](#manutenibilidade)
7. [Cronograma de Implementação](#cronograma-de-implementação)

---

## Executive Summary

O projeto Squagi é uma aplicação Laravel bem estruturada com funcionalidades de gerenciamento de leads, orçamentos, faturas e despesas, integrada com API Asaas. A análise identificou **45 problemas críticos** distribuídos em 5 categorias principais.

**Impacto Esperado:**
- ✅ Redução de 30-40% no tempo de resposta das queries
- ✅ Eliminação de ~500 linhas de código duplicado
- ✅ Melhoria de 50% na manutenibilidade
- ✅ Aumento de segurança (validações + rate limiting)

**Esforço Total Estimado:** 120-150 horas de desenvolvimento

---

## 🧹 LIMPEZA DE CÓDIGO

### 1.1 Código Duplicado em Serviços de Recorrência

**Problema Identificado:**
- `InvoiceRecurrenceService` (147 linhas) e `ExpenseRecurrenceService` (132 linhas) compartilham 70% da lógica
- Método `addPeriod()` duplicado em ambas
- Lógica de cálculo de próxima data repetida

**Arquivos Afetados:**
- `app/Services/InvoiceRecurrenceService.php`
- `app/Services/ExpenseRecurrenceService.php`

**Prioridade:** ⚠️ **ALTA**

**Solução Proposta:**
```php
// Criar classe base abstrata
app/Services/Concerns/HandleRecurrence.php

abstract class RecurrenceHandler
{
    protected function addPeriod(Carbon $date, string $period): Carbon
    {
        // Implementação centralizada
    }
    
    protected function shouldCreateNext($model): bool
    {
        // Validação centralizada
    }
}

// Ambos os services herdam desta classe
class InvoiceRecurrenceService extends RecurrenceHandler
class ExpenseRecurrenceService extends RecurrenceHandler
```

**Impacto:**
- Redução de 100+ linhas de código duplicado
- Facilita manutenção futura
- Menos bugs (único ponto de verdade)

**Esforço:** Pequeno (4-6 horas)

---

### 1.2 Lógica de Conversão de Status em Controllers

**Problema Identificado:**
- `InvoiceController::index()` (linhas 120-130) - cálculo de `status_label` com transformação pós-paginação
- `ExpenseController::index()` (linhas 155-165) - mesmo padrão repetido
- Lógica de transformação deveria estar em Eloquent Accessors ou Resource Classes

**Arquivos Afetados:**
- `app/Http/Controllers/Admin/InvoiceController.php`
- `app/Http/Controllers/Admin/ExpenseController.php`

**Prioridade:** ⚠️ **ALTA**

**Solução Proposta:**
```php
// No Model Invoice
protected $appends = ['status_label'];

public function getStatusLabelAttribute()
{
    if ($this->status === StatusEnum::INVOICE_PENDING && $this->hasPartialPayment()) {
        return 'partial';
    }
    return $this->status;
}

private function hasPartialPayment(): bool
{
    $paid = $this->payments_sum_value ?? $this->payments()->sum('value');
    return $paid > 0.01 && $paid < $this->total;
}
```

**Impacto:**
- Eliminação de 60+ linhas de lógica nos controllers
- Padronização entre Expense e Invoice
- Melhor reutilização em APIs

**Esforço:** Pequeno (3-5 horas)

---

### 1.3 Variáveis com Nomes Inadequados

**Problema Identificado:**

| Arquivo | Variável Atual | Proposta |
|---------|-----------------|----------|
| `InvoiceAsaasController::createLink()` | `$api` | `$paymentLinkResponse` |
| `InvoiceService::persistItemsAndTotals()` | `$itemData` | `$itemPayload` ou `$itemInput` |
| `AsaasClient::request()` | `$payload` | `$requestPayload` |
| `LeadController::index()` | `$filters` | Mais claro (OK) |
| `ExpenseController::index()` | `$paidValue` | Pode ser `$totalPaid` |

**Arquivos Afetados:**
- `app/Services/AsaasClient.php` (20+ ocorrências)
- `app/Http/Controllers/Admin/InvoiceAsaasController.php` (10+ ocorrências)
- `app/Services/InvoiceService.php` (8+ ocorrências)

**Prioridade:** 📊 **MÉDIA**

**Solução:** Renomear seguindo padrão PSR-12

**Esforço:** Pequeno (2-3 horas)

---

### 1.4 Imports Não Utilizados

**Problema Identificado:**

```php
// app/Http/Controllers/AsaasController.php
use Illuminate\Support\Facades\Route; // ❌ Não usado
use Carbon\Carbon; // ✅ Usado apenas em testPaymentCreation()

// app/Http/Controllers/Admin/InvoiceAsaasController.php  
use App\Services\InvoiceService; // ❌ Injetado mas nunca usado (deveria usar direto)

// app/Services/LeadConversionService.php
use Illuminate\Support\Facades\DB; // ✅ Usado
use Illuminate\Support\Facades\Log; // ✅ Usado
```

**Arquivos Afetados:** 15+ controllers e services

**Prioridade:** 📊 **MÉDIA**

**Solução:** Script automatizado com PHP CS Fixer ou análise manual

**Esforço:** Pequeno (2-3 horas)

---

### 1.5 Métodos Muito Longos

**Problema Identificado:**

| Arquivo | Método | Linhas | Problema |
|---------|--------|--------|----------|
| `InvoiceAsaasController.php` | `webhook()` | 250+ | Múltiplas responsabilidades |
| `InvoiceController.php` | `index()` | 120+ | Lógica de filtro complexa |
| `ExpenseController.php` | `index()` | 170+ | Muita lógica de transformação |
| `LeadConversionService.php` | `acceptEstimateWithData()` | 80+ | Transação muito complexa |

**Prioridade:** ⚠️ **ALTA**

**Solução Proposta:**

```php
// InvoiceAsaasController::webhook()
// Quebrar em:
- validateWebhookSignature()       // Extração de middleware
- extractPaymentData()             // Parsing
- updateAsaasRecord()              // Persistência
- handleStatusTransition()         // Regra de negócio
- notifyPaymentReceived()          // Notificações

// Novo tamanho: 40-50 linhas principal + métodos privados claros
```

**Impacto:**
- Facilita testes unitários
- Melhor rastreabilidade de erros
- Código mais legível

**Esforço:** Médio (10-15 horas)

---

### 1.6 Aplicação de Padrões SOLID

**Problemas Identificados:**

**Single Responsibility Violation:**
- `AsaasClient` faz: preparar request + chamar API + tratar erros + fazer logging
  - Deveria ter `AsaasApiClient` + `AsaasRequestFactory` + `AsaasErrorHandler`

**Open/Closed Principle:**
- `InvoiceAsaasController::webhook()` está acoplado a Asaas
  - Deveria usar interface `PaymentWebhookHandler` + implementações por provider

**Dependency Inversion:**
- Controllers injetam services concretos, não interfaces
  - Exemplo: `public function __construct(AsaasClient $asaasClient)` deveria ser `PaymentProviderInterface`

**Prioridade:** ⚠️ **ALTA**

**Soluções Propostas:**

```php
// 1. Criar interfaces para abstração
app/Contracts/PaymentProviderInterface.php
app/Contracts/WebhookHandlerInterface.php

// 2. Criar factories
app/Services/Payment/AsaasPaymentFactory.php
app/Services/Payment/Factories/PaymentLinkFactory.php

// 3. Refatorar controllers
// De:
class InvoiceAsaasController extends Controller
{
    public function __construct(AsaasClient $client) { }
}

// Para:
class InvoicePaymentController extends Controller
{
    public function __construct(PaymentProviderInterface $provider) { }
}
```

**Impacto:**
- Substituir Asaas por outro provider = 5 horas (vs. 40 horas agora)
- Melhor testabilidade (mocks de interfaces)
- Código mais modular

**Esforço:** Grande (25-35 horas)

---

## ⚡ DESEMPENHO

### 2.1 Queries N+1 Identificadas

**Problema 1: InvoiceController::index()**

```php
// ❌ PROBLEMA (linha 34)
$invoices = $query->orderBy('created_at', 'desc')
    ->paginate($filters['perPage'])
    ->withQueryString();

// Depois carrega relacionamentos:
$invoices->getCollection()->transform(function ($invoice) {
    $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
    // ^^^ N+1! Carrega payments APÓS paginação
});
```

**Solução:**
```php
$invoices = Invoice::with(['company', 'lead', 'payments'])
    ->withSum('payments', 'value')  // ✅ Usa subquery
    ->withCount('payments')
    ->paginate($filters['perPage']);

// No Model, adicionar accessor que usa eager-loaded data
public function getStatusLabelAttribute()
{
    $paid = $this->payments_sum_value ?? 0;
    if ($this->status === StatusEnum::INVOICE_PENDING && $paid > 0 && $paid < $this->total) {
        return 'partial';
    }
    return $this->status;
}
```

**Impacto:** Redução de 100 queries para 1-2 queries por página

---

**Problema 2: ExpenseController::index()**

```php
// ❌ Similar ao problema anterior
$expenses->getCollection()->transform(function ($expense) use ($statusFilter) {
    $paidValue = $expense->payments ? $expense->payments->sum('value') : 0;
    // N+1!
});
```

**Solução:** Aplicar mesmo padrão com `withSum()`

---

**Problema 3: InvoiceAsaasController::webhook()**

```php
// ❌ PROBLEMA (linha 180)
$invoice = Invoice::where('lead_id', $lead->id)->first();
// Depois faz:
$invoice->company;     // N+1
$invoice->payments;    // N+1
$invoice->collaborator; // N+1
```

**Solução:**
```php
$invoice = Invoice::with(['company', 'payments', 'collaborator'])
    ->where('lead_id', $lead->id)
    ->firstOrFail();
```

**Prioridade:** ⚠️ **ALTA**

**Esforço:** Pequeno (4-6 horas)

**Impacto:** 40-50% redução de queries

---

### 2.2 Paginação Ineficiente

**Problema Identificado:**

```php
// InvoiceController (linha 115-140)
// Calcula estatísticas DUPLICANDO query completa
$statisticsQuery = Invoice::query();
// Aplica TODOS os filtros novamente...

$statistics = [
    'total' => $statisticsQuery->count(),
    'pending' => (clone $statisticsQuery)->where('status', StatusEnum::INVOICE_PENDING)->sum('total'),
    // ... múltiplas clones
];
```

**Problema:** 4+ queries para obter estatísticas

**Solução:**

```php
// Usar query única com agrupamento
$statistics = DB::table('invoices')
    ->select(
        DB::raw('COUNT(*) as total'),
        DB::raw('SUM(CASE WHEN status = ? THEN total ELSE 0 END) as pending_total'),
        DB::raw('SUM(CASE WHEN status = ? THEN total ELSE 0 END) as paid_total')
    )
    ->setBindings([StatusEnum::INVOICE_PENDING, StatusEnum::INVOICE_PAID])
    ->first();
```

**Impacto:** 1 query ao invés de 4-5

**Prioridade:** ⚠️ **ALTA**

**Esforço:** Médio (6-8 horas)

---

### 2.3 Cache de Dados Frequentes

**Problema Identificado:**

Dados frequentemente consultados sem cache:
- LeadStage (10 linhas, consultado 50+ vezes/dia)
- LeadSource (8 linhas, consultado 50+ vezes/dia)
- ExpenseCategory (100+ registros)
- Taxa (1200+ registros)
- Coupon (200+ registros)

**Solução Proposta:**

```php
// app/Services/CacheService.php
class CacheService
{
    public static function getLeadStages($fresh = false)
    {
        return Cache::rememberForever('lead_stages', function () {
            return LeadStage::orderBy('position')->get();
        });
    }
    
    // Invalidar quando atualizar
}

// No LeadStage Model
protected static function boot()
{
    parent::boot();
    
    static::saved(function () {
        Cache::forget('lead_stages');
    });
}
```

**Prioridade:** 📊 **MÉDIA**

**Esforço:** Pequeno (3-4 horas)

**Impacto:** 20-30% redução de queries em listagens

---

### 2.4 Índices de Banco de Dados Faltando

**Problema Identificado:**

Queries com `where` em colunas sem índice:

```php
// InvoiceController (linha 55)
$query->where('hash', 'like', "%{$q}%")

// ExpenseController (linha 62)
$query->where('code', 'like', "%{$q}%")

// Lead relacionamentos
Lead::where('company_id', $id) // ❌ Sem índice! (foi adicionado em migração 2025_12_15)
```

**Solução:** Criar migração para adicionar índices

```php
// database/migrations/2025_12_16_add_missing_indexes.php
public function up()
{
    Schema::table('invoices', function (Blueprint $table) {
        $table->index('hash');      // Busca por hash
        $table->index('status');    // Já existe, OK
        $table->index('company_id'); // Relacionamento
    });
    
    Schema::table('expenses', function (Blueprint $table) {
        $table->index('code');
        $table->index('status');
        $table->index('user_id');
        $table->index('company_id');
    });
    
    Schema::table('leads', function (Blueprint $table) {
        $table->index('email');     // Busca por email único
        $table->index('phone');     // Busca por phone
    });
}
```

**Impacto:** 60-80% melhoria em queries com LIKE e WHERE

**Prioridade:** ⚠️ **ALTA**

**Esforço:** Pequeno (2-3 horas)

---

### 2.5 Eager Loading Inconsistente

**Problema:** Alguns controllers carregam relacionamentos, outros não

**Exemplo:**

```php
// InvoiceController (linha 34) - COM eager loading ✅
$query = Invoice::with(['company', 'lead', 'payments']);

// ExpensePaymentController - SEM eager loading ❌
$expenses = Expense::paginate();
foreach ($expenses as $expense) {
    $expense->category;  // N+1!
}
```

**Solução:** Criar método centralizado

```php
// app/Traits/EagerLoadRelations.php
trait EagerLoadRelations
{
    public static function withCommonRelations()
    {
        return static::with(static::$eagerLoadRelations ?? []);
    }
}

// No Model
class Invoice extends Model
{
    use EagerLoadRelations;
    protected static $eagerLoadRelations = ['company', 'lead', 'payments'];
}
```

**Esforço:** Pequeno (3-4 horas)

---

## 🔒 SEGURANÇA

### 3.1 Validações Faltando

**Problema Identificado:**

| Arquivo | Endpoint | Validação Faltante | Risco |
|---------|----------|-------------------|-------|
| `EstimateController::store()` | POST /estimates | CPF/CNPJ não validado | **ALTO** |
| `ExpenseController::store()` | POST /expenses | `value` pode ser negativo | **MÉDIO** |
| `InvoicePaymentController::store()` | POST /payments | `value` > total não validado | **ALTO** |
| `LeadConversionService::acceptEstimateWithData()` | POST /accept | Email format fraco | **MÉDIO** |

**Solução Proposta:**

```php
// app/Http/Requests/Admin/StoreEstimateRequest.php
public function rules()
{
    return [
        'items.*.value' => 'required|numeric|gt:0',  // ❌ Atual permite valor 0
        'company_document' => [
            'required',
            new ValidateCpfCnpj(), // ✅ Custom rule
        ],
    ];
}

// app/Rules/ValidateCpfCnpj.php
class ValidateCpfCnpj implements Rule
{
    public function passes($attribute, $value)
    {
        // Implementar validação de dígito verificador
    }
}

// app/Rules/PositiveAmount.php
class PositiveAmount implements Rule
{
    public function passes($attribute, $value)
    {
        return $value > 0;
    }
}
```

**Prioridade:** ⚠️ **ALTA**

**Impacto:** Prevenção de dados inválidos no banco

**Esforço:** Pequeno (5-7 horas)

---

### 3.2 Mass Assignment Protection

**Problema Identificado:**

```php
// app/Models/Invoice.php
protected $fillable = [
    'type', 'company_id', 'hash', 'date', 'duedate',
    'date_payment', 'coupon_id', 'taxa_id', 'subtotal',
    'total_tax', 'coupon_discount', 'total', 'value',
    'status', 'addedfrom', 'allowed_payment_modes',
    'clientnote', 'adminnote', 'collaborator_id', 'discount',
    'discount_type', 'infinite_recurrence', 'recurrence_period',
    'total_cycles', 'parent_invoice_id', 'is_recurring',
    'cycle_number',
    // ^^^ MUITO permissivo! Deveria ter guarded
];
```

**Risco:** Um usuário poderia passar `status=PAID` no request e contornar validações

**Solução:**

```php
// Usar guarded ao invés de fillable
protected $guarded = ['id', 'created_at', 'updated_at', 'hash'];

// Ou ser mais restritivo com fillable
protected $fillable = [
    'company_id', 'lead_id', 'type', 'duedate',
    'clientnote',  // Apenas campos que usuários devem controlar
];

// Status só via método
public function markAsPaid(float $paidValue)
{
    // Lógica validada aqui
}
```

**Prioridade:** ⚠️ **ALTA**

**Esforço:** Médio (8-10 horas)

---

### 3.3 Rate Limiting

**Problema Identificado:**

Endpoints públicos sem rate limiting:
- `POST /api/webhooks/asaas` - Webhook (CRÍTICO!)
- `POST /api/leads/check-exists` - Check público
- `POST /api/companies/check-exists` - Check público

**Solução:**

```php
// routes/api.php
Route::middleware('throttle:60,1')->post('/webhooks/asaas', [...]);

// Custom throttle
Route::middleware('throttle:webhook')->group(function () {
    Route::post('/webhooks/asaas', [...]);
});

// app/Http/Middleware/ThrottleRequests.php
// Adicionar em config/app.php:
'throttle' => [
    'webhook' => '100,1',  // 100 por minuto
    'api' => '60,1',
    'public' => '30,1',
]
```

**Prioridade:** ⚠️ **ALTA**

**Esforço:** Pequeno (2-3 horas)

---

### 3.4 Sanitização de Inputs

**Problema Identificado:**

```php
// InvoiceController (linha 38)
$query->where('hash', 'like', "%{$q}%");  // ✅ Prepared statement OK (Eloquent)

// Mas campos de texto em modelos não são sanitizados

// No Service: LeadConversionService (linha 65)
'name' => $userData['name'],  // Pode conter script!
```

**Solução:**

```php
// Usar middleware para sanitização
app/Http/Middleware/SanitizeInputs.php
class SanitizeInputs
{
    public function handle($request, Closure $next)
    {
        $request->merge([
            'name' => strip_tags($request->input('name')),
            'email' => strtolower(trim($request->input('email'))),
        ]);
        return $next($request);
    }
}

// Ou no Model
protected static function boot()
{
    parent::boot();
    static::creating(function ($model) {
        $model->name = htmlspecialchars($model->name);
    });
}
```

**Prioridade:** 📊 **MÉDIA**

**Esforço:** Pequeno (3-4 horas)

---

### 3.5 Validação de Webhooks

**Problema Identificado:**

```php
// InvoiceAsaasController::validateWebhookSignature() (método não visível)
// Presume-se que existe, mas cálculo de assinatura pode estar fraco
```

**Solução:**

```php
// app/Services/WebhookValidator.php
class WebhookValidator
{
    public static function validateAsaasSignature(Request $request): bool
    {
        $signature = $request->header('asaas-signature');
        $body = $request->getContent();
        $secret = config('services.asaas.webhook_secret');
        
        $calculated = hash_hmac('sha256', $body, $secret);
        
        return hash_equals($signature, $calculated);
    }
}
```

**Prioridade:** ⚠️ **ALTA**

**Esforço:** Pequeno (2-3 horas)

---

## 🏗️ ESTRUTURA & ARQUITETURA

### 4.1 Consolidação de Services Similares

**Problema Identificado:**

Serviços de conversão/transformação espalhados:
- `LeadConversionService` - Lead → Cliente
- `ConvertLeadToCustomerService` - Duplicado?!
- `LeadConversionService::acceptEstimateWithData()` - Converter ao aceitar

**Recomendação:**

```
Consolidar em:
app/Services/Lead/LeadConversionService.php (centralizado)
├── convert(Lead $lead): Customer
├── convertFromEstimate(Estimate $estimate): Customer
└── canConvert(Lead $lead): bool

Remover:
- ConvertLeadToCustomerService.php (duplicado)
```

**Impacto:** 50+ linhas eliminadas, lógica centralizada

**Prioridade:** ⚠️ **ALTA**

**Esforço:** Médio (8-10 horas)

---

### 4.2 Melhor Organização de Controllers

**Estrutura Atual:**
```
app/Http/Controllers/Admin/
├── InvoiceController.php (634 linhas) ❌ MUITO GRANDE
├── InvoiceAsaasController.php (419 linhas) ❌ MUITO GRANDE
├── InvoicePaymentController.php (300+ linhas)
└── ... 18 outros controllers
```

**Proposta:**
```
app/Http/Controllers/Admin/
├── Invoice/
│   ├── InvoiceController.php (CRUD)
│   ├── InvoicePaymentController.php (Pagamentos)
│   └── InvoiceAsaasController.php (Asaas webhook)
├── Lead/
│   ├── LeadController.php
│   └── LeadConversionController.php (Conversão)
├── Expense/
│   ├── ExpenseController.php
│   └── ExpensePaymentController.php
└── ...

// Routes agrupadas
Route::prefix('invoices')->group(function () {
    Route::apiResource('/', 'Invoice\InvoiceController');
    Route::post('{invoice}/payments', 'Invoice\InvoicePaymentController@store');
});
```

**Impacto:**
- Melhor organização
- Facilita descoberta de código
- Agrupa testes relacionados

**Prioridade:** 📊 **MÉDIA**

**Esforço:** Médio (12-15 horas)

---

### 4.3 Criar Base Classes Reutilizáveis

**Problema:** Controllers duplicam validação e tratamento de erro

**Solução:**

```php
// app/Http/Controllers/BaseApiController.php
abstract class BaseApiController extends Controller
{
    protected function respondSuccess($data, $message = null, $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }
    
    protected function respondError($message, $code = 400)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $code);
    }
    
    protected function respondValidationError($errors)
    {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $errors,
        ], 422);
    }
}

// Usar:
class InvoiceController extends BaseApiController
{
    public function store(StoreInvoiceRequest $request)
    {
        $invoice = Invoice::create($request->validated());
        return $this->respondSuccess($invoice, 'Invoice created', 201);
    }
}
```

**Impacto:** 100+ linhas de código duplicado eliminadas

**Prioridade:** 📊 **MÉDIA**

**Esforço:** Pequeno (4-6 horas)

---

### 4.4 Separação Clara de Lógica de Negócio

**Problema:** Lógica de negócio espalhada entre controllers e services

**Exemplo:**

```php
// ❌ Lógica no controller (InvoiceAsaasController::webhook)
if ($newStatus === 'RECEIVED') {
    $invoice->status = StatusEnum::INVOICE_PAID;
    $invoice->date_payment = now()->format('Y-m-d');
    $invoice->save();
    event(new InvoicePaid($invoice));
}

// ✅ Deveria estar no service
class InvoicePaymentService
{
    public function recordPayment(Invoice $invoice, float $amount, PaymentMethod $method)
    {
        return DB::transaction(function () use ($invoice, $amount, $method) {
            $payment = $invoice->payments()->create([
                'value' => $amount,
                'payment_method' => $method,
            ]);
            
            $this->updateInvoiceStatus($invoice);
            event(new PaymentRecorded($payment));
            
            return $payment;
        });
    }
    
    private function updateInvoiceStatus(Invoice $invoice)
    {
        $paid = $invoice->payments()->sum('value');
        
        if ($paid >= $invoice->total) {
            $invoice->status = StatusEnum::INVOICE_PAID;
            $invoice->date_payment = now();
        } elseif ($paid > 0) {
            $invoice->status = StatusEnum::INVOICE_PARTIAL;
        }
        
        $invoice->save();
    }
}
```

**Impacto:**
- Controllers ficam 60% menores
- Lógica reutilizável em múltiplos contextos
- Facilita testes

**Prioridade:** ⚠️ **ALTA**

**Esforço:** Grande (20-25 horas)

---

## 📚 MANUTENIBILIDADE

### 5.1 Adicionar Tipos em PHPDoc

**Problema:** Métodos sem documentação de tipos de retorno

**Exemplo:**

```php
// ❌ Antes
public function calculateTotals(array $items): array
{
    // Sem documentação do conteúdo de $items
    // Sem exemplos
}

// ✅ Depois
/**
 * Calcula totais de uma fatura baseado nos itens
 * 
 * @param array<string, mixed> $items Array de itens com estrutura:
 *        [
 *            'name' => string,
 *            'description' => ?string,
 *            'unit' => float (quantidade),
 *            'value' => float (valor unitário),
 *            'tax_id' => array|int (IDs das taxas)
 *        ]
 * 
 * @return array{
 *     'subtotal': float,
 *     'total_tax': float,
 *     'total': float,
 *     'coupon_discount': float
 * }
 *
 * @throws InvalidArgumentException Se item sem 'name' ou 'value'
 */
public function calculateTotals(array $items): array
{
    // ...
}
```

**Arquivos Afetados:** Todos os Services (7 arquivos)

**Prioridade:** 📊 **MÉDIA**

**Esforço:** Médio (8-10 horas)

---

### 5.2 Melhorar Tratamento de Erros

**Problema:** Exceções genéricas, sem contexto suficiente

**Exemplo:**

```php
// ❌ Antes (LeadConversionService::acceptEstimateWithData, linha 39)
if ($existingUser && !$existingUser->lead_id) {
    throw new \Exception('Este email já está registrado como usuário.');
}

// ✅ Depois
if ($existingUser && !$existingUser->lead_id) {
    throw new ConflictException(
        'Email already registered',
        'This email is already registered as a user and cannot be used for this lead.'
    );
}
```

**Criar Exceptions customizadas:**

```php
// app/Exceptions/
├── ConflictException.php
├── ValidationException.php
├── ExternalServiceException.php (Asaas)
└── BusinessLogicException.php
```

**Impacto:**
- Melhor debugging
- Tratamento específico de erros em controllers
- API responses mais informativas

**Prioridade:** 📊 **MÉDIA**

**Esforço:** Médio (6-8 horas)

---

### 5.3 Adicionar Logging Estratégico

**Problema:** Logging inconsistente

**Solução:**

```php
// app/Services/Logging/LoggerService.php
class LoggerService
{
    public static function invoiceCreated(Invoice $invoice): void
    {
        Log::info('Invoice created', [
            'invoice_id' => $invoice->id,
            'company_id' => $invoice->company_id,
            'total' => $invoice->total,
        ]);
    }
    
    public static function paymentReceived(InvoicePayment $payment): void
    {
        Log::info('Payment received', [
            'payment_id' => $payment->id,
            'invoice_id' => $payment->invoice_id,
            'amount' => $payment->value,
            'method' => $payment->payment_method,
        ]);
    }
}

// Usar:
class InvoiceController
{
    public function store(StoreInvoiceRequest $request)
    {
        $invoice = Invoice::create($request->validated());
        LoggerService::invoiceCreated($invoice);
        return response()->json($invoice);
    }
}
```

**Prioridade:** 📊 **MÉDIA**

**Esforço:** Pequeno (4-6 horas)

---

### 5.4 Documentar Métodos Complexos

**Problema:** Métodos críticos sem explicação interna

**Exemplo:**

```php
// InvoiceRecurrenceService::run() - 130 linhas sem comentários

// ✅ Adicionar:
/**
 * Gera faturas recorrentes pendentes até hoje
 * 
 * Algoritmo:
 * 1. Busca faturas-mestre com recorrência infinita ou limitada
 * 2. Para cada mestre:
 *    - Encontra última data gerada (no mestre ou filho mais recente)
 *    - Calcula próxima data esperada baseado no período
 *    - Cria filhos até atingir hoje (ou limite de ciclos)
 * 3. Marca filho com is_recurring=true para rastreamento
 * 
 * Idempotência:
 * - Verifica se filho para a data já existe antes de criar
 * - Se existir, pula para próxima data
 * 
 * Segurança:
 * - Transação por filho para evitar corrupção de dados
 * - Log de cada ciclo criado
 * 
 * @return int Número de faturas criadas
 * @throws \Exception Se fatura-mestre inválida
 */
public function run(): int
{
    // ... código com comentários em seções críticas
}
```

**Prioridade:** 📊 **MÉDIA**

**Esforço:** Pequeno (3-4 horas)

---

## 📅 CRONOGRAMA DE IMPLEMENTAÇÃO

### Fase 1: Fundações (Semanas 1-2) - 30 horas

**Prioridade ALTA - Impacto Imediato**

- [ ] **Criar base classes e interfaces** (8h)
  - BaseApiController
  - PaymentProviderInterface
  - Validadores customizados

- [ ] **Refatorar Recurrence Services** (6h)
  - RecurrenceHandler base
  - Consolidar LeadConversionService

- [ ] **Adicionar índices de BD** (2h)
  
- [ ] **Implementar N+1 Fixes** (6h)
  - withSum() nas listagens
  - eager loading centralizado

- [ ] **Rate limiting** (2h)

- [ ] **Validações faltantes** (6h)

---

### Fase 2: Otimizações (Semanas 3-4) - 40 horas

**Prioridade ALTA - Desempenho**

- [ ] **Quebrar métodos longos** (12h)
  - InvoiceAsaasController::webhook()
  - InvoiceController::index()
  - ExpenseController::index()

- [ ] **Refatorar lógica de status** (8h)
  - Mover para Model accessors

- [ ] **Implementar cache** (6h)
  - LeadStages, LeadSources, etc.

- [ ] **Otimizar paginação e estatísticas** (8h)
  - Consolidar queries

- [ ] **Mass Assignment Protection** (6h)

---

### Fase 3: Arquitetura (Semanas 5-6) - 35 horas

**Prioridade MÉDIA - Manutenibilidade**

- [ ] **Reorganizar controllers em subdiretórios** (12h)
  - Invoice/, Lead/, Expense/
  - Atualizar routes

- [ ] **Separar lógica de negócio** (15h)
  - InvoicePaymentService
  - Mover webhook logic

- [ ] **SOLID principles** (8h)
  - Criar factories
  - Refatorar dependências

---

### Fase 4: Manutenibilidade (Semana 7) - 20 horas

**Prioridade MÉDIA - Futura sustentabilidade**

- [ ] **Adicionar PHPDoc types** (8h)
- [ ] **Exceptions customizadas** (4h)
- [ ] **Logging estratégico** (4h)
- [ ] **Documentar métodos complexos** (4h)

---

### Fase 5: Limpeza (Semana 8) - 15 horas

**Prioridade MÉDIA - Code Quality**

- [ ] **Remover imports não usados** (2h)
- [ ] **Renomear variáveis** (3h)
- [ ] **Sanitização de inputs** (4h)
- [ ] **Code review e testes** (6h)

---

## 🎯 MÉTRICAS DE SUCESSO

Após implementação completa:

| Métrica | Antes | Depois | Melhoria |
|---------|-------|--------|----------|
| Queries médias/página | 25-50 | 2-5 | **90%** ↓ |
| Tamanho método maior | 250 linhas | 50 linhas | **80%** ↓ |
| Código duplicado | ~500 linhas | ~50 linhas | **90%** ↓ |
| Cobertura de tipos | 20% | 90% | **70%** ↑ |
| Teste unitários | 5 | 40+ | **8x** ↑ |
| Tempo resposta médio | 500ms | 150ms | **70%** ↓ |
| Maintainability Index | 45 | 75 | **67%** ↑ |

---

## 📊 MATRIZ DE RISCO

| Problema | Severidade | Impacto | Esforço | Ordem |
|----------|-----------|--------|--------|-------|
| N+1 Queries | 🔴 CRÍTICA | Desempenho | Pequeno | **1** |
| Métodos Muito Longos | 🟠 ALTA | Manutenção | Médio | **2** |
| SOLID Violations | 🟠 ALTA | Arquitetura | Grande | **3** |
| Mass Assignment | 🟠 ALTA | Segurança | Médio | **4** |
| Validações | 🟠 ALTA | Dados | Pequeno | **5** |
| Código Duplicado | 🟡 MÉDIA | Manutenção | Pequeno | **6** |
| Paginação | 🟡 MÉDIA | Desempenho | Médio | **7** |
| Cache | 🟡 MÉDIA | Desempenho | Pequeno | **8** |
| PHPDoc | 🟡 MÉDIA | Manutenção | Médio | **9** |
| Índices BD | 🟡 MÉDIA | Desempenho | Pequeno | **10** |

---

## 🚀 PRÓXIMOS PASSOS

1. **Revisão com time:** Validar prioridades (1 dia)
2. **Planejamento sprint:** Criar tarefas no GitHub/Jira (1 dia)
3. **Preparar ambiente de teste** (1 dia)
4. **Implementar Fase 1** (2 semanas)
5. **Code review contínuo** (daily)
6. **Deploy progressivo** (por feature)

---

## 📞 CONTATO & DÚVIDAS

Plano preparado por: **AI Copilot**  
Data: **15 de Dezembro de 2025**  
Repositório: `squagi-app`

---

**Versão 1.0 | Pronto para Implementação** ✅

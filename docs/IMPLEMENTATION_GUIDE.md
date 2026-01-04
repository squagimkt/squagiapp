# 💻 Guia de Implementação - Segurança e Performance
**Janeiro 2026**

---

## 1️⃣ IMPLEMENTAR VALIDAÇÃO HMAC EM WEBHOOKS ASAAS

### Arquivo: `app/Http/Controllers/Admin/InvoiceAsaasController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InvoiceAsaasController extends Controller
{
    // ✅ NOVO: Validação de assinatura HMAC
    private function validateWebhookSignature(Request $request): bool
    {
        $secret = config('services.asaas.webhook_secret');
        
        if (!$secret) {
            Log::warning('Asaas webhook secret not configured');
            return false;
        }

        $signature = $request->header('X-Asaas-Signature');
        if (!$signature) {
            Log::warning('Asaas webhook: missing signature header');
            return false;
        }

        // Computar assinatura esperada
        $payload = $request->getContent();
        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        // Comparar de forma segura (time-safe)
        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Asaas webhook: invalid signature', [
                'received' => substr($signature, 0, 10) . '...',
                'expected' => substr($expectedSignature, 0, 10) . '...',
            ]);
            return false;
        }

        return true;
    }

    public function webhook(Request $request)
    {
        // ✅ PRIMEIRO: Validar assinatura
        if (!$this->validateWebhookSignature($request)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        // ... resto do código
    }
}
```

### Arquivo: `.env` (adicionar)
```env
# Configuração Asaas
ASAAS_WEBHOOK_SECRET=sua_chave_secreta_do_asaas
```

---

## 2️⃣ ADICIONAR RATE LIMITING EM RESET DE SENHA

### Arquivo: `routes/web.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;

// ✅ Rate limiting customizado
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('throttle:forgot-password') // 3 por 60 minutos
    ->name('password.email');

Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware('throttle:reset-password') // 5 por 60 minutos
    ->name('password.update');
```

### Arquivo: `config/rate-limiting.php` (novo ou adicionar)

```php
<?php

return [
    'limits' => [
        'api' => env('RATE_LIMIT', '60,1'),
        
        // ✅ NOVO: Limites para autenticação
        'login' => '5,1',              // 5 tentativas por minuto
        'register' => '3,5',           // 3 tentativas por 5 minutos
        'forgot-password' => '3,60',   // 3 tentativas por hora
        'reset-password' => '5,60',    // 5 tentativas por hora
        'verify-email' => '6,60',      // 6 tentativas por hora
    ],
];
```

### Arquivo: `app/Http/Middleware/ThrottleRequests.php` (opcional, para customização)

```php
public function handle(Request $request, Closure $next)
{
    $limit = match (true) {
        $request->is('forgot-password') => '3,60',
        $request->is('reset-password') => '5,60',
        $request->is('login') => '5,1',
        $request->is('register') => '3,5',
        default => '60,1'
    };

    return $this->rateLimiter->attempt(
        $request->ip(),
        (int) explode(',', $limit)[0],
        fn () => $next($request),
        (int) explode(',', $limit)[1] * 60
    );
}
```

---

## 3️⃣ ADICIONAR AUTORIZAÇÃO EM CONTROLLERS ADMIN

### Arquivo: `app/Http/Controllers/Admin/InvoiceController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\Invoice;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        // ✅ NOVO: Verificar autorização
        $this->authorize('viewAny', Invoice::class);
        
        // ... resto do código
    }

    public function show(Invoice $invoice)
    {
        // ✅ NOVO: Verificar autorização
        $this->authorize('view', $invoice);
        
        return inertia('Admin/Invoices/Show', [...]);
    }

    public function edit(Invoice $invoice)
    {
        // ✅ NOVO: Verificar autorização
        $this->authorize('update', $invoice);
        
        return inertia('Admin/Invoices/Edit', [...]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice)
    {
        // ✅ NOVO: Verificar autorização
        $this->authorize('update', $invoice);
        
        // ... resto do código
    }

    public function destroy(Invoice $invoice)
    {
        // ✅ NOVO: Verificar autorização
        $this->authorize('delete', $invoice);
        
        $invoice->delete();
        return redirect()->back();
    }
}
```

### Arquivo: `app/Policies/InvoicePolicy.php` (criar se não existir)

```php
<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Invoice;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() || 
               $user->companies()->where('id', $invoice->company_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin();
    }
}
```

---

## 4️⃣ REFATORAR N+1 QUERIES COM AGGREGATES

### Arquivo: `app/Http/Controllers/Admin/InvoiceController.php`

```php
<?php

public function index(Request $request)
{
    // ❌ ERRADO: Carrega relacionamentos mas depois acessa em loop
    // $invoices = Invoice::with('company', 'items', 'payments')->get();
    // foreach ($invoices as $invoice) {
    //     $paid = $invoice->payments->sum('value');
    // }

    // ✅ CORRETO: Use agregados
    $query = Invoice::query()
        ->with([
            'company:id,name',
            'items:id,invoice_id,description,quantity,value',
        ])
        ->withSum('payments', 'value') // Carrega soma em uma query
        ->withCount('payments')         // Carrega contagem
        ->withMax('created_at');        // Carrega max

    // Aplicar filtros
    if ($request->has('status')) {
        $query->where('status', $request->status);
    }

    if ($request->has('company_id')) {
        $query->where('company_id', $request->company_id);
    }

    // Paginar
    $invoices = $query->paginate($request->per_page ?? 15);

    // Acessar os agregados (não causa queries adicionais)
    return $invoices->map(fn ($invoice) => [
        'id' => $invoice->id,
        'total' => $invoice->total,
        'paid' => $invoice->payments_sum_value ?? 0,
        'pending' => $invoice->total - ($invoice->payments_sum_value ?? 0),
        'payment_count' => $invoice->payments_count,
        'company_name' => $invoice->company?->name,
    ]);
}
```

### Arquivo: `app/Models/Invoice.php` (adicionar Scopes)

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Invoice extends Model
{
    // ✅ NOVO: Scopes para queries comuns
    public function scopeWithStats(Builder $query): Builder
    {
        return $query
            ->withSum('payments', 'value')
            ->withCount('payments')
            ->with('company:id,name');
    }

    public function scopeForDashboard(Builder $query): Builder
    {
        return $query
            ->select(['id', 'company_id', 'status', 'total', 'created_at'])
            ->withSum('payments', 'value')
            ->with('company:id,name');
    }
}
```

### Uso em Controller:

```php
// Muito mais limpo agora
$invoices = Invoice::forDashboard()
    ->where('company_id', $companyId)
    ->paginate();
```

---

## 5️⃣ ADICIONAR VALIDAÇÕES COMPLETAS EM FORM REQUESTS

### Arquivo: `app/Http/Requests/StoreInvoiceRequest.php`

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            // ✅ NOVO: Validação de idempotency_key
            'idempotency_key' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('invoices', 'idempotency_key')
                    ->whereNull('deleted_at'),
            ],
            
            // ✅ Número único por empresa
            'invoice_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('invoices')
                    ->where('company_id', $this->company_id)
                    ->whereNull('deleted_at'),
            ],

            'company_id' => 'required|exists:companies,id',
            'lead_id' => 'nullable|exists:leads,id',
            
            'status' => 'nullable|in:draft,emitted,paid,cancelled',
            'total' => 'required|numeric|gt:0',
            'due_date' => 'nullable|date|after:today',
            
            // ✅ Validação de array aninhado
            'items' => 'required|array|min:1|max:100',
            'items.*.id' => 'nullable|exists:invoice_items,id',
            'items.*.description' => 'required|string|max:500',
            'items.*.quantity' => 'required|numeric|gt:0|max:10000',
            'items.*.unit_price' => 'required|numeric|gt:0|max:999999',
            'items.*.tax_percent' => 'nullable|numeric|between:0,100',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'A fatura deve ter pelo menos um item',
            'items.*.description.required' => 'Descrição do item é obrigatória',
            'items.*.quantity.gt' => 'Quantidade deve ser maior que zero',
        ];
    }
}
```

---

## 6️⃣ IMPLEMENTAR CRIPTOGRAFIA DE DADOS SENSÍVEIS

### Arquivo: `app/Models/Asaas.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asaas extends Model
{
    // ✅ NOVO: Criptografia automática
    protected $casts = [
        'payload' => 'encrypted:array', // Criptografa automaticamente
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $fillable = [
        'invoice_id',
        'company_id',
        'asaas_payment_id',
        'asaas_customer_id',
        'status',
        'payload',
    ];
}
```

### Arquivo: `app/Services/AsaasClient.php`

```php
<?php

public function handleWebhook(Request $request): array
{
    // ❌ ERRADO:
    // Log::info('Webhook received', ['payload' => $request->all()]);

    // ✅ CORRETO: Mascarar dados sensíveis
    Log::info('Webhook received', [
        'payment_id' => $request->input('payment.id'),
        'status' => $request->input('payment.status'),
        'amount' => $request->input('payment.value'),
        // Não logar: payload completo, tokens, números de cartão
    ]);

    // Armazenar com criptografia automática
    Asaas::updateOrCreate(
        ['asaas_payment_id' => $paymentId],
        [
            'payload' => $request->input('payment'), // Criptografado automaticamente
            'status' => $newStatus,
        ]
    );
}
```

---

## 7️⃣ ADICIONAR ÍNDICES COMPOSTOS

### Arquivo: `database/migrations/2025_01_04_add_composite_indexes.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // ✅ Índices compostos para queries comuns
            $table->index(['company_id', 'status', 'created_at']);
            $table->index(['company_id', 'created_at']);
            $table->index(['status', 'created_at']);
            
            // ✅ Full-text para buscas
            $table->fullText(['invoice_number', 'description']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['invoice_id', 'status']);
            $table->index(['company_id', 'created_at']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->index(['company_id', 'category_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->index(['company_id', 'status', 'created_at']);
            $table->fullText(['first_name', 'last_name', 'email']);
        });
    }

    public function down(): void
    {
        // Dropar índices se necessário
    }
};
```

**Executar:**
```bash
php artisan migrate
```

---

## 8️⃣ ADICIONAR TYPE HINTS COMPLETOS

### Arquivo: `app/Http/Controllers/Admin/ExpenseController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Inertia\Response;

class ExpenseController extends Controller
{
    // ✅ Type hints completos
    public function index(Request $request): Response
    {
        // Tipos de retorno específicos
        return inertia('Admin/Expenses/Index', [
            'expenses' => fn () => $this->getFilteredExpenses($request),
        ]);
    }

    private function getFilteredExpenses(Request $request): array
    {
        // Retorna array tipado
        return [
            'data' => [],
            'total' => 0,
        ];
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        // Validated retorna array tipado
        $data = $request->validated();
        
        $expense = Expense::create($data);
        
        return redirect()->route('expenses.index')
            ->with('success', 'Despesa criada com sucesso');
    }
}
```

---

## ✅ Checklist de Implementação

- [ ] Implementar HMAC validation em webhooks (prioridade 🚨)
- [ ] Adicionar rate limiting em reset-password (prioridade 🚨)
- [ ] Adicionar autorização em controllers admin (prioridade 🚨)
- [ ] Refatorar N+1 queries com agregates (prioridade 🚨)
- [ ] Adicionar validações completas em Form Requests
- [ ] Implementar criptografia em dados sensíveis
- [ ] Criar migration com índices compostos
- [ ] Adicionar type hints em controllers
- [ ] Executar testes após cada mudança
- [ ] Fazer push para Git

---

**Estimativa de Tempo:**
- Webhooks: 1-2 horas
- Rate Limiting: 30 minutos
- Autorização: 2-3 horas
- Refatoração de queries: 4-6 horas
- Validações: 2-3 horas
- Criptografia: 1 hora
- Índices: 30 minutos
- Type hints: 3-4 horas
- **Total: 15-22 horas**

Recomenda-se implementar em ordem de prioridade ao longo da semana.

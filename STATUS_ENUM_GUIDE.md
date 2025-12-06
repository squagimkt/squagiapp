# 📚 Guia de Uso - Status Enum

## Importação

```php
use App\Enums\StatusEnum;
```

---

## Constantes Disponíveis

### Expenses
```php
StatusEnum::EXPENSE_PENDING   // 'pending'
StatusEnum::EXPENSE_PAID      // 'paid'
StatusEnum::EXPENSE_CANCELED  // 'canceled'
StatusEnum::EXPENSE_REFUND    // 'refund'
```

### Invoices
```php
StatusEnum::INVOICE_PENDING   // 'pending'
StatusEnum::INVOICE_PAID      // 'paid'
StatusEnum::INVOICE_CANCELED  // 'canceled'
StatusEnum::INVOICE_REFUND    // 'refund'
```

### Estimates
```php
StatusEnum::ESTIMATE_PENDING   // 'pending'
StatusEnum::ESTIMATE_ACCEPTED  // 'accepted'
StatusEnum::ESTIMATE_REJECTED  // 'rejected'
StatusEnum::ESTIMATE_EXPIRED   // 'expired'
```

---

## Métodos Públicos

### 1. `getExpenseStatuses()` - Retorna array com todos status de expense

```php
$statuses = StatusEnum::getExpenseStatuses();
// Retorna: ['pending', 'paid', 'canceled', 'refund']
```

### 2. `getInvoiceStatuses()` - Retorna array com todos status de invoice

```php
$statuses = StatusEnum::getInvoiceStatuses();
// Retorna: ['pending', 'paid', 'canceled', 'refund']
```

### 3. `getEstimateStatuses()` - Retorna array com todos status de estimate

```php
$statuses = StatusEnum::getEstimateStatuses();
// Retorna: ['pending', 'accepted', 'rejected', 'expired']
```

### 4. `toPortuguese($status, $type)` - Converte para português (frontend)

```php
StatusEnum::toPortuguese('pending', 'expense');   // 'Pendente'
StatusEnum::toPortuguese('paid', 'expense');      // 'Pago'
StatusEnum::toPortuguese('canceled', 'expense');  // 'Cancelado'

StatusEnum::toPortuguese('pending', 'invoice');   // 'Pendente'
StatusEnum::toPortuguese('paid', 'invoice');      // 'Pago'

StatusEnum::toPortuguese('pending', 'estimate');  // 'Pendente'
StatusEnum::toPortuguese('accepted', 'estimate'); // 'Aceito'
StatusEnum::toPortuguese('rejected', 'estimate'); // 'Recusado'
StatusEnum::toPortuguese('expired', 'estimate');  // 'Expirado'
```

### 5. `toEnglish($status, $type)` - Converte português para inglês (compatibilidade)

```php
StatusEnum::toEnglish('Pendente', 'expense');  // 'pending'
StatusEnum::toEnglish('Pago', 'expense');      // 'paid'
StatusEnum::toEnglish('pendente', 'expense');  // 'pending' (lowercase também funciona)
StatusEnum::toEnglish('Cancelado', 'invoice'); // 'canceled'
```

### 6. `getTranslations($type)` - Retorna array com mapeamento completo

```php
$translations = StatusEnum::getTranslations('expense');
// Retorna:
// [
//     'pending' => 'Pendente',
//     'paid' => 'Pago',
//     'canceled' => 'Cancelado',
//     'refund' => 'Reembolso'
// ]

$translations = StatusEnum::getTranslations('estimate');
// Retorna:
// [
//     'pending' => 'Pendente',
//     'accepted' => 'Aceito',
//     'rejected' => 'Recusado',
//     'expired' => 'Expirado'
// ]
```

### 7. `getAllStatuses($type)` - Retorna todos status para um tipo

```php
$statuses = StatusEnum::getAllStatuses('expense');
// Retorna: ['pending', 'paid', 'canceled', 'refund']

$statuses = StatusEnum::getAllStatuses('estimate');
// Retorna: ['pending', 'accepted', 'rejected', 'expired']
```

---

## Exemplos de Uso em Controllers

### Criando um registro
```php
public function store(Request $request)
{
    $expense = Expense::create([
        'name' => 'Despesa X',
        'status' => StatusEnum::EXPENSE_PENDING,  // ✅ Use constante
        'value' => 100.00,
    ]);
}
```

### Filtrando registros
```php
public function index()
{
    // ✅ Usar constante na query
    $pendingExpenses = Expense::where('status', StatusEnum::EXPENSE_PENDING)->get();
    
    // ✅ Múltiplos status
    $statuses = [StatusEnum::EXPENSE_PENDING, StatusEnum::EXPENSE_PAID];
    $expenses = Expense::whereIn('status', $statuses)->get();
}
```

### Validações de formulário
```php
public function store(Request $request)
{
    $validated = $request->validate([
        // ✅ Use getters para validação dinâmica
        'status' => 'required|in:' . implode(',', StatusEnum::getExpenseStatuses()),
    ]);
}
```

### Comparações condicionais
```php
if ($expense->status === StatusEnum::EXPENSE_PAID) {
    // ✅ Use constante para comparação
    return "Despesa já foi paga";
}

// ❌ EVITE isso:
if ($expense->status === 'paid') {
    // Propenso a erros de digitação
}
```

### Retornando para o frontend
```php
return response()->json([
    'expenses' => $expenses->map(fn($e) => [
        'id' => $e->id,
        'name' => $e->name,
        // ✅ Traduzir status para português
        'status' => StatusEnum::toPortuguese($e->status, 'expense'),
        'status_en' => $e->status, // Se precisar do valor inglês também
    ])
]);
```

### Selectsno Vue/React
```php
// Controller
return Inertia::render('Expenses', [
    'statusOptions' => StatusEnum::getTranslations('expense'),
    // Retorna: { pending: 'Pendente', paid: 'Pago', ... }
]);
```

```vue
<!-- Vue Component -->
<select v-model="form.status">
    <option v-for="(label, value) in statusOptions" :key="value" :value="value">
        {{ label }}
    </option>
</select>
```

---

## Padrões de Uso

### ✅ RECOMENDADO

```php
// Use constantes sempre
$expense->status = StatusEnum::EXPENSE_PENDING;
$expenses = Expense::where('status', StatusEnum::EXPENSE_PENDING)->get();

// Use métodos para validação
'status' => 'in:' . implode(',', StatusEnum::getExpenseStatuses()),

// Traduza para frontend
'status_display' => StatusEnum::toPortuguese($expense->status, 'expense')
```

### ❌ EVITE

```php
// Strings hardcoded
$expense->status = 'pending';  // Propenso a erros de digitação
$expenses = Expense::where('status', 'pending')->get();

// Valores não consistentes
if ($expense->status === 'Pendente') { }  // Mistura português
if ($expense->status === 'PENDING') { }   // Caixa diferente
```

---

## Casos de Uso Comuns

### Listar despesas pendentes com tradução
```php
$expenses = Expense::where('status', StatusEnum::EXPENSE_PENDING)->get();

return $expenses->map(fn($e) => [
    'id' => $e->id,
    'name' => $e->name,
    'status_pt' => StatusEnum::toPortuguese($e->status, 'expense'),
]);
```

### Atualizar status com validação
```php
public function update(Request $request, Expense $expense)
{
    $validatedStatus = $request->validate([
        'status' => 'required|in:' . implode(',', StatusEnum::getExpenseStatuses()),
    ])['status'];
    
    $expense->update(['status' => $validatedStatus]);
}
```

### Filtro dinâmico com múltiplas opções
```php
$status = $request->input('status');
$query = Expense::query();

if ($status) {
    // Aceita português ou inglês
    $englishStatus = StatusEnum::toEnglish($status, 'expense');
    $query->where('status', $englishStatus);
}
```

---

## Tipos Suportados

| Tipo | Descrição |
|------|-----------|
| `'expense'` | Despesas |
| `'invoice'` | Faturas |
| `'estimate'` | Orçamentos |

---

## Notas

- Todas as constantes retornam strings em **minúsculas**
- O método `toPortuguese()` retorna com primeira letra **maiúscula**
- O método `toEnglish()` é **case-insensitive** para entrada (aceita 'Pendente', 'pendente', 'PENDENTE')
- Padrão internacional: **backend em inglês**, **frontend em português**

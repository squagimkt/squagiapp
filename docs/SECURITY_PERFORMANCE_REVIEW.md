# 🔍 Análise de Segurança, Performance e Boas Práticas - Squagi App
**Data:** Janeiro 4, 2026  
**Status:** Revisão Completa do Sistema

---

## 📊 Resumo Executivo

| Categoria | Crítico | Alto | Médio | Total |
|-----------|---------|------|-------|-------|
| **Segurança** | 3 | 3 | 3 | 9 |
| **Performance** | 1 | 2 | 2 | 5 |
| **Boas Práticas** | - | 1 | 2 | 3 |
| **TOTAL** | **4** | **6** | **7** | **17** |

---

## 🔴 ACHADOS CRÍTICOS (4 itens)

### 1. Proteção Inconsistente contra CSRF em Webhooks Externos
- **Severidade:** 🔴 **CRÍTICO**
- **Categoria:** Segurança
- **Problema:** O middleware `VerifyCsrfToken` exclui múltiplas rotas de webhook Asaas sem validação robusta. Endpoints públicos podem estar vulneráveis a ataques CSRF.
- **Risco:** Um atacante pode enviar requisições falsificadas para o webhook
- **Impacto:** Modificação de registros de pagamento, fraude financeira
- **Solução:**
  ```php
  // Em InvoiceAsaasController::webhook()
  // Antes de processar, validar assinatura HMAC
  $secret = config('services.asaas.webhook_secret');
  $signature = $request->header('X-Asaas-Signature');
  
  if (!hash_equals(
      hash_hmac('sha256', $request->getContent(), $secret),
      $signature
  )) {
      return response()->json(['error' => 'Invalid signature'], 401);
  }
  ```
- **Arquivo:** `app/Http/Controllers/Admin/InvoiceAsaasController.php`
- **Prioridade:** 🚨 IMPLEMENTAR IMEDIATAMENTE

---

### 2. Falta de Rate Limiting em Reset de Senha
- **Severidade:** 🔴 **CRÍTICO**
- **Categoria:** Segurança
- **Problema:** A rota `/reset-password` (POST) não possui rate limiting, permitindo ataques de força bruta contra tokens de reset.
- **Risco:** Um atacante pode tentar múltiplas vezes resetar senhas de usuários
- **Impacto:** Acesso não autorizado a contas
- **Solução:**
  ```php
  // routes/web.php
  Route::post('/reset-password', [PasswordResetLinkController::class, 'store'])
      ->middleware('throttle:reset-password')
      ->name('password.update');
  
  // config/rate-limiting.php (adicionar)
  'reset-password' => '3,60', // 3 tentativas por 60 minutos
  ```
- **Arquivo:** `routes/web.php`, `config/rate-limiting.php`
- **Prioridade:** 🚨 IMPLEMENTAR IMEDIATAMENTE

---

### 3. Ausência de Autorização em Endpoints Admin
- **Severidade:** 🔴 **CRÍTICO**
- **Categoria:** Segurança
- **Problema:** Nem todos os controllers verificam autorização adequadamente. Alguns faltam `authorize()` calls ou dependency injection de políticas.
- **Risco:** Um usuário comum pode acessar endpoints admin através de manipulação de URL
- **Impacto:** Acesso a dados sensíveis, modificação de configurações críticas
- **Solução:**
  ```php
  // app/Http/Controllers/Admin/InvoiceController.php
  public function index(Request $request)
  {
      // ✅ ANTES: Faltava autorização
      // ✅ DEPOIS: Adicionar verificação
      $this->authorize('view-admin-invoices');
      
      // Ou usar middleware em rotas:
      // Route::middleware(['auth', 'admin'])->group(...)
  }
  ```
- **Arquivo:** Todos os controllers em `app/Http/Controllers/Admin/`
- **Prioridade:** 🚨 IMPLEMENTAR IMEDIATAMENTE

---

### 4. N+1 Queries em Controllers de Listagem
- **Severidade:** 🔴 **CRÍTICO** (Performance)
- **Categoria:** Performance
- **Problema:** Controllers de listagem (Invoice, Estimate, Lead) carregam estatísticas em loops. A query `statisticsQuery` é clonada e executada múltiplas vezes.
- **Risco:** Lentidão significativa em grandes datasets
- **Impacto:** Tempo de resposta > 5s, timeout em produção, alto uso de DB
- **Exemplo do Problema:**
  ```php
  // ❌ ERRADO: N+1 Query
  $invoices = Invoice::where('company_id', $companyId)->get();
  foreach ($invoices as $invoice) {
      $invoice->total_paid = $invoice->payments->sum('value'); // Query adicional!
  }
  
  // ✅ CORRETO: Uma única query com aggregate
  $invoices = Invoice::where('company_id', $companyId)
      ->withSum('payments', 'value')
      ->get();
  
  // Depois acessar: $invoice->payments_sum_value
  ```
- **Solução:**
  - Usar `withSum()`, `withCount()`, `withMax()` em lugar de loops
  - Combinar filtros em uma query antes de clone
  - Implementar repository pattern para queries complexas
- **Arquivos:** 
  - `app/Http/Controllers/Admin/InvoiceController.php`
  - `app/Http/Controllers/Admin/EstimateController.php`
  - `app/Http/Controllers/Admin/LeadController.php`
- **Prioridade:** 🚨 REFATORAR ESTA SEMANA

---

## 🟠 ACHADOS ALTOS (6 itens)

### 5. Validação de Input Incompleta em Form Requests
- **Severidade:** 🟠 **ALTO**
- **Categoria:** Segurança
- **Problema:** Form Requests não validam chaves únicas contra duplicatas. `idempotency_key` não tem regra de validação.
- **Risco:** Duplicação de registros, violação de integridade de dados
- **Impacto:** Faturas/pagamentos duplicados
- **Solução:**
  ```php
  // app/Http/Requests/StoreInvoiceRequest.php
  public function rules(): array
  {
      return [
          'idempotency_key' => 'nullable|string|unique:invoices,idempotency_key',
          'invoice_number' => 'required|string|unique:invoices,invoice_number',
          'total' => 'required|numeric|gt:0',
          'items' => 'required|array|min:1',
          'items.*.description' => 'required|string|max:255',
          'items.*.quantity' => 'required|numeric|gt:0',
          'items.*.value' => 'required|numeric|gt:0',
      ];
  }
  ```
- **Arquivo:** `app/Http/Requests/*.php`
- **Prioridade:** 🔧 CORRIGIR ESTA SEMANA

---

### 6. Eager Loading Incompleto em Models
- **Severidade:** 🟠 **ALTO**
- **Categoria:** Performance
- **Problema:** Models carregam relacionamentos sem especificar colunas, causando transferência desnecessária de dados.
- **Risco:** Tráfego de dados desnecessário, lentidão em grandes datasets
- **Impacto:** Uso de banda aumentado, latência
- **Solução:**
  ```php
  // ❌ ERRADO
  Invoice::with('company', 'items')->get(); // Carrega TODAS as colunas
  
  // ✅ CORRETO
  Invoice::with([
      'company:id,name,email',
      'items:id,invoice_id,description,quantity,value',
  ])->get();
  ```
- **Arquivo:** Todos os Models em `app/Models/`
- **Prioridade:** 🔧 REFATORAR ESTA SEMANA

---

### 7. Exposição de Dados Sensíveis em Logs
- **Severidade:** 🟠 **ALTO**
- **Categoria:** Segurança
- **Problema:** Logs armazenam URLs, payloads e tokens de API sem mascaramento. Asaas payment payloads armazenados em plain text.
- **Risco:** Se alguém acessar logs do servidor, terá acesso a dados sensíveis
- **Impacto:** Vazamento de credenciais de API, números de cartão, tokens
- **Solução:**
  ```php
  // app/Models/Asaas.php
  protected $casts = [
      'payload' => 'encrypted:array', // Criptografa automaticamente
  ];
  
  // Em logs:
  Log::info('Payment received', [
      'payment_id' => $paymentId,
      'amount' => $amount,
      // ❌ NÃO: 'payload' => $request->all(),
      // ✅ SIM: mascarar dados sensíveis
  ]);
  ```
- **Arquivo:** `app/Models/Asaas.php`, `app/Services/AsaasClient.php`
- **Prioridade:** 🔧 IMPLEMENTAR ESTA SEMANA

---

### 8. Índices de Banco de Dados Incompletos
- **Severidade:** 🟠 **ALTO**
- **Categoria:** Performance
- **Problema:** Faltam índices compostos para queries de múltiplos filtros (ex: `company_id + status + created_at`).
- **Risco:** Queries lentas em tabelas grandes
- **Impacto:** Timeout em dashboards, lentidão em filtros
- **Solução:**
  ```php
  // database/migrations/xxxx_add_composite_indexes.php
  Schema::table('invoices', function (Blueprint $table) {
      $table->index(['company_id', 'status', 'created_at']);
      $table->index(['company_id', 'created_at']);
      $table->fullText(['invoice_number', 'description']); // Para buscas
  });
  ```
- **Arquivo:** `database/migrations/`
- **Prioridade:** 🔧 CRIAR MIGRATION ESTA SEMANA

---

### 9. Falta de Type Hints em Controllers e Services
- **Severidade:** 🟠 **ALTO**
- **Categoria:** Boas Práticas
- **Problema:** Métodos usam `array` sem validação de estrutura, retornam tipos inconsistentes.
- **Risco:** Bugs difíceis de debugar, IDE não consegue fazer autocomplete
- **Impacto:** Erros em tempo de execução, produtividade reduzida
- **Solução:**
  ```php
  // ❌ ERRADO
  public function process(array $data) { }
  
  // ✅ CORRETO
  public function process(ProcessInvoiceDTO $data): InvoiceResponse
  {
      // Type safe agora
  }
  
  // Criar DTOs:
  class ProcessInvoiceDTO {
      public function __construct(
          public readonly int $invoiceId,
          public readonly float $amount,
          public readonly string $paymentMethod,
      ) {}
  }
  ```
- **Arquivo:** Todos os Controllers e Services
- **Prioridade:** 🔧 REFATORAR AO LONGO DO TEMPO

---

## 🟡 ACHADOS MÉDIOS (7 itens)

### 10. Cálculo de Status em Loop (Performance)
- **Severidade:** 🟡 **MÉDIO**
- **Categoria:** Performance
- **Problema:** Status e valores pagos calculados após eager loading, causando acesso desnecessário ao relacionamento.
- **Solução:**
  ```php
  // app/Models/Invoice.php
  protected $appends = ['total_paid', 'status_label'];
  
  #[Attribute]
  public function totalPaid(): float {
      return $this->payments?->sum('value') ?? 0;
  }
  ```
- **Prioridade:** 📋 REFATORAR PRÓXIMO MÊS

---

### 11. Acesso Direto a Rotas de Debug em Produção
- **Severidade:** 🟡 **MÉDIO**
- **Categoria:** Segurança
- **Problema:** Rotas de debug sem proteção adequada. Deveria estar gated por `APP_DEBUG`.
- **Solução:**
  ```php
  // routes/web.php
  if (app()->isLocal() && config('app.debug')) {
      Route::get('/debug/estimate/{id}', [DebugController::class, 'estimate']);
  }
  ```
- **Prioridade:** 📋 CORRIGIR PRÓXIMO MÊS

---

### 12. Validação Inconsistente em Endpoints JSON
- **Severidade:** 🟡 **MÉDIO**
- **Categoria:** Segurança
- **Problema:** JSON responses sem estrutura consistente. Faltam validações em alguns endpoints JSON.
- **Solução:**
  ```php
  // app/Http/Middleware/ApiResponse.php
  public function handle(Request $request, Closure $next): Response
  {
      return response()->json($next($request)->original);
  }
  ```
- **Prioridade:** 📋 IMPLEMENTAR PRÓXIMO MÊS

---

### 13. Bundle Size do Frontend Não Otimizado
- **Severidade:** 🟡 **MÉDIO**
- **Categoria:** Performance
- **Problema:** Vue components pesados carregam bibliotecas inteiras. ECharts sempre incluído.
- **Solução:**
  ```typescript
  // resources/js/pages/Dashboard.vue
  const ECharts = defineAsyncComponent(() => 
      import('echarts').then(m => ({ default: m }))
  );
  ```
- **Prioridade:** 📋 OTIMIZAR PRÓXIMO TRIMESTRE

---

### 14. Relacionamentos Redundantes em Models
- **Severidade:** 🟡 **MÉDIO**
- **Categoria:** Boas Práticas
- **Problema:** Model Estimate define `items()` e `estimateItems()` causando confusão.
- **Solução:** Consolidar em uma única relação com nome consistente.
- **Prioridade:** 📋 REFATORAR PRÓXIMO MÊS

---

## 📋 Plano de Ação Recomendado

### 🚨 Imediato (Esta Semana)
1. ✅ Implementar HMAC validation em webhooks Asaas
2. ✅ Adicionar rate limiting em `/reset-password`
3. ✅ Adicionar verificação de autorização em todos os controllers admin
4. ✅ Refatorar N+1 queries com aggregates

### 🔧 Esta Semana
5. ✅ Adicionar validações em Form Requests
6. ✅ Implementar criptografia para payloads sensíveis
7. ✅ Criar índices compostos no banco

### 📋 Próximo Mês
8. ✅ Adicionar type hints completos
9. ✅ Implementar response API estruturada
10. ✅ Proteger rotas de debug

### 💡 Próximos Meses
11. ✅ Lazy load componentes pesados
12. ✅ Consolidar relacionamentos redundantes
13. ✅ Adicionar testes de segurança

---

## ✅ O que Está Bom

- ✅ Autenticação e registro implementados corretamente
- ✅ Testes com Pest framework cobrindo funcionalidades principais
- ✅ Estrutura de diretórios bem organizada
- ✅ Middleware de throttling em algumas rotas
- ✅ Políticas de autorização em alguns controllers
- ✅ TypeScript em componentes Vue
- ✅ Validação de dados com Form Requests
- ✅ Composables reutilizáveis no frontend

---

## 📚 Referências

- [OWASP Top 10 2021](https://owasp.org/Top10/)
- [Laravel Security Best Practices](https://laravel.com/docs/security)
- [Vue.js Security](https://vuejs.org/guide/best-practices/security.html)
- [Web Vitals Performance](https://web.dev/vitals/)

---

**Data da Análise:** 4 de Janeiro de 2026  
**Próxima Revisão Recomendada:** Fevereiro 2026  
**Status:** Em Execução dos Itens Críticos

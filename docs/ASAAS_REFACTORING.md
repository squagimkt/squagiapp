# Separação da Integração Asaas do Invoice

## Resumo das Mudanças

Este documento descreve a refatoração realizada para separar a integração Asaas da tabela `invoices`, criando uma estrutura própria com a tabela `asaas`.

### Motivação

- **Separação de Concerns**: A integração com Asaas é um detalhe de implementação, não parte essencial da fatura
- **Escalabilidade**: Facilita futuros pagadores/formas de pagamento
- **Manutenibilidade**: Código mais limpo e organizado
- **Performance**: Queries de invoice não carregam dados desnecessários de Asaas

---

## Estrutura Nova

### Tabela `asaas`

```sql
id (PK)
invoice_id (FK) -> invoices.id (CASCADE)
company_id (FK) -> companies.id (CASCADE)
asaas_payment_id (UNIQUE)
asaas_customer_id
asaas_invoice_url
status (VARCHAR)
payload (JSON)
link_expires_at (TIMESTAMP)
created_at
updated_at
```

**Índices:**
- `asaas_payment_id` (UNIQUE, INDEX)
- `status` (INDEX)
- `invoice_id, asaas_payment_id` (UNIQUE COMPOSITE)
- `company_id, created_at` (INDEX)

### Modelo `Asaas`

```php
class Asaas extends Model
{
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function company() { return $this->belongsTo(Company::class); }
}
```

### Relacionamentos

**Invoice:**
```php
public function asaas() { return $this->hasOne(Asaas::class); }
```

**Company:**
```php
public function asaasPayments() { return $this->hasMany(Asaas::class); }
```

---

## Migrações

### 1. Criar tabela `asaas` (2025_11_12_000000)

```bash
php artisan migrate
```

### 2. Remover campos do Invoice (2025_11_12_000001)

Campos removidos:
- `asaas_payment_id`
- `asaas_invoice_url`
- `asaas_status`
- `asaas_payload`
- `asaas_link_expires_at`

### 3. Migrar dados existentes (2025_11_12_000002)

Copia dados existentes de `invoices` para `asaas` onde `asaas_payment_id IS NOT NULL`

---

## Alterações em Componentes

### Controllers

#### `InvoiceAsaasController`
- ✅ Usa `Asaas::updateOrCreate()` em vez de salvar direto no Invoice
- ✅ Webhook busca por `Asaas::where('asaas_payment_id', $paymentId)`
- ✅ Atualiza campos na tabela `asaas`

#### `Public/InvoiceController`
- ✅ Carrega relacionamento com `->with('asaas')`
- ✅ Verifica `$invoice->asaas` em vez de campos do Invoice
- ✅ Usa `Asaas::updateOrCreate()` para persistir dados

### Commands

#### `CancelExpiredAsaasLinks`
- ✅ Query feita em `Asaas` e não mais em `Invoice`
- ✅ Busca por `Asaas::whereNotNull('asaas_payment_id')`
- ✅ Filtra por `Asaas::where('link_expires_at', '<', $now)`

### Views

#### `Edit.vue` (Admin)
- ✅ Acessa `invoice.asaas.asaas_invoice_url` em vez de `invoice.asaas_invoice_url`
- ✅ Verifica existência de relacionamento antes

---

## Como Usar

### Recuperar dados de pagamento Asaas

```php
$invoice = Invoice::with('asaas')->find($id);

// Acessar dados
$asaasRecord = $invoice->asaas;
if ($asaasRecord) {
    $paymentId = $asaasRecord->asaas_payment_id;
    $status = $asaasRecord->status;
    $link = $asaasRecord->asaas_invoice_url;
}
```

### Criar novo pagamento

```php
$asaasRecord = Asaas::updateOrCreate(
    ['invoice_id' => $invoice->id],
    [
        'company_id' => $invoice->company_id,
        'asaas_payment_id' => $paymentId,
        'asaas_customer_id' => $customerId,
        'asaas_invoice_url' => $invoiceUrl,
        'status' => $status,
        'payload' => $paymentData,
        'link_expires_at' => now()->addMinutes(15),
    ]
);
```

### Buscar por Payment ID

```php
$asaasRecord = Asaas::where('asaas_payment_id', $paymentId)->first();
$invoice = $asaasRecord->invoice;
```

### Listar pagamentos de uma empresa

```php
$company = Company::find($id);
$payments = $company->asaasPayments()->latest()->get();
```

---

## Testes

### Factory Disponível

```php
// Criar com valores padrão
$asaas = Asaas::factory()->create();

// Criar confirmado
$asaas = Asaas::factory()->confirmed()->create();

// Criar recebido
$asaas = Asaas::factory()->received()->create();

// Criar expirado
$asaas = Asaas::factory()->expired()->create();

// Com relacionamentos específicos
$asaas = Asaas::factory()
    ->for($invoice)
    ->for($company)
    ->pending()
    ->create();
```

---

## Rollback (se necessário)

```bash
# Reverter as migrações (na ordem inversa)
php artisan migrate:rollback --step=3
```

Isso:
1. Re-adiciona campos ao Invoice
2. Remove dados da tabela asaas
3. Deleta tabela asaas

---

## Próximas Etapas

- [ ] Criar testes unitários para Asaas
- [ ] Adicionar testes para webhook de Asaas
- [ ] Documentar API de Asaas
- [ ] Considerar adicionar mais eventos/webhooks
- [ ] Implementar retry logic para pagamentos falhados

---

## Notas Importantes

### Performance
- Índice em `asaas_payment_id` permite busca rápida por ID
- Índice em `status` permite filtros por status
- Índice composto em `company_id, created_at` otimiza relatórios

### Backward Compatibility
- Campo `asaas_customer_id` ainda é mantido em `companies`
- Dados antigos são migrados automaticamente
- Controllers atualizam de forma transparente

### Segurança
- Dados sensíveis (payment IDs) continuam em tabela dedicada
- Webhook signature verification mantida
- Validação de documento continua obrigatória


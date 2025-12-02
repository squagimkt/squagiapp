# Bug Fix: Payer Company (clientCompany) vs Issuing Company

## Problema Identificado

O sistema estava criando links de pagamento Asaas com **nome e email da empresa emitente** em vez de dados da **empresa pagadora** (cliente).

**Exemplo do bug:**
- Fatura emitida pela **SQUAGI LTDA** (empresa emitente)
- Para ser paga por **Empresa ABC LTDA** (empresa cliente/pagadora)
- **Bug**: Link criado com nome "SQUAGI LTDA" em vez de "Empresa ABC LTDA"

### Raiz do Problema

O modelo `Invoice` possui **dois relacionamentos** com a tabela `Company`:

```php
// app/Models/Invoice.php

public function company()
{
    return $this->belongsTo(Company::class); // FK: company_id (EMITENTE)
}

public function clientCompany()
{
    return $this->belongsTo(Company::class, 'user_company_id'); // FK: user_company_id (CLIENTE/PAGADORA)
}
```

**O código incorreto usava `$invoice->company` (emitente) em vez de `$invoice->clientCompany` (pagadora).**

---

## Arquivos Modificados

### 1. `app/Http/Controllers/Public/InvoiceController.php`

**Mudanças:**
- Linha 27: Carrega ambos os relacionamentos
  ```php
  // Antes
  $invoice = Invoice::where('hash', $hash)->with('company')->firstOrFail();
  
  // Depois
  $invoice = Invoice::where('hash', $hash)->with(['company', 'clientCompany'])->firstOrFail();
  ```

- Linhas 48-52: Usa `$payerCompany` (clientCompany) para extrair dados
  ```php
  // Antes
  $customerId = $invoice->company?->asaas_customer_id;
  $email = $invoice->company?->email;
  $name = $invoice->company?->name ?? ('Cliente Fatura #' . $invoice->id);
  $document = $invoice->company?->document;
  $phone = $invoice->company?->phone;
  
  // Depois
  $payerCompany = $invoice->clientCompany;
  $customerId = $payerCompany?->asaas_customer_id;
  $email = $payerCompany?->email;
  $name = $payerCompany?->name ?? ('Cliente Fatura #' . $invoice->id);
  $document = $payerCompany?->document;
  $phone = $payerCompany?->phone;
  ```

- Linhas 60-65: Usa `$payerCompany` para validação e limpeza
  ```php
  // Antes
  if ($invoice->company) {
      $invoice->company->asaas_customer_id = null;
      $invoice->company->save();
  }
  
  // Depois
  if ($payerCompany) {
      $payerCompany->asaas_customer_id = null;
      $payerCompany->save();
  }
  ```

- Linhas 103-115: Usa `$payerCompany` para endereço
  ```php
  // Antes
  'city' => $invoice->company?->city,
  'state' => $invoice->company?->state,
  'country' => $invoice->company?->country ?? 'Brasil',
  
  // Depois
  'city' => $payerCompany?->city,
  'state' => $payerCompany?->state,
  'country' => $payerCompany?->country ?? 'Brasil',
  ```

- Linhas 121-123: Salva customerId na `$payerCompany`
  ```php
  // Antes
  if ($invoice->company && $customerId) {
      $invoice->company->asaas_customer_id = $customerId;
      $invoice->company->save();
  }
  
  // Depois
  if ($payerCompany && $customerId) {
      $payerCompany->asaas_customer_id = $customerId;
      $payerCompany->save();
  }
  ```

- Linhas 135-165: Sincronização com `$payerCompany`
  ```php
  // Antes
  if ($apiCustomer && $invoice->company) {
      $company = $invoice->company;
      // ...sincroniza com company
  }
  
  // Depois
  if ($apiCustomer && $payerCompany) {
      $company = $payerCompany;
      // ...sincroniza com payerCompany
  }
  ```

- Linhas 181-190: Debug com `$payerCompany`
  ```php
  // Antes
  'city' => $invoice->company?->city,
  'state' => $invoice->company?->state,
  'country' => $invoice->company?->country,
  
  // Depois
  'city' => $payerCompany?->city,
  'state' => $payerCompany?->state,
  'country' => $payerCompany?->country,
  ```

### 2. `resources/js/pages/public/InvoicePay.vue`

**Mudança na seção "Dados do comprador":**
```vue
<!-- Antes -->
<div class="text-white font-bold">{{ invoice.company?.name || '—' }}</div>
<div class="text-white font-bold">{{ invoice.company?.email || '—' }}</div>
<div class="text-white font-bold">{{ invoice.company?.phone || '—' }}</div>
<div class="text-white font-bold">{{ invoice.company?.document || '—' }}</div>
<div class="text-white font-bold">{{ invoice.company?.city || '—' }}</div>
<div class="text-white font-bold">{{ invoice.company?.state || '—' }}</div>

<!-- Depois -->
<div class="text-white font-bold">{{ invoice.clientCompany?.name || '—' }}</div>
<div class="text-white font-bold">{{ invoice.clientCompany?.email || '—' }}</div>
<div class="text-white font-bold">{{ invoice.clientCompany?.phone || '—' }}</div>
<div class="text-white font-bold">{{ invoice.clientCompany?.document || '—' }}</div>
<div class="text-white font-bold">{{ invoice.clientCompany?.city || '—' }}</div>
<div class="text-white font-bold">{{ invoice.clientCompany?.state || '—' }}</div>
```

---

## Fluxo Correto Após Fix

1. **Fatura é visualizada** → Carrega `with(['company', 'clientCompany'])`
2. **Vue exibe seção "Dados do comprador"** → Mostra `invoice.clientCompany` (dados da empresa pagadora)
3. **Clica "Pagar agora"** → Chama `POST /invoices/{hash}/pay`
4. **Backend busca dados** → Usa `$invoice->clientCompany` (empresa que vai pagar)
5. **Procura cliente no Asaas** → Por documento, email, ou cria novo
6. **Cria link de pagamento** → Com nome/email da empresa correta
7. **Salva `asaas_customer_id`** → Na `clientCompany` (não na emitente)

---

## Testes Recomendados

```bash
# 1. Criar faturas com diferentes empresas
php artisan tinker

# 2. Verificar relacionamentos
>>> $invoice = \App\Models\Invoice::find(1);
>>> $invoice->company->name;        // Empresa EMITENTE
>>> $invoice->clientCompany->name;  // Empresa PAGADORA (cliente)

# 3. Testar fluxo de pagamento
# - Acesse /invoices/{hash} na página pública
# - Verifique se "Dados do comprador" mostra empresa CORRETA
# - Clique "Pagar agora" e confirme no painel Asaas sandbox
```

---

## Impacto

- ✅ **Cada fatura agora usa dados da sua empresa cliente específica**
- ✅ **Eliminadas reutilizações de empresa genérica (MyCard)**
- ✅ **Frontend exibe dados corretos**
- ✅ **Asaas recebe dados corretos do pagador**
- ✅ **`asaas_customer_id` salvo na empresa correta para próximos pagamentos**


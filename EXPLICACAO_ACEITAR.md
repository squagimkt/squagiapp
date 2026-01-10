# 📋 Explicação da Verificação de Aceitar Orçamento

## Como Funciona

Quando você clica em **"Aceitar"** na página do orçamento (`/admin/estimates/{id}`), o sistema faz uma verificação simples:

### Verificação no Frontend (Show.vue)

```javascript
// Verifica se é um lead (não tem company_id E tem lead_id)
if (!estimate.company_id && estimate.lead_id) {
  // É um LEAD → Abre formulário
  router.visit(`/admin/estimates/${estimate.id}/accept-form`)
  return
}

// É uma EMPRESA → Gera fatura automaticamente
// ... gera fatura ...
```

## Lógica

| Cenário | company_id | lead_id | Ação |
|---------|-----------|---------|------|
| **EMPRESA** | ✅ tem valor | ❌ NULL | Gera fatura **automaticamente** |
| **LEAD** | ❌ NULL | ✅ tem valor | Abre **formulário** para preencher dados |

## Dados Carregados do Backend

O método `show()` do EstimateController agora carrega:
```php
$estimate->load(['items', 'invoice', 'company', 'lead']);
```

Isso garante que o frontend receba:
- `estimate.company_id` - ID da empresa (se existir)
- `estimate.lead_id` - ID do lead (se existir)
- `estimate.company` - Objeto da empresa (se existir)
- `estimate.lead` - Objeto do lead (se existir)

## Debug

Para verificar qual tipo de orçamento é, abra o **Console do Navegador** (F12) e quando clicar em "Aceitar", você verá:

```
=== DEBUG ACCEPT ===
estimate.company_id: 1
estimate.lead_id: null
estimate.company: {...}
estimate.lead: null
→ EMPRESA DETECTED: Gerando fatura automaticamente
```

Ou para lead:

```
=== DEBUG ACCEPT ===
estimate.company_id: null
estimate.lead_id: 1
estimate.company: null
estimate.lead: {...}
→ LEAD DETECTED: Abrindo formulário
```

## Testando

### Para Testar com LEAD:

Use o orçamento ID 14 (ou qualquer com `lead_id` preenchido):
```bash
php artisan check:estimates
```

Procure por orçamentos onde `lead_id` está preenchido e `company_id` é NULL.

### Para Testar com EMPRESA:

Use qualquer orçamento com `company_id` preenchido (IDs 10, 9, 8, etc).

## Problemas Possíveis

**Problema:** Formulário abre mesmo com empresa  
**Causa:** Dados não carregados do backend (falta load das relações)  
**Solução:** Já foi implementada - agora carrega `company` e `lead`  

**Problema:** Não sabe qual é qual  
**Solução:** Abra o console (F12) e veja o debug

## Fluxo Completo

### Para EMPRESA:
1. Clica "Aceitar"
2. ✅ Verifica `company_id` (tem valor)
3. ✅ Gera fatura automaticamente
4. ✅ Redireciona para `/admin/invoices/{id}/edit`

### Para LEAD:
1. Clica "Aceitar"
2. ✅ Verifica `company_id` (NULL) + `lead_id` (tem valor)
3. ✅ Abre `/admin/estimates/{id}/accept-form`
4. ✅ Preenche dados do cliente
5. ✅ Clica "Aceitar e Gerar Fatura"
6. ✅ Gera fatura automaticamente
7. ✅ Redireciona para `/admin/invoices/{id}/edit`

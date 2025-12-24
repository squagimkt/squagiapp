# 📋 AJUSTE NA BUSCA DE FATURAS VENCENDO

## O Que Foi Corrigido

### Antes (❌ Incorreto)
```
[Hoje -7 dias] ════════════════════ [Hoje] ════════════════════ [Hoje +7 dias]
                                       ↓
                    Buscava apenas daqui para frente
```

### Depois (✅ Correto)
```
[Hoje -7 dias] ════════════════════ [Hoje] ════════════════════ [Hoje +7 dias]
    ↓                                  ↓                              ↓
Inclui faturas                  CENTRO DO                      Inclui faturas
que venceram                   INTERVALO                       que vencerão
até 7 dias atrás
```

---

## Novo Comportamento

### 📊 **Faturas Incluídas no Webhook:**

**Data de Vencimento das Faturas:**
- ✅ Vencidas há 7 dias (ou menos) → `duedate >= 7 dias atrás`
- ✅ Vencidas há 5 dias → incluída
- ✅ Vencidas há 1 dia → incluída
- ✅ **Vencida hoje** → incluída
- ✅ Vence hoje → incluída
- ✅ Vence em 1 dia → incluída
- ✅ Vence em 5 dias → incluída
- ✅ Vence em 7 dias → incluída
- ❌ Vence em 8 dias → NÃO incluída
- ❌ Vencida há 8 dias → NÃO incluída

### 📅 **Intervalo de Busca:**
```
Início: 7 dias atrás (00:00:00)
Fim:    7 dias no futuro (23:59:59)
```

**Exemplo (hoje = 24 de dezembro):**
```
Busca: 17 de dezembro (00:00) a 31 de dezembro (23:59)
```

### 🎯 **Critérios Adicionais:**
- ✅ Status: Qualquer um EXCETO "paid" (pago)
- ✅ Inclui: pending, processing, overdue, etc
- ❌ Exclui: Faturas já pagas

---

## 📝 Código Atualizado

### ScheduledWebhookService.php

```php
public function sendExpiringInvoices(): array
{
    // ... validações ...

    // ✅ NOVO: Busca faturas que venceram ou vencerão em 7 dias
    $sevenDaysAgo = Carbon::now()->subDays(7)->startOfDay();
    $sevenDaysLater = Carbon::now()->addDays(7)->endOfDay();

    $invoices = Invoice::whereBetween('due_date', [$sevenDaysAgo, $sevenDaysLater])
        ->where('status', '!=', 'paid')
        ->with('client')
        ->get();

    // ... resto do código ...
}
```

---

## 🧪 Exemplos de Teste

### Cenário 1: Fatura Vencida há 3 Dias
```
Hoje:           24 de dezembro (10:00 AM)
Data vencimento: 21 de dezembro
Status:         Vencida há 3 dias
Resultado:      ✅ INCLUÍDA no webhook
```

### Cenário 2: Fatura Vencendo Hoje
```
Hoje:           24 de dezembro (10:00 AM)
Data vencimento: 24 de dezembro
Status:         Vence hoje
Resultado:      ✅ INCLUÍDA no webhook
```

### Cenário 3: Fatura Vencendo em 5 Dias
```
Hoje:           24 de dezembro (10:00 AM)
Data vencimento: 29 de dezembro
Status:         Vence em 5 dias
Resultado:      ✅ INCLUÍDA no webhook
```

### Cenário 4: Fatura Vencida há 10 Dias (❌ Fora da Janela)
```
Hoje:           24 de dezembro (10:00 AM)
Data vencimento: 14 de dezembro
Status:         Vencida há 10 dias
Resultado:      ❌ NÃO incluída no webhook
```

### Cenário 5: Fatura Vencendo em 10 Dias (❌ Fora da Janela)
```
Hoje:           24 de dezembro (10:00 AM)
Data vencimento: 3 de janeiro
Status:         Vence em 10 dias
Resultado:      ❌ NÃO incluída no webhook
```

---

## 📊 Comparação: Antes vs Depois

| Situação | Antes | Depois |
|----------|-------|--------|
| Vencida há 10 dias | ❌ | ❌ |
| Vencida há 7 dias | ❌ | ✅ |
| Vencida há 3 dias | ❌ | ✅ |
| Vencida hoje | ✅ | ✅ |
| Vence em 3 dias | ✅ | ✅ |
| Vence em 7 dias | ✅ | ✅ |
| Vence em 10 dias | ❌ | ❌ |

---

## ⚙️ Aplicado Também aos Orçamentos

O mesmo ajuste foi aplicado para orçamentos (estimativas):

**Para Orçamentos:** Busca 3 dias para trás e 3 dias para frente

```php
$threeDaysAgo = Carbon::now()->subDays(3)->startOfDay();
$threeDaysLater = Carbon::now()->addDays(3)->endOfDay();

$estimates = Estimate::whereBetween('expiration_date', [$threeDaysAgo, $threeDaysLater])
    ->whereIn('status', ['pending', 'sent'])
    ->get();
```

---

## 🔄 Como Funciona Agora

```
[10:00 AM - Diariamente]
         ↓
[Sistema calcula: hoje ± 7 dias]
         ↓
[Busca faturas nesse intervalo]
         ↓
[Filtra faturas não pagas]
         ↓
[Agrupa em UM ÚNICO webhook]
         ↓
[Envia para URL configurada]
         ↓
[Cria log de entrega]
```

---

## 📌 Resumo

✅ **Faturas que venceram até 7 dias atrás:** Incluídas
✅ **Faturas que vencerão até 7 dias no futuro:** Incluídas
✅ **Faturas vencendo hoje:** Incluídas
✅ **Um único webhook:** Sim, com lista agregada
✅ **Automático às 10h:** Sim, diariamente

---

**Data de Ajuste:** 24 de Dezembro de 2025
**Status:** ✅ Corrigido e Pronto para Uso


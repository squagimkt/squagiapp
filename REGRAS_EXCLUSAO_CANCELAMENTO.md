# Regras de Exclusão e Cancelamento

## Visão Geral

Para evitar inconsistências no banco de dados, as faturas possuem regras específicas para exclusão e cancelamento, diferenciadas por tipo:

- **Parcelamentos**: Múltiplas parcelas geradas de uma única fatura
- **Assinaturas**: Faturas recorrentes geradas automaticamente

---

## 1. PARCELAMENTOS

### Regras de Exclusão (Delete)

1. **Apenas a fatura pai pode ser deletada** - Parcelas (filhos) não podem ser deletadas individualmente
2. **Todas as parcelas devem estar "pendente"** - Se qualquer parcela já foi paga, a exclusão é bloqueada
3. **Exclusão em cascata** - Ao deletar o parcelamento pai, todas as parcelas filhas são deletadas

### Regras de Cancelamento (Cancel)

1. **Apenas as parcelas (filhos) podem ser canceladas** - A fatura pai não pode ser cancelada
2. **Cancelamento em cascata** - Ao cancelar uma parcela, todas as parcelas futuras também são canceladas
3. **Apenas parcelas futuras são afetadas** - Parcelas passadas (já em status cancelado/pago) permanecem inalteradas
4. **Bloqueio se já paga** - Uma parcela que já foi paga não pode ser cancelada

### Exemplo de Fluxo

```
Parcelamento (Pai) - Status: Pendente
├── Parcela 1 (Status: Pago) ✓ Não afeta
├── Parcela 2 (Status: Pendente) ← Cancelar
├── Parcela 3 (Status: Pendente) ← Cancela automaticamente
└── Parcela 4 (Status: Pendente) ← Cancela automaticamente
```

---

## 2. ASSINATURAS

### Regras de Exclusão (Delete)

1. **Apenas a fatura pai pode ser deletada** - Faturas filhas não podem ser deletadas individualmente
2. **Nenhuma fatura pode ter sido paga** - Se qualquer fatura foi paga, a exclusão é bloqueada
3. **Exclusão em cascata** - Ao deletar a assinatura pai, todas as faturas filhas são deletadas

### Regras de Cancelamento (Cancel)

1. **Apenas as faturas filhas podem ser canceladas** - A fatura pai não pode ser cancelada
2. **Interrupção da geração de novas faturas** - Ao cancelar uma fatura filha, a assinatura pai é marcada como inativa (is_recurring = false)
3. **Cancela a partir da última fatura** - O cancelamento sempre ocorre na fatura mais recente em diante
4. **Bloqueio se já paga** - Uma fatura que já foi paga não pode ser cancelada

### Exemplo de Fluxo

```
Assinatura (Pai) - Status: Pendente, is_recurring: true
├── Fatura Jan (Status: Pago) ✓ Não afeta
├── Fatura Fev (Status: Pendente) ← Cancelar
│   └─ is_recurring do pai muda para false (para de gerar faturas)
├── Fatura Mar (Status: Não será gerada)
└── Fatura Abr (Status: Não será gerada)
```

---

## 3. Regras Transversais

### Bloqueios Gerais

- ✗ Faturas filhas (parcelas/assinaturas) **nunca podem ser deletadas**
- ✗ Faturas com pagamentos registrados **nunca podem ser deletadas**
- ✗ Faturas já pagas **nunca podem ser canceladas**

### Permissões

- ✓ Faturas pai podem ser deletadas se atenderem às condições específicas
- ✓ Faturas filhas podem ser canceladas se ainda não foram pagas
- ✓ Cancelamentos podem causar cascata em faturas futuras

---

## 4. Endpoints da API

### Delete (Exclusão)

```
DELETE /admin/invoices/{invoice}
```

**Retorna erro se:**
- É uma fatura filha (tem parent_invoice_id)
- Possui pagamentos registrados
- É parcelamento e nem todas as parcelas estão pendentes
- É assinatura e alguma fatura foi paga

### Cancel (Cancelamento)

```
POST /admin/invoices/{invoice}/cancel
```

**Retorna erro se:**
- É uma fatura pai (sem parent_invoice_id)
- Já foi paga
- Não é filha de parcelamento ou assinatura

**Efeitos colaterais:**
- Para Parcelamentos: Cancela todas as parcelas futuras
- Para Assinaturas: Marca a assinatura como inativa (is_recurring = false)

---

## 5. Implementação no Código

### Controller: `InvoiceController@destroy`

Valida regras antes de deletar:
- Verifica se é filha
- Verifica se tem pagamentos
- Para parcelamentos: valida se todas as parcelas estão pendentes
- Para assinaturas: valida se nenhuma fatura foi paga
- Deleta em cascata

### Controller: `InvoiceController@cancel`

Valida regras antes de cancelar:
- Verifica se é filha (apenas filhas podem ser canceladas)
- Verifica se já foi paga
- Aplica cancelamento em cascata conforme o tipo
- Para assinaturas: desativa a geração de novas faturas

---

## 6. Estados das Faturas

| Status | Descrição |
|--------|-----------|
| `pendente` | Fatura aguardando pagamento |
| `pago` | Fatura recebida |
| `parcial` | Fatura parcialmente paga |
| `cancelado` | Fatura cancelada |

---

## 7. Fluxo de Decisão

```
Tentativa de Deletar Fatura
│
├─→ É filha (parent_invoice_id)?
│   ├─→ SIM: ❌ ERRO "Não pode deletar filha"
│   └─→ NÃO: Continua
│
├─→ Tem pagamentos?
│   ├─→ SIM: ❌ ERRO "Não pode deletar com pagamentos"
│   └─→ NÃO: Continua
│
├─→ É Parcelamento?
│   ├─→ SIM: Todas as parcelas pendentes?
│   │   ├─→ NÃO: ❌ ERRO
│   │   └─→ SIM: Deleta pai + filhas ✓
│   └─→ NÃO: Continua
│
├─→ É Assinatura?
│   ├─→ SIM: Nenhuma filha paga?
│   │   ├─→ NÃO: ❌ ERRO
│   │   └─→ SIM: Deleta pai + filhas ✓
│   └─→ NÃO: Deleta simples ✓

Tentativa de Cancelar Fatura
│
├─→ É filha (parent_invoice_id)?
│   ├─→ NÃO: ❌ ERRO "Apenas filhas podem ser canceladas"
│   └─→ SIM: Continua
│
├─→ Já foi paga?
│   ├─→ SIM: ❌ ERRO "Não pode cancelar paga"
│   └─→ NÃO: Continua
│
├─→ É filha de Parcelamento?
│   ├─→ SIM: Cancela esta + futuras ✓
│   └─→ NÃO: Continua
│
├─→ É filha de Assinatura?
│   ├─→ SIM: Cancela + desativa assinatura pai ✓
│   └─→ NÃO: Continua
│
└─→ Cancelamento simples ✓
```

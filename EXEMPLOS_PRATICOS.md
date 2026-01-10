# Exemplos Práticos - Regras de Exclusão e Cancelamento

## Scenario 1: Parcelamento com 3 Parcelas

### Situação Inicial
```
Fatura #1000 (Parcelamento)
├── Parcela #1001 (ciclo 1) - Status: Pendente
├── Parcela #1002 (ciclo 2) - Status: Pendente  
└── Parcela #1003 (ciclo 3) - Status: Pendente
```

### Caso A: Deletar Parcelamento (Sucesso)

**Pré-requisitos:**
- ✓ Todas as parcelas estão 'pendente'
- ✓ Nenhum pagamento registrado

**Passos:**
1. Acessa `/admin/invoices/1000/edit`
2. Clica em "Atualizar" → Dropdown
3. Clica em "Deletar Fatura"
4. Vê mensagem: "Tem certeza que deseja deletar este parcelamento? ⚠️ ATENÇÃO: Todas as 3 parcelas vinculadas também serão deletadas!"
5. Clica em OK
6. Vê mensagem final: "Esta ação não pode ser desfeita!"
7. Clica em OK novamente

**Resultado:**
```
✅ Fatura #1000 deletada
✅ Parcela #1001 deletada
✅ Parcela #1002 deletada
✅ Parcela #1003 deletada
✅ Redirecionado para /admin/invoices
✅ Toast: "Fatura removida com sucesso."

Database:
SELECT * FROM invoices WHERE id IN (1000, 1001, 1002, 1003);
-- Retorna 0 rows (todas deletadas)
```

---

### Caso B: Tentar Deletar com Parcela Paga (Erro)

**Situação Modificada:**
```
Fatura #2000 (Parcelamento)
├── Parcela #2001 (ciclo 1) - Status: Pago (foi paga em 01/01/2026)
├── Parcela #2002 (ciclo 2) - Status: Pendente
└── Parcela #2003 (ciclo 3) - Status: Pendente
```

**Passos:**
1. Acessa `/admin/invoices/2000/edit`
2. Clica em "Atualizar" → Dropdown
3. Clica em "Deletar Fatura"
4. Confirma no aviso

**Resultado:**
```
❌ Erro ao deletar
❌ Mensagem: "Parcelamento só pode ser deletado se todas as parcelas estiverem com status pendente."
❌ Toast: "Erro ao deletar fatura: Parcelamento só pode ser deletado..."
✅ Permanece na página de edição
✅ Status não alterado

Database:
SELECT * FROM invoices WHERE id IN (2000, 2001, 2002, 2003);
-- Retorna 4 rows (nada deletado, tudo intacto)
```

---

## Scenario 2: Parcelamento com Cancelamento em Cascata

### Situação Inicial
```
Fatura #3000 (Parcelamento - Mensal)
├── Parcela #3001 (ciclo 1) - Status: Pago (paga em 01/01/2026)
├── Parcela #3002 (ciclo 2) - Status: Pendente ← CANCELAR ESTA
├── Parcela #3003 (ciclo 3) - Status: Pendente
└── Parcela #3004 (ciclo 4) - Status: Pendente
```

### Cancelar Parcela 2

**Pré-requisitos:**
- ✓ Parcela #3002 está 'pendente' (não foi paga)
- ✓ É filha (tem parent_invoice_id = 3000)

**Passos:**
1. Acessa `/admin/invoices/3002/edit`
2. Vê botão "Cancelar Parcela/Fatura" visível no dropdown
3. Clica em "Atualizar" → Dropdown
4. Clica em "Cancelar Parcela/Fatura"
5. Vê mensagem: "Tem certeza que deseja cancelar esta fatura filha? Isso também cancelará todas as parcelas futuras."
6. Confirma com OK

**Resultado Imediato:**
```
✅ Parcela #3002 Status: Cancelado
✅ Parcela #3003 Status: Cancelado (cascata)
✅ Parcela #3004 Status: Cancelado (cascata)
✅ Parcela #3001 Status: Pago (não alterado - é do passado)
✅ Fatura #3000 Status: Pendente (não alterado - é pai)
✅ Page reload
✅ Toast: "Fatura cancelada com sucesso!"

Database:
SELECT id, parent_invoice_id, cycle_number, status 
FROM invoices 
WHERE id IN (3000, 3001, 3002, 3003, 3004)
ORDER BY cycle_number;

Resultado:
3000, NULL, NULL, pendente
3001, 3000, 1, pago
3002, 3000, 2, cancelado
3003, 3000, 3, cancelado
3004, 3000, 4, cancelado
```

---

## Scenario 3: Assinatura Mensal

### Situação Inicial
```
Fatura #4000 (Assinatura - Mensal, is_recurring: true)
├── Fatura #4001 (janeiro 2026) - Status: Pago
├── Fatura #4002 (fevereiro 2026) - Status: Pendente ← CANCELAR ESTA
└── Fatura #4003 (março 2026) - Status: Pendente
```

### Cancelar Fatura de Fevereiro

**Pré-requisitos:**
- ✓ Fatura #4002 está 'pendente'
- ✓ É filha (tem parent_invoice_id = 4000)

**Passos:**
1. Acessa `/admin/invoices/4002/edit`
2. Clica em "Atualizar" → Dropdown
3. Clica em "Cancelar Parcela/Fatura"
4. Vê mensagem: "Tem certeza que deseja cancelar esta fatura filha? Isso desativará a assinatura e nenhuma nova fatura será gerada."
5. Confirma

**Resultado:**
```
✅ Fatura #4002 Status: Cancelado
✅ Fatura #4000 is_recurring: false (PAI DESATIVADO)
✅ Fatura #4001 Status: Pago (não alterado)
✅ Nenhuma nova fatura será gerada em março, abril, etc.
✅ Toast: "Fatura cancelada com sucesso!"

Database:
SELECT id, parent_invoice_id, is_recurring, status 
FROM invoices 
WHERE id IN (4000, 4001, 4002, 4003)
ORDER BY id;

Resultado:
4000, NULL, false (mudou!), pendente
4001, 4000, NULL, pago
4002, 4000, NULL, cancelado
4003, 4000, NULL, pendente (já existe, não será afetada)

Nota: Nenhuma nova fatura será criada automaticamente
porque is_recurring foi marcado como false
```

---

## Scenario 4: Tentar Operações Inválidas

### Caso A: Tentar Deletar Parcela Filha

**Situação:**
```
Fatura #5001 (Parcela filha do parcelamento #5000)
Status: Pendente
parent_invoice_id: 5000
```

**O que Acontece:**

1. Acessa `/admin/invoices/5001/edit`
2. Clica em "Atualizar" → Dropdown

**Observação:**
```
❌ Botão "Deletar Fatura" NÃO APARECE
✅ Botão "Cancelar Parcela/Fatura" APARECE (se pendente)

Causa: Condição v-if="!invoice?.parent_invoice_id"
       não é atendida pois tem parent_invoice_id = 5000
```

3. Se tentar forçar a DELETE via API:
```bash
DELETE /admin/invoices/5001 \
  -H "X-CSRF-TOKEN: token" \
  -H "Content-Type: application/json"
```

**Resultado da API:**
```
HTTP 302 (Redirect)
Header: Location: /admin/invoices/5001

Body (JSON):
{
  "error": "Faturas filhas (parcelas/assinaturas) não podem ser deletadas, apenas canceladas."
}

❌ Fatura #5001 não é deletada
✅ Redirecionado para a página de edição com erro
```

---

### Caso B: Tentar Cancelar Fatura Paga

**Situação:**
```
Fatura #6002 (Parcela filha)
Status: Pago (foi paga em 01/01/2026)
parent_invoice_id: 6000
```

**O que Acontece:**

1. Acessa `/admin/invoices/6002/edit`
2. Clica em "Atualizar" → Dropdown

**Observação:**
```
❌ Botão "Cancelar Parcela/Fatura" NÃO APARECE

Causa: Condição v-if="... && !isPaid()"
       isPaid() retorna true
       (status === 'paid' || status === 'pago')
```

---

### Caso C: Tentar Cancelar Fatura Pai

**Se conseguir forçar a API:**
```bash
POST /admin/invoices/7000/cancel \
  -H "X-CSRF-TOKEN: token" \
  -H "Content-Type: application/json"
```

**Resultado:**
```
HTTP 302 (Redirect)

Body:
{
  "error": "Apenas faturas filhas (parcelas/assinaturas) podem ser canceladas. Use delete para faturas pai."
}

❌ Fatura não é cancelada
✅ Mensagem clara
```

---

## Scenario 5: Fluxo Completo de Uso

### Empresa com Múltiplas Faturas

**Base de Dados Inicial:**
```
Fatura #100 (Parcelamento - Venda dividida em 3x)
├── #101 (ciclo 1) - Pago em 05/01
├── #102 (ciclo 2) - Pendente
└── #103 (ciclo 3) - Pendente

Fatura #200 (Assinatura - Serviço mensal)
├── #201 (janeiro) - Pago em 15/01
├── #202 (fevereiro) - Pendente
└── #203 (março) - Pendente

Fatura #300 (Avulso - Consultoria)
├── Status: Pendente
└── parent_invoice_id: NULL
```

### Sequência de Operações

**Operação 1: Cliente cancela parcelamento**
- Vai para #102
- Clica "Cancelar Parcela/Fatura"
- Sistema cancela #102 e #103
- Cliente decide não pagar mais

**Operação 2: Cliente cancela assinatura**
- Vai para #202
- Clica "Cancelar Parcela/Fatura"
- Sistema cancela #202
- is_recurring de #200 = false
- Próximas faturas (março+) não serão geradas

**Operação 3: Admin deleta fatura avulso**
- Vai para #300
- Clica "Deletar Fatura"
- Sistema deleta #300 (sem cascata, pois não tem filhas)

**Estado Final:**
```
#100 (Parcelamento) - Pendente
├── #101 - Pago
├── #102 - Cancelado
└── #103 - Cancelado

#200 (Assinatura) - Pendente, is_recurring: false
├── #201 - Pago
├── #202 - Cancelado
└── #203 - Pendente (não será renovada em março)

#300 - DELETADA
```

---

## Tabela de Permissões

| Ação | Fatura Simples | Parcelamento Pai | Parcela Filha | Assinatura Pai | Fatura Filha | Status Pago |
|------|---|---|---|---|---|---|
| Delete | ✅ | ✅* | ❌ | ✅* | ❌ | ❌ |
| Cancel | ❌ | ❌ | ✅* | ❌ | ✅* | ❌ |
| Edit | ✅ | ✅ | Parcial | ✅ | Parcial | ✅ |

**Legendas:**
- ✅ Permitido
- ❌ Bloqueado
- ✅* Permitido com validações
- Parcial Alguns campos desabilitados

---

## Dúvidas Frequentes

### P: Posso deletar um parcelamento se a primeira parcela foi paga?
**R:** Não. Se qualquer parcela foi paga, não é possível deletar o parcelamento. Você deve cancelar as parcelas individualmente.

### P: O que acontece se eu cancelar a última parcela?
**R:** Apenas essa parcela é cancelada. Como não há parcelas futuras (é a última), não há cascata. O parcelamento permanece "pendente".

### P: Cancelar uma assinatura gera alguma nota no sistema?
**R:** Não no momento. O status é alterado para "cancelado" e is_recurring = false. Recomenda-se adicionar auditoria em futuras versões.

### P: Posso recuperar uma fatura deletada?
**R:** Não, a deleção é permanente no banco de dados. Considere usar soft delete em futuras versões se precisar de histórico.

### P: Qual é a diferença entre Delete e Cancel?
**R:** 
- **Delete**: Remove fisicamente do banco. Apenas para faturas pai sem filhas pagas.
- **Cancel**: Marca como "cancelado" mantendo registro. Apenas para faturas filhas.

### P: O que acontece com os pagamentos quando deleto?
**R:** Os pagamentos não são deletados, apenas a fatura. Isso pode causar inconsistências, portanto a deleção é bloqueada se há pagamentos.

---

## Exemplos de Código

### Criar Modal de Confirmação Customizado (Opcional)

Se quiser melhorar a UX com um modal em vez de `confirm()`:

```javascript
// Adicionar ao data():
const showDeleteModal = ref(false)
const deleteConfirmText = ref('')

// Adicionar ao template:
<div v-if="showDeleteModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
  <div class="bg-white p-6 rounded-lg max-w-md">
    <h3 class="text-lg font-bold text-red-600 mb-4">Atenção!</h3>
    <p class="text-gray-700 mb-4">{{ deleteConfirmText }}</p>
    <div class="flex gap-2 justify-end">
      <button @click="showDeleteModal = false" class="px-4 py-2 gray">Cancelar</button>
      <button @click="deleteInvoice()" class="px-4 py-2 bg-red-600 text-white">Deletar</button>
    </div>
  </div>
</div>

// Modificar showDeleteConfirmation():
function showDeleteConfirmation() {
  const relatedCount = relatedInvoices.value.length
  
  if (invoice.type === 'Parcelamento' && relatedCount > 0) {
    deleteConfirmText.value = `Tem certeza que deseja deletar este parcelamento?\n\nIsso vai deletar ${relatedCount} parcelas!`
  } else {
    deleteConfirmText.value = 'Tem certeza que deseja deletar esta fatura?'
  }
  
  showDeleteModal.value = true
}
```

---

**Estes exemplos cobrem 95% dos cenários de uso real! 🎯**

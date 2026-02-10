# Testes para Regras de Exclusão e Cancelamento

## Cenários de Teste

### 1. PARCELAMENTO - Teste de Exclusão

**Objetivo**: Validar que um parcelamento só pode ser deletado se todas as parcelas estão com status "pendente"

#### 1.1 Teste Positivo: Deletar parcelamento com todas as parcelas pendentes

```
Precondições:
- Existir parcelamento com 3 parcelas
- Todas as parcelas com status "pendente"
- Nenhum pagamento registrado

Passos:
1. Acessar /admin/invoices/{parcelamento_id}/edit
2. Clique no menu "Atualizar" (dropdown)
3. Clique em "Deletar Fatura"
4. Confirme o aviso que mostra que 3 parcelas serão deletadas
5. Confirme a exclusão final

Resultado Esperado:
✅ Parcelamento deletado com sucesso
✅ Todas as 3 parcelas deletadas
✅ Redirecionado para /admin/invoices com sucesso
✅ Mensagem: "Fatura removida com sucesso."
```

#### 1.2 Teste Negativo: Tentar deletar parcelamento com parcela paga

```
Precondições:
- Existir parcelamento com 3 parcelas
- Primeira parcela com status "pago"
- Outras com status "pendente"

Passos:
1. Acessar /admin/invoices/{parcelamento_id}/edit
2. Clique no menu "Atualizar"
3. Clique em "Deletar Fatura"
4. Confirme os avisos

Resultado Esperado:
❌ Erro ao deletar
❌ Mensagem: "Parcelamento só pode ser deletado se todas as parcelas estiverem com status pendente."
```

#### 1.3 Teste Negativo: Tentar deletar parcela filha

```
Precondições:
- Existir parcelamento com parcelas filhas

Passos:
1. Acessar /admin/invoices/{parcela_filha_id}/edit
2. Clique no menu "Atualizar"
3. Tente clicar em "Deletar Fatura"

Resultado Esperado:
⚠️ Botão "Deletar Fatura" não aparece (hidden)
✅ Aparecem em seu lugar "Cancelar Parcela/Fatura" (se pendente e não paga)
```

---

### 2. PARCELAMENTO - Teste de Cancelamento

**Objetivo**: Validar que ao cancelar uma parcela, todas as parcelas futuras são canceladas

#### 2.1 Teste Positivo: Cancelar parcela com cascata em futuras

```
Precondições:
- Existir parcelamento com 5 parcelas
  - Parcela 1: Status "pago"
  - Parcela 2: Status "pendente" ← Cancelar esta
  - Parcela 3: Status "pendente"
  - Parcela 4: Status "pendente"
  - Parcela 5: Status "pendente"

Passos:
1. Acessar /admin/invoices/{parcela_2_id}/edit
2. Clique no menu "Atualizar"
3. Clique em "Cancelar Parcela/Fatura"
4. Leia aviso: "Isso também cancelará todas as parcelas futuras."
5. Confirme

Resultado Esperado:
✅ Parcela 2: Status = "cancelado"
✅ Parcela 3: Status = "cancelado" (cascata)
✅ Parcela 4: Status = "cancelado" (cascata)
✅ Parcela 5: Status = "cancelado" (cascata)
✅ Parcela 1: Permanece "pago" (não alterado)
```

#### 2.2 Teste Negativo: Tentar cancelar parcela já paga

```
Precondições:
- Existir parcelamento com parcela paga

Passos:
1. Acessar /admin/invoices/{parcela_paga_id}/edit
2. Clique no menu "Atualizar"
3. Tente clicar em "Cancelar Parcela/Fatura"

Resultado Esperado:
⚠️ Botão "Cancelar Parcela/Fatura" não aparece
✅ Mensagem implícita: Campo desabilitado pois status é "pago"
```

---

### 3. ASSINATURA - Teste de Exclusão

**Objetivo**: Validar que uma assinatura só pode ser deletada se nenhuma fatura foi paga

#### 3.1 Teste Positivo: Deletar assinatura com todas as faturas pendentes

```
Precondições:
- Existir assinatura com 4 faturas filhas
- Todas as faturas com status "pendente"
- Nenhum pagamento registrado

Passos:
1. Acessar /admin/invoices/{assinatura_id}/edit
2. Clique no menu "Atualizar"
3. Clique em "Deletar Fatura"
4. Confirme o aviso que mostra que 4 faturas serão deletadas
5. Confirme a exclusão final

Resultado Esperado:
✅ Assinatura deletada com sucesso
✅ Todas as 4 faturas filhas deletadas
✅ Redirecionado para /admin/invoices
✅ Mensagem: "Fatura removida com sucesso."
```

#### 3.2 Teste Negativo: Tentar deletar assinatura com fatura paga

```
Precondições:
- Existir assinatura com 3 faturas
- Primeira fatura com status "pago"
- Outras com status "pendente"

Passos:
1. Acessar /admin/invoices/{assinatura_id}/edit
2. Clique no menu "Atualizar"
3. Clique em "Deletar Fatura"
4. Confirme os avisos

Resultado Esperado:
❌ Erro ao deletar
❌ Mensagem: "Assinatura só pode ser deletada se nenhuma fatura vinculada tiver sido paga."
```

---

### 4. ASSINATURA - Teste de Cancelamento

**Objetivo**: Validar que ao cancelar uma fatura filha de assinatura, a assinatura é desativada

#### 4.1 Teste Positivo: Cancelar fatura filha desativa assinatura

```
Precondições:
- Existir assinatura com is_recurring = true
- Existir 3 faturas filhas pendentes

Passos:
1. Acessar /admin/invoices/{fatura_filha_id}/edit
2. Clique no menu "Atualizar"
3. Clique em "Cancelar Parcela/Fatura"
4. Leia aviso: "Isso desativará a assinatura e nenhuma nova fatura será gerada."
5. Confirme

Resultado Esperado:
✅ Fatura filha: Status = "cancelado"
✅ Assinatura pai: is_recurring = false
✅ Nenhuma nova fatura será gerada futuramente
✅ Faturas anteriores permanecem inalteradas
```

#### 4.2 Teste Negativo: Tentar cancelar fatura já paga

```
Precondições:
- Existir assinatura com uma fatura filha paga

Passos:
1. Acessar /admin/invoices/{fatura_paga_id}/edit
2. Clique no menu "Atualizar"
3. Tente clicar em "Cancelar Parcela/Fatura"

Resultado Esperado:
⚠️ Botão "Cancelar Parcela/Fatura" não aparece
✅ Status é "pago", então ação não está disponível
```

---

### 5. FATURAS SIMPLES (Avulso, 50/50)

**Objetivo**: Validar que faturas simples podem ser deletadas sem cascata

#### 5.1 Teste Positivo: Deletar fatura avulso

```
Precondições:
- Existir fatura tipo "Avulso"
- Status "pendente"
- Sem parent_invoice_id

Passos:
1. Acessar /admin/invoices/{avulso_id}/edit
2. Clique no menu "Atualizar"
3. Clique em "Deletar Fatura"
4. Confirme

Resultado Esperado:
✅ Fatura deletada
✅ Sem cascata (não há filhas)
✅ Redirected para /admin/invoices
```

---

## Validações de Interface

### V1: Botão "Deletar Fatura" visível apenas para pai

```
Teste:
1. Abrir /admin/invoices/{parcela_filha_id}/edit
2. Clique no menu "Atualizar"

Esperado:
✅ Botão "Deletar Fatura" NÃO APARECE
✅ Botão "Cancelar Parcela/Fatura" APARECE (se condições atendidas)
```

### V2: Botão "Cancelar Parcela/Fatura" visível apenas para filhas

```
Teste:
1. Abrir /admin/invoices/{parcelamento_pai_id}/edit
2. Clique no menu "Atualizar"

Esperado:
✅ Botão "Cancelar Parcela/Fatura" NÃO APARECE
✅ Botão "Deletar Fatura" APARECE
```

### V3: Botão desabilitado para faturas pagas

```
Teste:
1. Abrir /admin/invoices/{fatura_paga_id}/edit (filha)
2. Clique no menu "Atualizar"

Esperado:
✅ Botão "Cancelar Parcela/Fatura" NÃO APARECE
✅ Campo status mostra "Pago"
```

---

## Casos Extremos

### E1: Parcela é a última

```
Cenário:
- Parcelamento com 3 parcelas
- Cancelar a parcela 3 (última)

Esperado:
✅ Parcela 3 cancelada
✅ Não há parcelas futuras para cascata
✅ Funciona normalmente
```

### E2: Cancelar parcela 1 de 5

```
Cenário:
- Parcelamento com 5 parcelas
- Todas pendentes
- Cancelar parcela 1

Esperado:
✅ Parcelas 2, 3, 4, 5 canceladas (todas são futuras)
✅ Cascata em cascata funciona corretamente
```

### E3: Múltiplas assinaturas ativas

```
Cenário:
- Deletar uma assinatura
- Outra assinatura com mesma estrutura permanece

Esperado:
✅ Apenas a assinatura deletada é afetada
✅ Outras assinaturas permanecem intactas
```

---

## Testes de Integração

### I1: Fluxo completo de parcelamento

```
1. Criar parcelamento com 5 parcelas
2. Registrar pagamento na parcela 1
3. Tentar deletar parcelamento → Erro esperado
4. Cancelar parcela 2 → Cascata em 3, 4, 5
5. Verificar estados em banco de dados
```

### I2: Fluxo completo de assinatura

```
1. Criar assinatura com recorrência mensal
2. Gerar primeira fatura
3. Registrar pagamento na fatura
4. Cancelar a assinatura → is_recurring = false
5. Verificar se novas faturas são geradas (não devem)
```

---

## Verificações em Banco de Dados

Após cada teste, verificar:

```sql
-- Verificar status de parcelamento e filhas
SELECT id, parent_invoice_id, type, status, cycle_number 
FROM invoices 
WHERE id = {parcelamento_id} OR parent_invoice_id = {parcelamento_id}
ORDER BY cycle_number;

-- Verificar assinatura e filhas
SELECT id, parent_invoice_id, type, is_recurring, status
FROM invoices
WHERE id = {assinatura_id} OR parent_invoice_id = {assinatura_id};

-- Verificar pagamentos
SELECT id, invoice_id, status, value
FROM payments
WHERE invoice_id IN ({ids});
```

---

## Relatório de Resultados

Após completar os testes, preencher:

| Teste | Status | Observações |
|-------|--------|------------|
| 1.1 - Deletar parcela pendentes | ✅/❌ | |
| 1.2 - Deletar parcelamento com filha paga | ✅/❌ | |
| 1.3 - Tentar deletar filha | ✅/❌ | |
| 2.1 - Cancelar parcela com cascata | ✅/❌ | |
| 2.2 - Cancelar parcela paga | ✅/❌ | |
| 3.1 - Deletar assinatura pendente | ✅/❌ | |
| 3.2 - Deletar assinatura com filha paga | ✅/❌ | |
| 4.1 - Cancelar fatura filha de assinatura | ✅/❌ | |
| 4.2 - Cancelar fatura paga | ✅/❌ | |
| 5.1 - Deletar fatura avulso | ✅/❌ | |
| V1 - Botão delete para pai | ✅/❌ | |
| V2 - Botão cancel para filha | ✅/❌ | |
| V3 - Botão desabilitado para pago | ✅/❌ | |


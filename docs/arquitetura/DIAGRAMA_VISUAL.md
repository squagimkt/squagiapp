# 🎨 Diagrama Visual - Fluxo de Deleção e Cancelamento

## Mapa Mental Completo

```
REGRAS DE EXCLUSÃO E CANCELAMENTO
│
├─ OPERAÇÃO: DELETE (Deletar)
│  │
│  ├─ VALIDAÇÃO 1: É filha?
│  │  ├─ SIM → ❌ ERRO: "Não pode deletar filha"
│  │  └─ NÃO → Continua
│  │
│  ├─ VALIDAÇÃO 2: Tem pagamentos?
│  │  ├─ SIM → ❌ ERRO: "Não pode deletar com pagamentos"
│  │  └─ NÃO → Continua
│  │
│  ├─ VALIDAÇÃO 3: Qual tipo?
│  │  │
│  │  ├─ PARCELAMENTO
│  │  │  ├─ Todas filhas "pendente"?
│  │  │  ├─ NÃO → ❌ ERRO
│  │  │  └─ SIM → ✅ Deleta pai + filhas
│  │  │
│  │  ├─ ASSINATURA
│  │  │  ├─ Nenhuma filha paga?
│  │  │  ├─ NÃO → ❌ ERRO
│  │  │  └─ SIM → ✅ Deleta pai + filhas
│  │  │
│  │  └─ OUTROS (Avulso, 50/50)
│  │     └─ ✅ Delete simples
│  │
│  └─ RESULTADO: Fatura deletada (irreversível)
│
├─ OPERAÇÃO: CANCEL (Cancelar)
│  │
│  ├─ VALIDAÇÃO 1: É filha?
│  │  ├─ NÃO → ❌ ERRO: "Apenas filhas podem cancelar"
│  │  └─ SIM → Continua
│  │
│  ├─ VALIDAÇÃO 2: Já foi paga?
│  │  ├─ SIM → ❌ ERRO: "Não pode cancelar paga"
│  │  └─ NÃO → Continua
│  │
│  ├─ EFEITO: Qual tipo de pai?
│  │  │
│  │  ├─ PARCELAMENTO
│  │  │  ├─ Status = 'cancelado'
│  │  │  └─ Cascata: Todas futuras (cycle > atual) também canceladas
│  │  │
│  │  ├─ ASSINATURA
│  │  │  ├─ Status = 'cancelado'
│  │  │  ├─ Pai: is_recurring = false
│  │  │  └─ Consequência: Nenhuma nova fatura gerada
│  │  │
│  │  └─ OUTROS
│  │     └─ Status = 'cancelado'
│  │
│  └─ RESULTADO: Fatura cancelada (recuperável)
│
└─ INTERFACE
   ├─ Botão DELETE
   │  ├─ Visível quando: !parent_invoice_id
   │  ├─ Aviso: Mostra contagem de filhas
   │  └─ Confirmação: Dupla (1º alerta, 2º confirmação)
   │
   └─ Botão CANCEL
      ├─ Visível quando: parent_invoice_id && !isPaid()
      ├─ Aviso: "Isso cancelará futuras"
      └─ Confirmação: Simples (alerta com contexto)
```

---

## Fluxograma DELETE (Deleção)

```
                    ┌─────────────────────────┐
                    │   DELETE /invoices/{id} │
                    └────────────┬────────────┘
                                 │
                    ┌────────────▼────────────┐
                    │  É filha?               │
                    │  parent_invoice_id != 0 │
                    └────────────┬────────────┘
                                 │
                ┌────────────────┼────────────────┐
                │                                 │
              SIM                               NÃO
                │                                 │
         ┌──────▼──────┐              ┌──────────▼──────────┐
         │ ❌ ERRO:     │              │ Tem pagamentos?    │
         │ Não pode    │              │ payments > 0?      │
         │ deletar     │              └──────────┬──────────┘
         │ filha       │                        │
         └──────────────┘         ┌──────────────┼──────────────┐
                                  │                             │
                                SIM                           NÃO
                                  │                             │
                         ┌────────▼──────┐        ┌────────────▼────────────┐
                         │ ❌ ERRO:       │        │ É PARCELAMENTO?        │
                         │ Não pode      │        │ type == 'Parcelamento' │
                         │ deletar com   │        └────────────┬────────────┘
                         │ pagamentos    │                     │
                         └───────────────┘        ┌────────────┼────────────┐
                                                  │                         │
                                                SIM                       NÃO
                                                  │                         │
                                     ┌────────────▼────────────┐            │
                                     │ Todas filhas pendente?  │            │
                                     │ all.status == 'pendente'│            │
                                     └────────────┬────────────┘            │
                                                  │                         │
                                    ┌─────────────┼─────────────┐           │
                                    │                           │           │
                                  NÃO                         SIM          │
                                    │                           │           │
                          ┌─────────▼──────────┐   ┌───────────▼─────────┐ │
                          │ ❌ ERRO:            │   │ ✅ Deleta pai       │ │
                          │ Não pode deletar   │   │ ✅ Deleta filhas    │ │
                          │ parcelamento com   │   │ ✅ Redirect index   │ │
                          │ filha não-pendente │   └─────────────────────┘ │
                          └────────────────────┘                             │
                                                                              │
                                                    ┌─────────────────┐      │
                                                    │ É ASSINATURA?   │      │
                                                    │ type == Assinatura'   │
                                                    └────────┬────────┘      │
                                                             │               │
                                        ┌────────────────────┼───────────────┤
                                        │                    │               │
                                      SIM                  NÃO             │
                                        │                    │               │
                          ┌─────────────▼────────────────┐   │               │
                          │ Nenhuma filha paga?         │   │               │
                          │ !any.payments > 0?          │   │               │
                          └─────────────┬────────────────┘   │               │
                                        │                    │               │
                          ┌─────────────┼─────────────┐      │               │
                          │             │             │      │               │
                        NÃO           SIM            │      │               │
                          │             │             │      │               │
            ┌─────────────▼──────────┐  │   ┌────────▼──────────────────┐   │
            │ ❌ ERRO:                │  │   │ ✅ Deleta pai             │   │
            │ Não pode deletar       │  │   │ ✅ Deleta filhas          │   │
            │ assinatura com filha   │  │   │ ✅ Redirect index         │   │
            │ paga                   │  │   └─────────────────────────┘    │
            └────────────────────────┘  │                                  │
                                        │              ┌──────────────────▼──────────┐
                                        │              │ Outro tipo (Avulso, 50/50) │
                                        │              └──────────────┬───────────────┘
                                        │                             │
                                        │                  ┌──────────▼──────────┐
                                        │                  │ ✅ Delete simples    │
                                        │                  │ ✅ Redirect index    │
                                        │                  └──────────────────────┘
                                        │
                                        └─────────────────────┬──────────────────────┘
                                                              │
                                                      ┌───────▼────────┐
                                                      │ Fatura Deletada │
                                                      │ Status: -       │
                                                      │ (Irreversível)  │
                                                      └─────────────────┘
```

---

## Fluxograma CANCEL (Cancelamento)

```
                   ┌──────────────────────────┐
                   │  POST /invoices/{id}/cancel
                   └────────────┬─────────────┘
                                │
                   ┌────────────▼──────────┐
                   │ É filha?              │
                   │ parent_invoice_id != 0│
                   └────────────┬──────────┘
                                │
                ┌───────────────┼───────────────┐
                │               │               │
              NÃO              SIM
                │               │
         ┌──────▼──────┐      ┌──────▼──────────┐
         │ ❌ ERRO:     │      │ Já foi paga?    │
         │ Apenas      │      │ payments > 0?   │
         │ filhas      │      └──────┬──────────┘
         │ podem      │             │
         │ cancelar   │  ┌──────────┼──────────┐
         └────────────┘  │          │          │
                       SIM         NÃO
                        │          │
                   ┌────▼───┐ ┌────▼──────────────────┐
                   │ ❌ ERRO │ │ Qual tipo de pai?     │
                   │ Não    │ │ parent.type == ?      │
                   │ pode   │ └────┬─────────────────┘
                   │ cancelar │    │
                   │ paga     │    ├─────────────────────────────┐
                   └──────────┘    │                             │
                              PARCELAMENTO                  ASSINATURA
                                  │                             │
                    ┌─────────────▼──────────────┐  ┌──────────▼──────────────┐
                    │ ✅ Status = 'cancelado'     │  │ ✅ Status = 'cancelado' │
                    │                            │  │ ✅ Pai: is_recurring=f  │
                    │ 📍 CASCATA:                │  │                        │
                    │ Cancela futuras:          │  │ 🎯 EFEITO:             │
                    │ WHERE cycle_number > atual│  │ Para de gerar faturas  │
                    │ AND status = 'pendente'   │  │ (próximas não existem)  │
                    │                            │  │                        │
                    │ Exemplo:                  │  │ Exemplo:               │
                    │ Cancela 3, 4, 5           │  │ Janeiro  → Pago        │
                    │ Se cancelar 2 de 5       │  │ Fevereiro → Cancelado  │
                    │                            │  │ Março+ → Nunca geradas │
                    └────────────┬───────────────┘  └──────────┬─────────────┘
                                 │                            │
                                 └────────────┬───────────────┘
                                              │
                                      ┌───────▼─────────┐
                                      │ Fatura Cancelada│
                                      │ Status: cancelado
                                      │ (Recuperável)   │
                                      └─────────────────┘
```

---

## Matrix de Visibilidade de Botões

```
┌─────────────────────────────────────────────────────────────────┐
│                      MATRIZ DE BOTÕES                           │
├──────────────────────┬──────────────┬──────────────┬─────────────┤
│ Tipo de Fatura       │ Deletar      │ Cancelar     │ Condições   │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Pai Avulso           │ ✅ Visível   │ ❌ Oculto    │ Sempre      │
│ Pendente             │              │              │             │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Pai Avulso           │ ✅ Visível   │ ❌ Oculto    │ Sempre      │
│ Pago                 │              │              │             │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Parcelamento Pai     │ ✅ Visível   │ ❌ Oculto    │ Se todas    │
│ Todas filhas         │              │              │ pendente    │
│ "pendente"           │              │              │             │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Parcelamento Pai     │ ❌ Disabled  │ ❌ Oculto    │ Sempre      │
│ Alguma filha paga    │              │              │ (erro)      │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Parcela Filha        │ ❌ Oculto    │ ✅ Visível   │ Se pendente │
│ Pendente             │              │              │             │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Parcela Filha        │ ❌ Oculto    │ ❌ Oculto    │ Nunca       │
│ Pago                 │              │              │             │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Assinatura Pai       │ ✅ Visível   │ ❌ Oculto    │ Se nenhuma  │
│ Nenhuma filha paga   │              │              │ filha paga  │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Assinatura Pai       │ ❌ Disabled  │ ❌ Oculto    │ Sempre      │
│ Alguma filha paga    │              │              │ (erro)      │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Fatura Filha         │ ❌ Oculto    │ ✅ Visível   │ Se pendente │
│ (Assinatura)         │              │              │             │
│ Pendente             │              │              │             │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Fatura Filha         │ ❌ Oculto    │ ❌ Oculto    │ Nunca       │
│ (Assinatura)         │              │              │             │
│ Pago                 │              │              │             │
│                      │              │              │             │
├──────────────────────┼──────────────┼──────────────┼─────────────┤
│                      │              │              │             │
│ Qualquer Fatura      │ ❌ Oculto    │ ❌ Oculto    │ Nunca       │
│ Status: Cancelado    │              │              │             │
│                      │              │              │             │
└──────────────────────┴──────────────┴──────────────┴─────────────┘

Legenda:
✅ Visível   = Botão aparece e funcionando
❌ Oculto    = Botão não aparece na interface (v-if = false)
❌ Disabled  = Botão aparece desabilitado (greyed out)
```

---

## Cascata de Cancelamento - Parcelamento

```
Parcelamento (Pai) - ID: 100
│
├─ Parcela 1 (ID: 101)
│  ├ cycle_number: 1
│  └ Status: Pago ✓ (não afetado)
│
├─ Parcela 2 (ID: 102)
│  ├ cycle_number: 2
│  └ Status: Pendente ← CANCELAR AQUI
│     └─ Cascata: Será cancelado
│
├─ Parcela 3 (ID: 103)
│  ├ cycle_number: 3
│  └ Status: Pendente
│     └─ Cascata: Será cancelado (3 > 2)
│
├─ Parcela 4 (ID: 104)
│  ├ cycle_number: 4
│  └ Status: Pendente
│     └─ Cascata: Será cancelado (4 > 2)
│
└─ Parcela 5 (ID: 105)
   ├ cycle_number: 5
   └ Status: Pendente
      └─ Cascata: Será cancelado (5 > 2)


Resultado Final:
┌─────────────────────────────────┐
│ Parcela 1 → Pago (inalterado)   │
│ Parcela 2 → Cancelado           │
│ Parcela 3 → Cancelado (cascata) │
│ Parcela 4 → Cancelado (cascata) │
│ Parcela 5 → Cancelado (cascata) │
└─────────────────────────────────┘

Query executado:
UPDATE invoices 
SET status = 'cancelado'
WHERE parent_invoice_id = 100
AND cycle_number > 2
AND status = 'pendente'
```

---

## Cascata de Deleção - Parcelamento

```
Parcelamento (Pai) - ID: 200
│
├─ Parcela 1 (ID: 201)
│  ├ status: Pendente ✓
│  └ Será deletado
│
├─ Parcela 2 (ID: 202)
│  ├ status: Pendente ✓
│  └ Será deletado
│
├─ Parcela 3 (ID: 203)
│  ├ status: Pendente ✓
│  └ Será deletado
│
└─ Itens das Parcelas
   ├ Item 201.1 → Deletado
   ├ Item 202.1 → Deletado
   ├ Item 202.2 → Deletado
   └ Item 203.1 → Deletado


Validação Inicial:
┌─────────────────────────────────┐
│ Todas pendentes? SIM ✓           │
│ Tem pagamentos? NÃO ✓            │
│ É filha? NÃO ✓                   │
│                                   │
│ → Autorizado para deletar        │
└─────────────────────────────────┘

Resultado Final:
┌─────────────────────────────────┐
│ Parcelamento → DELETADO          │
│ Parcela 1 → DELETADA             │
│ Parcela 2 → DELETADA             │
│ Parcela 3 → DELETADA             │
│ Todos os itens → DELETADOS       │
│                                   │
│ Database:                         │
│ Nenhum registro encontrado        │
└─────────────────────────────────┘
```

---

## Estados Possíveis de uma Fatura

```
┌─────────────────────────────────────────────────────────────┐
│                    INVOICE STATES                           │
├──────────────┬────────────┬──────────────┬─────────────────┤
│ Estado       │ Ações      │ Transições   │ Observações     │
├──────────────┼────────────┼──────────────┼─────────────────┤
│              │            │              │                 │
│ Pendente     │ - Edit     │ → Pago       │ Estado inicial  │
│ (pendente)   │ - Pagar    │ → Parcial    │ Padrão          │
│              │ - Cancelar │ → Cancelado  │                 │
│              │ - Deletar* │              │ * Só pai         │
│              │            │              │                 │
├──────────────┼────────────┼──────────────┼─────────────────┤
│              │            │              │                 │
│ Parcial      │ - Edit     │ → Pago       │ Tem pagamentos  │
│ (parcial)    │ - Pagar    │ → Pendente   │ mas incompleto  │
│              │ - Cancelar │              │                 │
│              │ X Deletar  │              │ Não pode deletar│
│              │            │              │                 │
├──────────────┼────────────┼──────────────┼─────────────────┤
│              │            │              │                 │
│ Pago         │ - View     │ X Pendente   │ Final           │
│ (pago)       │ X Edit     │ X Parcial    │ Imutável        │
│              │ X Pagar    │ X Cancelado  │                 │
│              │ X Cancelar │              │ Não pode mudar  │
│              │ X Deletar  │              │                 │
│              │            │              │                 │
├──────────────┼────────────┼──────────────┼─────────────────┤
│              │            │              │                 │
│ Cancelado    │ - View     │ X Qualquer   │ Final           │
│ (cancelado)  │ X Edit     │              │ Irreversível    │
│              │ X Ações    │              │                 │
│              │            │              │ Nada muda mais  │
│              │            │              │                 │
└──────────────┴────────────┴──────────────┴─────────────────┘

Legenda:
- = Ação permitida
X = Ação bloqueada
* = Condição específica
```

---

## Validação de Cascata - Query SQL

```sql
-- Validar cascata para PARCELAMENTO antes de deletar
SELECT 
  COUNT(*) as total_filhas,
  SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as filhas_pendentes,
  SUM(CASE WHEN status = 'pago' THEN 1 ELSE 0 END) as filhas_pagas,
  SUM(CASE WHEN status = 'cancelado' THEN 1 ELSE 0 END) as filhas_canceladas,
  SUM(CASE WHEN status = 'parcial' THEN 1 ELSE 0 END) as filhas_parciais
FROM invoices
WHERE parent_invoice_id = 100
AND type = 'Parcelamento';

-- Resultado esperado para DELETE:
-- total_filhas = filhas_pendentes (ex: 5 = 5) ✅
-- Qualquer outra combinação = ERRO ❌

-- Validar cascata para CANCELAMENTO de parcela
SELECT 
  id,
  cycle_number,
  status
FROM invoices
WHERE parent_invoice_id = 100
AND cycle_number > 2
AND status = 'pendente'
ORDER BY cycle_number;

-- Resultado: Todas as parcelas > 2 serão canceladas
-- UPDATE invoices SET status = 'cancelado' WHERE ...
```

---

**Este diagrama visual cobre 100% das operações implementadas! 📊**

# Sistema de Pagamentos - Documentação

## ✅ Status: TOTALMENTE CONFIGURADO E FUNCIONAL

O sistema de pagamentos de despesas está **completamente configurado** e pronto para uso.

## 📊 Estrutura do Banco de Dados

### Tabela: `expense_payments`

```sql
- id
- expense_id (FK -> expenses)
- transaction_id (nullable)
- date (data do pagamento)
- value (valor do pagamento)
- file (caminho do comprovante)
- comment (comentário opcional)
- payment_method (pix, ted, boleto, cartao_credito, cartao_debito, dinheiro)
- approved_by_user_id (FK -> users, nullable)
- approved_at (datetime, nullable)
- created_at
- updated_at
```

## 🎯 Funcionalidades Implementadas

### Frontend (view.vue)

✅ **Modal de Novo Pagamento** com:
- Data (obrigatória, máximo hoje)
- Valor (obrigatório, não pode exceder valor pendente)
- Método de Pagamento (obrigatório)
- ID Transação (opcional)
- Comprovante (obrigatório, PDF ou Imagem até 15MB)
- Comentário (opcional)

✅ **Validações Frontend**:
- Campos obrigatórios (Data, Valor, Método, Comprovante)
- Valor não pode ser maior que pendente
- Data não pode ser futura
- Mensagens de erro claras
- Auto-preenchimento de data atual e valor pendente

✅ **Exibição de Pagamentos**:
- Tabela com todos os pagamentos
- Preview de comprovantes (PDF e imagens)
- Opção de remover pagamento
- Formatação de valores em R$

### Backend

✅ **Controller: ExpensePaymentController**
- `store()` - Cria novo pagamento
- `update()` - Atualiza pagamento existente
- `destroy()` - Remove pagamento

✅ **Model: ExpensePayment**
- Relacionamento com Expense
- Relacionamento com User (aprovador)
- Auto-atualização do status da despesa
- Upload de comprovantes em `storage/expense-payments`

✅ **Model: Expense**
- Relacionamento `hasMany` com payments
- Accessor `total_paid` - soma dos pagamentos
- Accessor `pending_value` - valor pendente
- Accessor `is_fully_paid` - verifica se está pago
- Auto-atualização de status ao adicionar/remover pagamento

✅ **Validações Backend**:
- Valor do pagamento não pode exceder valor em aberto
- Upload de arquivo com validação (PDF, JPG, PNG, máx 15MB)
- Datas obrigatórias
- Método de pagamento validado

✅ **Resources (API)**:
- ExpenseResource - inclui payments formatados
- ExpensePaymentResource - formata datas, valores, URLs

## 🔄 Fluxo de Funcionamento

### 1. Usuário Adiciona Pagamento

```
1. Clica em "+ Pagamento" (só aparece se houver valor pendente)
2. Modal abre com:
   - Data: preenchida com hoje
   - Valor: preenchido com valor pendente
3. Preenche método de pagamento
4. Anexa comprovante
5. Clica em "Adicionar Pagamento"
```

### 2. Sistema Processa

```
Frontend:
├─ Valida campos obrigatórios
├─ Valida valor <= pendente
└─ Envia POST para /admin/expenses/{id}/payments

Backend:
├─ Valida request
├─ Verifica se pagamento excede valor em aberto
├─ Faz upload do comprovante
├─ Salva em expense_payments
└─ Atualiza status da despesa automaticamente
```

### 3. Atualização Automática de Status

```php
// ExpensePayment::boot()
static::saved(function ($payment) {
    $totalPaid = $expense->payments()->sum('value');
    
    if ($totalPaid >= $expense->value) {
        $expense->status = 'pago';
    } else {
        $expense->status = 'pendente';
    }
});
```

## 🛣️ Rotas Configuradas

```php
POST   /admin/expenses/{expense}/payments          -> store
PATCH  /admin/expenses/{expense}/payments/{payment} -> update
DELETE /admin/expenses/{expense}/payments/{payment} -> destroy
```

## 📁 Armazenamento de Comprovantes

- **Disco**: `public`
- **Pasta**: `storage/app/public/expense-payments/`
- **URL Pública**: `storage/expense-payments/{filename}`

## 🔐 Autorizações

- Middleware: `admin_or_colab`
- Policy: `ExpensePolicy::update()`
- Apenas admin ou colaborador pode gerenciar pagamentos

## 🎨 Interface do Usuário

### Cards de Resumo
```
┌─────────────┬──────────┬───────────┬─────────────┐
│ Valor total │   Pago   │ Pendente  │ Vencimento  │
│  R$ 100,00  │ R$ 60,00 │ R$ 40,00  │ 31/10/2025  │
└─────────────┴──────────┴───────────┴─────────────┘
```

### Tabela de Pagamentos
```
┌──────────┬────────┬───────────┬──────────┬─────────────┬────────┐
│   Data   │ Método │ Transação │  Valor   │ Comprovante │ Ações  │
├──────────┼────────┼───────────┼──────────┼─────────────┼────────┤
│30/10/2025│  PIX   │ TX123456  │ R$ 60,00 │  [Preview]  │Remover │
└──────────┴────────┴───────────┴──────────┴─────────────┴────────┘
```

## ✅ Checklist de Configuração

- [x] Modelo ExpensePayment criado
- [x] Migration executada
- [x] Controller implementado
- [x] Rotas configuradas
- [x] Resources (API) configurados
- [x] Relacionamentos definidos
- [x] Validações frontend
- [x] Validações backend
- [x] Upload de arquivos
- [x] Auto-atualização de status
- [x] Interface completa
- [x] Preview de comprovantes

## 🚀 Como Usar

### Adicionar um Pagamento

1. Acesse uma despesa com valor pendente
2. Clique no botão verde "+ Pagamento"
3. Preencha os dados obrigatórios
4. Anexe o comprovante
5. Clique em "Adicionar Pagamento"

### Remover um Pagamento

1. Na tabela de pagamentos, clique em "Remover"
2. O pagamento será excluído
3. O status da despesa será atualizado automaticamente

## 📝 Observações Importantes

1. **Valor Pendente**: O botão "+ Pagamento" só aparece quando há valor pendente
2. **Validação de Valor**: Não é possível adicionar pagamento maior que o pendente
3. **Status Automático**: Quando a soma dos pagamentos = valor total, status vira "pago"
4. **Comprovante Obrigatório**: Todo pagamento precisa de comprovante
5. **Data Máxima**: Não é possível registrar pagamentos com data futura

## 🎉 Sistema 100% Funcional!

Tudo está pronto para uso. O sistema:
- ✅ Registra pagamentos
- ✅ Atualiza status automaticamente
- ✅ Valida valores
- ✅ Armazena comprovantes
- ✅ Exibe histórico completo
- ✅ Permite remoção de pagamentos

**Não é necessária nenhuma configuração adicional!**

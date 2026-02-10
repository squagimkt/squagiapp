# 🚀 Guia de Início Rápido - Como Usar

## ⏱️ Tempo Estimado: 5 minutos para entender, 30 minutos para testar

---

## 1️⃣ Entender o Que foi Implementado (3 min)

### Quick Overview
```
✅ DELETAR faturas pai (Parcelamento/Assinatura)
✅ CANCELAR faturas filhas (Parcelas/Faturas)
✅ CASCATA automática em deleção
✅ CASCATA automática em cancelamento
✅ PROTEÇÃO contra operações inválidas
```

### Documentação Essencial
Leia NESTA ORDEM:

1. **[RESUMO_FINAL.md](RESUMO_FINAL.md)** (2 min)
   - Overview do que foi entregue
   - Status e pronto para testes

2. **[DIAGRAMA_VISUAL.md](DIAGRAMA_VISUAL.md)** (3 min)
   - Fluxogramas visuais
   - Matrizes de decisão

3. **[EXEMPLOS_PRATICOS.md](EXEMPLOS_PRATICOS.md)** (5 min)
   - Scenarios reais
   - Estados de banco de dados
   - FAQ

---

## 2️⃣ Testar a Implementação (30 min)

### Preparação (5 min)

```bash
# 1. Build do projeto
cd p:\Estudo\squagi-app
npm run build

# 2. Inicie o servidor Laravel (em outro terminal)
php artisan serve

# 3. Abra a aplicação
http://localhost:8000/admin/invoices
```

### Teste 1: Parcelamento Simples (10 min)

**Objetivo**: Validar que parcelamento com todas filhas pendentes pode ser deletado

**Pré-requisito**: Criar um parcelamento com 2-3 parcelas pendentes

**Passos**:
1. Vá para `/admin/invoices/{parcelamento_id}/edit`
2. Menu dropdown (botão "Atualizar")
3. Clique em "Deletar Fatura"
4. Veja aviso com contagem de parcelas
5. Confirme exclusão

**Resultado Esperado**:
```
✅ Parcelamento deletado
✅ Todas as parcelas deletadas
✅ Redirecionado para lista
✅ Toast: "Fatura removida com sucesso."
```

### Teste 2: Cancelar Parcela (10 min)

**Objetivo**: Validar cascata de cancelamento em parcela filha

**Pré-requisito**: Parcelamento com 4+ parcelas

**Passos**:
1. Vá para `/admin/invoices/{parcela_2_id}/edit`
2. Menu dropdown
3. Clique em "Cancelar Parcela/Fatura"
4. Veja mensagem de cascata
5. Confirme

**Resultado Esperado**:
```
✅ Parcela 2: status = cancelado
✅ Parcela 3: status = cancelado (cascata)
✅ Parcela 4: status = cancelado (cascata)
✅ Parcela 1: inalterado (passado)
✅ Page reload com novos status
```

### Teste 3: Validações (10 min)

**Teste A: Tentar deletar com filha paga**
```
❌ Erro ao deletar
❌ Mensagem: "Não pode deletar com filha paga"
```

**Teste B: Tentar cancelar filha paga**
```
❌ Botão não aparece
✅ Status mostra "Pago"
```

**Teste C: Tentar deletar filha**
```
❌ Botão "Deletar" não aparece
✅ Botão "Cancelar" aparece em seu lugar
```

---

## 3️⃣ Usar em Produção

### Antes de Deploy

1. [ ] Executar TODOS os testes em [TEST_DELETION_CANCELLATION.md](TEST_DELETION_CANCELLATION.md)
2. [ ] Validar em staging com dados reais
3. [ ] Code review feito
4. [ ] Backup de banco de dados
5. [ ] Comunicar usuários sobre nova funcionalidade

### Depois do Deploy

```bash
# Apenas monitorar por erros
tail -f storage/logs/laravel.log | grep -i "delete\|cancel"
```

---

## 4️⃣ Troubleshooting

### "Botão Deletar não aparece"

**Causas possíveis**:
1. A fatura é filha (tem parent_invoice_id) → Normal
2. A fatura tem pagamentos → Esperado
3. A fatura é filha → Use "Cancelar" em vez de "Deletar"

**Solução**: Verifique qual tipo de fatura é

```javascript
// No console:
console.log('parent_invoice_id:', invoice.parent_invoice_id)
console.log('type:', invoice.type)
console.log('status:', invoice.status)
```

### "Cascata não funcionou"

**Causas possíveis**:
1. Parcela não é filha (não tem parent)
2. Parcelas futuras já estão canceladas
3. Browser cache antigo

**Solução**:
1. F5 para recarregar
2. Verificar no banco: `SELECT * FROM invoices WHERE parent_invoice_id = X`

### "Erro 500 ao deletar"

**Causas possíveis**:
1. Erro no código backend
2. Violação de foreign key

**Solução**:
1. Verifique `storage/logs/laravel.log`
2. Reporte com stack trace

---

## 5️⃣ Estrutura de Ficheiros

```
projeto/
├── RESUMO_FINAL.md ← ⭐ Comece aqui (5 min)
├── DIAGRAMA_VISUAL.md ← Fluxogramas (5 min)
├── EXEMPLOS_PRATICOS.md ← Scenarios reais (10 min)
├── TEST_DELETION_CANCELLATION.md ← Testes (30 min)
├── REGRAS_EXCLUSAO_CANCELAMENTO.md ← Especificação
├── IMPLEMENTATION_SUMMARY.md ← Técnico
├── CHECKLIST_IMPLEMENTATION.md ← Validação
├── app/Http/Controllers/Admin/InvoiceController.php (linhas 688-810)
├── routes/web.php (linha 247)
└── resources/js/pages/admin/invoices/Edit.vue (linhas 35,38,1629-1751)
```

---

## 6️⃣ Referência Rápida

### Endpoints

| Método | Endpoint | Função |
|--------|----------|--------|
| DELETE | `/admin/invoices/{id}` | Deletar fatura pai |
| POST | `/admin/invoices/{id}/cancel` | Cancelar fatura filha |

### Validações Principais

```javascript
// DELETE bloqueado se:
- parent_invoice_id != null (é filha)
- payments > 0 (tem pagamentos)
- Parcelamento: alguma filha não pendente
- Assinatura: alguma filha paga

// CANCEL bloqueado se:
- parent_invoice_id == null (é pai)
- payments > 0 (já foi paga)
```

### Cascata

```javascript
// Parcelamento: Cancela futuras
WHERE parent_invoice_id = X
AND cycle_number > atual
AND status = 'pendente'

// Assinatura: Desativa pai
parent.is_recurring = false
```

---

## 7️⃣ FAQ Rápido

**P: Posso recuperar uma fatura deletada?**  
R: Não, é permanente. Implemente soft delete se precisar.

**P: Quanto tempo leva para deletar?**  
R: Milissegundos (é rápido).

**P: Posso deletar sem confirmar?**  
R: Não, há confirmação dupla.

**P: E se eu cancelar todas as parcelas?**  
R: O parcelamento pai permanece "pendente", filhas "cancelado".

**P: Cascata funciona em qual ordem?**  
R: Via SQL UPDATE direto (não há delay).

---

## 8️⃣ Comandos Úteis (CLI)

```bash
# Verificar invoices no banco
php artisan tinker
>>> Invoke::find(100)->with('childInvoices')->get()

# Ver estrutura de uma fatura
>>> $inv = Invoice::find(100); dd($inv->only(['id', 'parent_invoice_id', 'type', 'status']))

# Contar filhas
>>> Invoice::where('parent_invoice_id', 100)->count()

# Resetar status (debugging)
>>> Invoice::where('id', 100)->update(['status' => 'pendente'])
```

---

## 9️⃣ Próximas Melhorias (Opcional)

### Curto Prazo
- [ ] Adicionar soft delete
- [ ] Implementar auditoria (quem deletou)
- [ ] Criar modal ao invés de confirm()
- [ ] Adicionar undo button

### Médio Prazo
- [ ] Webhooks para integração
- [ ] Histórico de alterações
- [ ] Batch operations (deletar múltiplas)
- [ ] Relatório de deletadas

### Longo Prazo
- [ ] Machine learning para alertar deleção suspeita
- [ ] Archive ao invés de delete
- [ ] Restore funcionality

---

## 🔟 Suporte

### Se algo não funcionar

1. **Leia** [TEST_DELETION_CANCELLATION.md](TEST_DELETION_CANCELLATION.md)
2. **Verifique** `storage/logs/laravel.log`
3. **Consulte** [DIAGRAMA_VISUAL.md](DIAGRAMA_VISUAL.md)
4. **Teste** cada validação em isolamento

### Arquivo de Logs

```bash
# Ver últimos erros
tail -50 storage/logs/laravel.log

# Filtrar por invoice
grep -i "invoice" storage/logs/laravel.log

# Tempo real
tail -f storage/logs/laravel.log
```

---

## ✅ Checklist de Início Rápido

- [ ] Li RESUMO_FINAL.md
- [ ] Entendi DIAGRAMA_VISUAL.md
- [ ] Executei Teste 1 (Parcelamento)
- [ ] Executei Teste 2 (Cancelamento)
- [ ] Executei Teste 3 (Validações)
- [ ] Todos os testes passaram ✅
- [ ] Pronto para staging

---

## 🎯 Success Criteria

Você sabe que está pronto quando:

```
✅ Deleta parcelamento com cascata
✅ Cancela parcela com cascata
✅ Bloqueia operações inválidas
✅ Mostra mensagens claras
✅ Tudo funciona como esperado
```

---

## 💡 Dica Final

> **O código está pronto para produção, mas sempre teste em staging primeiro!**

Siga o plano em [TEST_DELETION_CANCELLATION.md](TEST_DELETION_CANCELLATION.md) para validação completa.

---

**Boa sorte! 🚀**

Qualquer dúvida, consulte a documentação específica:
- Regras → [REGRAS_EXCLUSAO_CANCELAMENTO.md](REGRAS_EXCLUSAO_CANCELAMENTO.md)
- Código → [IMPLEMENTATION_SUMMARY.md](IMPLEMENTATION_SUMMARY.md)
- Testes → [TEST_DELETION_CANCELLATION.md](TEST_DELETION_CANCELLATION.md)

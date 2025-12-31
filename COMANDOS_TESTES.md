# 🔧 COMANDOS PRONTOS PARA USAR

## ✅ Verificações Rápidas

### 1. Verificar Fatura #275 e Seus Usuários

```bash
php scripts/check_invoice_275.php
```

**Esperado:**
```
✅ Fatura #275 encontrada
   Company ID: 76
   Company: Drivan Assessoria Academica LTDA
   
✅ Usuários vinculados à empresa:
   1. ID: 1
      Nome: César Augusto
      Email: cesar@squagi.com.br
```

---

### 2. Simular Resposta da API

```bash
php scripts/test_api_response.php
```

**Esperado:**
```
✅ SUCESSO!
   O select agora mostrará 1 usuário(s) disponível(is).
   Mensagem de aviso desaparecerá.
```

---

### 3. Diagnóstico Completo do Sistema

```bash
php scripts/diagnose_and_fix_users.php
```

**Esperado:**
```
✅ Total de usuários: 5
✅ Empresa ID 76 encontrada
✅ Vínculo criado com sucesso!
```

---

## 🌐 Testes no Navegador

### Link Direto para Criar Pagamento com Fatura #275

```
http://localhost:8000/admin/payments/create?invoice=275
```

**Verifique:**
- [ ] Fatura #275 está carregada
- [ ] Select "Usuário Pagador" mostra opções (não vazio)
- [ ] "César Augusto" está na lista
- [ ] Console (F12) não tem erros
- [ ] Console mostra: "✅ Loaded 1 company users for company 76"

---

## 📱 Teste Manual Completo

### Passo 1: Abrir DevTools
```
Pressione: F12
Navegue até: Tab "Console"
```

### Passo 2: Ir para a Página
```
Cole no navegador: http://localhost:8000/admin/payments/create?invoice=275
Pressione: Enter
```

### Passo 3: Verificar o Console
```
Esperado: ✅ Loaded 1 company users for company 76

Não esperado: 
  - Error: loadCompanyUsersForSelect is not defined
  - TypeError
  - Undefined
```

### Passo 4: Verificar o Select
```
Clique em: "Usuário Pagador" select
Esperado:
  ├─ Selecione o usuário...
  └─ César Augusto (cesar@squagi.com.br)

Não esperado:
  └─ Nenhum usuário disponível
```

### Passo 5: Selecionar Usuário
```
Clique em: César Augusto
Verificado: form.payer_user_id = 1 (no formulário)
```

### Passo 6: Criar Pagamento
```
Preencha: Valor do Pagamento (ex: 5.00)
Selecione: Data do Pagamento (hoje)
Selecione: Método de Pagamento
Clique: "Salvar"

Esperado: Pagamento criado com sucesso!
```

---

## 🔍 Verificações SQL (Opcional)

### Ver Usuários da Empresa 76

```sql
SELECT cu.id, cu.role, u.id as user_id, u.name, u.email, cu.status
FROM company_users cu
JOIN users u ON cu.user_id = u.id
WHERE cu.company_id = 76;
```

### Ver Todos os Dados da Fatura 275

```sql
SELECT i.id, i.company_id, c.name, i.total, i.status
FROM invoices i
JOIN companies c ON i.company_id = c.id
WHERE i.id = 275;
```

---

## 📝 Logs Esperados

### Console do Navegador (F12)

Ao abrir a página de criação de pagamento:

```javascript
// Carregando faturas
Loading invoices from: /admin/invoices?perPage=20
Invoices loaded: {...}

// Selecionando fatura
Pagamentos carregados: [...]

// Carregando usuários da empresa
✅ Loaded 1 company users for company 76
```

### Network Tab (F12)

Procure por:
```
GET /admin/companies/76/users?perPage=100
Status: 200 OK

Response:
{
  "data": [
    {
      "id": 6,
      "role": "member",
      "user": {
        "id": 1,
        "name": "César Augusto",
        "email": "cesar@squagi.com.br"
      }
    }
  ]
}
```

---

## 🐛 Se Encontrar Erros

### Erro: "loadCompanyUsersForSelect is not defined"

**Solução:** Arquivo não foi alterado corretamente.
```bash
# Verifique se o arquivo contém a função
grep -n "loadCompanyUsersForSelect" resources/js/pages/admin/payments/Create.vue
```

### Erro: "Nenhum usuário disponível" no Select

**Solução 1:** Execute o diagnóstico
```bash
php scripts/check_invoice_275.php
```

**Solução 2:** Verifique a Network Tab (F12) → veja se a API retorna dados

**Solução 3:** Se houver erro 404 na API, verifique a rota em `routes/api.php`

### Erro: Console mostra erro na API

**Verificar:**
1. API está acessível? `curl http://localhost:8000/admin/companies/76/users`
2. Usuário está autenticado?
3. Permissões corretas?

---

## ✨ Checklist Final

Antes de marcar como resolvido, verifique:

```
Código:
  ☑ Arquivo Create.vue contém loadCompanyUsersForSelect()
  ☑ Arquivo Edit.vue mapeia dados corretamente
  ☑ Nenhum erro de sintaxe

Banco de Dados:
  ☑ Fatura #275 existe
  ☑ Empresa 76 existe
  ☑ Usuário 1 vinculado à empresa 76
  
Navegador:
  ☑ Página carrega sem erros
  ☑ Console não tem undefined errors
  ☑ Select mostra usuários
  ☑ Pode selecionar usuário
  ☑ Pode criar pagamento

Documentação:
  ☑ SOLUCAO_USUARIO_PAGADOR.md ✅
  ☑ GUIA_TESTES_USUARIO_PAGADOR.md ✅
  ☑ RESUMO_SOLUCAO.md ✅
  ☑ DIAGRAMA_SOLUCAO.md ✅
  ☑ SOLUCAO_RAPIDA.md ✅
```

---

## 🎯 Conclusão

Se todos os comandos acima executarem com sucesso e o check-list estiver 100%, a solução está **PRONTA PARA PRODUÇÃO**! ✅

**Tempo de validação:** ~5 minutos

---

**Gerado:** 31 de Dezembro de 2025

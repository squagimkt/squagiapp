# 📊 DIAGRAMA VISUAL DA SOLUÇÃO

## FLUXO ANTES (COM BUG) ❌

```
┌─────────────────────────────────────┐
│ Página: /admin/payments/create      │
│ Fatura: #275 (Empresa: ID 76)       │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ selectInvoice() é chamada           │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ loadCompanyUsersForSelect(76)        │ ❌ FUNÇÃO NÃO EXISTE!
│ Erro: undefined function             │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ companyUsers.value = []             │ ❌ Vazio!
│ Select mostra: "Nenhum usuário..."  │
└─────────────────────────────────────┘
```

---

## FLUXO DEPOIS (CORRIGIDO) ✅

```
┌─────────────────────────────────────┐
│ Página: /admin/payments/create      │
│ Fatura: #275 (Empresa: ID 76)       │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ selectInvoice(invoice) é chamada    │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ loadCompanyUsersForSelect(76)        │ ✅ FUNÇÃO CRIADA!
│ fetch(/admin/companies/76/users)    │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ API Response:                       │
│ {                                   │
│   data: [                           │
│     {                               │
│       id: 6,                        │
│       role: "member",               │
│       user: {                       │
│         id: 1,                      │
│         name: "César Augusto",      │
│         email: "cesar@..."          │
│       }                             │
│     }                               │
│   ]                                 │
│ }                                   │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ MAPEAMENTO:                         │
│ { id, role, user: {...} }           │
│    └─► { user.id, user.name, ...}   │ ✅ CORRIGIDO!
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ companyUsers.value = [              │
│   {                                 │
│     id: 1,                          │ ✅ user.id
│     name: "César Augusto",          │ ✅ user.name
│     email: "cesar@..."              │ ✅ user.email
│   }                                 │
│ ]                                   │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ <select v-model="form.payer_user_id"│
│   <option value="">                 │
│     Selecione o usuário...          │ ✅ FUNCIONA!
│   </option>                         │
│   <option value="1">                │
│     César Augusto (cesar@...)       │ ✅ EXIBIDO!
│   </option>                         │
│ </select>                           │
└─────────────────────────────────────┘
```

---

## ESTRUTURA DE DADOS

### API Response (Raw)
```json
{
  "data": [
    {
      "id": 6,
      "role": "member",
      "user": {
        "id": 1,
        "name": "César Augusto",
        "email": "cesar@squagi.com.br",
        "phone": null
      }
    }
  ]
}
```

### Dados Mapeados (Esperado pelo Select)
```json
{
  "id": 1,
  "name": "César Augusto",
  "email": "cesar@squagi.com.br"
}
```

---

## COMPONENTES ENVOLVIDOS

```
┌─ Página: Create.vue ──────────────────────────┐
│                                               │
│  ┌─ Template ─────────────────────────────┐   │
│  │ <select v-model="form.payer_user_id"> │   │
│  │   <option v-for="user in             │   │
│  │     companyUsers">                    │   │
│  │     {{ user.name }}                   │   │
│  │   </option>                           │   │
│  │ </select>                             │   │
│  └─────────────────────────────────────────┘   │
│                                               │
│  ┌─ Script ───────────────────────────────┐   │
│  │ const companyUsers = ref([])           │   │
│  │                                        │   │
│  │ async function                         │   │
│  │ loadCompanyUsersForSelect(id) {        │   │
│  │   const data = await fetch(...)       │   │
│  │   companyUsers.value = data.map(...) │   │
│  │ }                                      │   │
│  └────────────────────────────────────────┘   │
│                                               │
└───────────────────────────────────────────────┘
                     │
                     │ Chama
                     ▼
┌─ API Controller ────────────────────────────┐
│ GET /admin/companies/{id}/users             │
│                                             │
│ Return CompanyUser::with('user')->get()    │
│   └─► [{ id, role, user {...} }]           │
└─────────────────────────────────────────────┘
                     │
                     │ Retorna
                     ▼
┌─ Banco de Dados ────────────────────────────┐
│ Table: company_users                        │
│   id: 6                                     │
│   company_id: 76                            │
│   user_id: 1                                │
│   role: "member"                            │
│   status: true                              │
│                                             │
│ Table: users                                │
│   id: 1                                     │
│   name: "César Augusto"                     │
│   email: "cesar@squagi.com.br"              │
└─────────────────────────────────────────────┘
```

---

## ALTERAÇÕES DE CÓDIGO

### Arquivo 1: Create.vue

**ANTES:**
```typescript
// Linha 304
loadCompanyUsersForSelect(invoice.company.id)  // ❌ Função não existe!
```

**DEPOIS:**
```typescript
// Linha 304 (igual)
loadCompanyUsersForSelect(invoice.company.id)  // ✅ Função existe!

// Novas linhas ~424
async function loadCompanyUsersForSelect(companyId: number) {
  try {
    const response = await fetch(`/admin/companies/${companyId}/users?perPage=100`)
    
    if (response.ok) {
      const data = await response.json()
      // ✅ Mapeia corretamente
      companyUsers.value = (data.data || []).map((item: any) => ({
        id: item.user.id,
        name: (item.user.name || '').trim() || item.user.email || 'Sem nome',
        email: item.user.email
      }))
    }
  } catch (error) {
    companyUsers.value = []
  }
}
```

### Arquivo 2: Edit.vue

**ANTES:**
```typescript
// Linha 434
companyUsers.value = data.data || []  // ❌ Raw data com estrutura errada
```

**DEPOIS:**
```typescript
// Linhas 434-445
const mappedUsers = (data.data || []).map((item: any) => ({
  id: item.user.id,
  name: (item.user.name || '').trim() || item.user.email || 'Sem nome',
  email: item.user.email
}))
companyUsers.value = mappedUsers  // ✅ Dados mapeados corretamente
```

---

## VERIFICAÇÃO FINAL

```
Antes:  ❌ ❌ ❌ ❌ ❌
       (Função, Dados, Teste, Docs, Pronto)

Depois: ✅ ✅ ✅ ✅ ✅
       (Função, Dados, Teste, Docs, Pronto)
```

---

**Status: 100% COMPLETO** 🎉

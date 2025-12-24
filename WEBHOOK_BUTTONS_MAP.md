# 🎯 Localização dos Botões de Webhook - Mapa Visual

## 1️⃣ **Tela de Configuração de Webhooks**
**URL:** `http://localhost:8000/admin/webhooks`

### Layout da Tela
```
┌─────────────────────────────────────────────────────────┐
│                    WEBHOOK CONFIGURATION                 │
├─────────────────────────────────────────────────────────┤
│                                                           │
│  [URL Input Field]                                       │
│  [Status Toggle]                                         │
│  [Events Checkboxes]                                     │
│                                                           │
│  ┌─────────────────────────────────────────────────────┐ │
│  │ 🧪 Teste Rápido                                     │ │
│  │                                                       │ │
│  │ 📋 Faturas  │  📊 Orçamentos                         │ │  ← NOVOS BOTÕES
│  │                                                       │ │
│  │ 📜 Ver Logs (5)                                      │ │
│  │                                                       │ │
│  │ ┌─────────────────────────────────────────────────┐ │ │
│  │ │ Resposta do Teste:                              │ │ │
│  │ │ { "success": true, "data": {...} }             │ │ │
│  │ │                                                  │ │ │
│  │ └─────────────────────────────────────────────────┘ │ │
│  └─────────────────────────────────────────────────────┘ │
│                                                           │
│  Logs Recentes:                                          │
│  ┌─────────────────────────────────────────────────────┐ │
│  │ ✅ 2025-12-24 10:05 | invoice.created | Status 200  │ │
│  │ ❌ 2025-12-24 09:30 | estimate.expir... | Status 500 │ │
│  │ ✅ 2025-12-23 14:22 | invoice.updated | Status 200   │ │
│  └─────────────────────────────────────────────────────┘ │
│                                                           │
│  [Salvar]  [Cancelar]                                   │
└─────────────────────────────────────────────────────────┘
```

---

## 2️⃣ **Tela de Edição de Fatura**
**URL:** `http://localhost:8000/admin/invoices/{id}/edit`

### Menu de Ações
```
┌─────────────────────┐
│   ⋮ Ações           │
├─────────────────────┤
│ ✏️ Editar           │
│ 📄 Duplicar         │
│ 🔗 Copiar Link      │
│ 📧 Enviar Fatura  ← BOTÃO EXISTENTE
│ 🗑️ Deletar          │
│ 💾 Salvar           │
└─────────────────────┘
```

### Fluxo ao Clicar "Enviar Fatura"
```
1. Usuário clica "Enviar Fatura"
       ↓
2. Loading indicator aparece
       ↓
3. POST /admin/invoices/{id}/resend-webhook
       ↓
4. Backend dispara event(new InvoiceCreated($invoice))
       ↓
5. Webhook é enviado para a URL configurada
       ↓
6. Toast exibe: "✅ Fatura enviada com sucesso!"
```

---

## 3️⃣ **Tela de Edição de Orçamento**
**URL:** `http://localhost:8000/admin/estimates/{id}/edit`

### Menu de Ações
```
┌─────────────────────┐
│   ⋮ Ações           │
├─────────────────────┤
│ ✏️ Editar           │
│ 📋 Duplicar         │
│ 🔗 Copiar Link      │
│ 📊 Enviar Orçamento ← BOTÃO EXISTENTE
│ 🗑️ Deletar          │
│ 💾 Salvar           │
└─────────────────────┘
```

### Fluxo ao Clicar "Enviar Orçamento"
```
1. Usuário clica "Enviar Orçamento"
       ↓
2. Loading indicator aparece
       ↓
3. POST /admin/estimates/{id}/resend-webhook
       ↓
4. Backend dispara event(new EstimateCreated($estimate))
       ↓
5. Webhook é enviado para a URL configurada
       ↓
6. Toast exibe: "✅ Orçamento enviado com sucesso!"
```

---

## 🔀 Comparação de Funcionalidades

| Funcionalidade | Tela de Config | Edit Fatura | Edit Orçamento |
|---|---|---|---|
| **Enviar Webhook Individual** | ❌ Não | ✅ Sim (Botão) | ✅ Sim (Botão) |
| **Enviar Lista de Faturas Vencendo** | ✅ Sim (Botão) | ❌ Não | ❌ Não |
| **Enviar Lista de Orçamentos Vencendo** | ✅ Sim (Botão) | ❌ Não | ❌ Não |
| **Teste Rápido de Conexão** | ✅ Sim | ❌ Não | ❌ Não |
| **Ver Logs Detalhados** | ✅ Sim | ❌ Não | ❌ Não |
| **Configurar Webhook** | ✅ Sim | ❌ Não | ❌ Não |
| **Selecionar Eventos** | ✅ Sim | ❌ Não | ❌ Não |

---

## 🚀 Casos de Uso

### Caso 1: Enviar Uma Fatura Específica
```
1. Admin entra em: /admin/invoices/123/edit
2. Clica no menu "⋮ Ações"
3. Seleciona "📧 Enviar Fatura"
4. Webhook é disparado para essa fatura específica
```

### Caso 2: Enviar Todas as Faturas Vencendo Este Mês
```
1. Admin entra em: /admin/webhooks
2. Clica no botão "📋 Faturas"
3. Sistema agrega todas as faturas vencendo em 7 dias
4. Um único webhook é enviado com lista completa
5. Mensagem: "✅ 5 faturas enviadas"
```

### Caso 3: Verificar se Webhook está Funcionando
```
1. Admin entra em: /admin/webhooks
2. Configura URL: https://webhook.site/seu-id
3. Seleciona eventos: invoice.created, estimate.created
4. Clica "🧪 Teste Rápido"
5. Vê resposta: { "success": true, ... }
6. Confia que webhooks estão funcionando
```

### Caso 4: Investigar Por Que um Webhook Falhou
```
1. Admin entra em: /admin/webhooks
2. Clica "📜 Ver Últimos Logs"
3. Clica em um log com ❌ (erro)
4. Vê detalhes expandidos:
   - HTTP Code: 500
   - Error Message: "Connection Timeout"
   - Response Data: {...}
5. Debug e reconecta
```

---

## 📋 Endpoints Disponíveis

### **Webhook Configuration**
```
GET    /admin/webhooks           - Ver configuração
PATCH  /admin/webhooks/{id}      - Salvar configuração
POST   /admin/webhooks/{id}/test - Testar webhook
```

### **Manual Webhooks (Novos)**
```
POST /admin/webhooks/send-expiring-invoices  - Dispara faturas vencendo
POST /admin/webhooks/send-expiring-estimates - Dispara orçamentos vencendo
```

### **Resend Webhooks (Já Existentes)**
```
POST /admin/invoices/{id}/resend-webhook   - Reenviar webhook de fatura
POST /admin/estimates/{id}/resend-webhook  - Reenviar webhook de orçamento
```

### **Artisan Commands**
```bash
php artisan webhook:send-expiring-invoices [--dry-run]
php artisan webhook:send-expiring-estimates [--dry-run]
```

---

## ✅ Resumo da Implementação

**3 Pontos de Entrada para Webhooks:**

1. **Tela de Configuração** (`/admin/webhooks`)
   - Teste manual
   - Disparo de listas agregadas
   - Visualização de logs

2. **Edição de Fatura** (`/admin/invoices/{id}/edit`)
   - Botão "Enviar Fatura"
   - Reenvio de fatura específica

3. **Edição de Orçamento** (`/admin/estimates/{id}/edit`)
   - Botão "Enviar Orçamento"
   - Reenvio de orçamento específico

**Todos os 3 integram com o mesmo sistema de webhooks!**


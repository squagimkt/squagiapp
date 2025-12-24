# ⚡ WEBHOOK - QUICK START (5 MINUTOS)

## 🎯 Comece Agora!

### Passo 1: Setup Webhook URL (1 min)
```
1. Ir para: https://webhook.site
2. Copiar URL gerada (ex: https://webhook.site/abc123...)
3. Manter aba aberta para ver webhooks chegarem
```

### Passo 2: Configurar no Admin (1 min)
```
1. Abrir: http://localhost:8000/admin/webhooks
2. Colar URL no campo
3. Marcar checkbox: "invoice.created"
4. Marcar checkbox: "estimate.created"
5. Clicar "Salvar"
```

### Passo 3: Testar Conexão (1 min)
```
1. Ainda na página de webhooks
2. Clicar "🧪 Teste Rápido"
3. Ver resposta JSON aparecer
4. Voltar para webhook.site - deve aparecer requisição
```

### Passo 4: Enviar Fatura (1 min)
```
1. Ir para: http://localhost:8000/admin/invoices
2. Abrir uma fatura existente
3. Clicar menu "⋮ Ações"
4. Clicar "📧 Enviar Fatura"
5. Ver toast: "✅ Fatura enviada com sucesso"
6. Voltar para webhook.site - webhook apareça!
```

### Passo 5: Enviar Lista de Faturas (1 min)
```
1. Voltar para: http://localhost:8000/admin/webhooks
2. Clicar botão "📋 Faturas"
3. Ver toast: "✅ N faturas enviadas"
4. Voltar para webhook.site - novo webhook com lista!
```

---

## 📍 Localização de Cada Funcionalidade

### Na Tela de Edição de Fatura
```
/admin/invoices/{id}/edit
     ↓
   Menu "⋮ Ações"
     ↓
   "📧 Enviar Fatura"
```

### Na Tela de Edição de Orçamento
```
/admin/estimates/{id}/edit
     ↓
   Menu "⋮ Ações"
     ↓
   "📊 Enviar Orçamento"
```

### Na Tela de Configuração
```
/admin/webhooks
     ↓
   Botão "🧪 Teste Rápido"
   Botão "📋 Faturas" (lista)
   Botão "📊 Orçamentos" (lista)
   Botão "📜 Ver Logs"
```

---

## 🔗 Endpoints Rápidos

| Ação | Endpoint | Method |
|------|----------|--------|
| **Config webhook** | `/admin/webhooks/{id}` | PATCH |
| **Test webhook** | `/admin/webhooks/{id}/test` | POST |
| **Enviar fatura** | `/admin/invoices/{id}/resend-webhook` | POST |
| **Enviar orçamento** | `/admin/estimates/{id}/resend-webhook` | POST |
| **Enviar faturas (lista)** | `/admin/webhooks/send-expiring-invoices` | POST |
| **Enviar orçamentos (lista)** | `/admin/webhooks/send-expiring-estimates` | POST |

---

## 💡 Dicas Rápidas

### Para Ver Webhooks Chegando
```
Use webhook.site (grátis, sem login)
https://webhook.site
```

### Para Testar Automação
```bash
php artisan webhook:send-expiring-invoices --dry-run
php artisan webhook:send-expiring-estimates --dry-run
```

### Para Ver Logs Localmente
```bash
cd p:\Estudo\squagi-app
php artisan tinker

>>> App\Models\WebhookLog::latest()->limit(5)->get(['event', 'status', 'http_code', 'created_at'])
```

### Para Entender Payload
Ir para webhook.site após enviar, clicar em um request e expandir "RAW CONTENT"

---

## ❓ FAQs Rápidas

**P: Onde está o botão "Enviar Fatura"?**
R: Na página de edição da fatura (`/admin/invoices/{id}/edit`), menu "⋮ Ações"

**P: Como enviar todas as faturas vencendo?**
R: Na tela de webhooks (`/admin/webhooks`), clicar botão "📋 Faturas"

**P: Quando os webhooks são enviados automaticamente?**
R: Todos os dias às 10:00 AM (Timezone: America/Sao_Paulo)

**P: Como ver se webhook foi entregue?**
R: Na tela de webhooks, clicar "📜 Ver Logs", procurar status verde (sucesso) ou vermelho (erro)

**P: O que fazer se webhook falhar?**
R: 
1. Clicar no log de erro em "📜 Ver Logs"
2. Ler mensagem de erro
3. Corrigir URL ou configuração
4. Clicar em "Enviar Fatura" novamente para reenviar

---

## 🎬 Vídeo de Demonstração (em texto)

```
CENA 1: Entrar em /admin/webhooks
├─ Inserir URL: https://webhook.site/seu-uuid
├─ Marcar: invoice.created
├─ Clicar: 🧪 Teste Rápido
└─ Ver: ✅ Webhook testado com sucesso!

CENA 2: Entrar em /admin/invoices/1/edit
├─ Clicar: Menu ⋮ Ações
├─ Clicar: 📧 Enviar Fatura
└─ Ver: ✅ Fatura enviada com sucesso!

CENA 3: Voltar para webhook.site
└─ Ver: Nova requisição chegou! 🎉

CENA 4: Voltar para /admin/webhooks
├─ Clicar: 📜 Ver Logs
└─ Ver: Novo log com status "delivered" ✅
```

---

## ✅ Checklist de Uso

- [ ] URL de webhook configurada
- [ ] Eventos selecionados
- [ ] Teste rápido passou
- [ ] Fatura reenviada (clique no botão)
- [ ] Log aparece em "📜 Ver Logs"
- [ ] webhook.site mostra requisição POST
- [ ] Payload contém dados corretos
- [ ] Automação agendada para 10:00 AM

---

## 🚨 Troubleshooting Rápido

| Problema | Solução |
|----------|---------|
| Teste Rápido falha | Verificar URL válida com `curl -X POST url` |
| Webhook não envia | Verificar se eventos estão selecionados |
| Erro "Connection Timeout" | Verificar firewall/rede |
| Logs vazios | Executar: `php artisan db:seed --class=WebhookEventSeeder` |
| Scheduler não rodou | Executar: `php artisan webhook:send-expiring-invoices` |

---

**Pronto para começar? Acesse: http://localhost:8000/admin/webhooks** 🚀


# 🧪 Checklist de Testes - Sistema de Webhooks

## Pre-requisitos
- [ ] Servidor Laravel rodando: `php artisan serve`
- [ ] Frontend compilado: `npm run build` (✅ Já executado)
- [ ] Banco de dados migrado: `php artisan migrate`
- [ ] Webhook events seeded: `php artisan db:seed --class=WebhookEventSeeder`

---

## 📋 Testes da Tela de Configuração

**URL:** `http://localhost:8000/admin/webhooks`

### Teste 1: Carregar Página
- [ ] Página carrega sem erros
- [ ] Campo URL aparece preenchido (se webhook já existe)
- [ ] Status (ativo/inativo) é exibido
- [ ] Lista de eventos aparece com checkboxes

### Teste 2: Configurar Webhook
- [ ] Inserir URL: `https://webhook.site/seu-uuid`
- [ ] Marcar checkbox "invoice.created"
- [ ] Marcar checkbox "estimate.created"
- [ ] Clicar "Salvar"
- [ ] Verificar mensagem: "✅ Webhook configurado com sucesso!"
- [ ] Página recarrega

### Teste 3: Teste Rápido
- [ ] Clicar botão "🧪 Teste Rápido"
- [ ] Botão muda para "Testando..."
- [ ] Após alguns segundos, exibe resposta JSON
- [ ] Resposta mostra: `{ "success": true, ... }`
- [ ] Mensagem: "✅ Webhook testado com sucesso!"

### Teste 4: Ver Logs
- [ ] Criar um webhook (do Teste 3 acima)
- [ ] Clicar botão "📜 Ver Últimos Logs"
- [ ] Logs aparecem em uma lista
- [ ] Cada log mostra: Status, Data, Evento
- [ ] Clicar em um log para expandir detalhes

### Teste 5: Expandir Log
- [ ] Dentro de um log expandido, ver:
  - [ ] HTTP Status Code
  - [ ] Mensagem de erro (se houver)
  - [ ] Response data (JSON formatado)
- [ ] Clicar em outro log alterna a seleção

### Teste 6: Disparo Manual de Faturas
- [ ] Clicar botão "📋 Faturas"
- [ ] Botão muda para "Enviando..."
- [ ] Após alguns segundos, mensagem: "✅ X faturas enviadas"
- [ ] Webhooks são despachados para URL configurada
- [ ] Logs são criados automaticamente
- [ ] Clicar em novo log mostra payload de faturas

### Teste 7: Disparo Manual de Orçamentos
- [ ] Clicar botão "📊 Orçamentos"
- [ ] Botão muda para "Enviando..."
- [ ] Após alguns segundos, mensagem: "✅ X orçamentos enviados"
- [ ] Webhooks são despachados para URL configurada
- [ ] Logs são criados automaticamente

---

## 📧 Testes da Tela de Edição de Fatura

**URL:** `http://localhost:8000/admin/invoices/{id}/edit`

### Teste 8: Botão Enviar Fatura Existe
- [ ] Abrir página de edição de uma fatura
- [ ] Procurar menu "⋮ Ações" (no topo ou lateral)
- [ ] Clicar para abrir menu
- [ ] Verificar se existe opção "📧 Enviar Fatura"

### Teste 9: Clicar em Enviar Fatura
- [ ] Com webhook configurado (do Teste 2)
- [ ] Clicar "Enviar Fatura"
- [ ] Botão mostra loading
- [ ] Após alguns segundos, toast exibe: "✅ Fatura enviada com sucesso"
- [ ] Menu se fecha automaticamente

### Teste 10: Verificar Log de Envio
- [ ] Ir para `/admin/webhooks`
- [ ] Ver "📜 Ver Últimos Logs"
- [ ] Novo log deve aparecer com evento: "invoice.created"
- [ ] Status deve ser "delivered" (verde) ou "failed" (vermelho)

---

## 📋 Testes da Tela de Edição de Orçamento

**URL:** `http://localhost:8000/admin/estimates/{id}/edit`

### Teste 11: Botão Enviar Orçamento Existe
- [ ] Abrir página de edição de um orçamento
- [ ] Procurar menu "⋮ Ações"
- [ ] Clicar para abrir menu
- [ ] Verificar se existe opção "📊 Enviar Orçamento"

### Teste 12: Clicar em Enviar Orçamento
- [ ] Com webhook configurado (do Teste 2)
- [ ] Clicar "Enviar Orçamento"
- [ ] Botão mostra loading
- [ ] Após alguns segundos, toast exibe: "✅ Orçamento enviado com sucesso"
- [ ] Menu se fecha automaticamente

### Teste 13: Verificar Log de Envio
- [ ] Ir para `/admin/webhooks`
- [ ] Ver "📜 Ver Últimos Logs"
- [ ] Novo log deve aparecer com evento: "estimate.created"
- [ ] Status deve ser "delivered" (verde) ou "failed" (vermelho)

---

## ⏰ Testes de Agendamento

### Teste 14: Testar Comando Artisan (Faturas)
```bash
# Terminal 1: Abrir em p:\Estudo\squagi-app
php artisan webhook:send-expiring-invoices --dry-run
```

- [ ] Comando executa sem erros
- [ ] Exibe: "Found X invoices expiring in 7 days"
- [ ] Com `--dry-run`, NÃO cria logs no banco

```bash
# Terminal 1: Enviar de verdade
php artisan webhook:send-expiring-invoices
```

- [ ] Comando executa sem erros
- [ ] Exibe contagem de faturas
- [ ] Exibe total em dinheiro
- [ ] Logs são criados no banco
- [ ] Ir para `/admin/webhooks` e verificar novo log

### Teste 15: Testar Comando Artisan (Orçamentos)
```bash
php artisan webhook:send-expiring-estimates --dry-run
```

- [ ] Comando executa sem erros
- [ ] Exibe: "Found X estimates expiring in 3 days"
- [ ] Com `--dry-run`, NÃO cria logs no banco

```bash
php artisan webhook:send-expiring-estimates
```

- [ ] Comando executa sem erros
- [ ] Logs são criados no banco

### Teste 16: Verificar Scheduler (Opcional - Requer Espera)
```bash
# Em outro terminal, rodar scheduler em background
php artisan schedule:work
```

- [ ] Será executado diariamente às 10:00
- [ ] (Pode não ser visível imediatamente se agora não é 10:00)
- [ ] Você pode forçar teste com os comandos acima

---

## 🔌 Testes com Webhook.site

**Recomendado usar https://webhook.site para testes reais**

### Teste 17: Setup Webhook.site
1. [ ] Ir para https://webhook.site
2. [ ] Copiar URL gerada (ex: `https://webhook.site/abc123...`)
3. [ ] Ir para `/admin/webhooks`
4. [ ] Colar URL no campo
5. [ ] Marcar eventos
6. [ ] Clicar "Salvar"

### Teste 18: Ver Webhook Entregue
- [ ] Criar uma fatura nova
- [ ] Ir para webhook.site
- [ ] Verificar se apareceu um novo request
- [ ] Clicar para ver detalhes:
  - [ ] Method: POST
  - [ ] Headers: Content-Type: application/json
  - [ ] Body: { event: "invoice.created", data: { ... } }

### Teste 19: Ver Log no Admin
- [ ] Ir para `/admin/webhooks`
- [ ] Ver logs
- [ ] Deve aparecer novo log com status "delivered"
- [ ] HTTP Code: 200

---

## 🐛 Testes de Tratamento de Erros

### Teste 20: URL Inválida
- [ ] Configurar webhook com URL inválida: `https://invalid.example.com/webhook`
- [ ] Clicar "Teste Rápido"
- [ ] Deve exibir erro
- [ ] Toast: "❌ Erro ao testar webhook"

### Teste 21: URL Vazia
- [ ] Limpar o campo URL
- [ ] Clicar "Salvar"
- [ ] Deve exibir erro: "Configure a URL do webhook"

### Teste 22: Nenhum Evento Selecionado
- [ ] Desmarcar todos os eventos
- [ ] Clicar "Salvar"
- [ ] Deve exibir erro: "Selecione pelo menos um evento"

### Teste 23: Headers JSON Inválido
- [ ] Ir para "Advanced Settings"
- [ ] Inserir JSON inválido no campo Headers: `{ invalid json }`
- [ ] Clicar "Salvar"
- [ ] Deve exibir erro: "JSON inválido"

---

## 📊 Testes de Dados

### Teste 24: Verificar Payload de Fatura
```bash
php artisan tinker

# Dentro do tinker
>>> $invoices = App\Models\Invoice::where('due_date', '>', now())->limit(1)->get();
>>> event(new App\Events\Webhooks\InvoiceCreated($invoices[0]));
```

- [ ] Log criado
- [ ] Log contém invoice data completa
- [ ] Event name: "invoice.created"

### Teste 25: Verificar Payload Agregado de Faturas Vencendo
```bash
php artisan webhook:send-expiring-invoices --dry-run
```

- [ ] Exibe lista de faturas
- [ ] Conta correta de faturas
- [ ] Total amount está correto

### Teste 26: Verificar Payload Agregado de Orçamentos Vencendo
```bash
php artisan webhook:send-expiring-estimates --dry-run
```

- [ ] Exibe lista de orçamentos
- [ ] Conta correta de orçamentos
- [ ] Total amount está correto

---

## ✅ Checklist Final

### Backend
- [ ] Todos os serviços criados
- [ ] Todos os comandos criados
- [ ] Scheduler configurado
- [ ] Rotas configuradas
- [ ] Eventos seeded

### Frontend
- [ ] Build compilado com sucesso
- [ ] Tela de webhooks renderiza
- [ ] Botões funcionam
- [ ] Mensagens de erro exibem corretamente

### Integração
- [ ] Webhook.site recebe payloads
- [ ] Logs são criados no banco
- [ ] Dados estão corretos

---

## 📝 Notas Adicionais

- **Timezone**: America/Sao_Paulo (UTC-3)
- **Horário de Execução**: 10:00 AM diariamente
- **Retry**: Maxed at 3 attempts com delay de 300ms
- **Logging**: Todos os webhooks são registrados em `webhook_logs` table

---

**Data de Compilação:** 24 de Dezembro de 2025  
**Status:** ✅ Pronto para Testes


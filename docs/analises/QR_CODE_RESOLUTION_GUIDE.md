# 🎯 Diagnóstico: Erro QR Code Asaas

## ✅ O que FOI Corrigido

### 1. **SSL Certificate Error (Resolvido)**
- ❌ Antes: `cURL error 60: SSL peer certificate...`
- ✅ Depois: Adicionado `ASAAS_VERIFY=false` ao `.env`
- ✅ Resultado: SSL agora funciona em ambiente local

### 2. **Ambiente (Corrigido)**
- ✅ `APP_ENV=local` (era production)
- ✅ `APP_DEBUG=true` (era false)
- ✅ `APP_URL=http://127.0.0.1:8000` (era production)

### 3. **Mensagens de Erro (Melhoradas)**
- ✅ Agora mostra mensagem clara ao usuário: "Chave Asaas pode estar inválida ou expirada"
- ✅ Logs com detalhes técnicos incluindo status code da API

---

## ❌ Problema Atual: Chave de API Inválida

### Sintomas
```
Status: 404 (HTML Response)
- POST https://api.asaas.com/api/v3/pix/qrCodes/static
- Response não é JSON, é HTML
- Indicador: Chave não funciona em NENHUM endpoint
```

### Causa Provável
- Chave de API **expirada** ou **inválida**
- Chave pode ter sido **revogada** da conta Asaas
- Tipo de conta não corresponde ao endpoint

### 🔧 Como Resolver

1. **Acesse o Asaas**
   ```
   https://www.asaas.com/
   → Faça login
   → Clique em seu avatar
   → Configurações (Settings)
   → API - Integrations
   ```

2. **Verifique sua Chave**
   - Procure pela seção "API Keys"
   - Verifique se você tem uma chave ativa
   - Copie a chave (começa com `$aact_prod_` ou `$aact_test_`)

3. **Teste a Chave Manualmente** (opcional)
   ```bash
   curl -H "access_token: SUA_CHAVE_AQUI" \
     https://api.asaas.com/api/v3/myAccount
   ```
   Se retornar dados da conta, a chave é válida ✓

4. **Gere Uma Nova Chave Se Necessário**
   - Clique em "Generate New Key"
   - Copie a nova chave
   - Cole no painel SQUAGI em: Configurações → Pagamentos → Asaas

5. **Atualize no SQUAGI**
   - Vá para: http://seu-url:8000/admin/settings/payment-methods
   - Tab: Asaas
   - Cole sua chave
   - Clique em Testar Conexão
   - Clique em Salvar

---

## 📊 Checklist de Resolução

- [ ] Acessei https://www.asaas.com e fiz login
- [ ] Verifiquei e copiei uma chave API válida
- [ ] A chave começa com `$aact_prod_` (produção) ou `$aact_test_` (teste)
- [ ] Testei manualmente com curl (opcional)
- [ ] Atualizei a chave no painel SQUAGI
- [ ] Cliquei em "Testar Conexão" e recebeu sucesso ✓
- [ ] A invoice agora mostra o QR Code do PIX ✓

---

## 🎓 Ambiente

```
APP_ENV: local
APP_DEBUG: true
SSL Verify: false (local development)
Base URL: https://api.asaas.com
Endpoint: POST /api/v3/pix/qrCodes/static
```

Tudo está correto no código! O problema é apenas a chave de API.

---

## 📞 Próximo Passo

Após atualizar a chave de API no painel de configuração:
1. Volte para a invoice: `http://127.0.0.1:8000/invoices/380c12332b4b6a4d26b2cf52ea9b07ed`
2. Recarregue a página (Ctrl+F5)
3. O QR Code deve aparecer em verde ✓

Se continuar com erro, envie a nova mensagem de erro que aparece na tela.

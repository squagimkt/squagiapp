# Configuração Completa do Mercado Pago - SQUAGI

## 🔴 Problema Atual
A API key configurada está **inválida** e retorna erro 404 do Mercado Pago.

## ✅ Solução: Configurar Credenciais Válidas

### Passo 1: Acessar o Painel do Mercado Pago
1. Vá para https://www.mercadopago.com.br
2. Faça login com sua conta
3. Clique no seu **perfil** (canto superior direito)
4. Selecione **Configurações** ou **Preferências**

### Passo 2: Encontrar a Chave de API (Access Token)
1. No menu esquerdo, procure por **Integrações** ou **Dados de Conta**
2. Procure por **Access Token** ou **Credenciais de API**
3. Você encontrará algo como:
   ```
   Access Token (Produção): APP_USR-XXXXXXXX...
   ```

### Passo 3: Identificar Credenciais Necessárias

Você precisa de **2 chaves principais**:

#### A) Access Token (Chave Secreta)
- Começa com `APP_USR-`
- É usada para autenticar requisições à API
- Esta é a chave que o sistema está usando atualmente

#### B) Public Key (Chave Pública) - OPCIONAL para PIX Transparente
- Começa com `APP_USR-` mas é diferente do Access Token
- Usada apenas para checkout JavaScript

### Passo 4: Validar a Chave no Sistema

Cada vez que você atualizar as credenciais no painel:
1. Admin → Configurações → Métodos de Pagamento → Mercado Pago
2. Cole a **Access Token (Produção)** corretamente
3. Clique em **Testar Conexão**

Se aparecer "✓ Credenciais são VÁLIDAS", está funcionando!

### Passo 5: Configurar PIX no Mercado Pago

Para habilitar PIX:
1. Acesse https://www.mercadopago.com.br/business
2. Vá em **Configurações** → **Meios de Pagamento**
3. Certifique-se de que **PIX** está habilitado
4. Salve as alterações

## 🔍 Checklist de Validação

- [ ] Chave de API obtida do painel oficial do Mercado Pago
- [ ] Chave começa com `APP_USR-`
- [ ] Chave possui no mínimo 80 caracteres
- [ ] Teste de conexão retorna ✓ Válido
- [ ] PIX está habilitado no Mercado Pago
- [ ] Sistema em **Modo Produção** (APP_ENV=production)

## 🛠️ Troubleshooting

### Erro 404
- A chave está inválida ou expirada
- Verifique se copiou a chave COMPLETA sem espaços
- Tente gerar uma nova chave no painel

### Erro UNAUTHORIZED (401)
- A chave é válida mas com permissões insuficientes
- Verifique as permissões da conta no Mercado Pago

### PIX não aparece na fatura
1. Verifique se Mercado Pago está habilitado em:
   Admin → Configurações → Métodos de Pagamento
2. Verifique se a chave é válida (teste a conexão)
3. Verifique se PIX está habilitado na conta Mercado Pago
4. Limpe o cache do navegador
5. Verifique os logs em: `storage/logs/laravel.log`

## 📝 Próximos Passos

Após configurar:
1. Teste uma fatura pública
2. Escolha **Mercado Pago** como método
3. Verifique se o QR Code PIX aparece
4. Teste um pagamento pequeno para confirmar

---

**Versão:** v1.0  
**Última atualização:** 2026-02-10

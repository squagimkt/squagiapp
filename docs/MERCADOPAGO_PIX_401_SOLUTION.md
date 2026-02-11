# 🔐 Erro 401: PIX não Funciona com a Chave Configurada

## Diagnóstico
✓ Chave é válida  
✓ Conexão com API funciona  
❌ **PIX específicamente retorna 401: "Unauthorized use of live credentials"**

O Mercado Pago está rejeitando requisições de criação de pagamento PIX com essa chave.

---

## ✅ Solução Passo a Passo

### Passo 1: Verificar Modo da Chave
A chave pode estar em modo **Sandbox/Teste** ao invés de **Produção**.

**Opção A: Confirmar qual é o modo (no painel do Mercado Pago)**
1. Acesse https://www.mercadopago.com.br
2. Vá em **Configurações** → **Credenciais**
3. Procure pelos abas/labels:
   - "Produção" ou "Production"
   - "Teste" ou "Sandbox"
4. A chave configurada está em qual aba?
   - Se está em **Teste/Sandbox**, mas você quer usar em produção, COPIE a chave de **Produção**
   - Se está em **Produção** mas retorna 401, pode ser problema de perm

issão

### Passo 2: Ativar PIX na Conta
1. Acesse o painel Mercado Pago
2. Vá em **Configurações** → **Meios de Pagamento**
3. Procure por **PIX**
4. Certifique-se que está marcado como:
   - ✓ ATIVADO
   - ✓ Com permissão para receber
5. Se necessário, altere as configurações e salve

### Passo 3: Validar Identidade
Algumas contas novas precisam de validação de identidade:
1. Vá em **Configurações** → **Perfil**
2. Verifique se há alguma mensagem tipo "Identidade não validada"
3. Se sim, complete o processo de validação

### Passo 4: Testar Novamente
Após fazer os passos acima:
1. Volte ao SQUAGI
2. Admin → Configurações → Mercado Pago
3. Clique em **Testar Conexão**
4. Se passar, teste uma fatura PIX novamente

---

## 🧪 Teste Rápido (para verificar agora)

Se quiser testar se a chave funciona mesmo com PIX, execute no terminal:

```bash
cd p:\Estudo\squagi-app
php test_pix.php
```

Isso vai tentar criar um pagamento PIX e mostrar o erro exato retornado pelo Mercado Pago.

---

## 💡 Alternativa: Usar Chave de Teste Temporariamente

Se quiser testar agora enquanto resolve o problema:

1. Pegue uma chave de **Teste/Sandbox** válida do seu painel
2. Configure-a no SQUAGI
3. Faça testes com valores pequenos
4. Após resolver, altere para a chave de **Produção**

---

## 📞 Se Continuar Não Funcionando

Se após todos os passos acima o PIX continua retornando 401:

1. Entre em contato com o suporte do Mercado Pago
2. Informes que:
   - Endpoint `/v1/payments/search` funciona (status 200) ✓
   - Endpoint `/v1/payments` com PIX retorna 401 ❌
   - Erro exato: "Unauthorized use of live credentials"
3. Peça para ativarem "Transparent Checkout for PIX" na conta

---

**Status:** Aguardando resolução de permissões no Mercado Pago  
**Próximo passo:** Validar PIX na conta Mercado Pago


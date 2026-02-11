# Correção: Problema com PIX do Mercado Pago não Aparecendo

## 📋 Resumo dos Problemas Encontrados

### Problema 1: Lógica de Detecção Invertida [CORRIGIDO ✅]
**Localização:** `resources/js/pages/public/InvoicePay.vue` (linha 404)

**O Problema:**
```typescript
// ERRADO - Invertido
const isMercadopagoProvider = computed(() => {
  return qrCodeImage.value && !qrCodeImage.value.startsWith('data:')
})
```

Esta condição retornava `true` apenas se a imagem **NÃO** começava com `'data:'`. Porém, o Mercado Pago envia imagens base64 que SEMPRE começam com `'data:image/png;base64,...'`. Isso causava `isMercadopagoProvider` ser sempre `false`.

**A Solução Implementada:**
```typescript
// CORRETO - Detecta Mercado Pago verificando mercadopago record
const isMercadopagoProvider = computed(() => {
  if (qrCodeImage.value && qrCodeImage.value.startsWith('data:')) {
    // Verifica se invoice tem mercadopago record com dados de pagamento
    return invoice.value?.mercadopago && 
           (invoice.value.mercadopago.payment_id || invoice.value.mercadopago.order_id)
  }
  return false
})
```

Agora corretamente identifica Mercado Pago verificando se há um registro de pagamento no objeto `invoice.mercadopago`.

---

### Problema 2: Credenciais Inválidas [REQUER AÇÃO DO USUÁRIO ⚠️]
**Localização:** Banco de dados → Tabela `payment_methods_config`

**O Problema:**
A chave de API do Mercado Pago configurada está **inválida**:
```
APP_USR-2073435092987926-032609-efd2271c9382a45dfc...
Status: 404 - Credenciais são INVÁLIDAS
```

Sem credenciais válidas, o servidor não consegue gerar o QR Code PIX.

**A Solução:**
Veja o arquivo [MERCADOPAGO_SETUP.md](./MERCADOPAGO_SETUP.md) para instruções completas sobre como:
1. Obter a chave de API válida do seu painel Mercado Pago
2. Configurar no sistema
3. Testar a conexão

---

### Problema 3: Diferenciação Incorreta entre Asaas e Mercado Pago [CORRIGIDO ✅]
**Localização:** `resources/js/pages/public/InvoicePay.vue` (linha 158)

**O Problema:**
O componente Asaas PIX estava sendo mostrado para AMBOS os provedores quando uma imagem base64 estava presente.

```vue
<!-- ERRADO - Mostra para ambos provedores -->
<div v-if="qrCodeImage && qrCodeImage.startsWith('data:')">
```

**A Solução Implementada:**
```vue
<!-- CORRETO - Mostra apenas para Asaas, nunca para Mercado Pago -->
<div v-if="qrCodeImage && qrCodeImage.startsWith('data:') && !isMercadopagoProvider">
```

Agora o componente Asaas só aparece quando NÃO é Mercado Pago.

---

## 📊 Mudanças Implementadas

### Arquivo: `resources/js/pages/public/InvoicePay.vue`

**Mudança 1 - Linha 404-408:** Lógica corrigida para detectar Mercado Pago
**Mudança 2 - Linha 158:** Diferenciação corrigida entre Asaas e Mercado Pago

---

## ✅ Passos Necessários para Ficar 100% Funcional

1. **Configure a chave de API válida do Mercado Pago** (Veja [MERCADOPAGO_SETUP.md](./MERCADOPAGO_SETUP.md))
2. **Teste a conexão** no painel Admin
3. **Verifique os logs** em `storage/logs/laravel.log` para confirmar

---

## 🧪 Como Testar

1. Abra uma fatura pública
2. **Escolha "Mercado Pago"** como método de pagamento
3. Você deve ver:
   - Spinner de carregamento "Gerando QR Code PIX..."
   - Depois: QR Code + Código PIX para copiar
4. Teste escaneando o QR Code ou copiando o código PIX

---

## 📝 Próximas Ações

- [ ] Acessar painel Mercado Pago e obter chave de API válida
- [ ] Configurar a chave no sistema
- [ ] Testar a conexão (deve passar com ✓)
- [ ] Testar PIX em uma fatura de teste
- [ ] Confirmar que o QR Code aparece corretamente

---

**Status:** Parcialmente Corrigido ✅ (Lógica corrigida, aguardando credenciais válidas)

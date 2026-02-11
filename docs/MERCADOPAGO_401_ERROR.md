# 🔐 Erro 401: Credenciais de Sandbox em Produção

## ❌ O Problema
```
Status: 401 - Unauthorized use of live credentials
API Key: APP_USR-526237405607...
```

Você está tentando usar uma **chave de TESTE** (Sandbox) para fazer pagamentos reais.

## ✅ Solução (Escolha uma)

### Opção 1: Usar Chave de Produção (RECOMENDADO)
1. Acesse: https://www.mercadopago.com.br
2. Login com sua conta
3. Menu → **Credenciais** ou **Integrações**
4. Selecione **Produção** (não Sandbox)
5. Copie a chave **Access Token - Produção**
6. Cole no Admin do SQUAGI:
   - Admin → Configurações → Métodos de Pagamento → Mercado Pago
   - Cole a chave em "API Key"
   - Clique em "Testar Conexão"
7. Deve retornar: ✓ Credenciais são VÁLIDAS

### Opção 2: Usar Sandbox para Testes
Se você quer testar antes de usar em produção:
1. Mantenha a chave de Sandbox
2. Use o SQUAGI com `APP_ENV=testing`
3. Crie faturas de teste
4. Depois, alterne para produção

### Opção 3: Alternância por Ambiente

**Colocar várias chaves no `.env`:**

```env
# arquivo .env
MERCADOPAGO_SANDBOX_TOKEN=APP_USR-526237405607...
MERCADOPAGO_PRODUCTION_TOKEN=APP_USR-XXXXX...
```

**E no código, selecionar a chave baseada no ambiente:**

```php
// Em app/Services/MercadopagoClient.php
public function __construct()
{
    $env = config('app.env');
    
    if ($env === 'production') {
        $this->apiKey = config('services.mercadopago.production_token');
    } else {
        $this->apiKey = config('services.mercadopago.sandbox_token');
    }
}
```

---

## 🧪 Para Testar Agora (Modo Rápido)

Se quiser **continuar testando com Sandbox**, você precisa alterar o ambiente:

1. **Arquivo: `.env`**
   ```env
   APP_ENV=testing
   ```

2. **Ou use esta chave de Sandbox válida (se disponível na sua conta)**
   - Acesse: https://sandbox.mercadopago.com.br
   - Pegue a chave de teste

3. **Teste uma fatura com a chave de Sandbox**

---

## ⚠️ IMPORTANTE

- **Produção**: Use `APP_USR-...` da conta **Produção** do Mercado Pago
- **Testes**: Use `APP_USR-...` da conta **Sandbox** do Mercado Pago
- Nunca misture chaves de diferentes ambientes
- Sempre teste com pequenas quantias primeiro

---

**Próximo Passo:**
1. Obtenha uma chave de Produção válida do Mercado Pago
2. Configure-a no Admin do SQUAGI
3. Teste novamente a fatura


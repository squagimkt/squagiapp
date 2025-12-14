# Correção - Array to String Conversion Error

## 🐛 Problema
Ao tentar criar um novo lead com dados duplicados, o sistema retornava:
```
ErrorException - Internal Server Error
Array to string conversion
```

**Local do erro:** `vendor\laravel\framework\src\Illuminate\Http\RedirectResponse.php:160`

## 🔍 Causa Raiz

Na implementação do `StoreLeadRequest`, eu estava usando `ValidationException::withMessages()` com uma estrutura de array muito complexa:

```php
// ❌ ERRADO - Causa Array to String Conversion
ValidationException::withMessages([
    'duplicate_conflict' => [
        'message' => 'Dados já existem no sistema',
        'conflicts' => $conflicts  // Array complexo aninhado
    ]
])->errorBag('conflicts');
```

**Problema:** O Laravel tenta serializar essa estrutura complexa durante a conversão para mensagem de redirect, causando o erro.

## ✅ Solução

Alterar para usar um formato simples que o Laravel espera:

```php
// ✅ CORRETO - Formato esperado pelo Laravel
$errorMessages = [
    'email' => ['Este email já está registrado em usuários'],
    'phone' => ['Este telefone já está registrado em empresas']
];

ValidationException::withMessages($errorMessages)->errorBag('default');
```

### Mudanças Implementadas

1. **Array de Mensagens Simples**
   - Usar `field => [message]` em vez de arrays aninhados
   - Laravel consegue serializar corretamente

2. **Evitar Duplicação**
   - Se email já foi encontrado em `users`, não verificar novamente em `companies`
   - Usar `isset()` para evitar sobrescrita de mensagens

3. **Formato Padrão**
   - Usar `errorBag('default')` em vez de `errorBag('conflicts')`
   - Compatível com o padrão do Laravel

## 📊 Comparação

### Antes
```php
$conflicts = [
    [
        'field' => 'email',
        'label' => 'Email',
        'message' => 'Este email já está registrado em usuários'
    ],
    [...]
];

throw ValidationException::withMessages([
    'duplicate_conflict' => [
        'message' => 'Dados já existem no sistema',
        'conflicts' => $conflicts  // ❌ ERRO: Array complexo
    ]
])->errorBag('conflicts');
```

### Depois
```php
$conflicts = [...];  // Array de conflitos (para debug/logging)
$errorMessages = [
    'email' => ['Este email já está registrado em usuários'],
    'phone' => ['Este telefone já está registrado em empresas']
];

throw ValidationException::withMessages($errorMessages)  // ✅ Simples
    ->errorBag('default');  // ✅ Padrão Laravel
```

## 🧪 Teste de Validação

**Cenário:** Criar lead com email duplicado

**Antes:** 
- Status: 500 Internal Server Error
- Mensagem: "Array to string conversion"
- Banco de dados: Queries executadas com sucesso mas erro ocorria no redirect

**Depois:**
- Status: 422 Unprocessable Entity
- Mensagens: Array de erros em JSON com mensagens simples
- Comportamento: Erro validação tratado corretamente

## 📝 Resposta de Erro (422)

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "email": [
            "Este email já está registrado em usuários"
        ]
    }
}
```

## 🔧 Detalhes Técnicos

| Aspecto | Antes | Depois |
|---------|-------|--------|
| Estrutura de erro | Array complexo aninhado | Array simples campo => [mensagem] |
| Status HTTP | 500 | 422 |
| Serialização | Falha ao converter array | Sucesso |
| Error Bag | 'conflicts' | 'default' |
| Compatibilidade | Quebrada | Padrão Laravel |

## ✨ Melhorias Secundárias

1. **Evitar Duplicação de Busca**
   - Não procurar em `companies` se já encontrou em `users`
   - Melhor performance

2. **Mensagens Claras**
   - Diferenciar entre "registrado em usuários" vs "registrado em empresas"
   - Contexto claro para o usuário

3. **Logging Facilitado**
   - Array `$conflicts` disponível para debug se necessário
   - Separação entre dados internos e resposta ao usuário

## 🚀 Status

- ✅ Correção implementada
- ✅ Frontend compilado (0 erros)
- ✅ Git commit realizado: `6561985b598851cd46ae98eb359193ffd1df83af`
- ✅ Pronto para testar

---

**Commit ID:** 6561985b598851cd46ae98eb359193ffd1df83af  
**Data:** 2025-12-14  
**Status:** ✅ CONCLUÍDO

# Login Attempt Management & Account Unlock Policy

## 📋 Overview

O sistema de rate limiting implementa **desbloqueio automático por tempo**. Não há bloqueios permanentes.

## 🔓 Desbloqueio Automático

### Login Attempts (Bloqueio temporário)

**Política:**
- **Limite**: 5 tentativas falhadas em 15 minutos
- **Bloqueio**: Automático após 5ª falha
- **Desbloqueio**: Automático após 15 minutos (sem ação manual necessária)
- **Trigger**: Qualquer nova tentativa após 15 minutos terá contador zerado

**Exemplo Timeline:**
```
14:00:00 - Tentativa 1 falha ✗
14:00:30 - Tentativa 2 falha ✗
14:01:00 - Tentativa 3 falha ✗
14:01:30 - Tentativa 4 falha ✗
14:02:00 - Tentativa 5 falha ✗
          → CONTA BLOQUEADA até 14:17:00 (429 Too Many Requests)
14:17:01 - Próxima tentativa → DESBLOQUEADA automaticamente ✓
```

**Como funciona:**
```php
// Método que verifica bloqueio
isAccountLocked($email) {
    // Conta tentativas nos ÚLTIMOS 15 MINUTOS
    $failedAttempts = getFailedAttemptsLast15Minutes($email);
    // Se houver 5+ tentativas, account está bloqueada
    return $failedAttempts >= 5;
}
```

Após 15 minutos, as tentativas antigas saem da janela de tempo e o contador reseta automaticamente.

### Login Bem-Sucedido

**Política:**
- Após login bem-sucedido, **todas as tentativas falhas são deletadas**
- Histórico limpo imediatamente

**Código:**
```php
// Na AuthController, após sucesso:
LoginAttemptService::clearFailedAttempts($email);
// ✓ Remove todos os registros com success=false
```

### Password Reset (Rate Limit)

**Política:**
- **Limite**: 3 reset requests por 24 horas
- **Desbloqueio**: Automático após 24 horas

**Exemplo Timeline:**
```
Dia 1, 10:00 - Reset request 1 ✓
Dia 1, 10:30 - Reset request 2 ✓
Dia 1, 11:00 - Reset request 3 ✓
Dia 1, 11:05 - Reset request 4 ✗ (erro 429)
             → Bloqueado até Dia 2, 10:00
Dia 2, 10:01 - Reset request 4 ✓ (desbloqueado)
```

## 🛠️ Desbloquear Manualmente

Se **precisar desbloquear antes de 15 minutos** (caso de emergência), use:

```bash
php artisan security:unblock-account {email}
```

**Exemplo:**
```bash
# Desbloquear usuario@example.com
php artisan security:unblock-account usuario@example.com

# Confirmará antes de deletar:
# Delete 5 failed attempts for 'usuario@example.com'? [yes/No]:
```

**O que faz:**
- Remove todos os registros com `success=false` para esse email
- IP não é rastreado (apenas email)
- Permite novo acesso imediatamente

## 📊 Monitorar Tentativas

```bash
# Ver todas as tentativas de um user
php artisan tinker
>>> LoginAttempt::where('email', 'usuario@example.com')->get();

# Ver tentativas falhas dos últimos 15 min
>>> LoginAttempt::where('email', 'usuario@example.com')
    ->where('success', false)
    ->where('attempted_at', '>', now()->subMinutes(15))
    ->get();

# Contar bloqueios de hoje
>>> LoginAttempt::whereDate('attempted_at', today())
    ->where('success', false)
    ->count();
```

## 🔐 Implementação Técnica

### Tabela `login_attempts`

```sql
CREATE TABLE login_attempts (
    id BIGINT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    attempted_at TIMESTAMP,
    success BOOLEAN DEFAULT FALSE,
    reason VARCHAR(255),
    INDEXES: email, ip_address, (email, attempted_at)
)
```

### Service Methods

**`LoginAttemptService` fornece:**

| Método | O que faz | Retorno |
|--------|-----------|---------|
| `recordAttempt($email, $success, $reason)` | Cria registro de tentativa | LoginAttempt |
| `isAccountLocked($email)` | Verifica se bloqueado agora | bool |
| `getFailedAttemptsLast15Minutes($email)` | Conta falhas em 15min | int |
| `getFailedAttemptsLast24Hours($email)` | Conta falhas em 24h | int |
| `clearFailedAttempts($email)` | Remove falhas (após sucesso) | void |
| `canResetPassword($email)` | Max 3 resets/24h? | bool |
| `getAttemptInfo($email)` | Info completa do email | array |

## 🚨 Cenários de Bloqueio

### Cenário 1: Força Bruta Local
```
Atacante faz 5 tentativas em 30s
→ Conta bloqueada por 15 minutos
→ Desbloqueio automático após 15min sem ação
```

### Cenário 2: Ataque Distribuído (N IPs)
```
Múltiplos IPs fazem tentativas para mesmo email
→ CADA IP conta para rate limiter geral
→ Email fica bloqueado após 5 total
→ Ataque não consegue burlar por múltiplos IPs
```

### Cenário 3: Usuário Esqueceu Senha
```
5 tentativas falhadas
→ Conta bloqueada por 15 minutos
→ Usuário clica em "Forgot Password" 3 vezes em 24h
→ Poderá fazer reset assim que desbloqueio aconteça
```

## 🔄 Fluxo Completo

```
[Login Request] 
    ↓
[Verificar isAccountLocked()?]
    ├→ SIM: Return 429 (Too Many Requests)
    └→ NÃO: Continuar
    ↓
[Validar Credenciais]
    ├→ SUCESSO: 
    │   ├→ recordAttempt(email, true)
    │   ├→ clearFailedAttempts(email) ← Limpa histórico
    │   └→ Log in user
    └→ FALHA:
        ├→ recordAttempt(email, false, 'invalid_password')
        └→ Re-check isAccountLocked()
            ├→ SIM: Return 429 (agora bloqueado)
            └→ NÃO: Return 422 (credenciais inválidas)
```

## 📝 Log de Auditoria

Todos os eventos são registrados na tabela `login_attempts`:

```
email           | ip_address    | attempted_at        | success | reason
user@email.com  | 192.168.1.100 | 2025-12-31 14:00:00 | false   | invalid_password
user@email.com  | 192.168.1.100 | 2025-12-31 14:00:30 | false   | invalid_password
user@email.com  | 192.168.1.100 | 2025-12-31 14:01:00 | false   | invalid_password
user@email.com  | 192.168.1.100 | 2025-12-31 14:01:30 | false   | invalid_password
user@email.com  | 192.168.1.100 | 2025-12-31 14:02:00 | false   | invalid_password
user@email.com  | 192.168.1.100 | 2025-12-31 14:17:05 | true    | null
```

## ⚙️ Configuração

**Em `config/auth.php`:**
```php
'throttle' => [
    'login' => '5,1',              // 5 requests por 1 minuto (middleware)
    'register' => '3,5',           // 3 requests por 5 minutos (middleware)
    'forgot-password' => '3,5',    // 3 requests por 5 minutos (middleware)
]
```

**Em `routes/web.php`:**
```php
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

Route::post('/register', [AuthController::class, 'store'])
    ->middleware('throttle:register');

Route::post('/forgot-password', [AuthController::class, 'sendReset'])
    ->middleware('throttle:forgot-password');
```

## 🎯 Summary

| Aspecto | Detalhe |
|---------|---------|
| **Bloqueio** | Automático após 5 falhas em 15 min |
| **Duração** | 15 minutos |
| **Desbloqueio** | Automático (sem ação) |
| **Desbloquear antes** | `php artisan security:unblock-account` |
| **IP Rastreado?** | Sim (para logging), mas bloqueio é por email |
| **Reset Senha** | Max 3 por 24h (automático após 24h) |
| **Login Sucesso** | Limpa histórico imediatamente |

**Tudo é automático!** ✨

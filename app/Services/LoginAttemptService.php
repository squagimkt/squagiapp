<?php

namespace App\Services;

use App\Models\LoginAttempt;
use Illuminate\Support\Facades\Request;

class LoginAttemptService
{
    /**
     * Registra uma tentativa de login
     * 
     * @param string $email
     * @param bool $success
     * @param string|null $reason
     * @return LoginAttempt
     */
    public static function recordAttempt(string $email, bool $success, ?string $reason = null): LoginAttempt
    {
        return LoginAttempt::create([
            'email' => strtolower($email),
            'ip_address' => Request::ip(),
            'attempted_at' => now(),
            'success' => $success,
            'reason' => $reason,
        ]);
    }

    /**
     * Obtém número de tentativas falhadas nos últimos 15 minutos
     * 
     * @param string $email
     * @return int
     */
    public static function getFailedAttemptsLast15Minutes(string $email): int
    {
        return LoginAttempt::where('email', strtolower($email))
            ->where('success', false)
            ->where('attempted_at', '>', now()->subMinutes(15))
            ->count();
    }

    /**
     * Obtém número de tentativas falhadas nos últimos 24 horas
     * 
     * @param string $email
     * @return int
     */
    public static function getFailedAttemptsLast24Hours(string $email): int
    {
        return LoginAttempt::where('email', strtolower($email))
            ->where('success', false)
            ->where('attempted_at', '>', now()->subHours(24))
            ->count();
    }

    /**
     * Verifica se conta está bloqueada por tentativas de login
     * Padrão progressivo:
     * - 1-4 tentativas: sem limite
     * - 5 tentativas: bloqueio 15 minutos (soft lock)
     * - 6+ tentativas: bloqueio 24 horas (hard lock)
     * 
     * @param string $email
     * @return array ['is_locked' => bool, 'type' => 'soft|hard', 'unlock_at' => datetime]
     */
    public static function isAccountLocked(string $email): array|bool
    {
        $email = strtolower($email);
        
        // Verificar se há um lockout ativo (usando latest com attempted_at)
        $activeLockout = LoginAttempt::where('email', $email)
            ->where('locked_until', '>', now())
            ->orderBy('attempted_at', 'desc')
            ->first();
        
        if ($activeLockout) {
            return [
                'is_locked' => true,
                'type' => $activeLockout->lockout_type,
                'unlock_at' => $activeLockout->locked_until,
                'duration' => $activeLockout->locked_until->diffInMinutes(now()),
            ];
        }
        
        // Contar tentativas nos últimos 15 minutos
        $failedAttempts15Min = self::getFailedAttemptsLast15Minutes($email);
        
        // Padrão progressivo
        if ($failedAttempts15Min >= 6) {
            // Hard lock: 24 horas
            $lockedUntil = now()->addHours(24);
            self::createLockout($email, 'hard', $lockedUntil);
            
            return [
                'is_locked' => true,
                'type' => 'hard',
                'unlock_at' => $lockedUntil,
                'duration' => 1440, // 24h em minutos
                'reason' => 'Múltiplas tentativas falhadas. Tente novamente em 24 horas.',
            ];
        }
        
        if ($failedAttempts15Min >= 5) {
            // Soft lock: 15 minutos
            $lockedUntil = now()->addMinutes(15);
            self::createLockout($email, 'soft', $lockedUntil);
            
            return [
                'is_locked' => true,
                'type' => 'soft',
                'unlock_at' => $lockedUntil,
                'duration' => 15,
                'reason' => 'Múltiplas tentativas. Tente novamente em 15 minutos.',
            ];
        }
        
        return false;
    }

    /**
     * Cria registro de lockout
     * 
     * @param string $email
     * @param string $type 'soft' (15 min) ou 'hard' (24h)
     * @param Carbon $lockedUntil
     * @return LoginAttempt
     */
    private static function createLockout(string $email, string $type, $lockedUntil): LoginAttempt
    {
        return LoginAttempt::create([
            'email' => strtolower($email),
            'ip_address' => Request::ip(),
            'attempted_at' => now(),
            'success' => false,
            'reason' => "account_lockout_{$type}",
            'locked_until' => $lockedUntil,
            'lockout_type' => $type,
        ]);
    }

    /**
     * Limpa tentativas de login para um email (após login bem-sucedido)
     * 
     * @param string $email
     * @return void
     */
    public static function clearFailedAttempts(string $email): void
    {
        LoginAttempt::where('email', strtolower($email))
            ->where('success', false)
            ->delete();
    }

    /**
     * Retorna informações sobre tentativas de login para um email
     * 
     * @param string $email
     * @return array
     */
    public static function getAttemptInfo(string $email): array
    {
        $failedLast15Min = self::getFailedAttemptsLast15Minutes($email);
        $failedLast24Hours = self::getFailedAttemptsLast24Hours($email);
        $lockStatus = self::isAccountLocked($email);
        
        return [
            'failed_attempts_15_min' => $failedLast15Min,
            'failed_attempts_24_hours' => $failedLast24Hours,
            'is_locked' => $lockStatus ? $lockStatus['is_locked'] : false,
            'remaining_attempts' => max(0, 5 - $failedLast15Min),
            'lock_info' => $lockStatus ? $lockStatus : null,
        ];
    }

    /**
     * Registra tentativas de resetar senha
     * 
     * @param string $email
     * @param bool $success
     * @return LoginAttempt
     */
    public static function recordPasswordResetAttempt(string $email, bool $success = true): LoginAttempt
    {
        return LoginAttempt::create([
            'email' => strtolower($email),
            'ip_address' => Request::ip(),
            'attempted_at' => now(),
            'success' => $success,
            'reason' => 'password_reset_request',
        ]);
    }

    /**
     * Obtém número de reset de senha nos últimos 24 horas
     * 
     * @param string $email
     * @return int
     */
    public static function getPasswordResetAttemptsLast24Hours(string $email): int
    {
        return LoginAttempt::where('email', strtolower($email))
            ->where('reason', 'password_reset_request')
            ->where('attempted_at', '>', now()->subHours(24))
            ->count();
    }

    /**
     * Verifica se pode fazer novo reset de senha (máx 3 por 24h)
     * 
     * @param string $email
     * @return bool
     */
    public static function canResetPassword(string $email): bool
    {
        $attempts = self::getPasswordResetAttemptsLast24Hours($email);
        return $attempts < 3;
    }
}

<?php

namespace App\Services;

use App\Models\LoginAttempt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SecurityAlertService
{
    /**
     * Enviar alerta ao admin sobre suspeita de ataque
     * 
     * @param string $email
     * @return bool
     */
    public static function alertAdminIfSuspicious(string $email): bool
    {
        $email = strtolower($email);
        
        // Critérios para alerta:
        // 1. 5+ falhas em 15 minutos
        // 2. 10+ falhas em 1 hora
        // 3. 20+ falhas em 24 horas
        
        $failedLast15Min = LoginAttempt::where('email', $email)
            ->where('success', false)
            ->where('attempted_at', '>', now()->subMinutes(15))
            ->count();
        
        $failedLast1Hour = LoginAttempt::where('email', $email)
            ->where('success', false)
            ->where('attempted_at', '>', now()->subHours(1))
            ->count();
        
        $failedLast24Hours = LoginAttempt::where('email', $email)
            ->where('success', false)
            ->where('attempted_at', '>', now()->subHours(24))
            ->count();
        
        $shouldAlert = $failedLast15Min >= 5 || $failedLast1Hour >= 10 || $failedLast24Hours >= 20;
        
        if ($shouldAlert) {
            self::sendAdminAlert($email, [
                'failed_15_min' => $failedLast15Min,
                'failed_1_hour' => $failedLast1Hour,
                'failed_24_hours' => $failedLast24Hours,
            ]);
            
            return true;
        }
        
        return false;
    }

    /**
     * Enviar email ao admin
     * 
     * @param string $targetEmail
     * @param array $stats
     * @return void
     */
    private static function sendAdminAlert(string $targetEmail, array $stats): void
    {
        try {
            $adminEmails = [
                config('app.admin_email'),
                'admin@' . parse_url(config('app.url'), PHP_URL_HOST),
            ];
            
            $subject = "🚨 ALERTA DE SEGURANÇA: Suspeita de Ataque de Força Bruta";
            
            $message = <<<HTML
            <h2>⚠️ Alerta de Segurança</h2>
            
            <p><strong>Email alvo:</strong> {$targetEmail}</p>
            
            <h3>Estatísticas de Tentativas Falhadas:</h3>
            <ul>
                <li><strong>Últimos 15 minutos:</strong> {$stats['failed_15_min']} tentativas</li>
                <li><strong>Última 1 hora:</strong> {$stats['failed_1_hour']} tentativas</li>
                <li><strong>Últimas 24 horas:</strong> {$stats['failed_24_hours']} tentativas</li>
            </ul>
            
            <h3>Ações Tomadas:</h3>
            <ul>
                <li>✓ Conta bloqueada por 24 horas</li>
                <li>✓ Todas as tentativas registradas</li>
                <li>✓ Admin notificado</li>
            </ul>
            
            <h3>Próximas Ações Recomendadas:</h3>
            <ol>
                <li>Verificar dashboard de segurança: <a href="{app('url')}/admin/security">Dashboard Admin</a></li>
                <li>Analisar padrão de IPs atacantes</li>
                <li>Considerar bloqueio de IP se ataque persistente</li>
                <li>Contatar usuário se legítimo</li>
            </ol>
            
            <hr>
            <p><small>Alerta gerado às: <code>{now()}</code></small></p>
            HTML;
            
            foreach ($adminEmails as $adminEmail) {
                if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                    Mail::raw($message, function ($mail) use ($adminEmail, $subject) {
                        $mail->to($adminEmail)
                            ->subject($subject)
                            ->html($message);
                    });
                }
            }
            
            Log::info("Security alert sent for {$targetEmail}", ['stats' => $stats]);
        } catch (\Exception $e) {
            Log::error("Failed to send security alert: {$e->getMessage()}");
        }
    }

    /**
     * Obter estatísticas de segurança para dashboard
     * 
     * @return array
     */
    public static function getSecurityStats(): array
    {
        return [
            'locked_accounts_now' => LoginAttempt::where('locked_until', '>', now())
                ->distinct('email')
                ->count('email'),
            
            'failed_attempts_last_hour' => LoginAttempt::where('success', false)
                ->where('attempted_at', '>', now()->subHours(1))
                ->count(),
            
            'failed_attempts_last_24_hours' => LoginAttempt::where('success', false)
                ->where('attempted_at', '>', now()->subHours(24))
                ->count(),
            
            'suspicious_ips' => self::getSuspiciousIPs(),
            
            'recently_locked_accounts' => LoginAttempt::where('locked_until', '>', now())
                ->select('email', 'locked_until', 'lockout_type')
                ->distinct('email')
                ->orderBy('locked_until', 'desc')
                ->limit(20)
                ->get(),
        ];
    }

    /**
     * Identificar IPs suspeitos (múltiplas tentativas falhas)
     * 
     * @return array
     */
    private static function getSuspiciousIPs(): array
    {
        return LoginAttempt::where('success', false)
            ->where('attempted_at', '>', now()->subHours(1))
            ->select('ip_address', \Illuminate\Support\Facades\DB::raw('COUNT(*) as attempts'))
            ->groupBy('ip_address')
            ->having('attempts', '>=', 5)
            ->orderBy('attempts', 'desc')
            ->limit(10)
            ->get()
            ->toArray();
    }
}

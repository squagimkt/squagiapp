<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Log;
use App\Services\Webhooks\WebhookDispatcher;

class PasswordResetService
{
    /**
     * Tempo de expiração do token em minutos
     */
    protected $expires;

    public function __construct()
    {
        $this->expires = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
    }

    /**
     * Cria ou reutiliza um token de reset de senha
     */
    public function createOrReuseToken(string $email)
    {
        // Verificar token existente
        $existing = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if ($existing) {
            $createdAt = \Carbon\Carbon::parse($existing->created_at);
            $expiresAt = $createdAt->addMinutes($this->expires);
            
            // Se ainda tiver mais de 2 minutos de validade, reutiliza
            if (now()->diffInMinutes($expiresAt) > 2) {
                return $existing->token;
            }
        }

        // Gerar novo token usando apenas caracteres alfanuméricos seguros
        $token = Str::upper(Str::random(32)); // 32 caracteres maiúsculos são suficientes para segurança
        
        // Salvar no banco
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'email' => $email,
                'token' => $token,
                'created_at' => now()
            ]
        );

        return $token;
    }

    /**
     * Verifica se um token é válido
     */
    public function validateToken(string $email, string $token): bool
    {
        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (!$record) {
            return false;
        }

        // Verificar expiração
        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if ($createdAt->addMinutes($this->expires)->isPast()) {
            // Token expirado - remover
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return false;
        }

        // Comparar tokens
        return $record->token === $token;
    }

    /**
     * Remove o token após uso
     */
    public function deleteToken(string $email): void
    {
        DB::table('password_reset_tokens')->where('email', $email)->delete();
    }

    /**
     * Envia webhook com link de recuperação de senha
     * Usa o sistema de webhooks configurado em /admin/webhooks
     */
    public function sendPasswordResetWebhook(string $email, string $token): bool
    {
        try {
            $dispatcher = new WebhookDispatcher();

            // Gerar link de reset
            $resetLink = url("/reset-password?email=" . urlencode($email) . "&token=" . $token);

            $payload = [
                'event_type' => 'password.reset.requested',
                'email' => $email,
                'reset_link' => $resetLink,
                'token' => $token,
                'expires_in_minutes' => $this->expires,
            ];

            // Disparar webhook usando o sistema configurado em /admin/webhooks
            $dispatcher->dispatch(
                'password.reset.requested',  // eventKey
                'password_reset',             // entityType
                0,                            // entityId (não aplicável para este evento)
                $payload
            );

            Log::info('Password reset webhook dispatched', [
                'email' => $email,
                'event' => 'password.reset.requested',
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Error dispatching password reset webhook', [
                'email' => $email,
                'exception' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
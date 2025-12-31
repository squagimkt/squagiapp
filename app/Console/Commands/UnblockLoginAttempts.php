<?php

namespace App\Console\Commands;

use App\Models\LoginAttempt;
use Illuminate\Console\Command;

class UnblockLoginAttempts extends Command
{
    protected $signature = 'security:unblock-account {email : Email da conta para desbloquear}';
    protected $description = 'Desbloqueia uma conta removendo tentativas de login falhas';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Email inválido: {$email}");
            return 1;
        }

        // Get current failed attempts
        $failedCount = LoginAttempt::where('email', $email)
            ->where('success', false)
            ->count();

        if ($failedCount === 0) {
            $this->info("Conta '{$email}' não tem tentativas falhas. Nada a fazer.");
            return 0;
        }

        // Confirm before deleting
        if (!$this->confirm("Deletar {$failedCount} tentativas falhas para '{$email}'?")) {
            $this->info("Operação cancelada.");
            return 1;
        }

        // Delete failed attempts
        $deleted = LoginAttempt::where('email', $email)
            ->where('success', false)
            ->delete();

        $this->info("✓ Conta '{$email}' desbloqueada!");
        $this->info("  - Tentativas falhas removidas: {$deleted}");

        return 0;
    }
}

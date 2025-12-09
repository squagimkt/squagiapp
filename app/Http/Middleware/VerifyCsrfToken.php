<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        // Rota antiga, que o Asaas penalizou:
        'asaas/webhook/invoice',

        // Novo padrão, se o Webhook foi movido para API (A mais provável de funcionar):
        'api/webhooks/asaas',

        // Padrão que você definiu no routes/web.php (se ainda estiver lá):
        'webhooks/asaas',

        // Rota de Teste (para você)
        'asaas/test/webhook-local',
    ];
}

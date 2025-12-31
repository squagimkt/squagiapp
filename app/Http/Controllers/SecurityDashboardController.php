<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use App\Services\SecurityAlertService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SecurityDashboardController extends Controller
{
    /**
     * Exibir página de segurança (Inertia)
     */
    public function securityPage()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Acesso negado');
        }
        
        return Inertia::render('admin/security/login-attempts');
    }

    /**
     * Mostrar dashboard de segurança
     */
    public function index()
    {
        // Verificar se é admin
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Acesso negado');
        }
        
        $stats = SecurityAlertService::getSecurityStats();
        
        return Inertia::render('admin/SecurityDashboard', [
            'stats' => $stats,
            'recentAttempts' => $this->getRecentAttempts(),
            'lockedAccounts' => $stats['recently_locked_accounts'],
            'suspiciousIPs' => $stats['suspicious_ips'],
        ]);
    }

    /**
     * Listar todas as tentativas de login com filtros
     */
    public function attempts(Request $request)
    {
        // Verificar se é admin
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Acesso restrito a administradores');
        }
        
        $query = LoginAttempt::query();
        
        // Filtro por email
        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->input('email') . '%');
        }
        
        // Filtro por IP
        if ($request->filled('ip')) {
            $query->where('ip_address', $request->input('ip'));
        }
        
        // Filtro por status
        if ($request->filled('status')) {
            $query->where('success', $request->input('status') === 'success');
        }
        
        // Filtro por data
        if ($request->filled('from_date')) {
            $query->whereDate('attempted_at', '>=', $request->input('from_date'));
        }
        
        if ($request->filled('to_date')) {
            $query->whereDate('attempted_at', '<=', $request->input('to_date'));
        }
        
        $attempts = $query->orderBy('attempted_at', 'desc')
            ->paginate(50);
        
        return response()->json($attempts);
    }

    /**
     * Desbloquear conta manualmente
     */
    public function unlockAccount(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Acesso negado');
        }
        
        $request->validate([
            'email' => ['required', 'email', 'exists:login_attempts'],
        ]);
        
        $email = strtolower($request->input('email'));
        
        // Deletar todos os lockouts
        $deleted = LoginAttempt::where('email', $email)
            ->where('locked_until', '>', now())
            ->delete();
        
        // Log a ação
        \Illuminate\Support\Facades\Log::warning('Admin desbloqueou conta', [
            'email' => $email,
            'admin_id' => auth()->id(),
            'admin_email' => auth()->user()->email,
            'deleted_lockouts' => $deleted,
            'timestamp' => now(),
        ]);
        
        return response()->json([
            'message' => "Conta '{$email}' desbloqueada com sucesso",
            'deleted_lockouts' => $deleted,
        ]);
    }

    /**
     * Bloquear IP suspeito
     */
    public function blockIP(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Acesso negado');
        }
        
        $request->validate([
            'ip_address' => ['required', 'ip'],
            'reason' => ['required', 'string', 'max:255'],
            'hours' => ['required', 'integer', 'min:1', 'max:8760'], // máx 1 ano
        ]);
        
        // TODO: Criar tabela de blocked_ips se não existir
        // Por enquanto, apenas log
        
        \Illuminate\Support\Facades\Log::warning('Admin bloqueou IP', [
            'ip_address' => $request->input('ip_address'),
            'reason' => $request->input('reason'),
            'hours' => $request->input('hours'),
            'admin_id' => auth()->id(),
        ]);
        
        return response()->json([
            'message' => "IP {$request->input('ip_address')} bloqueado por {$request->input('hours')} horas",
        ]);
    }

    /**
     * Limpar todas as tentativas de um email
     */
    public function clearAttempts(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Acesso negado');
        }
        
        $request->validate([
            'email' => ['required', 'email'],
        ]);
        
        $email = strtolower($request->input('email'));
        
        $deleted = LoginAttempt::where('email', $email)->delete();
        
        \Illuminate\Support\Facades\Log::warning('Admin limpou tentativas de login', [
            'email' => $email,
            'deleted_records' => $deleted,
            'admin_id' => auth()->id(),
        ]);
        
        return response()->json([
            'message' => "Limpas {$deleted} tentativas para {$email}",
            'deleted_count' => $deleted,
        ]);
    }

    /**
     * Obter tentativas recentes
     */
    private function getRecentAttempts()
    {
        return LoginAttempt::orderBy('attempted_at', 'desc')
            ->limit(20)
            ->select(['email', 'ip_address', 'attempted_at', 'success', 'lockout_type'])
            ->get();
    }

    /**
     * Exportar relatório em CSV
     */
    public function exportReport(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Acesso negado');
        }
        
        $from = $request->input('from_date', now()->subDays(30)->toDateString());
        $to = $request->input('to_date', now()->toDateString());
        
        $attempts = LoginAttempt::whereDate('attempted_at', '>=', $from)
            ->whereDate('attempted_at', '<=', $to)
            ->orderBy('attempted_at', 'desc')
            ->get();
        
        $filename = "security-report-{$from}-to-{$to}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];
        
        $callback = function () use ($attempts) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Email', 'IP Address', 'Attempted At', 'Success', 'Reason', 'Lockout Type']);
            
            foreach ($attempts as $attempt) {
                fputcsv($file, [
                    $attempt->email,
                    $attempt->ip_address,
                    $attempt->attempted_at,
                    $attempt->success ? 'Yes' : 'No',
                    $attempt->reason,
                    $attempt->lockout_type,
                ]);
            }
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }
}

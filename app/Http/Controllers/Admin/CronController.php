<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class CronController extends Controller
{
    /**
     * Mostrar página do Cron
     */
    public function index()
    {
        try {
            // Buscar logs do cron (últimos 100)
            $logFile = storage_path('logs/laravel.log');
            $logs = [];
            $cronCommand = '* * * * * cd ' . base_path() . ' && php artisan schedule:run >> /dev/null 2>&1';

            if (file_exists($logFile)) {
                $allLogs = file($logFile, FILE_IGNORE_NEW_LINES);
                // Filtrar apenas logs de cron/schedule
                $cronLogs = array_filter($allLogs, function($line) {
                    return stripos($line, 'schedule') !== false 
                        || stripos($line, 'recurring') !== false
                        || stripos($line, 'expired') !== false
                        || stripos($line, 'webhook') !== false
                        || stripos($line, 'asaas') !== false;
                });
                
                // Pegar os últimos 50 logs de cron
                $logs = array_slice(array_reverse($cronLogs), 0, 50);
            }

            return Inertia::render('admin/cron/Index', [
                'cronCommand' => $cronCommand,
                'cronLogs' => $logs,
                'logsPath' => $logFile,
            ]);
        } catch (\Exception $e) {
            Log::error('Cron page error: ' . $e->getMessage());
            return Inertia::render('admin/cron/Index', [
                'cronCommand' => '* * * * * cd ' . base_path() . ' && php artisan schedule:run >> /dev/null 2>&1',
                'cronLogs' => [],
                'logsPath' => '',
                'error' => 'Erro ao carregar logs do Cron',
            ]);
        }
    }

    /**
     * Rodar o Schedule manualmente
     */
    public function runManually(Request $request)
    {
        try {
            // Executar o schedule manualmente
            Artisan::call('schedule:run');
            
            Log::info('✅ Cron executado manualmente pelo admin');
            
            return response()->json([
                'success' => true,
                'message' => 'Cron executado com sucesso!',
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao executar cron manualmente: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao executar Cron: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Limpar logs antigos
     */
    public function clearLogs(Request $request)
    {
        try {
            $logFile = storage_path('logs/laravel.log');
            if (file_exists($logFile)) {
                unlink($logFile);
                Log::info('✅ Logs do Cron foram limpos');
                return response()->json([
                    'success' => true,
                    'message' => 'Logs limpos com sucesso!',
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Arquivo de logs não encontrado',
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao limpar logs: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao limpar logs: ' . $e->getMessage(),
            ], 500);
        }
    }
}

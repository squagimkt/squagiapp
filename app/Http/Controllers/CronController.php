<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CronController extends Controller
{
    /**
     * Execute Laravel scheduler via HTTP
     * Usage: wget -q -O- https://crm.squagi.app.br/cron/index
     */
    public function index(Request $request)
    {
        try {
            Log::info('🚀 Cron triggered via HTTP');
            
            // Executa o scheduler
            \Artisan::call('schedule:run');
            
            Log::info('✅ Cron executed successfully');
            
            return response('OK', 200);
        } catch (\Exception $e) {
            Log::error('❌ Cron failed: ' . $e->getMessage());
            return response('ERROR', 500);
        }
    }
}

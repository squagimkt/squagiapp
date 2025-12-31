<?php
/**
 * Script de teste para verificar se monthlyComparison está sendo retornado
 * 
 * Execute este script:
 * php artisan tinker < test_reports.php
 * 
 * Ou coloque em: tests/Feature/ReportsTest.php e rode: php artisan test
 */

namespace Tests\Feature;

use App\Http\Controllers\Admin\ReportsController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportsTest extends TestCase
{
    public function test_reports_returns_monthly_comparison()
    {
        // Simular request com datas
        $request = new Request([
            'start_date' => Carbon::now()->subMonths(12)->format('Y-m-d'),
            'end_date' => Carbon::now()->format('Y-m-d'),
            'granularity' => 'month'
        ]);

        // Simular usuário autenticado
        $this->actingAs(\App\Models\User::first());

        // Fazer request GET para /admin/reports
        $response = $this->get('/admin/reports?start_date=' . $request->start_date . '&end_date=' . $request->end_date);

        // Verificar se resposta é 200
        $response->assertStatus(200);

        // Verificar se monthlyComparison está presente
        $response->assertViewHas('monthlyComparison');

        // Verificar dados
        $monthlyComparison = $response->original->getData()['monthlyComparison'];
        
        if (!empty($monthlyComparison)) {
            echo "✅ monthlyComparison contém " . count($monthlyComparison) . " períodos\n";
            echo "Primeiro item: " . json_encode($monthlyComparison[0]) . "\n";
        } else {
            echo "⚠️ monthlyComparison está vazio!\n";
        }
    }
}
?>

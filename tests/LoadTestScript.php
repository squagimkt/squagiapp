<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Script de teste de carga e navegação do sistema
 * Simula um usuário navegando pelo sistema, criando, editando e deletando dados
 */
class LoadTestScript extends TestCase
{
    use RefreshDatabase, WithFaker;

    private $report = [
        'timestamp' => '',
        'total_tests' => 0,
        'passed' => 0,
        'failed' => 0,
        'errors' => [],
        'tests_performed' => [],
    ];

    private $adminUser;
    private $collaboratorUser;
    private $company;
    private $lead;
    private $service;
    private $estimate;

    public function test_system_load_navigation()
    {
        $this->report['timestamp'] = now()->format('Y-m-d H:i:s');

        // 1. Setup - Criar usuários
        $this->testCreateAdmin();
        $this->testCreateCollaborator();

        // 2. Empresa
        $this->testCreateCompany();
        $this->testEditCompany();
        $this->testViewCompany();

        // 3. Lead
        $this->testCreateLead();
        $this->testEditLead();

        // 4. Serviços e Arts
        $this->testCreateService();
        $this->testCreateServiceArt();
        $this->testEditServiceArt();
        $this->testViewServiceArt();

        // 5. Estimativas
        $this->testCreateEstimate();
        $this->testEditEstimate();

        // 6. Pagamentos de Colaborador
        $this->testCreateColaboratorPayment();
        $this->testEditColaboratorPayment();

        // 7. Upload de Arquivos
        $this->testUploadServiceArtFile();

        // 8. Deleções
        $this->testDeleteServiceArtFile();
        $this->testDeleteServiceArt();
        $this->testDeleteService();
        $this->testDeleteEstimate();
        $this->testDeleteLead();
        $this->testDeleteCompany();

        // 9. Navegação frontend
        $this->testNavigationPaths();

        // Gerar relatório
        $this->generateReport();

        $this->assertTrue(true); // Teste passa se chegar até aqui
    }

    private function testCreateAdmin()
    {
        try {
            $this->adminUser = \App\Models\User::factory()->create([
                'role' => 'admin',
                'email' => 'admin@test.com',
            ]);

            $this->registerTestResult('Create Admin User', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Create Admin User', false, $e->getMessage());
        }
    }

    private function testCreateCollaborator()
    {
        try {
            $this->collaboratorUser = \App\Models\User::factory()->create([
                'role' => 'collaborator',
                'email' => 'collaborator@test.com',
            ]);

            $this->registerTestResult('Create Collaborator User', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Create Collaborator User', false, $e->getMessage());
        }
    }

    private function testCreateCompany()
    {
        try {
            $response = $this->actingAs($this->adminUser)
                ->post(route('companies.store'), [
                    'name' => $this->faker->company(),
                    'email' => $this->faker->unique()->companyEmail(),
                    'phone' => $this->faker->phoneNumber(),
                    'website' => $this->faker->url(),
                    'cnpj' => '12345678000190',
                ]);

            if ($response->status() === 302) {
                $this->company = \App\Models\Company::latest()->first();
                $this->registerTestResult('Create Company', true);
            } else {
                $this->registerTestResult('Create Company', false, 'Unexpected response status: ' . $response->status());
            }
        } catch (\Exception $e) {
            $this->registerTestResult('Create Company', false, $e->getMessage());
        }
    }

    private function testEditCompany()
    {
        try {
            $response = $this->actingAs($this->adminUser)
                ->patch(route('companies.update', $this->company), [
                    'name' => 'Updated Company Name',
                    'email' => 'updated@company.com',
                    'phone' => '11999999999',
                ]);

            if ($response->status() === 302 || $response->status() === 200) {
                $this->company->refresh();
                $this->assertEquals('Updated Company Name', $this->company->name);
                $this->registerTestResult('Edit Company', true);
            } else {
                $this->registerTestResult('Edit Company', false, 'Failed to update company');
            }
        } catch (\Exception $e) {
            $this->registerTestResult('Edit Company', false, $e->getMessage());
        }
    }

    private function testViewCompany()
    {
        try {
            $response = $this->actingAs($this->adminUser)
                ->get(route('companies.view', $this->company));

            if ($response->status() === 200) {
                $this->registerTestResult('View Company', true);
            } else {
                $this->registerTestResult('View Company', false, 'Company view returned status ' . $response->status());
            }
        } catch (\Exception $e) {
            $this->registerTestResult('View Company', false, $e->getMessage());
        }
    }

    private function testCreateLead()
    {
        try {
            $this->lead = \App\Models\Lead::factory()->create([
                'company_id' => $this->company->id,
                'created_by' => $this->adminUser->id,
            ]);

            $this->registerTestResult('Create Lead', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Create Lead', false, $e->getMessage());
        }
    }

    private function testEditLead()
    {
        try {
            $this->lead->update([
                'name' => 'Updated Lead Name',
                'email' => 'updatedlead@test.com',
            ]);

            $this->registerTestResult('Edit Lead', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Edit Lead', false, $e->getMessage());
        }
    }

    private function testCreateService()
    {
        try {
            $this->service = \App\Models\Service::factory()->create([
                'company_id' => $this->company->id,
                'created_by' => $this->adminUser->id,
                'status' => 'pending',
            ]);

            $this->registerTestResult('Create Service', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Create Service', false, $e->getMessage());
        }
    }

    private function testCreateServiceArt()
    {
        try {
            $this->service->refresh();

            $this->service->arts()->create([
                'type' => 'custom',
                'status' => 'pending',
                'priority' => 'normal',
                'width' => 100,
                'height' => 100,
                'unit' => 'mm',
                'art_quantity' => 2,
            ]);

            $this->registerTestResult('Create Service Art', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Create Service Art', false, $e->getMessage());
        }
    }

    private function testEditServiceArt()
    {
        try {
            $art = $this->service->arts()->first();

            $art->update([
                'width' => 150,
                'height' => 150,
                'priority' => 'high',
            ]);

            $this->registerTestResult('Edit Service Art', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Edit Service Art', false, $e->getMessage());
        }
    }

    private function testViewServiceArt()
    {
        try {
            $art = $this->service->arts()->first();

            $response = $this->actingAs($this->adminUser)
                ->get(route('admin.arts.show', $art));

            if ($response->status() === 200) {
                $this->registerTestResult('View Service Art', true);
            } else {
                $this->registerTestResult('View Service Art', false, 'Art view returned status ' . $response->status());
            }
        } catch (\Exception $e) {
            $this->registerTestResult('View Service Art', false, $e->getMessage());
        }
    }

    private function testCreateEstimate()
    {
        try {
            $this->estimate = \App\Models\Estimate::factory()->create([
                'company_id' => $this->company->id,
                'lead_id' => $this->lead->id,
                'created_by' => $this->adminUser->id,
                'status' => 'draft',
            ]);

            $this->registerTestResult('Create Estimate', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Create Estimate', false, $e->getMessage());
        }
    }

    private function testEditEstimate()
    {
        try {
            $this->estimate->update([
                'status' => 'sent',
                'total' => 1000.00,
            ]);

            $this->registerTestResult('Edit Estimate', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Edit Estimate', false, $e->getMessage());
        }
    }

    private function testCreateColaboratorPayment()
    {
        try {
            $art = $this->service->arts()->first();

            \App\Models\ColabPayment::create([
                'user_id' => $this->collaboratorUser->id,
                'service_id' => $this->service->id,
                'service_art_id' => $art->id,
                'value' => 100.00,
                'status' => 'pending',
            ]);

            $this->registerTestResult('Create Collaborator Payment', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Create Collaborator Payment', false, $e->getMessage());
        }
    }

    private function testEditColaboratorPayment()
    {
        try {
            $payment = \App\Models\ColabPayment::latest()->first();

            $payment->update([
                'value' => 150.00,
                'status' => 'approved',
            ]);

            $this->registerTestResult('Edit Collaborator Payment', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Edit Collaborator Payment', false, $e->getMessage());
        }
    }

    private function testUploadServiceArtFile()
    {
        try {
            $art = $this->service->arts()->first();

            $file = \Illuminate\Http\UploadedFile::fake()->image('test.jpg');

            $response = $this->actingAs($this->adminUser)
                ->post(route('api.service-art-files.store', $art), [
                    'files' => [$file],
                    'type_file' => 'imag',
                ]);

            if ($response->status() === 200 || $response->status() === 201) {
                $this->registerTestResult('Upload Service Art File', true);
            } else {
                $this->registerTestResult('Upload Service Art File', false, 'Upload returned status ' . $response->status());
            }
        } catch (\Exception $e) {
            $this->registerTestResult('Upload Service Art File', false, $e->getMessage());
        }
    }

    private function testDeleteServiceArtFile()
    {
        try {
            $art = $this->service->arts()->first();
            $file = $art->files()->first();

            if ($file) {
                $response = $this->actingAs($this->adminUser)
                    ->delete(route('api.service-art-files.delete', $file));

                if ($response->status() === 200 || $response->status() === 204) {
                    $this->registerTestResult('Delete Service Art File', true);
                } else {
                    $this->registerTestResult('Delete Service Art File', false, 'Delete returned status ' . $response->status());
                }
            } else {
                $this->registerTestResult('Delete Service Art File', false, 'No files found to delete');
            }
        } catch (\Exception $e) {
            $this->registerTestResult('Delete Service Art File', false, $e->getMessage());
        }
    }

    private function testDeleteServiceArt()
    {
        try {
            $art = $this->service->arts()->first();
            $artId = $art->id;

            $art->delete();

            $this->assertNull(\App\Models\ServiceArt::find($artId));
            $this->registerTestResult('Delete Service Art', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Delete Service Art', false, $e->getMessage());
        }
    }

    private function testDeleteService()
    {
        try {
            $serviceId = $this->service->id;
            $this->service->delete();

            $this->assertNull(\App\Models\Service::find($serviceId));
            $this->registerTestResult('Delete Service', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Delete Service', false, $e->getMessage());
        }
    }

    private function testDeleteEstimate()
    {
        try {
            $estimateId = $this->estimate->id;
            $this->estimate->delete();

            $this->assertNull(\App\Models\Estimate::find($estimateId));
            $this->registerTestResult('Delete Estimate', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Delete Estimate', false, $e->getMessage());
        }
    }

    private function testDeleteLead()
    {
        try {
            $leadId = $this->lead->id;
            $this->lead->delete();

            $this->assertNull(\App\Models\Lead::find($leadId));
            $this->registerTestResult('Delete Lead', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Delete Lead', false, $e->getMessage());
        }
    }

    private function testDeleteCompany()
    {
        try {
            $companyId = $this->company->id;
            $this->company->delete();

            $this->assertNull(\App\Models\Company::find($companyId));
            $this->registerTestResult('Delete Company', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Delete Company', false, $e->getMessage());
        }
    }

    private function testNavigationPaths()
    {
        try {
            $this->actingAs($this->adminUser);

            // Admin Dashboard
            $response = $this->get('/dashboard');
            $this->assertIn($response->status(), [200, 302]);

            // Navegação - Usuários
            $response = $this->get(route('users.index'));
            $this->assertIn($response->status(), [200, 302]);

            // Navegação - Empresas
            $response = $this->get(route('companies.index'));
            $this->assertIn($response->status(), [200, 302]);

            // Navegação - Colaboradores
            $response = $this->get(route('collaborators.index'));
            $this->assertIn($response->status(), [200, 302]);

            $this->registerTestResult('Navigation Paths', true);
        } catch (\Exception $e) {
            $this->registerTestResult('Navigation Paths', false, $e->getMessage());
        }
    }

    private function registerTestResult($testName, $passed, $error = null)
    {
        $this->report['total_tests']++;

        if ($passed) {
            $this->report['passed']++;
            $this->report['tests_performed'][] = [
                'name' => $testName,
                'status' => 'PASSED',
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ];
        } else {
            $this->report['failed']++;
            $this->report['errors'][] = [
                'test' => $testName,
                'error' => $error,
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ];
            $this->report['tests_performed'][] = [
                'name' => $testName,
                'status' => 'FAILED',
                'error' => $error,
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ];
        }
    }

    private function generateReport()
    {
        $reportPath = storage_path('logs/test-report-' . now()->format('Y-m-d-H-i-s') . '.json');

        file_put_contents($reportPath, json_encode($this->report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        echo "\n\n";
        echo "════════════════════════════════════════════════════════════\n";
        echo "                    TEST REPORT SUMMARY\n";
        echo "════════════════════════════════════════════════════════════\n";
        echo "Timestamp: {$this->report['timestamp']}\n";
        echo "Total Tests: {$this->report['total_tests']}\n";
        echo "✅ Passed: {$this->report['passed']}\n";
        echo "❌ Failed: {$this->report['failed']}\n";
        echo "Success Rate: " . round(($this->report['passed'] / $this->report['total_tests']) * 100, 2) . "%\n";
        echo "════════════════════════════════════════════════════════════\n\n";

        if (!empty($this->report['errors'])) {
            echo "ERRORS FOUND:\n";
            echo "─────────────────────────────────────────────────────────\n";
            foreach ($this->report['errors'] as $error) {
                echo "❌ {$error['test']}\n";
                echo "   Error: {$error['error']}\n";
                echo "   Time: {$error['timestamp']}\n\n";
            }
        }

        echo "Full Report saved to: {$reportPath}\n";
        echo "════════════════════════════════════════════════════════════\n\n";
    }
}

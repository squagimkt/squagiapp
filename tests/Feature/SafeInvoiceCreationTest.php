<?php

namespace Tests\Feature;

use App\Jobs\CreateInvoiceJobSafe;
use App\Models\Invoice;
use App\Models\Company;
use App\Models\User;
use App\Services\SafeInvoiceCreationService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Testes para criação segura de invoices
 * 
 * Validações:
 * - Deduplicação via idempotency_key
 * - Race conditions
 * - Retentativas
 * - Jobs assíncronos
 */
class SafeInvoiceCreationTest extends TestCase
{
    private Company $company;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->company = Company::factory()->create();
        $this->user = User::factory()->create();
    }

    /**
     * Teste 1: Invoice não deve ser criada duplicada
     */
    public function test_invoice_creation_is_idempotent(): void
    {
        // Arrange
        $data = [
            'company_id' => $this->company->id,
            'type' => 'Avulso',
            'due_date' => now()->addDays(10)->format('Y-m-d'),
            'invoice_date' => now()->format('Y-m-d'),
        ];
        $idempotencyKey = 'test-key-' . now()->timestamp;

        // Act
        $service = new SafeInvoiceCreationService();
        
        // Primeira criação
        $result1 = $service->createInvoiceSafely($data, $idempotencyKey);
        $invoice1 = $result1['invoice'];

        // Segunda criação com mesma chave
        $result2 = $service->createInvoiceSafely($data, $idempotencyKey);
        $invoice2 = $result2['invoice'];

        // Assert
        $this->assertTrue($result1['success']);
        $this->assertFalse($result1['is_duplicate']);
        
        $this->assertTrue($result2['success']);
        $this->assertTrue($result2['is_duplicate']);
        
        $this->assertEquals($invoice1->id, $invoice2->id);
        $this->assertEquals(1, Invoice::where('idempotency_key', $idempotencyKey)->count());
    }

    /**
     * Teste 2: Job deve processar invoice com idempotência
     */
    public function test_create_invoice_job_with_queue(): void
    {
        Queue::fake();

        // Arrange
        $data = [
            'company_id' => $this->company->id,
            'type' => 'Avulso',
            'due_date' => now()->addDays(10)->format('Y-m-d'),
        ];
        $idempotencyKey = 'test-job-key-' . now()->timestamp;

        // Act
        CreateInvoiceJobSafe::dispatch($data, $idempotencyKey);

        // Assert
        Queue::assertPushed(CreateInvoiceJobSafe::class, function ($job) use ($idempotencyKey) {
            return $job->data['company_id'] ?? null;
        });
    }

    /**
     * Teste 3: Múltiplas criações simultâneas devem resultar em UMA invoice
     */
    public function test_concurrent_invoice_creation_prevents_duplicates(): void
    {
        // Arrange
        $data = [
            'company_id' => $this->company->id,
            'type' => 'Avulso',
            'due_date' => now()->addDays(10)->format('Y-m-d'),
        ];
        $idempotencyKey = 'test-concurrent-' . now()->timestamp;

        $service = new SafeInvoiceCreationService();

        // Act: Simula 3 requisições simultâneas
        $results = [];
        for ($i = 0; $i < 3; $i++) {
            $results[] = $service->createInvoiceSafely($data, $idempotencyKey);
        }

        // Assert
        $successCount = count(array_filter($results, fn($r) => $r['success']));
        $duplicateCount = count(array_filter($results, fn($r) => $r['is_duplicate']));
        $invoiceCount = Invoice::where('idempotency_key', $idempotencyKey)->count();

        $this->assertEquals(3, $successCount, 'Todas as requisições devem suceder');
        $this->assertEquals(2, $duplicateCount, '2 devem ser detectadas como duplicatas');
        $this->assertEquals(1, $invoiceCount, 'Apenas uma invoice deve existir');
    }

    /**
     * Teste 4: Criação com items deve calcular totais corretamente
     */
    public function test_invoice_creation_with_items_and_totals(): void
    {
        // Arrange
        $data = [
            'company_id' => $this->company->id,
            'type' => 'Avulso',
            'due_date' => now()->addDays(10)->format('Y-m-d'),
            'items' => [
                [
                    'name' => 'Item 1',
                    'unit' => 2,
                    'value' => 100.00,
                ],
                [
                    'name' => 'Item 2',
                    'unit' => 1,
                    'value' => 50.00,
                ],
            ],
            'discount_type' => 'percent',
            'discount_value' => 10,
        ];
        $idempotencyKey = 'test-items-' . now()->timestamp;

        // Act
        $service = new SafeInvoiceCreationService();
        $result = $service->createInvoiceSafely($data, $idempotencyKey);

        // Assert
        $this->assertTrue($result['success']);
        
        $invoice = $result['invoice'];
        $this->assertEquals(250, $invoice->subtotal); // (100*2) + 50
        // Desconto de 10%: 250 * 0.1 = 25
        $this->assertEquals(225, $invoice->total); // 250 - 25
    }

    /**
     * Teste 5: Idempotency key deve ser retornado corretamente
     */
    public function test_idempotency_key_generation(): void
    {
        // Arrange & Act
        $key1 = SafeInvoiceCreationService::generateIdempotencyKey(
            ['company_id' => 1, 'type' => 'Avulso', 'due_date' => '2026-01-10'],
            'user-123'
        );

        $key2 = SafeInvoiceCreationService::generateIdempotencyKey(
            ['company_id' => 1, 'type' => 'Avulso', 'due_date' => '2026-01-10'],
            'user-123'
        );

        // Assert
        $this->assertEquals($key1, $key2, 'Mesmos dados devem gerar mesma chave');
        $this->assertIsString($key1);
        $this->assertEquals(64, strlen($key1), 'SHA256 hash deve ter 64 caracteres');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Asaas;
use App\Models\Company;
use App\Models\InvoicePayment;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AsaasWebhookTest extends TestCase
{
    protected Company $company;
    protected Invoice $invoice;
    protected Asaas $asaas;

    public function setUp(): void
    {
        parent::setUp();
        
        // Create test company
        $this->company = Company::factory()->create([
            'asaas_customer_id' => 'cus_test_123'
        ]);

        // Create test invoice
        $this->invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'total' => 100.00,
            'status' => 'pendente'
        ]);

        // Create test Asaas record
        $this->asaas = Asaas::create([
            'invoice_id' => $this->invoice->id,
            'company_id' => $this->company->id,
            'asaas_payment_id' => 'pay_test_123',
            'asaas_customer_id' => 'cus_test_123',
            'asaas_invoice_url' => 'https://asaas.com/invoice/test',
            'status' => 'PENDING',
            'payload' => ['test' => true],
        ]);
    }

    /**
     * Test webhook with valid signature accepts payment
     */
    public function test_webhook_receives_payment_status_update(): void
    {
        $secret = config('services.asaas.webhook_secret', 'test_secret');
        
        $payload = [
            'event' => 'payment_status_changed',
            'id' => 'evt_test_123',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'RECEIVED',
                'value' => 100.00,
                'description' => 'Fatura #' . $this->invoice->id,
                'invoiceUrl' => 'https://asaas.com/invoice/test',
            ]
        ];

        $raw = json_encode($payload);
        $signature = hash_hmac('sha256', $raw, $secret);

        $response = $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => $secret,
        ]);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        // Verify Asaas record was updated
        $this->asaas->refresh();
        $this->assertEquals('RECEIVED', $this->asaas->status);

        // Verify payment was recorded
        $payment = InvoicePayment::where('invoice_id', $this->invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(100.00, $payment->value);
        $this->assertEquals('asaas', $payment->paymentmode);
    }

    /**
     * Test webhook with invalid signature is rejected
     * (Skip if secret not configured - development mode)
     */
    public function test_webhook_rejects_invalid_signature(): void
    {
        if (!config('services.asaas.webhook_secret')) {
            $this->markTestSkipped('ASAAS_WEBHOOK_SECRET not configured');
        }

        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'RECEIVED',
                'value' => 100.00,
            ]
        ];

        $response = $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => 'wrong_secret',
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test webhook with missing payment data
     */
    public function test_webhook_rejects_invalid_payload(): void
    {
        $response = $this->postJson('/webhooks/asaas', [
            'event' => 'payment_status_changed',
            'payment' => [
                // Missing 'id'
                'status' => 'RECEIVED'
            ]
        ], [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ]);

        $response->assertStatus(422);
    }

    /**
     * Test webhook with non-existent payment
     */
    public function test_webhook_handles_unknown_payment(): void
    {
        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_unknown_999',
                'status' => 'RECEIVED',
                'value' => 100.00,
            ]
        ];

        $response = $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ]);

        $response->assertStatus(404);
    }

    /**
     * Test webhook processes CONFIRMED status
     */
    public function test_webhook_processes_confirmed_payment(): void
    {
        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'CONFIRMED',
                'value' => 50.00,
            ]
        ];

        $response = $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ]);

        $response->assertStatus(200);

        $this->asaas->refresh();
        $this->assertEquals('CONFIRMED', $this->asaas->status);

        // Should record payment for CONFIRMED status
        $payment = InvoicePayment::where('invoice_id', $this->invoice->id)->first();
        $this->assertNotNull($payment);
    }

    /**
     * Test webhook processes RECEIVED_PIX status
     */
    public function test_webhook_processes_pix_payment(): void
    {
        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'RECEIVED_PIX',
                'value' => 100.00,
            ]
        ];

        $response = $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ]);

        $response->assertStatus(200);

        $this->asaas->refresh();
        $this->assertEquals('RECEIVED_PIX', $this->asaas->status);

        $payment = InvoicePayment::where('invoice_id', $this->invoice->id)->first();
        $this->assertNotNull($payment);
    }

    /**
     * Test webhook handles OVERDUE status
     */
    public function test_webhook_handles_overdue_payment(): void
    {
        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'OVERDUE',
                'value' => 100.00,
            ]
        ];

        $response = $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ]);

        $response->assertStatus(200);

        $this->asaas->refresh();
        $this->assertEquals('OVERDUE', $this->asaas->status);

        // Should NOT record payment for OVERDUE
        $payment = InvoicePayment::where('invoice_id', $this->invoice->id)->first();
        $this->assertNull($payment);
    }

    /**
     * Test webhook handles refund
     */
    public function test_webhook_handles_refunded_payment(): void
    {
        // First record a payment
        InvoicePayment::create([
            'invoice_id' => $this->invoice->id,
            'value' => 100.00,
            'paymentmethod' => 'asaas',
            'paymentmode' => 'asaas',
            'transactionid' => 'pay_test_123',
        ]);

        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'REFUNDED',
                'value' => 100.00,
            ]
        ];

        $response = $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ]);

        $response->assertStatus(200);

        $this->asaas->refresh();
        $this->assertEquals('REFUNDED', $this->asaas->status);
    }

    /**
     * Test webhook doesn't duplicate payments on multiple calls
     */
    public function test_webhook_is_idempotent(): void
    {
        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'RECEIVED',
                'value' => 100.00,
            ]
        ];

        // First call
        $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ])->assertStatus(200);

        // Second call (same payload)
        $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ])->assertStatus(200);

        // Should only have one payment recorded
        $payments = InvoicePayment::where('invoice_id', $this->invoice->id)->count();
        $this->assertEquals(1, $payments);
    }

    /**
     * Test webhook updates payload data
     */
    public function test_webhook_updates_payload_data(): void
    {
        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'RECEIVED',
                'value' => 100.00,
                'confirmedDate' => '2024-11-12T10:30:00',
                'creditDate' => '2024-11-13T15:45:00',
            ]
        ];

        $this->postJson('/webhooks/asaas', $payload, [
            'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
        ])->assertStatus(200);

        $this->asaas->refresh();
        $this->assertArrayHasKey('confirmedDate', $this->asaas->payload);
        $this->assertEquals('2024-11-12T10:30:00', $this->asaas->payload['confirmedDate']);
    }

    /**
     * Test webhook is protected without secret
     * (Skip if secret not configured - development mode)
     */
    public function test_webhook_requires_authentication(): void
    {
        if (!config('services.asaas.webhook_secret')) {
            $this->markTestSkipped('ASAAS_WEBHOOK_SECRET not configured');
        }

        $payload = [
            'event' => 'payment_status_changed',
            'payment' => [
                'id' => 'pay_test_123',
                'status' => 'RECEIVED',
            ]
        ];

        // If secret is configured, should reject without it
        $response = $this->postJson('/webhooks/asaas', $payload, [
            // No authentication header
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test webhook processes multiple status changes
     */
    public function test_webhook_processes_status_transitions(): void
    {
        $statuses = ['PENDING', 'CONFIRMED', 'RECEIVED'];

        foreach ($statuses as $status) {
            $payload = [
                'event' => 'payment_status_changed',
                'payment' => [
                    'id' => 'pay_test_123',
                    'status' => $status,
                    'value' => 100.00,
                ]
            ];

            $response = $this->postJson('/webhooks/asaas', $payload, [
                'X-Asaas-Webhook-Secret' => config('services.asaas.webhook_secret'),
            ]);

            $response->assertStatus(200);
            $this->asaas->refresh();
            $this->assertEquals($status, $this->asaas->status);
        }
    }
}

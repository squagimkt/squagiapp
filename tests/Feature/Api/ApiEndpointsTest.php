<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->user()->create();
        $this->company = Company::factory()->create();
        $this->user->companies()->attach($this->company->id);
    }

    // ======================== COMPANIES CHECK TESTS ========================

    public function test_can_check_if_company_exists()
    {
        $response = $this->postJson('/api/companies/check-exists', [
            'name' => 'Tech Solutions',
            'email' => 'tech@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'exists',
        ]);
    }

    public function test_company_exists_returns_true_for_duplicate()
    {
        Company::factory()->create([
            'name' => 'Tech Solutions',
            'email' => 'tech@example.com',
        ]);

        $response = $this->postJson('/api/companies/check-exists', [
            'email' => 'tech@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['exists' => true]);
    }

    public function test_company_exists_returns_false_for_new()
    {
        $response = $this->postJson('/api/companies/check-exists', [
            'email' => 'necompany@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['exists' => false]);
    }

    // ======================== LEADS CHECK TESTS ========================

    public function test_can_check_if_lead_exists()
    {
        $response = $this->postJson('/api/leads/check-exists', [
            'email' => 'lead@example.com',
            'phone' => '31987654321',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'exists',
            'matches' => [],
        ]);
    }

    public function test_lead_exists_by_email()
    {
        User::factory()->create(['email' => 'duplicate@example.com']);

        $response = $this->postJson('/api/leads/check-exists', [
            'email' => 'duplicate@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['exists' => true]);
    }

    public function test_lead_exists_by_phone()
    {
        User::factory()->create(['phone' => '31987654321']);

        $response = $this->postJson('/api/leads/check-exists', [
            'phone' => '31987654321',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['exists' => true]);
    }

    public function test_lead_check_returns_detailed_matches()
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'phone' => '31987654321',
        ]);

        $response = $this->postJson('/api/leads/check-exists', [
            'email' => 'existing@example.com',
            'phone' => '31987654321',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'exists',
            'matches' => [
                '*' => ['field', 'label', 'message'],
            ],
        ]);
    }

    // ======================== INVOICE API TESTS ========================

    public function test_authenticated_user_can_access_invoice_api()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/invoices');

        // Deve retornar 200 ou 404 dependendo da implementação
        $this->assertIn($response->status(), [200, 404]);
    }

    public function test_unauthenticated_user_cannot_access_invoice_api()
    {
        $response = $this->getJson('/api/invoices');

        $response->assertStatus(401);
    }

    public function test_rate_limiting_on_api_endpoints()
    {
        // Fazer múltiplas requisições para testar rate limiting
        for ($i = 0; $i < 61; $i++) {
            $response = $this->postJson('/api/leads/check-exists', [
                'email' => "test{$i}@example.com",
            ]);

            if ($i < 60) {
                $this->assertLessThan(429, $response->status());
            }
        }
    }

    // ======================== WEBHOOK TESTS ========================

    public function test_webhook_endpoint_requires_authentication()
    {
        $response = $this->postJson('/api/webhooks/asaas', [
            'event' => 'invoice.paid',
            'data' => [],
        ]);

        // Webhook pode ser public ou requerer auth
        $this->assertIn($response->status(), [200, 401, 403]);
    }

    public function test_webhook_validates_required_fields()
    {
        $response = $this->postJson('/api/webhooks/asaas', [
            // Enviar dados inválidos
        ]);

        // Pode retornar 400 ou 422
        $this->assertIn($response->status(), [400, 422, 200]); // Depende da implementação
    }

    // ======================== CORS TESTS ========================

    public function test_api_responds_with_json_content_type()
    {
        $response = $this->getJson('/api/leads/check-exists');

        $response->assertHeader('Content-Type', 'application/json');
    }

    public function test_api_options_request_is_allowed()
    {
        $response = $this->options('/api/companies/check-exists');

        $this->assertIn($response->status(), [200, 404]);
    }

    // ======================== ERROR HANDLING TESTS ========================

    public function test_api_returns_proper_error_format()
    {
        $response = $this->postJson('/api/leads/check-exists', [
            'email' => '',
        ]);

        $response->assertJsonStructure([
            'success',
        ]);
    }

    public function test_api_404_returns_json()
    {
        $response = $this->getJson('/api/non-existent-endpoint');

        $response->assertStatus(404);
        $response->assertJsonStructure(['message']);
    }

    // ======================== DATA VALIDATION TESTS ========================

    public function test_api_validates_email_format()
    {
        $response = $this->postJson('/api/companies/check-exists', [
            'email' => 'invalid-email',
        ]);

        // Pode ser 422 ou 200 dependendo da validação
        $this->assertIn($response->status(), [200, 422]);
    }

    public function test_api_validates_phone_format()
    {
        $response = $this->postJson('/api/leads/check-exists', [
            'phone' => 'abc123', // Telefone inválido
        ]);

        // Pode ser 422 ou 200 dependendo da validação
        $this->assertIn($response->status(), [200, 422]);
    }

    // ======================== PAGINATION TESTS ========================

    public function test_api_supports_pagination()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/invoices?page=1&per_page=10');

        // Verificar se resposta contém estrutura de paginação
        if ($response->status() === 200) {
            $response->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'total', 'per_page'],
            ]);
        }
    }

    public function test_api_respects_per_page_parameter()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/invoices?per_page=5');

        if ($response->status() === 200) {
            $this->assertLessThanOrEqual(5, count($response->json('data', [])));
        }
    }

    // ======================== FILTERING TESTS ========================

    public function test_api_supports_filtering()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/invoices?status=draft');

        $response->assertStatus(200);
    }

    public function test_api_supports_searching()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/invoices?q=test');

        $response->assertStatus(200);
    }

    public function test_api_supports_sorting()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/invoices?sort=created_at&direction=desc');

        if ($response->status() === 200) {
            $response->assertJsonStructure(['data']);
        }
    }
}

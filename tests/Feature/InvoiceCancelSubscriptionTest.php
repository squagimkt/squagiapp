<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Company;
use App\Models\User;
use App\Enums\StatusEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceCancelSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create(['role' => 'admin']);
        $this->company = Company::factory()->create();
        
        $this->actingAs($this->user);
    }

    /**
     * Cenário 1: Fatura Filha com Status = Pending
     * Esperado: status muda para canceled + Mestre recebe infinite_recurrence = false
     */
    public function test_cancel_child_invoice_with_pending_status()
    {
        // Criar fatura mestre com recorrência infinita
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PENDING,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'parent_invoice_id' => null,
        ]);

        // Criar fatura filha pendente
        $child = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PENDING,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => false,
            'recurrence_period' => 'mensal', // Adicionar período de recorrência para validação passar
        ]);

        // Debug: verificar se o invoice existe
        $this->assertTrue(Invoice::find($child->id) !== null, "Invoice filha não foi criada corretamente");

        // Cancelar filha - USANDO A INSTANCIA DIRETA (Implicit Binding)
        $response = $this->postJson("/admin/invoices/{$child->id}/cancel-subscription");

        // Se receber 404, debugar
        if ($response->status() === 404) {
            $this->fail("Rota retornou 404. Verifique a rota e o model binding.");
        }

        $response->assertStatus(200)
                 ->assertJson(['success' => true])
                 ->assertJsonFragment(['message' => 'Fatura filha cancelada e assinatura parada com sucesso']);

        // Verificar que a filha foi cancelada
        $this->assertEquals(StatusEnum::INVOICE_CANCELED, $child->fresh()->status);

        // Verificar que a filha também teve recorrência zerada
        $this->assertFalse($child->fresh()->infinite_recurrence);
        $this->assertFalse($child->fresh()->is_recurring);
        $this->assertNull($child->fresh()->recurrence_period);

        // Verificar que a mestre parou de gerar novas
        $this->assertFalse($master->fresh()->infinite_recurrence);
    }

    /**
     * Cenário 2: Fatura Filha com Status ≠ Pending (Status = Paid)
     * Esperado: APENAS infinite_recurrence da mestre = false (fatura filha mantém status)
     */
    public function test_cancel_child_invoice_with_paid_status()
    {
        // Criar fatura mestre com recorrência infinita
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'parent_invoice_id' => null,
        ]);

        // Criar fatura filha paga
        $child = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => false,
            'recurrence_period' => 'mensal', // Adicionar período de recorrência para validação passar
        ]);

        // Cancelar filha
        $response = $this->postJson("/admin/invoices/{$child->id}/cancel-subscription");

        $response->assertStatus(200)
                 ->assertJson(['success' => true])
                 ->assertJsonFragment(['message' => 'Assinatura parada com sucesso. Nenhuma nova fatura será gerada']);

        // Verificar que a filha mantém status de paga
        $this->assertEquals(StatusEnum::INVOICE_PAID, $child->fresh()->status);

        // Verificar que a filha teve recorrência zerada
        $this->assertFalse($child->fresh()->infinite_recurrence);
        $this->assertFalse($child->fresh()->is_recurring);
        $this->assertNull($child->fresh()->recurrence_period);

        // Verificar que a mestre parou de gerar novas
        $this->assertFalse($master->fresh()->infinite_recurrence);
    }

    /**
     * Cenário 3: Fatura Mestre com Status = Pending
     * Esperado: status muda para canceled + infinite_recurrence = false + is_recurring = false + recurrence_period = null
     */
    public function test_cancel_master_invoice_with_pending_status()
    {
        // Criar fatura mestre pendente com recorrência infinita
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PENDING,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'is_recurring' => true,
            'parent_invoice_id' => null,
        ]);

        // Cancelar mestre
        $response = $this->postJson("/admin/invoices/{$master->id}/cancel-subscription");

        $response->assertStatus(200)
                 ->assertJson(['success' => true])
                 ->assertJsonFragment(['message' => 'Assinatura cancelada com sucesso. Nenhuma nova fatura será gerada']);

        $masterFresh = $master->fresh();

        // Verificar que o status mudou para canceled
        $this->assertEquals(StatusEnum::INVOICE_CANCELED, $masterFresh->status);

        // Verificar que infinite_recurrence foi desativado
        $this->assertFalse($masterFresh->infinite_recurrence);

        // Verificar que is_recurring foi desativado
        $this->assertFalse($masterFresh->is_recurring);

        // Verificar que recurrence_period foi zerado
        $this->assertNull($masterFresh->recurrence_period);
    }

    /**
     * Cenário 4: Fatura Mestre com Status ≠ Pending (Status = Paid)
     * Esperado: APENAS infinite_recurrence = false (nada mais é alterado)
     */
    public function test_cancel_master_invoice_with_paid_status()
    {
        // Criar fatura mestre paga com recorrência infinita
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'is_recurring' => true,
            'parent_invoice_id' => null,
        ]);

        // Cancelar mestre
        $response = $this->postJson("/admin/invoices/{$master->id}/cancel-subscription");

        $response->assertStatus(200)
                 ->assertJson(['success' => true])
                 ->assertJsonFragment(['message' => 'Assinatura parada com sucesso. Nenhuma nova fatura será gerada']);

        $masterFresh = $master->fresh();

        // Verificar que o status mantém como PAID
        $this->assertEquals(StatusEnum::INVOICE_PAID, $masterFresh->status);

        // Verificar que infinite_recurrence foi desativado
        $this->assertFalse($masterFresh->infinite_recurrence);

        // Verificar que is_recurring mantém como true (não deve mudar)
        $this->assertTrue($masterFresh->is_recurring);

        // Verificar que recurrence_period mantém valor (não deve mudar)
        $this->assertEquals('mensal', $masterFresh->recurrence_period);
    }

    /**
     * Teste: Tentar cancelar invoice que não é Assinatura
     * Esperado: Erro 422
     */
    public function test_cannot_cancel_non_subscription_invoice()
    {
        // Criar fatura do tipo Avulso
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Avulso',
            'status' => StatusEnum::INVOICE_PENDING,
        ]);

        $response = $this->postJson("/admin/invoices/{$invoice->id}/cancel-subscription");

        $response->assertStatus(422)
                 ->assertJson(['success' => false])
                 ->assertJsonFragment(['message' => 'Apenas assinaturas podem ser canceladas por este método']);
    }

    /**
     * Teste: Tentar cancelar invoice sem recorrência
     * Esperado: Erro 422
     */
    public function test_cannot_cancel_non_recurring_subscription()
    {
        // Criar fatura sem recorrência
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PENDING,
            'infinite_recurrence' => false,
            'recurrence_period' => null,
        ]);

        $response = $this->postJson("/admin/invoices/{$invoice->id}/cancel-subscription");

        $response->assertStatus(422)
                 ->assertJson(['success' => false])
                 ->assertJsonFragment(['message' => 'Esta assinatura não possui configuração de recorrência']);
    }

    /**
     * Teste: Testar com Status = Partial (Cenário extra)
     */
    public function test_cancel_child_invoice_with_partial_status()
    {
        // Criar fatura mestre com recorrência infinita
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PARTIAL,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'parent_invoice_id' => null,
        ]);

        // Criar fatura filha parcial
        $child = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PARTIAL,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => false,
            'recurrence_period' => 'mensal', // Adicionar período de recorrência para validação passar
        ]);

        // Cancelar filha
        $response = $this->postJson("/admin/invoices/{$child->id}/cancel-subscription");

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        // Verificar que a filha mantém status parcial
        $this->assertEquals(StatusEnum::INVOICE_PARTIAL, $child->fresh()->status);

        // Verificar que a filha teve recorrência zerada
        $this->assertFalse($child->fresh()->infinite_recurrence);
        $this->assertFalse($child->fresh()->is_recurring);
        $this->assertNull($child->fresh()->recurrence_period);

        // Verificar que a mestre parou de gerar novas
        $this->assertFalse($master->fresh()->infinite_recurrence);
    }

    /**
     * Cenário 8: Cancelar UMA filha de uma mestre com MÚLTIPLAS filhas
     * Esperado: A filha cancelada + TODAS as irmãs devem ter recorrência limpas
     * 
     * Este teste valida o bug encontrado em produção onde:
     * - Mestre #21 com filhas #22, #23, #24, #25
     * - Ao cancelar #25, as filhas #22, #23, #24 mantinham infinite_recurrence = true
     * - Isso permitiria que elas gerassem novas sub-faturas
     */
    public function test_cancel_child_invoice_cleans_all_siblings()
    {
        // Criar fatura mestre com recorrência infinita
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'parent_invoice_id' => null,
        ]);

        // Criar 4 faturas filhas (simulando o cenário real: 22, 23, 24, 25)
        $child22 = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
        ]);

        $child23 = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
        ]);

        $child24 = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
        ]);

        // A filha sendo cancelada
        $child25 = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PENDING,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
        ]);

        // Cancelar a filha #25
        $response = $this->postJson("/admin/invoices/{$child25->id}/cancel-subscription");

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        // ✅ Verificar que a filha 25 foi cancelada
        $this->assertEquals(StatusEnum::INVOICE_CANCELED, $child25->fresh()->status);
        $this->assertFalse($child25->fresh()->infinite_recurrence);
        $this->assertNull($child25->fresh()->recurrence_period);

        // ✅ CRÍTICO: Verificar que TODAS as filhas irmãs também tiveram recorrência limpas
        $this->assertFalse($child22->fresh()->infinite_recurrence, 'Filha 22 deve ter infinite_recurrence = false');
        $this->assertNull($child22->fresh()->recurrence_period, 'Filha 22 deve ter recurrence_period = null');
        $this->assertFalse($child22->fresh()->is_recurring, 'Filha 22 deve ter is_recurring = false');

        $this->assertFalse($child23->fresh()->infinite_recurrence, 'Filha 23 deve ter infinite_recurrence = false');
        $this->assertNull($child23->fresh()->recurrence_period, 'Filha 23 deve ter recurrence_period = null');
        $this->assertFalse($child23->fresh()->is_recurring, 'Filha 23 deve ter is_recurring = false');

        $this->assertFalse($child24->fresh()->infinite_recurrence, 'Filha 24 deve ter infinite_recurrence = false');
        $this->assertNull($child24->fresh()->recurrence_period, 'Filha 24 deve ter recurrence_period = null');
        $this->assertFalse($child24->fresh()->is_recurring, 'Filha 24 deve ter is_recurring = false');

        // ✅ Verificar que a mestre parou de gerar novas
        $this->assertFalse($master->fresh()->infinite_recurrence);
    }

    /**
     * Cenário 9: Cancelar mestre deve atualizar total_cycles com quantidade de filhas geradas
     * Esperado: total_cycles = quantidade de filhas já criadas
     */
    public function test_cancel_master_invoice_updates_total_cycles()
    {
        // Criar fatura mestre com recorrência infinita
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'total_cycles' => null,  // Inicialmente null porque é infinita
            'parent_invoice_id' => null,
        ]);

        // Criar 5 faturas filhas (simulando 5 ciclos gerados)
        for ($i = 1; $i <= 5; $i++) {
            Invoice::factory()->create([
                'company_id' => $this->company->id,
                'type' => 'Assinatura',
                'status' => StatusEnum::INVOICE_PAID,
                'parent_invoice_id' => $master->id,
                'infinite_recurrence' => true,
                'recurrence_period' => 'mensal',
                'cycle_number' => $i,
            ]);
        }

        // Cancelar a mestre
        $response = $this->postJson("/admin/invoices/{$master->id}/cancel-subscription");

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        // ✅ Verificar que total_cycles foi atualizado para 6 (5 filhas + 1 mestre)
        $this->assertEquals(6, $master->fresh()->total_cycles, 'total_cycles deve ser igual ao número de filhas + 1 mestre');

        // ✅ Verificar que infinite_recurrence foi desativado
        $this->assertFalse($master->fresh()->infinite_recurrence);

        // ✅ Verificar que o status foi preservado (PAID)
        $this->assertEquals(StatusEnum::INVOICE_PAID, $master->fresh()->status);
    }

    /**
     * Cenário 10: Cancelar filha de mestre com múltiplas filhas também deve atualizar total_cycles
     * Esperado: total_cycles = quantidade de filhas já criadas (incluindo a sendo cancelada)
     */
    public function test_cancel_child_invoice_updates_master_total_cycles()
    {
        // Criar fatura mestre com recorrência infinita
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'total_cycles' => null,
            'parent_invoice_id' => null,
        ]);

        // Criar 3 faturas filhas
        for ($i = 1; $i <= 3; $i++) {
            Invoice::factory()->create([
                'company_id' => $this->company->id,
                'type' => 'Assinatura',
                'status' => StatusEnum::INVOICE_PAID,
                'parent_invoice_id' => $master->id,
                'infinite_recurrence' => true,
                'recurrence_period' => 'mensal',
                'cycle_number' => $i,
            ]);
        }

        // Pegar uma filha para cancelar
        $childToCancel = $master->childInvoices()->first();

        // Cancelar a filha
        $response = $this->postJson("/admin/invoices/{$childToCancel->id}/cancel-subscription");

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        // ✅ Verificar que a mestre teve total_cycles atualizado para 4 (3 filhas + 1 mestre)
        $this->assertEquals(4, $master->fresh()->total_cycles, 'total_cycles mestre deve ser igual ao número de filhas + 1 mestre');

        // ✅ Verificar que infinite_recurrence da mestre foi desativado
        $this->assertFalse($master->fresh()->infinite_recurrence);
    }

    /**
     * Cenário 11: Validar que a lógica de cancelamento é confiável
     * Após cancelamento, as faturas podem ser identificadas como canceladas através de:
     * - Filhas: is_recurring = false
     * - Mestre: total_cycles !== null
     */
    public function test_cancelled_subscription_can_be_identified()
    {
        // Criar fatura mestre com 2 filhas
        $master = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'total_cycles' => null,  // Ainda não definido
            'parent_invoice_id' => null,
        ]);

        $child1 = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => true,
            'is_recurring' => true,  // Ainda está recorrendo
            'recurrence_period' => 'mensal',
        ]);

        $child2 = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'type' => 'Assinatura',
            'status' => StatusEnum::INVOICE_PAID,
            'parent_invoice_id' => $master->id,
            'infinite_recurrence' => true,
            'is_recurring' => true,  // Ainda está recorrendo
            'recurrence_period' => 'mensal',
        ]);

        // Antes do cancelamento: nada deve ser identificado como cancelado
        $this->assertNull($master->total_cycles, 'Mestre antes de cancelar não deve ter total_cycles definido');
        $this->assertTrue($child1->is_recurring, 'Filha 1 antes de cancelar deve ter is_recurring = true');
        $this->assertTrue($child2->is_recurring, 'Filha 2 antes de cancelar deve ter is_recurring = true');

        // Cancelar a filha 1
        $this->postJson("/admin/invoices/{$child1->id}/cancel-subscription")
             ->assertStatus(200)
             ->assertJson(['success' => true]);

        // Depois do cancelamento:
        // ✅ Filha 1: is_recurring deve ser false (método confiável de identificar cancelamento)
        $this->assertFalse($child1->fresh()->is_recurring, 'Filha 1 deve ter is_recurring = false após cancelamento');

        // ✅ Mestre: total_cycles deve ser definido (3 filhas + 1 mestre = 4)
        $this->assertEquals(3, $master->fresh()->total_cycles, 'Mestre deve ter total_cycles = 3 após cancelar filha');

        // ✅ Filha 2 (irmã): também deve ter is_recurring = false (cascata)
        $this->assertFalse($child2->fresh()->is_recurring, 'Filha 2 deve ter is_recurring = false (cascata)');

        // ✅ Mestre: infinite_recurrence deve ser false (parou de gerar)
        $this->assertFalse($master->fresh()->infinite_recurrence, 'Mestre deve ter infinite_recurrence = false');
    }
}

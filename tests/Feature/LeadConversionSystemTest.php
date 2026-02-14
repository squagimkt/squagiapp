<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Lead;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\LeadStage;
use App\Models\Reminder;
use App\Models\Estimate;
use App\Services\LeadConversionService;

/**
 * Test the Lead Conversion System
 * 
 * This test suite validates all aspects of the automatic lead conversion
 * blocking system, including conversion detection, automatic actions,
 * and permission blocking.
 */
class LeadConversionSystemTest extends TestCase
{
    protected LeadConversionService $conversionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conversionService = app(LeadConversionService::class);
    }

    /** @test */
    public function lead_without_company_is_not_converted()
    {
        $lead = Lead::factory()->create([
            'company_id' => null,
        ]);

        $this->assertFalse($lead->isConverted());
        $this->assertFalse($this->conversionService->isConvertedLead($lead));
    }

    /** @test */
    public function lead_with_company_but_no_paid_invoice_is_not_converted()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        // Create invoice but with pending status
        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'pending',
        ]);

        $this->assertFalse($lead->isConverted());
        $this->assertFalse($this->conversionService->isConvertedLead($lead));
    }

    /** @test */
    public function lead_with_company_and_paid_invoice_is_converted()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        // Create paid invoice
        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        $this->assertTrue($lead->isConverted());
        $this->assertTrue($this->conversionService->isConvertedLead($lead));
    }

    /** @test */
    public function converted_stage_is_created_automatically()
    {
        $stage = $this->conversionService->getConvertedStage();

        $this->assertNotNull($stage->id);
        $this->assertEquals('Convertido', $stage->name);
        $this->assertEquals(999, $stage->position);
    }

    /** @test */
    public function conversion_event_is_dispatched()
    {
        $this->expectsEvents(\App\Events\LeadConverted::class);

        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        $this->conversionService->convertLead($lead);

        $lead->refresh();
        $this->assertEquals('Convertido', $lead->stage->name);
    }

    /** @test */
    public function pending_reminders_are_deleted_on_conversion()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        // Create pending reminders
        $pendingReminder1 = Reminder::factory()->create([
            'lead_id' => $lead->id,
            'sent' => false,
        ]);
        $pendingReminder2 = Reminder::factory()->create([
            'lead_id' => $lead->id,
            'sent' => false,
        ]);

        // Create sent reminder (should NOT be deleted)
        $sentReminder = Reminder::factory()->create([
            'lead_id' => $lead->id,
            'sent' => true,
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        // Convert
        $this->conversionService->convertLead($lead);

        // Pending reminders should be deleted
        $this->assertDatabaseMissing('reminders', ['id' => $pendingReminder1->id]);
        $this->assertDatabaseMissing('reminders', ['id' => $pendingReminder2->id]);

        // Sent reminder should exist
        $this->assertDatabaseHas('reminders', ['id' => $sentReminder->id]);
    }

    /** @test */
    public function open_estimates_are_canceled_on_conversion()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        // Create open estimates
        $estimate1 = Estimate::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'pending',
        ]);
        $estimate2 = Estimate::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'draft',
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        // Convert
        $this->conversionService->convertLead($lead);

        // Check estimates are canceled
        $this->assertDatabaseHas('estimates', [
            'id' => $estimate1->id,
            'status' => 'canceled',
        ]);
        $this->assertDatabaseHas('estimates', [
            'id' => $estimate2->id,
            'status' => 'canceled',
        ]);
    }

    /** @test */
    public function open_invoices_are_canceled_on_conversion()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        // Create open invoices
        $invoice1 = Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'pending',
        ]);
        $invoice2 = Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'partial',
        ]);

        // Create the paid invoice that makes lead convertible
        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        // Convert
        $this->conversionService->convertLead($lead);

        // Check invoices are canceled
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice1->id,
            'status' => 'canceled',
        ]);
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice2->id,
            'status' => 'canceled',
        ]);
    }

    /** @test */
    public function converted_lead_cannot_be_updated()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        $this->conversionService->convertLead($lead);
        $lead->refresh();

        // Try to update
        $response = $this->patch(
            route('admin.leads.update', $lead),
            ['first_name' => 'NewName']
        );

        $response->assertStatus(403);
    }

    /** @test */
    public function converted_lead_cannot_be_deleted()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        $this->conversionService->convertLead($lead);
        $lead->refresh();

        // Try to delete
        $response = $this->delete(route('admin.leads.destroy', $lead));

        $response->assertStatus(403);
        $this->assertDatabaseHas('leads', ['id' => $lead->id]);
    }

    /** @test */
    public function converted_lead_cannot_be_moved()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        $this->conversionService->convertLead($lead);
        $lead->refresh();

        $newStage = LeadStage::factory()->create();

        // Try to move
        $response = $this->post(
            route('admin.leads.move', $lead),
            ['stage_id' => $newStage->id],
            ['Accept' => 'application/json']
        );

        $response->assertStatus(403);
    }

    /** @test */
    public function unconverted_lead_cannot_be_moved_to_converted_stage()
    {
        $lead = Lead::factory()->create([
            'company_id' => null, // No company - not convertible
        ]);

        $convertedStage = $this->conversionService->getConvertedStage();

        // Try to move to "Convertido" stage
        $response = $this->post(
            route('admin.leads.move', $lead),
            ['stage_id' => $convertedStage->id],
            ['Accept' => 'application/json']
        );

        $response->assertStatus(403);
        $response->assertJsonFragment([
            'error' => 'Apenas leads convertidos podem entrar na etapa "Convertido"'
        ]);
    }

    /** @test */
    public function converted_stage_is_registered_in_activity_log()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        // Convert
        $this->conversionService->convertLead($lead);

        // Check activity log
        $this->assertDatabaseHas('activity_logs', [
            'lead_id' => $lead->id,
            'action' => 'status_changed',
            'category' => 'lead',
            'description' => 'Lead convertido em cliente',
        ]);
    }

    /** @test */
    public function pending_reminders_deletion_is_logged()
    {
        $company = Company::factory()->create();
        $lead = Lead::factory()->create([
            'company_id' => $company->id,
        ]);

        $reminder = Reminder::factory()->create([
            'lead_id' => $lead->id,
            'sent' => false,
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        // Convert
        $this->conversionService->convertLead($lead);

        // Check activity log for reminder deletion
        $this->assertDatabaseHas('activity_logs', [
            'lead_id' => $lead->id,
            'model_type' => \App\Models\Reminder::class,
            'action' => 'deleted',
            'category' => 'reminder',
        ]);
    }
}

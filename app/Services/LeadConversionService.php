<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadStage;
use App\Events\LeadConverted;
use Illuminate\Support\Facades\DB;

class LeadConversionService
{
    /**
     * Check if a lead is converted
     * A lead is considered CONVERTED if the 'converted' flag is true
     * This flag is set by the system when:
     * - lead has company_id filled
     * - lead has at least one invoice with 'paid' status
     */
    public function isConvertedLead(Lead $lead): bool
    {
        return (bool) $lead->converted;
    }

    /**
     * Check if a lead meets the criteria to be converted
     * Used to validate if conversion should be performed
     */
    public function meetsConversionCriteria(Lead $lead): bool
    {
        // Must not already be converted
        if ($lead->converted) {
            return false;
        }

        // Must have company_id
        if (!$lead->company_id) {
            return false;
        }

        // Check if there's at least one paid invoice
        $paidInvoiceCount = $lead->invoices()
            ->where('status', 'paid')
            ->count();

        return $paidInvoiceCount > 0;
    }

    /**
     * Get the "Cliente" stage
     */
    public function getConvertedStage(): LeadStage
    {
        return LeadStage::where('name', 'Cliente')->firstOrFail();
    }

    /**
     * Convert a lead to customer
     * This is the main entry point for converting a lead
     */
    public function convertLead(Lead $lead): bool
    {
        // Verify lead meets conversion criteria
        if (!$this->meetsConversionCriteria($lead)) {
            return false;
        }

        // Start a database transaction to ensure all operations succeed
        DB::beginTransaction();

        try {
            // 1. Mark lead as converted
            $lead->update([
                'converted' => true,
                'stage_id' => $this->getConvertedStage()->id,
            ]);

            // 2. Trigger the LeadConverted event
            // This will trigger all the automatic actions via the listener
            LeadConverted::dispatch($lead);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get pending reminders for this lead (not sent yet)
     */
    public function getPendingReminders(Lead $lead)
    {
        return $lead->reminders()
            ->where('sent', false)
            ->get();
    }

    /**
     * Get sent reminders for this lead (should be kept)
     */
    public function getSentReminders(Lead $lead)
    {
        return $lead->reminders()
            ->where('sent', true)
            ->get();
    }

    /**
     * Get open estimates for this lead
     * Exclude estimates that are children (have parent_invoice_id)
     * to prevent canceling estimates that already have company_id
     */
    public function getOpenEstimates(Lead $lead)
    {
        return $lead->estimates()
            ->whereIn('status', ['pending', 'draft'])
            ->whereNull('parent_invoice_id')
            ->get();
    }

    /**
     * Get open invoices for this lead
     * Exclude invoices that are children (have parent_invoice_id)
     * to prevent canceling child invoices that already have company_id
     * Child invoices are part of recurring (Assinatura/Parcelamento) flows
     */
    public function getOpenInvoices(Lead $lead)
    {
        return $lead->invoices()
            ->whereIn('status', ['pending', 'partial'])
            ->whereNull('parent_invoice_id')
            ->get();
    }
}

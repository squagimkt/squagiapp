<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Models\Company;
use App\Models\Invoice;
use App\Enums\StatusEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeadConversionService
{
    /**
     * Accept estimate and create popup data for lead to fill user+company info
     */
    public function initiateAcceptance($estimate)
    {
        return [
            'estimate_id' => $estimate->id,
            'estimate_hash' => $estimate->hash,
            'estimate_total' => $estimate->total,
            'estimate_company_name' => $estimate->company?->name,
        ];
    }

    /**
     * Save lead data when accepting estimate with user+company info
     * 
     * @throws \Exception if data already exists
     */
    public function acceptEstimateWithData($estimate, $leadData, $userData, $companyData)
    {
        return DB::transaction(function () use ($estimate, $leadData, $userData, $companyData) {
            // Check if user email already exists
            $existingUser = User::where('email', $userData['email'])->first();
            if ($existingUser && !$existingUser->lead_id) {
                throw new \Exception('Este email já está registrado como usuário. Entre em contato com o suporte.');
            }

            // Check if company document already exists
            $existingCompany = Company::where('document', $companyData['document'])->first();
            if ($existingCompany && !$existingCompany->lead_id) {
                throw new \Exception('Este CNPJ/CPF já está registrado como empresa. Entre em contato com o suporte.');
            }

            // Create or update user
            $user = User::where('email', $userData['email'])->first();
            if (!$user) {
                $user = User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'phone' => $userData['phone'] ?? null,
                    'password' => bcrypt(str()->random(16)), // Temporary password
                    'email_verified_at' => now(),
                ]);
            } else {
                $user->update([
                    'name' => $userData['name'],
                    'phone' => $userData['phone'] ?? null,
                ]);
            }

            // Create or update company
            $company = Company::where('document', $companyData['document'])->first();
            if (!$company) {
                $company = Company::create([
                    'name' => $companyData['name'],
                    'document' => $companyData['document'],
                    'email' => $companyData['email'] ?? null,
                    'phone' => $companyData['phone'] ?? null,
                    'address' => $companyData['address'] ?? null,
                    'city' => $companyData['city'] ?? null,
                    'state' => $companyData['state'] ?? null,
                    'lead_id' => null, // Will be set after
                ]);
            } else {
                $company->update([
                    'name' => $companyData['name'],
                    'email' => $companyData['email'] ?? null,
                    'phone' => $companyData['phone'] ?? null,
                    'address' => $companyData['address'] ?? null,
                    'city' => $companyData['city'] ?? null,
                    'state' => $companyData['state'] ?? null,
                ]);
            }

            // Update lead with user, company, and acceptance data
            $estimate->lead->update([
                'user_id' => $user->id,
                'company_id' => $company->id,
                'full_data_filled' => true,
                'accepted_at' => now(),
                'first_name' => $userData['name'] ?? $estimate->lead->first_name,
                'email' => $userData['email'] ?? $estimate->lead->email,
            ]);

            // Convert estimate to invoice
            $invoice = $this->createInvoiceFromEstimate($estimate, $company);

            return [
                'success' => true,
                'invoice_id' => $invoice->id,
                'invoice_hash' => $invoice->hash,
                'lead_id' => $estimate->lead->id,
            ];
        });
    }

    /**
     * Create invoice from estimate
     */
    private function createInvoiceFromEstimate($estimate, $company)
    {
        $invoice = Invoice::create([
            'type' => $estimate->type,
            'company_id' => $company->id,
            'user_company_id' => $estimate->user_company_id,
            'hash' => bin2hex(random_bytes(12)),
            'date' => $estimate->date,
            'duedate' => $estimate->duedate,
            'subtotal' => $estimate->subtotal,
            'total_tax' => $estimate->total_tax,
            'discount' => $estimate->discount,
            'discount_type' => $estimate->discount_type,
            'discount_value' => $estimate->discount_value,
            'total' => $estimate->total,
            'value' => $estimate->value ?? 0,
            'status' => StatusEnum::INVOICE_PENDING,
            'clientnote' => $estimate->client_note,
            'adminnote' => $estimate->admin_note,
            'coupon_id' => $estimate->coupon_id,
            'collaborator_id' => $estimate->collaborator_id,
            'lead_id' => $estimate->lead_id,
            'is_recurring' => $estimate->is_recurring,
            'recurrence_period' => $estimate->recurrence_period,
            'infinite_recurrence' => $estimate->infinite_recurrence,
            'total_cycles' => $estimate->total_cycles,
        ]);

        // Copy items
        if ($estimate->estimateItems && count($estimate->estimateItems) > 0) {
            foreach ($estimate->estimateItems as $item) {
                \App\Models\InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'name' => $item->name ?: ($item->description ?: 'Item'),
                    'description' => $item->description ?? null,
                    'unit' => $item->unit ?? 1,
                    'value' => $item->value ?? 0,
                    'tax_id' => $item->tax_id ? [$item->tax_id] : null,
                    'item_order' => $item->item_order ?? 0,
                ]);
            }
        }

        // Link invoice to estimate
        $estimate->update(['invoice_id' => $invoice->id]);

        return $invoice;
    }

    /**
     * Convert lead to customer on first payment
     */
    public function convertLeadToCustomer($lead, $invoice)
    {
        if ($lead->converted_to_customer) {
            return; // Already converted
        }

        try {
            DB::transaction(function () use ($lead, $invoice) {
                // Update invoice to point to company and user
                $invoice->update([
                    'company_id' => $lead->company_id,
                ]);

                // Update all estimates to point to the company
                $lead->estimates()->update([
                    'company_id' => $lead->company_id,
                ]);

                // Mark lead as converted
                $lead->update([
                    'converted_to_customer' => true,
                ]);

                // Log the conversion
                Log::info('Lead converted to customer', [
                    'lead_id' => $lead->id,
                    'user_id' => $lead->user_id,
                    'company_id' => $lead->company_id,
                    'invoice_id' => $invoice->id,
                ]);
            });
        } catch (\Exception $e) {
            Log::error('Lead conversion failed', [
                'lead_id' => $lead->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}

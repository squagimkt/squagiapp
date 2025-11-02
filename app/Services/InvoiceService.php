<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Calculate totals for an invoice given an items array.
     * Items: [ ['name'=>..., 'qty'=>int, 'unit_value'=>float, 'tax_id'=>int|null, 'tax2_id'=>int|null], ... ]
     * Returns array with subtotal, total_tax, total, coupon_discount
     */
    public function calculateTotals(array $items): array
    {
        $subtotal = 0.0;
        $totalTax = 0.0;

        foreach ($items as $it) {
            $qty = isset($it['qty']) ? (float)$it['qty'] : 1.0;
            $unit = isset($it['unit_value']) ? (float)$it['unit_value'] : 0.0;
            $line = $qty * $unit;
            $subtotal += $line;

            // For now tax fields are numeric percent values (nullable). If tax id provided, this should be resolved to value by caller; we'll accept numeric percentage in tax_id/tax2_id
            if (!empty($it['tax'])) {
                $totalTax += ($line * ((float)$it['tax'] / 100.0));
            }
            if (!empty($it['tax2'])) {
                $totalTax += ($line * ((float)$it['tax2'] / 100.0));
            }
        }

        $total = $subtotal + $totalTax;

        return [
            'subtotal' => round($subtotal, 2),
            'total_tax' => round($totalTax, 2),
            'coupon_discount' => 0.0,
            'total' => round($total, 2),
        ];
    }

    /**
     * Persist items and update invoice totals inside a transaction.
     */
    public function persistItemsAndTotals(Invoice $invoice, array $items)
    {
        return DB::transaction(function () use ($invoice, $items) {
            // Lock invoice for update
            $invoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();

            // Delete existing items and recreate (simple approach)
            $invoice->items()->delete();

            $prepared = [];
            foreach ($items as $order => $it) {
                $prepared[] = new InvoiceItem([
                    'name' => $it['name'] ?? '',
                    'description' => $it['description'] ?? null,
                    'unit' => $it['unit'] ?? null,
                    'qty' => isset($it['qty']) ? (float)$it['qty'] : 1.0,
                    'unit_value' => isset($it['unit_value']) ? (float)$it['unit_value'] : 0.0,
                    'tax' => $it['tax'] ?? null,
                    'tax2' => $it['tax2'] ?? null,
                    'item_order' => $order,
                ]);
            }

            if (!empty($prepared)) {
                $invoice->items()->saveMany($prepared);
            }

            // compute totals using calculateTotals (we expect tax/tax2 values on items)
            $itemsArray = array_map(function ($it) {
                return [
                    'qty' => $it['qty'] ?? 1.0,
                    'unit_value' => $it['unit_value'] ?? 0.0,
                    'tax' => $it['tax'] ?? null,
                    'tax2' => $it['tax2'] ?? null,
                ];
            }, $items);

            $totals = $this->calculateTotals($itemsArray);

            $invoice->subtotal = $totals['subtotal'];
            $invoice->total_tax = $totals['total_tax'];
            $invoice->coupon_discount = $totals['coupon_discount'];
            $invoice->total = $totals['total'];
            $invoice->value = $totals['total'];
            $invoice->save();

            return $invoice;
        });
    }

    /**
     * Record a payment safely with idempotency check on transactionid
     */
    public function recordPayment(Invoice $invoice, array $data): InvoicePayment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();

            if (!empty($data['transactionid'])) {
                $exists = InvoicePayment::where('transactionid', $data['transactionid'])->exists();
                if ($exists) {
                    // return existing payment
                    return InvoicePayment::where('transactionid', $data['transactionid'])->first();
                }
            }

            $payment = new InvoicePayment([
                'invoice_id' => $invoice->id,
                'payer_company_id' => $data['payer_company_id'] ?? null,
                'payer_user_id' => $data['payer_user_id'] ?? null,
                'value' => $data['value'],
                'paymentmode' => $data['paymentmode'] ?? null,
                'paymentmethod' => $data['paymentmethod'] ?? null,
                'date' => $data['date'] ?? now(),
                'daterecorded' => now(),
                'transactionid' => $data['transactionid'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            $payment->save();

            // Update invoice value paid and status
            $paid = $invoice->payments()->sum('value');
            $remaining = $invoice->total - $paid;

            if ($remaining <= 0) {
                $invoice->status = 'Pago';
                $invoice->date_payment = now();
            }

            $invoice->save();

            return $payment;
        });
    }
}

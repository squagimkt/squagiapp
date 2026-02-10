<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Estimate;

echo "=== RESETANDO INVOICE_ID DOS ORÇAMENTOS ===\n";
Estimate::whereIn('id', [3, 4])->update(['invoice_id' => null]);

echo "✓ Orçamentos 3 e 4 limpos\n";

echo "\n=== TESTANDO GERAÇÃO VIA CONTROLLER (SIMULADO) ===\n";

// Simular o que o controller faz
$est3 = Estimate::find(3);
$est4 = Estimate::find(4);

foreach ([$est3, $est4] as $estimate) {
    echo "\n--- Gerando fatura para Orçamento {$estimate->id} ({$estimate->type}) ---\n";
    
    try {
        $invoice = \App\Models\Invoice::create([
            'type' => $estimate->type,
            'company_id' => $estimate->company_id ?? null,
            'user_company_id' => $estimate->user_company_id,
            'hash' => bin2hex(random_bytes(12)),
            'date' => $estimate->date ?? now()->toDateString(),
            'duedate' => $estimate->duedate ?? now()->addDays(7)->toDateString(),
            'subtotal' => $estimate->subtotal,
            'total_tax' => $estimate->total_tax,
            'discount' => $estimate->discount,
            'discount_type' => $estimate->discount_type,
            'discount_value' => $estimate->discount_value,
            'total' => $estimate->total,
            'value' => $estimate->value ?? 0,
            'status' => 'Pendente',
            'clientnote' => $estimate->client_note,
            'adminnote' => $estimate->admin_note,
            'coupon_id' => $estimate->coupon_id,
            'collaborator_id' => $estimate->collaborator_id,
            'lead_id' => $estimate->lead_id,
            'addedfrom' => auth()->id() ?? null,
            'is_recurring' => $estimate->is_recurring,
            'recurrence_period' => $estimate->recurrence_period,
            'infinite_recurrence' => $estimate->infinite_recurrence,
            'total_cycles' => $estimate->total_cycles,
            'cycle_number' => ($estimate->is_recurring && $estimate->recurrence_period && $estimate->recurrence_period !== 'none') ? 1 : null,
        ]);

        echo "✓ Fatura {$invoice->id} criada\n";

        // Copiar items
        if ($estimate->estimateItems()->count() > 0) {
            foreach ($estimate->estimateItems as $item) {
                \App\Models\InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'name' => $item->name ?: ($item->description ?: 'Item'),
                    'description' => $item->description,
                    'unit' => $item->unit ?? 1,
                    'value' => $item->value ?? 0,
                    'tax_id' => $item->tax_id ? [$item->tax_id] : null,
                    'item_order' => $item->item_order ?? 0,
                ]);
            }
            echo "✓ {$estimate->estimateItems()->count()} items copiados\n";
        }

        $estimate->invoice_id = $invoice->id;
        $estimate->save();
        echo "✓ Orçamento vinculado\n";

        // Gerar faturas recorrentes
        if ($invoice->is_recurring && $invoice->recurrence_period && $invoice->recurrence_period !== 'none') {
            $service = new \App\Services\InvoiceService();
            $service->generateRecurringInvoices($invoice);
            
            $childCount = $invoice->childInvoices()->count();
            echo "✓ {$childCount} faturas filhas geradas\n";
        }

        echo "✅ SUCESSO!\n";
    } catch (\Throwable $e) {
        echo "❌ ERRO: {$e->getMessage()}\n";
    }
}

echo "\n=== RESULTADO FINAL ===\n";
$est3->refresh();
$est4->refresh();

echo "\nOrçamento 3:\n";
echo "  Invoice ID: {$est3->invoice_id}\n";
if ($est3->invoice_id) {
    $inv = \App\Models\Invoice::find($est3->invoice_id);
    echo "  Fatura {$inv->id}: {$inv->type}, Ciclo {$inv->cycle_number}\n";
    $children = $inv->childInvoices()->get();
    foreach ($children as $child) {
        echo "    └─ Fatura {$child->id}: Ciclo {$child->cycle_number}\n";
    }
}

echo "\nOrçamento 4:\n";
echo "  Invoice ID: {$est4->invoice_id}\n";
if ($est4->invoice_id) {
    $inv = \App\Models\Invoice::find($est4->invoice_id);
    echo "  Fatura {$inv->id}: {$inv->type}, Ciclo {$inv->cycle_number}\n";
}

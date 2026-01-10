<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Estimate;
use App\Models\Invoice;
use App\Enums\StatusEnum;
use Illuminate\Support\Facades\DB;

$estimate = Estimate::find(3);

echo "=== TENTANDO GERAR FATURA DO ORÇAMENTO 3 ===\n";
echo "ID: {$estimate->id}\n";
echo "Tem invoice_id? " . ($estimate->invoice_id ? "SIM ({$estimate->invoice_id})" : "NÃO") . "\n";

try {
    if ($estimate->invoice_id) {
        echo "⚠️  Orçamento já tem fatura vinculada! Redirecionando para ela.\n";
        exit(1);
    }

    if (!$estimate->company_id && !$estimate->lead_id) {
        echo "❌ ERRO: Não foi possível identificar o cliente ou lead\n";
        exit(1);
    }

    echo "\n✓ Validações passaram. Criando fatura...\n";

    $invoice = Invoice::create([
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
        'status' => StatusEnum::INVOICE_PENDING,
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

    echo "✓ Fatura criada com ID: {$invoice->id}\n";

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

    echo "✓ Orçamento vinculado à fatura\n";

    // Gerar faturas recorrentes
    if ($invoice->is_recurring && $invoice->recurrence_period && $invoice->recurrence_period !== 'none') {
        $service = new \App\Services\InvoiceService();
        $service->generateRecurringInvoices($invoice);
        echo "✓ Faturas recorrentes geradas\n";
    }

    echo "\n✅ SUCESSO! Fatura gerada com ID: {$invoice->id}\n";
} catch (\Throwable $e) {
    echo "❌ ERRO: {$e->getMessage()}\n";
    echo "Stack: {$e->getFile()}:{$e->getLine()}\n";
}

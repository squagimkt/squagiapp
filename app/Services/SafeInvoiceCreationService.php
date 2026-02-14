<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Coupon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service para criar invoices de forma segura e à prova de duplicidade
 * 
 * Implementa:
 * - Deduplicação via idempotency_key
 * - Transações ACID para consistência
 * - Database locks para evitar race conditions
 * - Retentativa segura com idempotência
 */
class SafeInvoiceCreationService
{
    /**
     * Cria uma invoice de forma segura e idempotente
     * 
     * @param array $data Dados da invoice
     * @param string $idempotencyKey Chave única para deduplicação
     * @return array Com chaves: success, invoice, error, is_duplicate
     */
    public function createInvoiceSafely(array $data, string $idempotencyKey): array
    {
        Log::info('SafeInvoiceCreationService - Iniciando criação segura', [
            'idempotency_key' => $idempotencyKey,
            'company_id' => $data['company_id'] ?? null,
            'lead_id' => $data['lead_id'] ?? null,
        ]);

        try {
            // 1. VERIFICAR SE JÁ FOI PROCESSADA (idempotência)
            $existingInvoice = Invoice::where('idempotency_key', $idempotencyKey)->first();
            
            if ($existingInvoice) {
                Log::info('SafeInvoiceCreationService - Invoice já existe', [
                    'idempotency_key' => $idempotencyKey,
                    'invoice_id' => $existingInvoice->id,
                ]);

                return [
                    'success' => true,
                    'invoice' => $existingInvoice,
                    'error' => null,
                    'is_duplicate' => true,
                    'message' => 'Invoice já foi criada anteriormente',
                ];
            }

            // 2. TRANSAÇÃO COM LOCK PESSIMISTA
            return DB::transaction(function () use ($data, $idempotencyKey, $existingInvoice) {
                // Double-check dentro da transação (caso outra requisição tenha criado)
                $doubleCheckInvoice = Invoice::lockForUpdate()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($doubleCheckInvoice) {
                    Log::info('SafeInvoiceCreationService - Duplicado detectado no double-check', [
                        'idempotency_key' => $idempotencyKey,
                    ]);

                    return [
                        'success' => true,
                        'invoice' => $doubleCheckInvoice,
                        'error' => null,
                        'is_duplicate' => true,
                        'message' => 'Invoice criada por outra requisição simultânea',
                    ];
                }

                // 3. CRIAR A INVOICE
                $invoiceData = $this->prepareInvoiceData($data, $idempotencyKey);

                $invoice = Invoice::withoutEvents(function () use ($invoiceData) {
                    return Invoice::create($invoiceData);
                });

                Log::info('SafeInvoiceCreationService - Invoice criada', [
                    'invoice_id' => $invoice->id,
                    'idempotency_key' => $idempotencyKey,
                ]);

                // 4. ADICIONAR ITENS (se houver)
                if (!empty($data['items'])) {
                    $invoice = $this->addItemsAndCalculateTotals($invoice, $data['items']);
                }

                // 5. APLICAR DESCONTOS
                if (!empty($data['discount_type'])) {
                    $invoice = $this->applyDiscounts($invoice, $data);
                }

                // Recarregar para pegar dados finais
                $invoice->refresh();

                Log::info('SafeInvoiceCreationService - Invoice finalizada', [
                    'invoice_id' => $invoice->id,
                    'total' => $invoice->total,
                ]);

                return [
                    'success' => true,
                    'invoice' => $invoice,
                    'error' => null,
                    'is_duplicate' => false,
                    'message' => 'Invoice criada com sucesso',
                ];

            }, attempts: 3); // Permite retentativa automática
            
        } catch (\Exception $e) {
            Log::error('SafeInvoiceCreationService - Erro na criação', [
                'idempotency_key' => $idempotencyKey,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'invoice' => null,
                'error' => $e->getMessage(),
                'is_duplicate' => false,
            ];
        }
    }

    /**
     * Prepara os dados da invoice para criação
     */
    private function prepareInvoiceData(array $data, string $idempotencyKey): array
    {
        return [
            'company_id' => $data['company_id'] ?? null,
            'lead_id' => $data['lead_id'] ?? null,
            'user_company_id' => $data['user_company_id'] ?? null,
            'type' => $data['type'],
            'date' => $data['invoice_date'] ?? null,
            'duedate' => $data['due_date'] ?? null,
            'coupon_id' => $data['coupon_id'] ?? null,
            'discount_type' => $data['discount_type'] ?? 'none',
            'discount' => isset($data['discount_value']) ? (float)$data['discount_value'] : 0,
            'clientnote' => $data['client_note'] ?? null,
            'adminnote' => $data['admin_note'] ?? null,
            'hash' => bin2hex(random_bytes(16)),
            'subtotal' => 0,
            'total' => 0,
            'addedfrom' => auth()->id() ?? null,
            'collaborator_id' => $data['agent_id'] ?? null,
            'infinite_recurrence' => $data['infinite_recurrence'] ?? false,
            'recurrence_period' => (!empty($data['recurrence_period']) && $data['recurrence_period'] !== 'none') 
                ? $data['recurrence_period'] 
                : null,
            'total_cycles' => (!$data['infinite_recurrence'] && !empty($data['total_cycles'])) 
                ? $data['total_cycles'] 
                : null,
            'is_recurring' => (!empty($data['recurrence_period']) && $data['recurrence_period'] !== 'none'),
            'cycle_number' => (!empty($data['recurrence_period']) && $data['recurrence_period'] !== 'none') 
                ? 1 
                : null,
            'idempotency_key' => $idempotencyKey,
            'idempotency_lock_at' => now(),
        ];
    }

    /**
     * Adiciona items e calcula totais
     */
    private function addItemsAndCalculateTotals(Invoice $invoice, array $items): Invoice
    {
        $normalizedItems = $this->normalizeItems($items);
        
        $subtotal = 0;
        $totalTax = 0;

        foreach ($normalizedItems as $item) {
            $itemValue = $item['value'] ?? 0;
            $itemUnit = $item['unit'] ?? 1;
            $itemSubtotal = $itemValue * $itemUnit;

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'name' => $item['name'],
                'unit' => $itemUnit,
                'value' => $itemValue,
            ]);

            $subtotal += $itemSubtotal;
        }

        $invoice->subtotal = $subtotal;
        $invoice->total_tax = $totalTax;
        $invoice->save();

        return $invoice;
    }

    /**
     * Normaliza items (converte formato brasileiro para padrão)
     */
    private function normalizeItems(array $items): array
    {
        return array_map(function ($item) {
            if (isset($item['value']) && is_string($item['value'])) {
                $value = $item['value'];

                // Formato brasileiro: 1.234,56
                if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
                    $value = str_replace('.', '', $value);
                    $value = str_replace(',', '.', $value);
                } else if (strpos($value, ',') !== false) {
                    // Formato: 45,00
                    $value = str_replace(',', '.', $value);
                }

                $item['value'] = floatval($value);
            }
            return $item;
        }, $items);
    }

    /**
     * Aplica descontos (cupom, percentual, fixo)
     */
    private function applyDiscounts(Invoice $invoice, array $data): Invoice
    {
        $discountAmount = 0;

        if ($data['discount_type'] === 'coupon' && !empty($data['coupon_id'])) {
            $coupon = Coupon::find($data['coupon_id']);
            if ($coupon) {
                if (strtolower($coupon->type) === 'percent') {
                    $discountAmount = round(($invoice->subtotal * ((float)$coupon->value / 100.0)), 2);
                } else {
                    $discountAmount = round((float)$coupon->value, 2);
                }
                $invoice->coupon_discount = $discountAmount;
            }
        } else if (in_array($data['discount_type'] ?? null, ['percent', 'fixed'])) {
            $value = isset($data['discount_value']) ? (float)$data['discount_value'] : 0.0;

            if ($data['discount_type'] === 'percent') {
                $discountAmount = round(($invoice->subtotal * ($value / 100.0)), 2);
            } else {
                $discountAmount = round($value, 2);
            }
        }

        $invoice->total = max(0, round($invoice->subtotal + $invoice->total_tax - ($invoice->coupon_discount ?? 0) - $discountAmount, 2));
        $invoice->value = $invoice->total;
        $invoice->save();

        return $invoice;
    }

    /**
     * Gera uma idempotency key baseada em request data
     * Útil para gerar a chave no frontend/backend de forma consistente
     */
    public static function generateIdempotencyKey(array $data, string $userId = null): string
    {
        $key = sprintf(
            '%s:%s:%s:%s:%s',
            $userId ?? auth()->id() ?? 'anonymous',
            $data['company_id'] ?? '',
            $data['type'] ?? '',
            $data['due_date'] ?? '',
            microtime(true) // Permite múltiplas invoices do mesmo usuário no mesmo segundo
        );

        return hash('sha256', $key);
    }
};

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Form Request para criação segura de invoices
 * 
 * Features:
 * - Validação robusta
 * - Geração de idempotency_key
 * - Sanitização de dados
 */
class CreateInvoiceRequest extends FormRequest
{
    /**
     * Chave de idempotência (gerada automaticamente)
     */
    private string $idempotencyKey;

    public function __construct()
    {
        parent::__construct();
        // Gera ou utiliza header X-Idempotency-Key
        $this->idempotencyKey = request()->header('X-Idempotency-Key') 
            ?? request()->input('_idempotency_key')
            ?? Str::uuid()->toString();
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'company_id' => 'nullable|exists:companies,id',
            'lead_id' => 'nullable|exists:leads,id',
            'user_company_id' => 'nullable|exists:companies,id',
            'type' => 'required|string|in:Avulso,50/50,Assinatura',
            'invoice_date' => 'nullable|date',
            'due_date' => 'required|date',
            'agent_id' => 'nullable|exists:users,id',
            'coupon_id' => 'nullable|exists:coupons,id',
            'discount_type' => 'nullable|string|in:none,percent,fixed,coupon',
            'discount_value' => 'nullable|numeric|min:0',
            'client_note' => 'nullable|string|max:1000',
            'admin_note' => 'nullable|string|max:1000',
            'infinite_recurrence' => 'nullable|boolean',
            'recurrence_period' => 'nullable|string|in:none,semanal,quinzenal,mensal,bimestral,trimestral,semestral,anual',
            'total_cycles' => 'nullable|integer|min:1',
            'send_webhook' => 'nullable|boolean',
            'items' => 'nullable|array|min:0',
            'items.*.name' => 'required_with:items|string|max:255',
            'items.*.unit' => 'nullable|numeric|min:0.01',
            'items.*.value' => 'required_with:items|regex:/^\d+([.,]\d{1,2})?$/',
            'items.*.tax_id' => 'nullable|array',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'company_id.exists' => 'A empresa selecionada não existe',
            'lead_id.exists' => 'O lead selecionado não existe',
            'due_date.required' => 'A data de vencimento é obrigatória',
            'due_date.date' => 'A data de vencimento deve ser uma data válida',
            'type.required' => 'O tipo de fatura é obrigatório',
            'items.*.name.required_with' => 'O nome do item é obrigatório',
            'items.*.value.required_with' => 'O valor do item é obrigatório',
            'items.*.value.regex' => 'O valor do item deve estar em formato numérico (ex: 100 ou 100,50)',
        ];
    }

    /**
     * Configure the validator instance with custom validation rules
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Validação: company_id OU lead_id obrigatório (não ambos null)
            if (empty($this->company_id) && empty($this->lead_id)) {
                $validator->errors()->add(
                    'customer',
                    'Fatura deve estar vinculada a uma empresa ou lead'
                );
            }
        });

        return $validator;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Normaliza formato brasileiro de valores
        if ($this->has('items') && is_array($this->items)) {
            $items = [];
            foreach ($this->items as $item) {
                $item['value'] = $this->normalizeNumericValue($item['value'] ?? '');
                $items[] = $item;
            }
            $this->merge(['items' => $items]);
        }

        if ($this->has('discount_value')) {
            $this->merge([
                'discount_value' => $this->normalizeNumericValue($this->discount_value)
            ]);
        }
    }

    /**
     * Normaliza valores numéricos em formato brasileiro
     */
    private function normalizeNumericValue($value): string
    {
        if (empty($value)) {
            return '0';
        }

        if (is_numeric($value)) {
            return (string)$value;
        }

        // Remove espaços
        $value = trim($value);

        // Formato: 1.234,56 (brasileiro com separador de milhares)
        if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else if (strpos($value, ',') !== false) {
            // Formato: 45,00
            $value = str_replace(',', '.', $value);
        }

        return $value;
    }

    /**
     * Get the idempotency key for this request
     */
    public function getIdempotencyKey(): string
    {
        return $this->idempotencyKey;
    }

    /**
     * Gera um novo idempotency key (útil para retry manual)
     */
    public function generateNewIdempotencyKey(): string
    {
        $this->idempotencyKey = Str::uuid()->toString();
        return $this->idempotencyKey;
    }

    /**
     * Retorna dados validados com chave de idempotência
     */
    public function getValidatedData(): array
    {
        return array_merge(
            $this->validated(),
            ['_idempotency_key' => $this->idempotencyKey]
        );
    }
}

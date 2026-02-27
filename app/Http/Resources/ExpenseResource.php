<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Enums\StatusEnum;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'comment' => $this->comment,
            'status' => $this->status,
            'status_label' => $this->status_label ?? $this->status,
            'payment_limit_date' => $this->payment_limit_date?->format('Y-m-d'),
            'payment_limit_date_formatted' => $this->payment_limit_date?->format('d/m/Y'),
            'value' => $this->value,
            'value_formatted' => 'R$ ' . number_format($this->value, 2, ',', '.'),
            'discount_amount' => $this->discount_amount,
            'discount_amount_formatted' => $this->discount_amount ? 'R$ ' . number_format($this->discount_amount, 2, ',', '.') : null,
            'fine_amount' => $this->fine_amount,
            'fine_amount_formatted' => $this->fine_amount ? 'R$ ' . number_format($this->fine_amount, 2, ',', '.') : null,
            'infinite_recurrence' => $this->infinite_recurrence,
            'recurrence_period' => $this->recurrence_period,
            'billable' => $this->billable,
            'code' => $this->code,
            'file' => $this->file,
            'file_url' => $this->file ? asset('storage/' . $this->file) : null,
            'user_id' => $this->user_id,
            'company_id' => $this->company_id,
            'service_id' => $this->service_id,
            // novos campos
            'due_date_reminder' => (bool) $this->due_date_reminder,
            'reminder_days' => $this->reminder_days,
            'parent_expense_id' => $this->parent_expense_id,
            'is_parcel' => (bool) $this->is_parcel,
            'parcel_number' => $this->parcel_number,
            'total_parcels' => $this->total_parcels,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'created_at_formatted' => $this->created_at?->format('d/m/Y H:i'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            
            // Relacionamentos
            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                    'description' => $this->category->description,
                ];
            }),
            
            'user' => $this->whenLoaded('user', function () {
                return $this->user ? [
                    'id' => $this->user->id,
                    'first_name' => $this->user->first_name,
                    'last_name' => $this->user->last_name,
                    'email' => $this->user->email,
                ] : null;
            }),
            
            'company' => $this->whenLoaded('company', function () {
                return $this->company ? [
                    'id' => $this->company->id,
                    'name' => $this->company->name,
                    'email' => $this->company->email,
                ] : null;
            }),
            
            'service' => $this->whenLoaded('service', function () {
                return $this->service ? [
                    'id' => $this->service->id,
                    'type' => $this->service->type,
                ] : null;
            }),
            
            'payments' => $this->whenLoaded('payments', function () {
                return ExpensePaymentResource::collection($this->payments)->resolve();
            }),

            // Ganhos de colaborador vinculados a esta despesa
            'payments_colab' => $this->whenLoaded('colabPayments', function () {
                return $this->colabPayments->map(function ($cp) {
                    return [
                        'id' => $cp->id,
                        'value' => (float) $cp->value,
                        'value_formatted' => 'R$ ' . number_format($cp->value, 2, ',', '.'),
                        'status' => $cp->status,
                        'created_at' => optional($cp->created_at)->format('Y-m-d H:i:s'),
                        // Mostra apenas a data (sem hora)
                        'created_at_formatted' => optional($cp->created_at)->format('d/m/Y'),
                    ];
                });
            }),
            
            'parent_expense' => $this->whenLoaded('parentExpense', function () {
                return $this->parentExpense ? [
                    'id' => $this->parentExpense->id,
                    'name' => $this->parentExpense->name,
                    'payment_limit_date_formatted' => $this->parentExpense->payment_limit_date?->format('d/m/Y'),
                    'value_formatted' => 'R$ ' . number_format($this->parentExpense->value, 2, ',', '.'),
                    'status' => $this->parentExpense->status,
                    'is_overdue' => $this->parentExpense->getIsOverdueAttribute(),
                    'total_parcels' => $this->parentExpense->total_parcels,
                    // Irmãos (outros filhos do mesmo pai)
                    'siblings' => $this->parentExpense->relationLoaded('children') 
                        ? $this->parentExpense->children->map(function ($sibling) {
                            return [
                                'id' => $sibling->id,
                                'name' => $sibling->name,
                                'payment_limit_date_formatted' => $sibling->payment_limit_date?->format('d/m/Y'),
                                'value_formatted' => 'R$ ' . number_format($sibling->value, 2, ',', '.'),
                                'status' => $sibling->status,
                                'is_overdue' => $sibling->getIsOverdueAttribute(),
                                'parcel_number' => $sibling->parcel_number,
                            ];
                        })
                        : [],
                ] : null;
            }),
            
            'children' => $this->whenLoaded('children', function () {
                return $this->children->map(function ($child) {
                    return [
                        'id' => $child->id,
                        'name' => $child->name,
                        'payment_limit_date_formatted' => $child->payment_limit_date?->format('d/m/Y'),
                        'value_formatted' => 'R$ ' . number_format($child->value, 2, ',', '.'),
                        'status' => $child->status,
                        'is_overdue' => $child->getIsOverdueAttribute(),
                        'parcel_number' => $child->parcel_number,
                    ];
                });
            }),
            
            // Atributos calculados
            'total_paid' => $this->getTotalPaidAttribute(),
            'total_paid_formatted' => 'R$ ' . number_format($this->getTotalPaidAttribute(), 2, ',', '.'),
            'pending_value' => $this->getPendingValueAttribute(),
            'pending_value_formatted' => 'R$ ' . number_format($this->getPendingValueAttribute(), 2, ',', '.'),
            'is_fully_paid' => $this->getIsFullyPaidAttribute(),
            'is_overdue' => $this->getIsOverdueAttribute(),
        ];
    }
}

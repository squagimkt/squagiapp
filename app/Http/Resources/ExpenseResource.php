<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'payment_limit_date' => $this->payment_limit_date?->format('Y-m-d'),
            'payment_limit_date_formatted' => $this->payment_limit_date?->format('d/m/Y'),
            'value' => $this->value,
            'value_formatted' => 'R$ ' . number_format($this->value, 2, ',', '.'),
            'infinite_recurrence' => $this->infinite_recurrence,
            'recurrence_period' => $this->recurrence_period,
            'billable' => $this->billable,
            'code' => $this->code,
            'file' => $this->file,
            'file_url' => $this->file ? asset('storage/' . $this->file) : null,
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
            
            'payments' => $this->whenLoaded('payments', function () {
                return ExpensePaymentResource::collection($this->payments)->resolve();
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

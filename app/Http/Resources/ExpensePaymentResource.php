<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpensePaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'expense_id' => $this->expense_id,
            'transaction_id' => $this->transaction_id,
            'date' => $this->date?->format('Y-m-d'),
            'date_formatted' => $this->date?->format('d/m/Y'),
            'value' => $this->value,
            'value_formatted' => 'R$ ' . number_format($this->value, 2, ',', '.'),
            'file' => $this->file,
            'file_url' => $this->file ? asset('storage/' . $this->file) : null,
            'comment' => $this->comment,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'created_at_formatted' => $this->created_at?->format('d/m/Y H:i'),
            
            'expense' => $this->whenLoaded('expense', function () {
                return [
                    'id' => $this->expense->id,
                    'name' => $this->expense->name,
                    'value' => $this->expense->value,
                ];
            }),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashWithdrawResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'credit_account_id' => $this->credit_account_id,
            'credit_account_name' => $this->whenLoaded('creditAccount', fn () => $this->creditAccount?->name),
            'credit_account_number' => $this->whenLoaded('creditAccount', fn () => $this->creditAccount?->account_number),
            'debit_account_id' => $this->debit_account_id,
            'debit_account_name' => $this->whenLoaded('debitAccount', fn () => $this->debitAccount?->name),
            'debit_account_number' => $this->whenLoaded('debitAccount', fn () => $this->debitAccount?->account_number),
            'withdraw_by_emp_id' => $this->withdraw_by_emp_id,
            'withdraw_by_name' => $this->whenLoaded('withdrawBy', fn () => $this->withdrawBy?->name),
            'withdraw_by_code' => $this->whenLoaded('withdrawBy', fn () => $this->withdrawBy?->employee_code),
            'withdraw_date' => $this->withdraw_date?->toDateString(),
            'amount' => (float) $this->amount,
            'purpose' => $this->purpose,
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'approved_by' => $this->approved_by,
            'approved_by_name' => $this->whenLoaded('approver', fn () => $this->approver?->name),
            'approved_at' => $this->approved_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

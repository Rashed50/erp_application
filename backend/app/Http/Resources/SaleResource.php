<?php

namespace App\Http\Resources;

use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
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
            'customer_id' => $this->customer_id,
            'customer_name' => $this->whenLoaded('customer', fn () => $this->customer->name),
            'customer_address' => $this->whenLoaded('customer', fn () => $this->customer->address),
            'work_order_id' => $this->work_order_id,
            'work_order_no' => $this->whenLoaded('workOrder', fn () => $this->workOrder?->work_order_no),
            'work_order_title' => $this->whenLoaded('workOrder', fn () => $this->workOrder?->work_title),
            // Read-only snapshot of the quotation behind the sale's work order,
            // used to print a delivery challan without storing one.
            'quotation' => $this->when(
                $this->relationLoaded('workOrder') && $this->workOrder?->relationLoaded('quotation'),
                function () {
                    $quotation = $this->workOrder?->quotation;

                    if (! $quotation) {
                        return null;
                    }

                    return [
                        'id' => $quotation->id,
                        'invoice_number' => $quotation->invoice_number,
                        'description' => $quotation->description,
                        'signature_by' => $quotation->signature_by,
                        'concern_company_name' => $quotation->concernCompany?->name,
                        'concern_company_address' => $quotation->concernCompany?->address,
                        'concern_company_email' => $quotation->concernCompany?->email,
                        'concern_company_phone' => $quotation->concernCompany?->phone,
                        'concern_company_logo_url' => resolve(FileStorageService::class)->url($quotation->concernCompany?->logo),
                    ];
                }
            ),
            'invoice_number' => $this->invoice_number,
            'description' => $this->description,
            'attachment_url' => resolve(FileStorageService::class)->url($this->attachment),
            'issue_date' => $this->issue_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'total_amount' => (float) $this->total_amount,
            'discount_amount' => (float) $this->discount_amount,
            'vat_amount' => (float) $this->vat_amount,
            'overall_discount' => (float) $this->overall_discount,
            'overall_vat' => (float) $this->overall_vat,
            'net_total' => (float) $this->net_total,
            'previous_advance_amount' => (float) $this->previous_advance_amount,
            'previous_advance_purpose' => $this->previous_advance_purpose,
            'payable_amount' => (float) $this->payable_amount,
            'paid_amount' => (float) $this->paid_amount,
            'due_amount' => (float) $this->due_amount,
            'notes' => $this->notes,
            'items' => SaleItemResource::collection($this->whenLoaded('items')),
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

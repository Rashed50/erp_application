<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class QuotationResource extends JsonResource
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
            // data_get(toArray()) so a missing column simply gives null instead of an error
            'customer_address' => $this->whenLoaded('customer', fn () => data_get($this->customer->toArray(), 'address')),
            'invoice_number' => $this->invoice_number,
            'signature_by' => $this->signature_by,
            'concern_company_id' => $this->concern_company_id,
            'concern_company_name' => $this->concernCompany($this->concern_company_id),
            'description' => $this->description,
            'issue_date' => $this->issue_date?->toDateString(),
            'total_amount' => (float) $this->total_amount,
            'discount_amount' => (float) $this->discount_amount,
            'vat_amount' => (float) $this->vat_amount,
            'profit_percent' => (float) $this->profit_percent,
            'net_total' => (float) $this->net_total,
            'notes' => $this->notes,
            'file_path' => $this->file_path,
            'file_url' => $this->file_path ? Storage::disk('public')->url($this->file_path) : null,
            'items' => QuotationItemResource::collection($this->whenLoaded('items')),
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function concernCompany(int $concernCompanyId): ?string
    {
        if($concernCompanyId == 1) {
            return "Innovative Engineering";
        }else if($concernCompanyId == 2) {
            return "Green Traders";
        }else if($concernCompanyId == 3) {
            return "SN Engineering works";
        }else if($concernCompanyId == 4) {
            return "Biswas Engineering";
        }else if($concernCompanyId == 5) {
            return "NN Engineering";
        }else {
            return null;
        }

    }
}

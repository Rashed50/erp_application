<?php

namespace App\Http\Resources;

use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChallanResource extends JsonResource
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
            'challan_number' => $this->challan_number,
            'sale_id' => $this->sale_id,
            'sale_invoice_number' => $this->whenLoaded('sale', fn () => $this->sale?->invoice_number),
            'customer_id' => $this->customer_id,
            'customer_name' => $this->whenLoaded('customer', fn () => $this->customer?->name),
            'customer_address' => $this->whenLoaded('customer', fn () => $this->customer?->address),
            'work_order_id' => $this->work_order_id,
            'work_order_no' => $this->whenLoaded('workOrder', fn () => $this->workOrder?->work_order_no),
            'work_order_title' => $this->whenLoaded('workOrder', fn () => $this->workOrder?->work_title),
            'concern_company_id' => $this->concern_company_id,
            'concern_company_name' => $this->whenLoaded('concernCompany', fn () => $this->concernCompany?->name),
            'concern_company_address' => $this->whenLoaded('concernCompany', fn () => $this->concernCompany?->address),
            'concern_company_email' => $this->whenLoaded('concernCompany', fn () => $this->concernCompany?->email),
            'concern_company_phone' => $this->whenLoaded('concernCompany', fn () => $this->concernCompany?->phone),
            'concern_company_logo_url' => $this->whenLoaded('concernCompany', fn () => resolve(FileStorageService::class)->url($this->concernCompany?->logo)),
            'description' => $this->description,
            'subject' => $this->subject,
            'notes' => $this->notes,
            'issue_date' => $this->issue_date?->toDateString(),
            'signature_by' => $this->signature_by,
            'items' => ChallanItemResource::collection($this->whenLoaded('items')),
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

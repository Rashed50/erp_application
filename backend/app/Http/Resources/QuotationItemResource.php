<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuotationItemResource extends JsonResource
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
            'item_name' => $this->item_name,
            'description' => $this->description,
            'unit_id' => $this->unit_id,
            'unit_name' => $this->whenLoaded('unit', fn () => $this->unit?->name),
            'unit_short_name' => $this->whenLoaded('unit', fn () => $this->unit?->short_name),
            'count' => (float) $this->count,
            'weight' => (float) $this->weight,
            'qty' => (float) $this->qty,
            'unit_price' => (float) $this->unit_price,
            'discount' => (float) $this->discount,
            'vat' => (float) $this->vat,
            'total_amount' => (float) $this->total_amount,
        ];
    }
}

<?php

namespace App\Services;

use App\Models\QuotationTerm;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class QuotationTermService
{
    /**
     * Every term, ordered for display. `activeOnly` limits the list to the
     * terms a quotation may select.
     *
     * @return Collection<int, QuotationTerm>
     */
    public function all(bool $activeOnly = false): Collection
    {
        return QuotationTerm::query()
            ->when($activeOnly, fn ($query) => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array{text: string, sort_order?: ?int, is_active?: ?bool}  $data
     */
    public function create(array $data): QuotationTerm
    {
        return QuotationTerm::create([
            'text' => $data['text'],
            'sort_order' => $data['sort_order'] ?? $this->nextSortOrder(),
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(QuotationTerm $quotationTerm, array $data): QuotationTerm
    {
        $quotationTerm->fill($data);
        $quotationTerm->save();

        return $quotationTerm;
    }

    public function setStatus(QuotationTerm $quotationTerm, bool $status): QuotationTerm
    {
        return $this->update($quotationTerm, ['is_active' => $status]);
    }

    /**
     * Assign a contiguous 1..N order from an explicit, complete list of IDs.
     *
     * @param  array<int, int>  $orderedIds
     */
    public function reorder(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds) {
            foreach (array_values($orderedIds) as $index => $id) {
                QuotationTerm::query()
                    ->whereKey($id)
                    ->update(['sort_order' => $index + 1]);
            }
        });
    }

    /**
     * Soft-delete a term so quotations that already selected it keep
     * resolving its text.
     */
    public function delete(QuotationTerm $quotationTerm): void
    {
        $quotationTerm->delete();
    }

    private function nextSortOrder(): int
    {
        return (int) QuotationTerm::query()->max('sort_order') + 1;
    }
}

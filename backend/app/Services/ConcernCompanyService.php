<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\ConcernCompany;
use Illuminate\Database\Eloquent\Collection;

class ConcernCompanyService
{
    /**
     * The main company's id, creating the single settings row if it does not
     * exist yet so every sub-company is always linked to a main company.
     */
    public function mainCompanyId(): int
    {
        $company = CompanySetting::query()->oldest('id')->first()
            ?? CompanySetting::create([]);

        return $company->id;
    }

    /**
     * Every sub-company, ordered for display. `activeOnly` limits the list to
     * the ones a quotation may be issued for.
     */
    public function all(bool $activeOnly = false): Collection
    {
        return ConcernCompany::query()
            ->when($activeOnly, fn ($query) => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{name: string, code?: ?string, email?: ?string, phone?: ?string, address?: ?string, sort_order?: ?int, is_active?: ?bool}  $data
     */
    public function create(array $data): ConcernCompany
    {
        return ConcernCompany::create([
            ...$data,
            'company_setting_id' => $this->mainCompanyId(),
            'sort_order' => $data['sort_order'] ?? $this->nextSortOrder(),
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ConcernCompany $concernCompany, array $data): ConcernCompany
    {
        $concernCompany->fill($data);
        $concernCompany->save();

        return $concernCompany;
    }

    /**
     * Soft-delete a sub-company so quotations already issued for it keep
     * resolving its name.
     */
    public function delete(ConcernCompany $concernCompany): void
    {
        $concernCompany->delete();
    }

    private function nextSortOrder(): int
    {
        return (int) ConcernCompany::query()->max('sort_order') + 1;
    }
}

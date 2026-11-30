<?php

namespace App\Services;

use App\Models\CashWithdraw;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CashWithdrawService
{
    private const RELATIONS = [
        'creditAccount:id,name,account_number',
        'debitAccount:id,name,account_number',
        'withdrawBy:id,employee_code,name',
        'creator:id,name',
        'approver:id,name',
    ];

    public function __construct(
        private readonly LedgerPostingService $ledgerPostingService,
        private readonly ApprovalService $approvalService,
    ) {}

    /**
     * @param  array{search?: ?string, employee_id?: ?int, debit_account_id?: ?int, credit_account_id?: ?int, from_date?: ?string, to_date?: ?string, approved?: ?bool}  $filters
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($perPage);
    }

    /**
     * Approved withdrawals for the report, oldest first.
     *
     * @param  array{employee_id?: ?int, debit_account_id?: ?int, credit_account_id?: ?int, from_date?: ?string, to_date?: ?string}  $filters
     * @return Collection<int, CashWithdraw>
     */
    public function report(array $filters = []): Collection
    {
        return $this->query([...$filters, 'approved' => true])
            ->reorder()
            ->orderBy('withdraw_date')
            ->orderBy('id')
            ->get();
    }

    public function find(CashWithdraw $withdraw): CashWithdraw
    {
        return $withdraw->load(self::RELATIONS);
    }

    /**
     * Save the withdrawal as pending; it posts to the ledger on approval.
     *
     * @param  array{credit_account_id: int, debit_account_id: int, withdraw_by_emp_id: int, withdraw_date: string, amount: float, purpose?: ?string}  $data
     */
    public function create(array $data): CashWithdraw
    {
        $withdraw = CashWithdraw::create([
            'credit_account_id' => $data['credit_account_id'],
            'debit_account_id' => $data['debit_account_id'],
            'withdraw_by_emp_id' => $data['withdraw_by_emp_id'],
            'withdraw_date' => $data['withdraw_date'],
            'amount' => (float) $data['amount'],
            'purpose' => $data['purpose'] ?? null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return $this->find($withdraw);
    }

    /**
     * Approve the withdrawal and post its journal entry.
     */
    public function approve(CashWithdraw $withdraw): CashWithdraw
    {
        return DB::transaction(function () use ($withdraw) {
            $this->approvalService->approve($withdraw);

            if (! $this->ledgerPostingService->entryFor($withdraw)) {
                $this->ledgerPostingService->post($withdraw, [
                    'date' => $withdraw->withdraw_date->toDateString(),
                    'general_particular' => 'Cash Withdraw',
                ], [
                    ['account_id' => $withdraw->credit_account_id, 'credit' => (float) $withdraw->amount, 'particular' => 'Cash Withdraw'],
                    ['account_id' => $withdraw->debit_account_id, 'debit' => (float) $withdraw->amount, 'particular' => 'Cash Withdraw (Petty Cash)'],
                ]);
            }

            return $this->find($withdraw);
        });
    }

    /**
     * Undo the withdrawal's postings, then soft delete it.
     */
    public function delete(CashWithdraw $withdraw): void
    {
        DB::transaction(function () use ($withdraw) {
            $this->ledgerPostingService->reverse($withdraw);
            $withdraw->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<CashWithdraw>
     */
    private function query(array $filters): Builder
    {
        $search = $filters['search'] ?? null;
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;

        return CashWithdraw::query()
            ->with(self::RELATIONS)
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('purpose', 'like', "%{$search}%")
                    ->orWhereHas('withdrawBy', fn ($query) => $query->search($search));
            }))
            ->when($filters['employee_id'] ?? null, fn ($query, $id) => $query->where('withdraw_by_emp_id', $id))
            ->when($filters['debit_account_id'] ?? null, fn ($query, $id) => $query->where('debit_account_id', $id))
            ->when($filters['credit_account_id'] ?? null, fn ($query, $id) => $query->where('credit_account_id', $id))
            ->when($fromDate, fn ($query) => $query->whereDate('withdraw_date', '>=', $fromDate))
            ->when($toDate, fn ($query) => $query->whereDate('withdraw_date', '<=', $toDate))
            ->approvalStatus($filters['approved'] ?? null)
            ->latest('withdraw_date')
            ->latest('id');
    }
}

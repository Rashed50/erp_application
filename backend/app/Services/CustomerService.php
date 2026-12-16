<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function __construct(
        private readonly LedgerPostingService $ledgerPostingService,
        private readonly ApprovalService $approvalService,
    ) {}

    /**
     * @param  bool|null  $active  Filter by active status, or null for all customers.
     */
    public function paginate(int $perPage = 15, ?string $search = null, ?bool $active = null, ?bool $approved = null): LengthAwarePaginator
    {
        return $this->filtered($search, $active, $approved)
            ->with(['creator:id,name', 'approver:id,name'])
            ->withCurrentBalance()
            ->paginate($perPage);
    }

    /**
     * Every matching customer, unpaginated, with only the id and name a
     * customer dropdown shows (no balance, contact or audit details).
     * Takes the same filters as paginate().
     *
     * @return Collection<int, Customer>
     */
    public function options(?string $search = null, ?bool $active = null, ?bool $approved = null): Collection
    {
        return $this->filtered($search, $active, $approved)->get(['id', 'name']);
    }

    /**
     * Customers narrowed by the listing filters, newest first.
     *
     * @return Builder<Customer>
     */
    private function filtered(?string $search, ?bool $active, ?bool $approved): Builder
    {
        return Customer::query()
            ->when($search, fn ($query) => $query->search($search))
            ->when(! is_null($active), fn ($query) => $query->where('active_status', $active))
            ->approvalStatus($approved)
            ->latest();
    }

    public function find(Customer $customer): Customer
    {
        return $customer->load(['transactions.creator:id,name']);
    }

    /**
     * A new customer waits for approval; its opening balance reaches the
     * ledger only once it is approved (see approve()).
     *
     * @param  array{name: string, email?: ?string, phone?: ?string, address?: ?string, vat_no?: ?string, payment_term?: ?int, contact_person?: ?string, contact_person_phone?: ?string, contact_person_email?: ?string, country?: ?string, opening_date?: ?string, opening_balance?: ?float, active_status?: ?bool, branch_office_id?: ?int}  $data
     */
    public function create(array $data): Customer
    {
        return DB::transaction(function () use ($data) {
            $openingBalance = $data['opening_balance'] ?? 0;

            $customer = Customer::create([
                ...$data,
                // The running balance starts out equal to the opening balance; it only
                // moves afterwards through ledger transactions.
                'opening_balance' => $openingBalance,
                'active_status' => $data['active_status'] ?? true,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            return $customer;
        });
    }

    /**
     * Any change sends the customer back for approval, and its opening
     * balance entry is taken off the ledger until it is approved again.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data) {
            $customer->fill($data);

            if ($customer->isDirty()) {
                $customer->resetApproval();
                $this->ledgerPostingService->reverse($customer);
            }

            $customer->updated_by = Auth::id();
            $customer->save();

            return $customer;
        });
    }

    /**
     * Approve the customer and post its opening balance.
     */
    public function approve(Customer $customer): Customer
    {
        return DB::transaction(function () use ($customer) {
            $this->approvalService->approve($customer);

            if (! $this->ledgerPostingService->entryFor($customer)) {
                $this->postOpeningBalance($customer);
            }

            return $customer;
        });
    }

    /**
     * The opening balance entry is cancelled by a reversal entry rather
     * than erased, so Accounts Receivable no longer counts a deleted
     * customer while the books keep the history.
     */
    public function delete(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            $this->ledgerPostingService->postReversal($customer, 'reverse deleted Customer Sales account');
            $customer->delete();
        });
    }

    /**
     * As in the payroll module, a positive opening balance is posted to the
     * general ledger: debit Accounts Receivable, credit Capital. Skipped when
     * those accounts have not been seeded.
     */
    private function postOpeningBalance(Customer $customer): void
    {
        $amount = (float) $customer->opening_balance;
        $receivable = $this->ledgerPostingService->predefinedAccount(LedgerPostingService::ACCOUNTS_RECEIVABLE_NUMBER);
        $capital = $this->ledgerPostingService->predefinedAccount(LedgerPostingService::CAPITAL_NUMBER);

        if ($amount <= 0 || ! $receivable || ! $capital) {
            return;
        }

        $this->ledgerPostingService->post($customer, [
            'date' => ($customer->opening_date ?? today())->toDateString(),
            'general_particular' => 'initialize Customer Sales account',
        ], [
            ['account_id' => $receivable->id, 'debit' => $amount, 'particular' => "{$amount} amt dr from {$receivable->name}"],
            ['account_id' => $capital->id, 'credit' => $amount, 'particular' => "{$amount} amt cr from {$capital->name}"],
        ]);
    }
}

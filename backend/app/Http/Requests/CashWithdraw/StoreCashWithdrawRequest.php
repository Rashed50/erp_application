<?php

namespace App\Http\Requests\CashWithdraw;

use App\Http\Requests\Concerns\ValidatesPaymentAccounts;
use App\Models\ChartOfAccount;
use App\Rules\Approved;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashWithdrawRequest extends FormRequest
{
    use ValidatesPaymentAccounts;

    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorization is enforced by the `permission:cash-withdraws.create`
     * middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'withdraw_by_emp_id' => ['required', 'integer', Rule::exists('employee_info', 'id')->withoutTrashed()],
            'credit_account_id' => ['required', 'different:debit_account_id', Rule::exists('chart_of_accounts', 'id')->whereNull('deleted_at'), new Approved(ChartOfAccount::class)],
            'debit_account_id' => ['required', Rule::exists('chart_of_accounts', 'id')->whereNull('deleted_at'), new Approved(ChartOfAccount::class)],
            'withdraw_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'purpose' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Both accounts must be open asset (cash/bank) transaction accounts.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->hasAny(['credit_account_id', 'debit_account_id'])) {
                return;
            }

            $this->validatePaymentAccounts($validator, 'credit_account_id', (int) $this->input('credit_account_id'), []);
            $this->validatePaymentAccounts($validator, 'debit_account_id', (int) $this->input('debit_account_id'), []);
        });
    }
}

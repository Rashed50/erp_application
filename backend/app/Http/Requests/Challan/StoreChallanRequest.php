<?php

namespace App\Http\Requests\Challan;

use App\Models\Customer;
use App\Models\WorkOrder;
use App\Rules\Approved;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChallanRequest extends FormRequest
{
    /**
     * Authorization is enforced by the `permission:sales.create` middleware
     * on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', Rule::exists('customers', 'id'), new Approved(Customer::class)],
            'work_order_id' => ['nullable', Rule::exists('work_orders', 'id')->where('customer_id', $this->input('customer_id'))->withoutTrashed(), new Approved(WorkOrder::class)],
            'concern_company_id' => ['nullable', Rule::exists('concern_companies', 'id')->whereNull('deleted_at')],
            'description' => ['nullable', 'string'],
            'subject' => ['nullable', 'string', 'max:255'],
            'signature_by' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'issue_date' => ['required', 'date'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->withoutTrashed()],
            'items.*.item_name' => ['required_without:items.*.product_id', 'nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_id' => ['nullable', 'integer', Rule::exists('inventory_units', 'id')->where('status', 1)],
        ];
    }
}

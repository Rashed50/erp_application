<?php

namespace App\Http\Requests\QuotationTerm;

use App\Models\QuotationTerm;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReorderQuotationTermRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorization is enforced by the `permission:settings.update` middleware
     * on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The complete, current catalog must be sent so the saved order is
     * contiguous and no term is left behind with a stale position.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ordered_ids' => ['required', 'array', 'size:'.QuotationTerm::query()->count()],
            'ordered_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('quotation_terms', 'id')->whereNull('deleted_at'),
            ],
        ];
    }
}

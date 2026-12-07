<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\QuotationTerm;
use Illuminate\Http\JsonResponse;

class QuotationTermController extends Controller
{
    /**
     * Active terms & conditions offered for selection on the quotation form.
     */
    public function index(): JsonResponse
    {
        $terms = QuotationTerm::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'text', 'sort_order']);

        return ApiResponse::success(['terms' => $terms]);
    }
}

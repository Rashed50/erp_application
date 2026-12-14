<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuotationTerm\ReorderQuotationTermRequest;
use App\Http\Requests\QuotationTerm\StoreQuotationTermRequest;
use App\Http\Requests\QuotationTerm\UpdateQuotationTermRequest;
use App\Http\Requests\QuotationTerm\UpdateQuotationTermStatusRequest;
use App\Http\Resources\QuotationTermResource;
use App\Http\Responses\ApiResponse;
use App\Models\QuotationTerm;
use App\Services\QuotationTermService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuotationTermController extends Controller
{
    public function __construct(private readonly QuotationTermService $quotationTermService) {}

    /**
     * Terms & conditions offered for selection on the quotation form.
     *
     * Pass `?active=1` for the selectable catalog; the settings screen reads
     * every non-deleted term so inactive ones can be reactivated.
     */
    public function index(Request $request): JsonResponse
    {
        $terms = $this->quotationTermService->all($request->boolean('active'));

        return ApiResponse::success(['terms' => QuotationTermResource::collection($terms)]);
    }

    public function store(StoreQuotationTermRequest $request): JsonResponse
    {
        $term = $this->quotationTermService->create($request->validated());

        return ApiResponse::success(new QuotationTermResource($term), __('Term created successfully.'), 201);
    }

    public function update(UpdateQuotationTermRequest $request, QuotationTerm $quotationTerm): JsonResponse
    {
        $term = $this->quotationTermService->update($quotationTerm, $request->validated());

        return ApiResponse::success(new QuotationTermResource($term), __('Term updated successfully.'));
    }

    public function updateStatus(UpdateQuotationTermStatusRequest $request, QuotationTerm $quotationTerm): JsonResponse
    {
        $term = $this->quotationTermService->setStatus($quotationTerm, $request->boolean('status'));

        return ApiResponse::success(
            new QuotationTermResource($term),
            $term->is_active ? __('Term activated successfully.') : __('Term deactivated successfully.'),
        );
    }

    /**
     * Save a new display order for the complete catalog.
     */
    public function reorder(ReorderQuotationTermRequest $request): JsonResponse
    {
        $this->quotationTermService->reorder($request->validated('ordered_ids'));

        return ApiResponse::success(
            ['terms' => QuotationTermResource::collection($this->quotationTermService->all())],
            __('Terms reordered successfully.'),
        );
    }

    public function destroy(QuotationTerm $quotationTerm): JsonResponse
    {
        $this->quotationTermService->delete($quotationTerm);

        return ApiResponse::success(message: __('Term deleted successfully.'));
    }
}

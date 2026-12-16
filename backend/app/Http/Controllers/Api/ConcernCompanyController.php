<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConcernCompany\StoreConcernCompanyRequest;
use App\Http\Requests\ConcernCompany\UpdateConcernCompanyRequest;
use App\Http\Resources\ConcernCompanyResource;
use App\Http\Responses\ApiResponse;
use App\Models\ConcernCompany;
use App\Services\ConcernCompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConcernCompanyController extends Controller
{
    public function __construct(private readonly ConcernCompanyService $concernCompanyService) {}

    /**
     * Sub-companies of the main company. Pass ?active=1 for the quotation
     * form's "Quotation For" dropdown.
     */
    public function index(Request $request): JsonResponse
    {
        $companies = $this->concernCompanyService->all($request->boolean('active'));

        return ApiResponse::success([
            'concern_companies' => ConcernCompanyResource::collection($companies),
        ]);
    }

    public function store(StoreConcernCompanyRequest $request): JsonResponse
    {
        $company = $this->concernCompanyService->create($request->validated());

        return ApiResponse::success(new ConcernCompanyResource($company), __('Concern company created successfully.'), 201);
    }

    public function update(UpdateConcernCompanyRequest $request, ConcernCompany $concernCompany): JsonResponse
    {
        $company = $this->concernCompanyService->update($concernCompany, $request->validated());

        return ApiResponse::success(new ConcernCompanyResource($company), __('Concern company updated successfully.'));
    }

    public function destroy(ConcernCompany $concernCompany): JsonResponse
    {
        $this->concernCompanyService->delete($concernCompany);

        return ApiResponse::success(message: __('Concern company deleted successfully.'));
    }
}

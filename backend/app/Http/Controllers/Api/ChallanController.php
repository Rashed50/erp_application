<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Challan\StoreChallanRequest;
use App\Http\Resources\ChallanResource;
use App\Http\Responses\ApiResponse;
use App\Models\Sale;
use App\Services\ChallanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChallanController extends Controller
{
    public function __construct(private readonly ChallanService $challanService) {}

    /**
     * Draft challan straight from the sale-add form; no sale is required.
     */
    public function store(StoreChallanRequest $request): JsonResponse
    {
        $challan = $this->challanService->create(
            $request->validated(),
            $request->user()?->id,
            $request->validated('signature_by') ?? $request->user()?->name,
        );

        return ApiResponse::success(new ChallanResource($challan), __('Challan created successfully.'), 201);
    }

    /**
     * Snapshot an existing sale into a new challan.
     */
    public function storeForSale(Sale $sale, Request $request): JsonResponse
    {
        $challan = $this->challanService->createFromSale(
            $sale,
            $request->user()?->id,
            $request->user()?->name,
        );

        return ApiResponse::success(new ChallanResource($challan), __('Challan created successfully.'), 201);
    }
}

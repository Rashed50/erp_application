<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Challan\StoreChallanRequest;
use App\Http\Resources\ChallanResource;
use App\Http\Responses\ApiResponse;
use App\Models\Challan;
use App\Models\Sale;
use App\Services\ChallanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChallanController extends Controller
{
    public function __construct(private readonly ChallanService $challanService) {}

    /**
     * Challan history for the “Previous Challans” dialog.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $search = $request->string('search')->value() ?: null;

        $challans = Challan::query()
            ->with(['customer:id,name', 'workOrder:id,work_order_no', 'sale:id,invoice_number', 'creator:id,name'])
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('challan_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($query) => $query->where('name', 'like', "%{$search}%"));
            }))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return ApiResponse::success([
            'challans' => ChallanResource::collection($challans),
            'meta' => [
                'current_page' => $challans->currentPage(),
                'per_page' => $challans->perPage(),
                'total' => $challans->total(),
                'last_page' => $challans->lastPage(),
            ],
        ]);
    }

    public function show(Challan $challan): JsonResponse
    {
        $challan->load(['items.unit', 'customer', 'workOrder', 'sale:id,invoice_number', 'concernCompany', 'creator:id,name']);

        return ApiResponse::success(new ChallanResource($challan));
    }

    public function destroy(Challan $challan): JsonResponse
    {
        $challan->forceDelete();

        return ApiResponse::success(message: __('Challan deleted permanently.'));
    }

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

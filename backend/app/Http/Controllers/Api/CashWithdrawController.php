<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CashWithdraw\StoreCashWithdrawRequest;
use App\Http\Resources\CashWithdrawResource;
use App\Http\Responses\ApiResponse;
use App\Models\CashWithdraw;
use App\Services\CashWithdrawService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashWithdrawController extends Controller
{
    public function __construct(private readonly CashWithdrawService $withdrawService) {}

    public function index(Request $request): JsonResponse
    {
        $withdraws = $this->withdrawService->paginate((int) $request->integer('per_page', 15), [
            ...$this->filters($request),
            'search' => $request->string('search')->value() ?: null,
            'approved' => $request->filled('approved') ? $request->boolean('approved') : null,
        ]);

        return ApiResponse::success([
            'withdraws' => CashWithdrawResource::collection($withdraws),
            'meta' => [
                'current_page' => $withdraws->currentPage(),
                'per_page' => $withdraws->perPage(),
                'total' => $withdraws->total(),
                'last_page' => $withdraws->lastPage(),
            ],
        ]);
    }

    /**
     * Approved withdrawals between two dates, by employee and petty cash account.
     */
    public function report(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'employee_id' => ['nullable', 'integer'],
            'debit_account_id' => ['nullable', 'integer'],
            'credit_account_id' => ['nullable', 'integer'],
        ]);

        $withdraws = $this->withdrawService->report($this->filters($request));

        return ApiResponse::success([
            'withdraws' => CashWithdrawResource::collection($withdraws),
            'total_amount' => round((float) $withdraws->sum('amount'), 2),
        ]);
    }

    public function show(CashWithdraw $cash_withdraw): JsonResponse
    {
        return ApiResponse::success(new CashWithdrawResource($this->withdrawService->find($cash_withdraw)));
    }

    public function store(StoreCashWithdrawRequest $request): JsonResponse
    {
        $withdraw = $this->withdrawService->create($request->validated());

        return ApiResponse::success(new CashWithdrawResource($withdraw), __('Cash withdraw saved and sent for approval.'), 201);
    }

    public function destroy(CashWithdraw $cash_withdraw): JsonResponse
    {
        $this->withdrawService->delete($cash_withdraw);

        return ApiResponse::success(message: __('Cash withdraw deleted and reversed successfully.'));
    }

    /**
     * @return array{employee_id: ?int, debit_account_id: ?int, credit_account_id: ?int, from_date: ?string, to_date: ?string}
     */
    private function filters(Request $request): array
    {
        return [
            'employee_id' => $request->filled('employee_id') ? $request->integer('employee_id') : null,
            'debit_account_id' => $request->filled('debit_account_id') ? $request->integer('debit_account_id') : null,
            'credit_account_id' => $request->filled('credit_account_id') ? $request->integer('credit_account_id') : null,
            'from_date' => $request->string('from_date')->value() ?: null,
            'to_date' => $request->string('to_date')->value() ?: null,
        ];
    }
}

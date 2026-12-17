<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customerService) {}

    public function index(Request $request): JsonResponse
    {
        $customers = $this->customerService->paginate(
            $this->perPage($request),
            $request->string('search')->value() ?: null,
            // `filled` (not `has`) so a query string like `?active_status=` from a
            // reset dropdown is treated as "no filter" rather than "false".
            $request->filled('active_status') ? $request->boolean('active_status') : null,
            $request->filled('approved') ? $request->boolean('approved') : null,
        );

        return ApiResponse::success([
            'customers' => CustomerResource::collection($customers),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
                'last_page' => $customers->lastPage(),
            ],
        ]);
    }

    /**
     * Every customer matching the index filters, unpaginated and trimmed to
     * the id and name a customer dropdown needs.
     */
    public function options(Request $request): JsonResponse
    {
        return ApiResponse::success($this->customerService->options(
            $request->string('search')->value() ?: null,
            $request->filled('active_status') ? $request->boolean('active_status') : null,
            $request->filled('approved') ? $request->boolean('approved') : null,
        ));
    }

    public function show(Customer $customer): JsonResponse
    {
        return ApiResponse::success(new CustomerResource($this->customerService->find($customer)));
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->customerService->create($request->validated());

        return ApiResponse::success(new CustomerResource($customer), __('Customer created successfully.'), 201);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $customer = $this->customerService->update($customer, $request->validated());

        return ApiResponse::success(new CustomerResource($customer), __('Customer updated successfully.'));
    }

    public function destroy(Customer $customer): JsonResponse
    {
        if (! $customer->canBeDeleted()) {
            return ApiResponse::error(__('This customer has ledger transactions and cannot be deleted.'), 422);
        }

        if ($customer->hasWorkOrders()) {
            return ApiResponse::error(__('This customer has work orders and cannot be deleted.'), 422);
        }

        $this->customerService->delete($customer);

        return ApiResponse::success(message: __('Customer deleted successfully.'));
    }
}

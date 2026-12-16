<?php

namespace App\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Permanently removes a pending record. Approved records keep only the soft
 * delete, so their history is never lost.
 */
class PermanentDeleteService
{
    public function __construct(
        private readonly LedgerPostingService $ledgerPostingService,
        private readonly FileStorageService $fileStorage,
    ) {}

    /**
     * Remove the record, its journal entries and its attachment for good.
     * `$cleanup` runs inside the same transaction after the record is gone,
     * e.g. to drop a sale's reversed invoice row.
     *
     * @param  Model  $model  A model using the Approvable trait and SoftDeletes.
     * @param  (Closure(): void)|null  $cleanup
     *
     * @throws ValidationException
     */
    public function delete(Model $model, ?Closure $cleanup = null): void
    {
        if ($model->isApproved()) {
            throw ValidationException::withMessages([
                'approval' => __('An approved record cannot be permanently deleted.'),
            ]);
        }

        $attachment = $model->getAttribute('attachment');

        try {
            DB::transaction(function () use ($model, $cleanup, $attachment) {
                $this->ledgerPostingService->reverse($model);
                $model->forceDelete();

                if ($cleanup) {
                    $cleanup();
                }

                if ($attachment) {
                    DB::afterCommit(fn () => $this->fileStorage->delete($attachment));
                }
            });
        } catch (QueryException $e) {
            // SQLSTATE class 23: another record still references this one.
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            throw ValidationException::withMessages([
                'approval' => __('This record is used by other records, so it cannot be permanently deleted.'),
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAllocationRunRequest;
use App\Models\Pool;
use App\Services\Allocation\AllocationRunService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use LogicException;

class AllocationRunController extends Controller
{
    public function current(Pool $pool): JsonResponse
    {
        $run = $pool->currentAllocationRun()
            ->with('allocations')
            ->firstOrFail();

        return response()->json($run);
    }

    public function history(Pool $pool): JsonResponse
    {
        $runs = $pool->allocationRuns()
            ->with('allocations')
            ->latest('id')
            ->get();

        return response()->json($runs);
    }

    public function store(
        StoreAllocationRunRequest $request,
        Pool $pool,
        AllocationRunService $service
    ): JsonResponse {
        $data = $request->validated();

        try {
            $run = $service->create(
                $pool->id,
                isset($data['supersedes_id'])
                    ? (int) $data['supersedes_id']
                    : null,
                $data['reason'] ?? null
            );
        } catch (LogicException $exception) {
            throw ValidationException::withMessages([
                'allocation' => $exception->getMessage(),
            ]);
        }

        return response()->json($run, 201);
    }
}

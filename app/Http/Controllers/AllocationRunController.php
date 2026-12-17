<?php

namespace App\Http\Controllers;

use App\Models\Pool;
use Illuminate\Http\JsonResponse;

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
}

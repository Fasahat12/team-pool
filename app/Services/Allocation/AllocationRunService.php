<?php

namespace App\Services\Allocation;

use App\Models\Pool;
use App\Models\AllocationRun;
use Illuminate\Support\Facades\DB;
use LogicException;

class AllocationRunService
{
    public function __construct(
        private AllocationService $allocationService
    ) {}

    public function create(
        int $poolId,
        ?int $supersedesId = null,
        ?string $reason = null
    ): AllocationRun {
        return DB::transaction(function () use (
            $poolId,
            $supersedesId,
            $reason
        ) {
            $pool = Pool::lockForUpdate()->findOrFail($poolId);

            $currentRun = $pool->allocationRuns()
                ->whereDoesntHave('supersededBy')
                ->first();

            if ($currentRun) {
                if ($supersedesId !== $currentRun->id) {
                    throw new \LogicException(
                        'You must supersede the current allocation run.'
                    );
                }

                if (blank($reason)) {
                    throw new \LogicException(
                        'A correction reason is required.'
                    );
                }
            } elseif ($supersedesId !== null) {
                throw new \LogicException(
                    'There is no allocation run to supersede.'
                );
            }

            $totalCents = (int) $pool->contributions()
                ->where('status', 'paid')
                ->sum('amount_cents');

            $members = $pool->members()->get();

            if ($members->isEmpty()) {
                throw new LogicException(
                    'Cannot create an allocation run without members.'
                );
            }

            $memberWeights = $members->map(function ($member) {
                return [
                    'id' => $member->id,
                    'weight' => $member->weight,
                ];
            })->toArray();

            $allocations = $this->allocationService->allocate(
                $totalCents,
                $memberWeights
            );

            $run = $run = $pool->allocationRuns()->create([
                'total_cents' => $totalCents,
                'supersedes_id' => $supersedesId,
                'reason' => $reason,
            ]);

            $membersById = $members->keyBy('id');

            foreach ($allocations as $allocation) {
                $member = $membersById->get($allocation['id']);

                $run->allocations()->create([
                    'member_id' => $member->id,
                    'member_name' => $member->name,
                    'weight' => $member->weight,
                    'amount_cents' => $allocation['amount'],
                ]);
            }

            DB::table('allocation_run_seals')->insert([
                'allocation_run_id' => $run->id,
            ]);

            return $run->load('allocations');
        });
    }
}

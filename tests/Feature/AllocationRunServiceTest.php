<?php

namespace Tests\Feature;

use App\Models\Pool;
use App\Services\Allocation\AllocationRunService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class AllocationRunServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_allocation_run_uses_only_paid_contributions(): void
    {
        $pool = Pool::create(['name' => 'Team Pool']);

        $pool->members()->create([
            'name' => 'Member A',
            'weight' => 1,
        ]);

        $pool->members()->create([
            'name' => 'Member B',
            'weight' => 3,
        ]);

        foreach (['paid', 'pending', 'refunded'] as $status) {
            $pool->contributions()->create([
                'reference' => 'con_' . $status,
                'amount_cents' => 1000,
                'status' => $status,
            ]);
        }

        $service = app(AllocationRunService::class);

        $run = $service->create($pool->id);

        $this->assertEquals(1000, $run->total_cents);

        $this->assertCount(2, $run->allocations);

        $this->assertDatabaseHas('allocations', [
            'allocation_run_id' => $run->id,
            'member_name' => 'Member A',
            'weight' => 1,
            'amount_cents' => 250,
        ]);

        $this->assertDatabaseHas('allocations', [
            'allocation_run_id' => $run->id,
            'member_name' => 'Member B',
            'weight' => 3,
            'amount_cents' => 750,
        ]);
    }

    public function test_correction_preserves_previous_allocation(): void
    {
        $pool = Pool::create(['name' => 'Team Pool']);

        $memberA = $pool->members()->create([
            'name' => 'Member A',
            'weight' => 1,
        ]);

        $pool->members()->create([
            'name' => 'Member B',
            'weight' => 1,
        ]);

        $pool->contributions()->create([
            'reference' => 'con_001',
            'amount_cents' => 1000,
            'status' => 'paid',
        ]);

        $service = app(AllocationRunService::class);

        $originalRun = $service->create($pool->id);

        // Change the member's weight.
        $memberA->update(['weight' => 3]);

        $correctedRun = $service->create(
            $pool->id,
            $originalRun->id,
            'Incorrect member weight'
        );

        $this->assertDatabaseCount('allocation_runs', 2);

        $this->assertEquals(
            $originalRun->id,
            $correctedRun->supersedes_id
        );

        $this->assertTrue(
            $originalRun->supersededBy()->exists()
        );

        $this->assertFalse(
            $correctedRun->supersededBy()->exists()
        );

        $this->assertDatabaseHas('allocations', [
            'allocation_run_id' => $originalRun->id,
            'member_id' => $memberA->id,
            'weight' => 1,
            'amount_cents' => 500,
        ]);

        $this->assertDatabaseHas('allocations', [
            'allocation_run_id' => $correctedRun->id,
            'member_id' => $memberA->id,
            'weight' => 3,
            'amount_cents' => 750,
        ]);
    }

    public function test_allocation_run_cannot_be_updated(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(\LogicException::class);

        $run->update(['total_cents' => 2000]);
    }

    public function test_allocation_run_cannot_be_deleted(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(\LogicException::class);

        $run->delete();
    }

    public function test_allocation_cannot_be_updated(): void
    {
        $run = $this->createAllocationRun();

        $allocation = $run->allocations()->firstOrFail();

        $this->expectException(\LogicException::class);

        $allocation->update(['amount_cents' => 2000]);
    }

    public function test_allocation_cannot_be_deleted(): void
    {
        $run = $this->createAllocationRun();

        $allocation = $run->allocations()->firstOrFail();

        $this->expectException(\LogicException::class);

        $allocation->delete();
    }

    private function createAllocationRun(): \App\Models\AllocationRun
    {
        $pool = Pool::create(['name' => 'Team Pool']);

        $pool->members()->create([
            'name' => 'Member A',
            'weight' => 1,
        ]);

        $pool->contributions()->create([
            'reference' => 'con_001',
            'amount_cents' => 1000,
            'status' => 'paid',
        ]);

        return app(AllocationRunService::class)->create($pool->id);
    }

    public function test_database_prevents_run_update(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(QueryException::class);

        DB::table('allocation_runs')
            ->where('id', $run->id)
            ->update(['total_cents' => 5000]);
    }

    public function test_database_prevents_run_deletion(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Allocation records are immutable');

        DB::table('allocation_runs')
            ->where('id', $run->id)
            ->delete();
    }

    public function test_database_prevents_allocation_update(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(QueryException::class);

        DB::table('allocations')
            ->where('allocation_run_id', $run->id)
            ->update(['amount_cents' => 5000]);
    }

    public function test_database_prevents_allocation_deletion(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(QueryException::class);

        DB::table('allocations')
            ->where('allocation_run_id', $run->id)
            ->delete();
    }

    public function test_second_run_requires_superseding(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'You must supersede the current allocation run.'
        );

        app(AllocationRunService::class)->create($run->pool_id);
    }

    public function test_correction_requires_reason(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'A correction reason is required.'
        );

        app(AllocationRunService::class)->create(
            $run->pool_id,
            $run->id
        );
    }

    public function test_superseded_run_cannot_be_superseded_again(): void
    {
        $run = $this->createAllocationRun();

        $service = app(AllocationRunService::class);

        $service->create(
            $run->pool_id,
            $run->id,
            'First correction'
        );

        $this->expectException(\LogicException::class);

        $service->create(
            $run->pool_id,
            $run->id,
            'Second correction'
        );
    }

    public function test_allocation_run_is_sealed(): void
    {
        $run = $this->createAllocationRun();

        $this->assertDatabaseHas('allocation_run_seals', [
            'allocation_run_id' => $run->id,
        ]);
    }

    public function test_cannot_insert_into_sealed_run(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Allocation run is sealed');

        $run->allocations()->create([
            'member_id' => 999,
            'member_name' => 'New Member',
            'weight' => 1,
            'amount_cents' => 500,
        ]);
    }

    public function test_database_prevents_seal_update(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Allocation seals are immutable');

        DB::table('allocation_run_seals')
            ->where('allocation_run_id', $run->id)
            ->update(['created_at' => now()->addDay()]);
    }

    public function test_database_prevents_seal_deletion(): void
    {
        $run = $this->createAllocationRun();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Allocation seals are immutable');

        DB::table('allocation_run_seals')
            ->where('allocation_run_id', $run->id)
            ->delete();
    }
}

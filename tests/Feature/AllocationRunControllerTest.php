<?php

namespace Tests\Feature;

use App\Models\Pool;
use App\Models\User;
use App\Services\Allocation\AllocationRunService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllocationRunControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_allocations(): void
    {
        $pool = Pool::create(['name' => 'Team Pool']);

        $this->getJson("/pools/{$pool->id}/allocations/current")
            ->assertUnauthorized();

        $this->getJson("/pools/{$pool->id}/allocations/history")
            ->assertUnauthorized();
    }

    public function test_contributor_cannot_access_allocations(): void
    {
        $user = User::factory()->create();
        $pool = Pool::create(['name' => 'Team Pool']);

        $this->actingAs($user);

        $this->getJson("/pools/{$pool->id}/allocations/current")
            ->assertForbidden();

        $this->getJson("/pools/{$pool->id}/allocations/history")
            ->assertForbidden();
    }

    public function test_admin_can_access_allocations(): void
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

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

        $service = app(AllocationRunService::class);

        $original = $service->create($pool->id);

        $corrected = $service->create(
            $pool->id,
            $original->id,
            'Correction'
        );

        $this->actingAs($admin);

        $this->getJson("/pools/{$pool->id}/allocations/current")
            ->assertOk()
            ->assertJsonPath('id', $corrected->id)
            ->assertJsonPath('total_cents', 1000)
            ->assertJsonCount(1, 'allocations');

        $this->getJson("/pools/{$pool->id}/allocations/history")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $corrected->id)
            ->assertJsonPath('1.id', $original->id);
    }

    public function test_contributor_cannot_create_allocation_run(): void
    {
        $user = User::factory()->create();

        $pool = Pool::create(['name' => 'Test Pool']);

        $this->actingAs($user)
            ->postJson("/pools/{$pool->id}/allocations")
            ->assertForbidden();
    }

    public function test_admin_can_create_allocation_run(): void
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        $pool = Pool::create(['name' => 'Test Pool']);

        $pool->members()->create([
            'name' => 'Member A',
            'weight' => 1,
        ]);

        $this->actingAs($admin)
            ->postJson("/pools/{$pool->id}/allocations")
            ->assertCreated()
            ->assertJsonPath('total_cents', 0);

        $this->assertDatabaseHas('allocation_runs', [
            'pool_id' => $pool->id,
        ]);
    }
}

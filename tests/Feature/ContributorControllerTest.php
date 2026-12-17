<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Pool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContributorControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_contributions(): void
    {
        $this->get(route('contributions.index'))
            ->assertRedirect(route('login'));
    }

    public function test_contributor_can_only_see_own_contributions(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $pool = Pool::create(['name' => 'Team Pool']);

        $user->contributions()->create([
            'pool_id' => $pool->id,
            'reference' => 'con_001',
            'amount_cents' => 1000,
            'status' => 'paid',
        ]);

        $otherUser->contributions()->create([
            'pool_id' => $pool->id,
            'reference' => 'con_002',
            'amount_cents' => 5000,
            'status' => 'paid',
        ]);

        $this->actingAs($user)
            ->get(route('contributions.index'))
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('Contributor/Index')
                    ->has('contributions', 1)
                    ->where('contributions.0.amount_cents', 1000)
            );
    }

    public function test_contribution_data_is_minimized(): void
    {
        $user = User::factory()->create();

        $pool = Pool::create(['name' => 'Team Pool']);

        $contribution = $user->contributions()->create([
            'pool_id' => $pool->id,
            'reference' => 'con_001',
            'amount_cents' => 1000,
            'status' => 'paid',
        ]);

        $this->actingAs($user)
            ->get(route('contributions.index'))
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('Contributor/Index')
                    ->has('contributions', 1)
                    ->has(
                        'contributions.0',
                        fn(Assert $item) => $item
                            ->where('amount_cents', 1000)
                            ->where('date', $contribution->created_at->toDateString())
                            ->where('status', 'paid')
                            ->where('pool_name', 'Team Pool')
                    )
                    ->missing('auth.user.id')
                    ->missing('auth.user.is_admin')
                    ->missing('auth.user.email')
            );
    }

    public function test_contributor_cannot_access_another_users_contribution_by_url(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $contribution = $otherUser->contributions()->create([
            'reference' => 'private_contribution',
            'amount_cents' => 5000,
            'status' => 'paid',
        ]);

        $this->actingAs($user)
            ->get('/contributions/' . $contribution->id)
            ->assertNotFound();
    }
}

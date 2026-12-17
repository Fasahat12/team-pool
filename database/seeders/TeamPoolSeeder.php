<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Pool;
use App\Services\Allocation\AllocationRunService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeamPoolSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $admin = User::create([
                'name' => 'Admin',
                'email' => 'admin@example.com',
                'password' => 'password',
            ]);

            $admin->is_admin = true;
            $admin->save();

            $contributor = User::create([
                'name' => 'Contributor',
                'email' => 'contributor@example.com',
                'password' => 'password',
            ]);

            $secondContributor = User::create([
                'name' => 'Second Contributor',
                'email' => 'contributor2@example.com',
                'password' => 'password',
            ]);

            $pool = Pool::create([
                'name' => 'Demo Team Pool',
            ]);

            $pool->members()->createMany([
                ['name' => 'Member A', 'weight' => 5],
                ['name' => 'Member B', 'weight' => 3],
                ['name' => 'Member C', 'weight' => 2],
            ]);

            $contributor->contributions()->createMany([
                [
                    'pool_id' => $pool->id,
                    'reference' => 'demo_001',
                    'amount_cents' => 10000,
                    'status' => 'paid',
                ],
                [
                    'pool_id' => $pool->id,
                    'reference' => 'demo_002',
                    'amount_cents' => 5000,
                    'status' => 'pending',
                ],
                [
                    'pool_id' => $pool->id,
                    'reference' => 'demo_003',
                    'amount_cents' => 2000,
                    'status' => 'refunded',
                ],
            ]);

            $secondContributor->contributions()->create([
                'pool_id' => $pool->id,
                'reference' => 'demo_004',
                'amount_cents' => 3000,
                'status' => 'pending',
            ]);

            app(AllocationRunService::class)->create($pool->id);
        });
    }
}

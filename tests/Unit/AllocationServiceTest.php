<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\Allocation\AllocationService;
use InvalidArgumentException;


class AllocationServiceTest extends TestCase
{
    private AllocationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AllocationService();
    }

    public function test_it_distributes_money_by_weight(): void
    {
        $result = $this->service->allocate(10000, [
            ['id' => 1, 'weight' => 1],
            ['id' => 2, 'weight' => 1],
            ['id' => 3, 'weight' => 2],
        ]);

        $this->assertSame([
            ['id' => 1, 'amount' => 2500],
            ['id' => 2, 'amount' => 2500],
            ['id' => 3, 'amount' => 5000],
        ], $result);
    }

    public function test_it_distributes_equally_when_weights_are_zero(): void
    {
        $result = $this->service->allocate(100, [
            ['id' => 1, 'weight' => 0],
            ['id' => 2, 'weight' => 0],
            ['id' => 3, 'weight' => 0],
        ]);

        $this->assertSame([
            ['id' => 1, 'amount' => 34],
            ['id' => 2, 'amount' => 33],
            ['id' => 3, 'amount' => 33],
        ], $result);
    }

    public function test_it_returns_empty_array_when_no_members_exist(): void
    {
        $this->assertSame(
            [],
            $this->service->allocate(100, [])
        );
    }

    public function test_it_rejects_negative_total(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->allocate(-100, [
            ['id' => 1, 'weight' => 1],
        ]);
    }

    public function test_it_rejects_negative_weights(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->allocate(100, [
            ['id' => 1, 'weight' => -1],
        ]);
    }


    public function test_it_gives_extra_cents_to_member_with_lowest_id_on_tie(): void
    {
        $result = $this->service->allocate(1, [
            ['id' => 9, 'weight' => 1],
            ['id' => 5, 'weight' => 1],
        ]);

        $this->assertSame([
            ['id' => 5, 'amount' => 1],
            ['id' => 9, 'amount' => 0],
        ], $result);
    }

    public function test_it_distributes_equally_when_weights_are_missing(): void
    {
        $result = $this->service->allocate(100, [
            ['id' => 1],
            ['id' => 2],
            ['id' => 3],
        ]);

        $this->assertSame([
            ['id' => 1, 'amount' => 34],
            ['id' => 2, 'amount' => 33],
            ['id' => 3, 'amount' => 33],
        ], $result);
    }

    public function test_allocated_amounts_always_add_up_to_total(): void
    {
        $result = $this->service->allocate(10001, [
            ['id' => 1, 'weight' => 3],
            ['id' => 2, 'weight' => 7],
            ['id' => 3, 'weight' => 4],
        ]);

        $this->assertSame(
            10001,
            array_sum(array_column($result, 'amount'))
        );
    }

}

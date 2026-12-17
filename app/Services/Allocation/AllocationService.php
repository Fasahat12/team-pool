<?php

namespace App\Services\Allocation;

use InvalidArgumentException;

class AllocationService
{
    public function allocate(int $total, array $members): array
    {
        if ($total < 0) {
            throw new InvalidArgumentException(
                'Total cannot be negative.'
            );
        }

        if (empty($members)) {
            return [];
        }

        foreach ($members as $member) {
            if (($member['weight'] ?? 0) < 0) {
                throw new InvalidArgumentException(
                    'Weight cannot be negative.'
                );
            }
        }

        $totalWeight = array_sum(
            array_column($members, 'weight')
        );

        // If all weights are zero, distribute equally.
        if ($totalWeight === 0) {
            foreach ($members as &$member) {
                $member['weight'] = 1;
            }
            unset($member);

            $totalWeight = count($members);
        }

        $allocations = [];
        $remaining = $total;

        foreach ($members as $member) {
            $weight = $member['weight'] ?? 0;

            $numerator = $total * $weight;

            $amount = intdiv($numerator, $totalWeight);
            $remainder = $numerator % $totalWeight;

            $allocations[] = [
                'id' => $member['id'],
                'amount' => $amount,
                'remainder' => $remainder,
            ];

            $remaining -= $amount;
        }

        usort($allocations, function ($a, $b) {
            return ($b['remainder'] <=> $a['remainder'])
                ?: ($a['id'] <=> $b['id']);
        });

        foreach ($allocations as $index => &$allocation) {
            if ($index < $remaining) {
                $allocation['amount']++;
            }
        }
        unset($allocation);

        usort($allocations, fn ($a, $b) => $a['id'] <=> $b['id']);

        return array_map(fn ($item) => [
            'id' => $item['id'],
            'amount' => $item['amount'],
        ], $allocations);
    }
}

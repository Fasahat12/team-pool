<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class Allocation extends Model
{
    protected $fillable = [
        'allocation_run_id',
        'member_id',
        'member_name',
        'weight',
        'amount_cents',
    ];

    protected static function booted(): void
    {
        static::updating(function ($model) {
            throw new LogicException('Allocations cannot be updated.');
        });

        static::deleting(function ($model) {
            throw new LogicException('Allocations cannot be deleted.');
        });
    }

    public function allocationRun()
    {
        return $this->belongsTo(AllocationRun::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AllocationRun extends Model
{
    protected $fillable = [
        'pool_id',
        'total_cents',
        'supersedes_id',
        'reason',
    ];

    protected static function booted(): void
    {
        static::updating(function ($model) {
            throw new LogicException('Allocation runs cannot be updated.');
        });

        static::deleting(function ($model) {
            throw new LogicException('Allocation runs cannot be deleted.');
        });
    }

    public function pool()
    {
        return $this->belongsTo(Pool::class);
    }

    public function supersedes()
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }

    public function supersededBy()
    {
        return $this->hasOne(self::class, 'supersedes_id');
    }

    public function allocations()
    {
        return $this->hasMany(Allocation::class);
    }
}

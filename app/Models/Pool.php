<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pool extends Model
{
    protected $fillable = [
        'name',
    ];

    public function members()
    {
        return $this->hasMany(Member::class);
    }

    public function contributions()
    {
        return $this->hasMany(Contribution::class);
    }

    public function allocationRuns()
    {
        return $this->hasMany(AllocationRun::class);
    }

    public function currentAllocationRun()
    {
        return $this->hasOne(AllocationRun::class)
            ->whereDoesntHave('supersededBy');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    protected $fillable = [
        'pool_id',
        'name',
        'weight',
    ];

    public function pool()
    {
        return $this->belongsTo(Pool::class);
    }
}

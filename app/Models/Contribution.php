<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contribution extends Model
{
    protected $fillable = [
    'reference',
    'amount_cents',
    'status',
    ];
}

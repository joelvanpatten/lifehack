<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sp500Quote extends Model
{
    use HasFactory;

    protected $table = 'sp500_quotes';

    protected $fillable = [
        'open',
        'high',
        'low',
        'close',
        'volume',
        'quote_date',
        'source',
        'as_of_date',
        'fetched_at',
    ];

    protected $casts = [
        'quote_date' => 'date:Y-m-d',
        'as_of_date' => 'date:Y-m-d',
        'fetched_at' => 'datetime',
    ];
}

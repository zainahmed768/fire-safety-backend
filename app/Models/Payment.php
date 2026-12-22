<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'chapter_id',
        'certificate_id',
        'price',
        'type',
        'stripe_charge_id',
    ];

}

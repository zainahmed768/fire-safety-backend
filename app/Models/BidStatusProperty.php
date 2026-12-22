<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BidStatusProperty extends Model
{
    use HasFactory;

    protected $guarded;

    public function bidStatus()
    {
        return $this->hasOne(BidStatus::class,'id','bid_status_id');
    }

    public function bid()
    {
        return $this->hasOne(Bid::class,'id','bid_id');
    }
}

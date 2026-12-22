<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $guarded;

    protected $appends = ['booking_id'];

    public function getBookingIdAttribute() {
        return "#AC-".$this->id;
    }

    public function traveller()
    {
        return $this->belongsTo(User::class,'traveller_id');
    }

    public function property_owner()
    {
        return $this->belongsTo(User::class,'property_owner_id');
    }

    public function property()
    {
        return $this->belongsTo(PropertyListing::class,'property_id');
    }

    public function bid()
    {
        return $this->belongsTo(Bid::class,'bid_id');
    }
}

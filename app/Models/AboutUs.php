<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AboutUs extends Model
{
    use HasFactory;
    protected $guarded = [];

    protected $appends = [
        'section_one_image_url',
        'section_one_image_two_url',
        'section_five_image_url',
    ];


    public function getSectionOneImageUrlAttribute()
    {
        return asset('uploads/front/' . $this->section_one_image);
    }
    public function getSectionOneImageTwoUrlAttribute()
    {
        return asset('uploads/front/' . $this->section_one_image_two);
    }
    public function getSectionFiveImageUrlAttribute()
    {
        return asset('uploads/front/' . $this->section_five_image);
    }

}

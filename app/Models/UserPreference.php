<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    use HasFactory;

    protected $guarded;

    protected $appends = ['amenities_relation','features_relation','safety_measure_relation'];

    public function getAmenitiesAttribute($value) {
        return json_decode($value);
    }

    public function getFeaturesAttribute($value) {
        return json_decode($value);
    }

    public function getSafetyMeasureAttribute($value) {
        return json_decode($value);
    }

    public function getAmenitiesRelationAttribute()
    {
        return PropertyAmenities::whereIn('id', $this->amenities)->get();
    }

    public function getFeaturesRelationAttribute()
    {
        return PropertyFeature::whereIn('id', $this->features)->get();
    }

    public function getSafetyMeasureRelationAttribute()
    {
        return PropertySafety::whereIn('id', $this->safety_measure)->get();
    }

    public function viewPreferenceRelation()
    {
        return $this->hasOne(PropertyView::class,'id','view_preference');
    }
}

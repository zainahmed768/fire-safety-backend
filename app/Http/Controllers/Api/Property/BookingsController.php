<?php

namespace App\Http\Controllers\Api\Property;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdateBidStatusRequest;
use App\Http\Requests\UpdatePropertyDateRequest;
use App\Models\Bid;
use App\Models\BidStatus;
use App\Models\BidStatusProperty;
use App\Models\Booking;
use App\Models\PropertyListing;
use App\Models\UnavailableDate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class BookingsController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $currentDate = Carbon::now();
//            $pastBookings = Booking::with('traveller','property_owner','property')->where('property_owner_id',$request->user()->id)->where('check_out_date', '<', $currentDate)->get();
            $pastBookings = Booking::orderBy('id','desc')->with('traveller','property_owner','property.tags','bid.viewPreferenceRelation')->where('property_owner_id',$request->user()->id)
                ->where(function ($query){
                    $query->where('status','cancelled');
                })->orwhere(function ($query) use ($currentDate){
                    $query->where('check_out_date', '<', $currentDate);
                })->orderBy('id', 'desc')->get();
            $upcomingBookings = Booking::with('traveller','property_owner','property.tags','bid.viewPreferenceRelation')
                ->where('status',null)
                ->where('property_owner_id',$request->user()->id)
                ->where('check_in_date', '>', $currentDate)->orderBy('id', 'desc')->get();
            $progressBookings = Booking::orderBy('id','desc')->with('traveller','property_owner','property.tags','bid.viewPreferenceRelation')->where('property_owner_id',$request->user()->id)
                ->where('check_in_date', '<=', $currentDate)->where('check_out_date', '>', $currentDate)->where('status',null)->get();
            return $this->respond( [
                'past_bookings' => $pastBookings,
                'upcoming_bookings' => $upcomingBookings,
                'progress_bookings' => $progressBookings,
            ], [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function show(Request $request)
    {
        try {
            $getUserData = Booking::with('traveller','property_owner','property','bid.viewPreferenceRelation')->find($request->id);
            if (!$getUserData) {
                return $this->respondNotFound();
            }
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }


    public function getUnAvailableProperties(Request $request)
    {
        try {
            $getUserData = UnavailableDate::where('property_id',$request->property_id)->get();
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function updatePropertyStatus(UpdatePropertyDateRequest $request)
    {
        try {
            $property = PropertyListing::find($request->property_id);
            if (!$property) {
                return $this->respondNotFound();
            }

            if ($request->type == 'unavailable') {
                $st = UnavailableDate::where('property_id',$request->property_id)->where('date',$request->date)->first();
                if ($st) {
                    return $this->respondBadRequest([],false,'Date Already UnAvailable');
                }

                $data = [
                    'user_id' => $request->user()->id,
                    'property_id' => $request->property_id,
                    'date' => $request->date,
                ];

                $d = UnavailableDate::create($data);

                return $this->respond($d, [], true, 'Date UnAvailable Successfully');
            } elseif ($request->type == 'available') {
                $st = UnavailableDate::where('property_id',$request->property_id)->where('date',$request->date)->first();
                if ($st) {
                    $st->delete();
                    return $this->respond([], [], true, 'Date Mark As Available Successfully');
                } else {
                    return $this->respondBadRequest([],false,'No Available Date Found On this Selected Property');
                }
            }
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
}

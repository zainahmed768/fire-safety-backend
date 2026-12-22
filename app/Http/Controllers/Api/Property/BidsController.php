<?php

namespace App\Http\Controllers\Api\Property;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\StoreBidRequest;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdateBidStatusRequest;
use App\Models\Bid;
use App\Models\BidStatus;
use App\Models\BidStatusProperty;
use App\Models\PropertyListing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class BidsController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $timestamp = Carbon::now()->subMinutes(60);
            $userId = $request->user()->id;
            $nBids = [];
            $getBids = BidStatus::where('status', 'reject')->where('property_owner', $request->user()->id)->get();
            if ($getBids) {
                foreach ($getBids as $getBid) {
                    $nBids[] = $getBid->bid_id;
                }
            }
            $getUserData = Bid::with('user')->orderBy('id','desc')->whereNotIn('id',$nBids)->where('status', 'pending')->whereNotIn('user_id',[$request->user()->id])->get();
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function homeApi(Request $request)
    {
        try {
            $getUserData['earnings'] = '250';
            $getUserData['discount_given'] = '50';
            $getUserData['total_bookings'] = '24';
            $getUserData['avg_ratings'] = '4.5';
            $nBids = [];
            $timestamp = Carbon::now()->subMinutes(60);
            $getBids = BidStatus::where('status', 'reject')->where('property_owner', $request->user()->id)->get();
            if ($getBids) {
                foreach ($getBids as $getBid) {
                    $nBids[] = $getBid->bid_id;
                }
            }
//            $getUserData = Bid::with('user')->where('status', 'pending')->where('created_at', '>=', $timestamp)->get();
            $getUserData['bids'] = Bid::with('user')->orderBy('id','desc')->whereNotIn('id',$nBids)->where('status', 'pending')->whereNotIn('user_id',[$request->user()->id])->limit(4)->get();
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function show(Request $request)
    {
        try {
            $getUserData = Bid::with('user','viewPreferenceRelation')->find($request->id);
            if (!$getUserData) {
                return $this->respondNotFound();
            }
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function store(StoreBidRequest $request)
    {
        try {
            DB::beginTransaction();
            $userData = $request->only(['number_of_nights', 'checkin','checkout','no_of_children','no_of_adult','price_per_night','city','zip_code','location','no_of_beds',
                'no_of_baths','view_preference']);
            $userData['user_id'] =  $request->user()->id;
            $userData['amenities'] =  json_encode($request->amenities);
            $userData['features'] =  json_encode($request->features);
            $userData['safety_measures'] =  json_encode($request->safety_measures);

            $data = Bid::create($userData);
            DB::commit();
            return $this->respond($data, [], true, 'Bid Created Successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function updateBid(UpdateBidStatusRequest $request)
    {
        try {
            $bid = Bid::find($request->bid_id);
            if (!$bid) {
                return $this->respondNotFound();
            }

            $st = BidStatus::where('bid_id',$request->bid_id)->where('property_owner',$request->user()->id)->first();
            if ($st) {
                return $this->respondBadRequest([],false,'Already Submitted');
            }
            if ($request->status == 'reject') {
                $bid = Bid::find($request->bid_id);
                $data = [
                    'bid_id' => $request->bid_id,
                    'user_id' => $bid->user_id,
                    'status' => $request->status,
                    'property_owner' => $request->user()->id,
                ];

                $created = BidStatus::create($data);

                return $this->respond($created, [], true, 'Bid Rejected Successfully');

            } else {
                $bid = Bid::find($request->bid_id);
                $data = [
                    'bid_id' => $request->bid_id,
                    'user_id' => $bid->user_id,
                    'status' => $request->status,
                    'property_owner' => $request->user()->id,
                    'is_discount' => $request->is_discount,
                    'discount' => $request->discount,
                    'discount_type' => $request->discount_type,
                ];

                $created = BidStatus::create($data);

                foreach ($request->property_ids as $property_ids) {
                    $data2 = [
                        'bid_id' => $request->bid_id,
                        'bid_status_id' => $created->id,
                        'property_id' => $property_ids,
                    ];

                    BidStatusProperty::create($data2);
                }

                return $this->respond($created, [], true, 'Bid Accepted Successfully');
            }
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
}

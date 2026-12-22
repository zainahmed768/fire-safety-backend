<?php

namespace App\Http\Controllers\Api\Traveller;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\StoreBidRequest;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdateBidStatusRequest;
use App\Models\Bid;
use App\Models\BidStatus;
use App\Models\BidStatusProperty;
use App\Models\PropertyListing;
use App\Models\User;
use App\Models\UserPreference;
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
//            $getUserData = Bid::with('user')->where('status', 'pending')->where('created_at', '>=', $timestamp)->get();
            $getUserData = Bid::with('user')->where('status', 'pending')->where('user_id',$request->user()->id)->get();
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function getCurrentBid(Request $request)
    {
        try {
            $getUserData = Bid::with('user')->where('status', 'pending')->where('user_id',$request->user()->id)->first();
            if (!$getUserData) {
                $this->respondNotFound();
            }
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function getProperties(Request $request)
    {
        try {
            $properties = [];
            $getUserData = Bid::with('user')->where('status', 'pending')->where('user_id',$request->user()->id)->first();
            if (!$getUserData) {
                return $this->respond([],[],false,'Records Not Found');
            }
            $bidStatus = BidStatus::where('bid_id',$getUserData->id)->first();
            $bidProperties = BidStatusProperty::where('bid_id',$getUserData->id)->get();
            foreach ($bidProperties as $bidProperty) {
                $pro = PropertyListing::with('bidStatusProperty.bidStatus','bidStatusProperty.bid.viewPreferenceRelation','propertyViewRelation','propertyTypeRelation','reviews','user','tags')->where(function ($query) use ($request) {
                    if ($request->has('tags') && !empty($request->input('tags'))) {
                        $query->where('tags',$request->input('tags'));
//                        $query->where('first_name', 'like', '%'.$request->input('search').'%')
                    }

                    if ($request->has('type') && !empty($request->input('type'))) {
                        $query->where('type',$request->input('type'));
                    }

                    if ($request->has('min_amount') && $request->has('max_amount')) {
                        $query->whereBetween('price_per_night',[(int)$request->input('min_amount'),(int)$request->input('max_amount')]);
                    }

                    if ($request->has('no_of_beds') && !empty($request->input('no_of_beds'))) {
                        $query->where('no_of_beds',$request->input('no_of_beds'));
                    }

                    if ($request->has('no_of_baths') && !empty($request->input('no_of_baths'))) {
                        $query->where('no_of_baths',$request->input('no_of_baths'));
                    }

                    if ($request->has('amenities') && !empty($request->input('amenities'))) {
                        $query->whereJsonContains('amenities',$request->input('amenities'));
                    }

                    if ($request->has('safety_measures') && !empty($request->input('safety_measures'))) {
                        $query->whereJsonContains('safety_measures',$request->input('safety_measures'));
                    }
                })->where('id',$bidProperty->property_id)->first();
                if ($pro) {
                    $properties[] = $pro;
                }
            }
            return $this->respond($properties, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function show(Request $request)
    {
        try {
            $getUserData = Bid::with('user')->find($request->id);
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

            $bidExist =  Bid::where('user_id',$request->user()->id)->where('status','pending')->first();
            if ($bidExist) {
                return $this->respondBadRequest([],false,'Another Bid Already In Process');
            }
            $userData = $request->only(['number_of_nights', 'checkin','checkout','no_of_children','no_of_adult','price_per_night','city','zip_code','location','no_of_beds',
                'no_of_baths','view_preference','longitude','latitude','miles']);
            $userData['user_id'] =  $request->user()->id;
            if($request->amenities) {
                $userData['amenities'] =  json_encode($request->amenities);
            } else {
                $userData['amenities'] =  json_encode([]);
            }
            if ($request->features) {
                $userData['features'] =  json_encode($request->features);
            } else {
                $userData['features'] =  json_encode([]);
            }

            if ($request->safety_measure) {
                $userData['safety_measure'] =  json_encode($request->safety_measure);
            } else {
                $userData['safety_measure'] =  json_encode([]);
            }


            $data = Bid::create($userData);
            if ($request->is_save_preference == "true") {
                $check = UserPreference::where('user_id',$request->user()->id)->first();
                if (!$check) {
                    $userData2 = $request->only(['price_per_night', 'city','zip_code','location','no_of_beds','no_of_baths','view_preference','no_of_children','longitude','latitude','miles']);
                    $userData2['user_id'] =  $request->user()->id;
                    $userData2['no_of_adults'] =  $request->no_of_adult;
                    if($request->amenities) {
                        $userData2['amenities'] =  json_encode($request->amenities);
                    } else {
                        $userData2['amenities'] =  json_encode([]);
                    }
                    if ($request->features) {
                        $userData2['features'] =  json_encode($request->features);
                    } else {
                        $userData2['features'] =  json_encode([]);
                    }

                    if ($request->safety_measure) {
                        $userData2['safety_measure'] =  json_encode($request->safety_measure);
                    } else {
                        $userData2['safety_measure'] =  json_encode([]);
                    }
                    $data = UserPreference::create($userData2);
                } else {
                    $userData2 = $request->only(['price_per_night', 'city','zip_code','location','no_of_beds','no_of_baths','view_preference','no_of_children']);
                    $userData2['user_id'] =  $request->user()->id;
                    $userData2['no_of_adults'] =  $request->no_of_adult;
                    if($request->amenities) {
                        $userData2['amenities'] =  json_encode($request->amenities);
                    } else {
                        $userData2['amenities'] =  json_encode([]);
                    }
                    if ($request->features) {
                        $userData2['features'] =  json_encode($request->features);
                    } else {
                        $userData2['features'] =  json_encode([]);
                    }

                    if ($request->safety_measure) {
                        $userData2['safety_measure'] =  json_encode($request->safety_measure);
                    } else {
                        $userData2['safety_measure'] =  json_encode([]);
                    }
                    $data = UserPreference::where('user_id',$request->user()->id)->update($userData2);
                }
            }
            DB::commit();
            return $this->respond($data, [], true, 'Bid Created Successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function getPrefences(Request $request)
    {
        try {
            $getUserData = UserPreference::with('viewPreferenceRelation')->where('user_id',$request->user()->id)->first();
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }


    public function updatePrefences(Request $request)
    {
        try {
            DB::beginTransaction();
            $check = UserPreference::where('user_id',$request->user()->id)->first();
            if (!$check) {
                $userData = $request->only(['price_per_night', 'city','zip_code','location','no_of_beds','no_of_baths','view_preference','no_of_adults','no_of_children','longitude','latitude','miles']);
                $userData['user_id'] =  $request->user()->id;
                if($request->amenities) {
                    $userData['amenities'] =  json_encode($request->amenities);
                } else {
                    $userData['amenities'] =  json_encode([]);
                }
                if ($request->features) {
                    $userData['features'] =  json_encode($request->features);
                } else {
                    $userData['features'] =  json_encode([]);
                }

                if ($request->safety_measure) {
                    $userData['safety_measure'] =  json_encode($request->safety_measure);
                } else {
                    $userData['safety_measure'] =  json_encode([]);
                }
                $data = UserPreference::create($userData);
                DB::commit();
                return $this->respond($data, [], true, 'Preference Created Successfully');
            } else {
                $userData = $request->only(['price_per_night', 'city','zip_code','location','no_of_beds','no_of_baths','view_preference','no_of_adults','no_of_children','longitude','latitude','miles']);
                $userData['user_id'] =  $request->user()->id;
                if($request->amenities) {
                    $userData['amenities'] =  json_encode($request->amenities);
                } else {
                    $userData['amenities'] =  json_encode([]);
                }
                if ($request->features) {
                    $userData['features'] =  json_encode($request->features);
                } else {
                    $userData['features'] =  json_encode([]);
                }

                if ($request->safety_measure) {
                    $userData['safety_measure'] =  json_encode($request->safety_measure);
                } else {
                    $userData['safety_measure'] =  json_encode([]);
                }
                $data = UserPreference::where('user_id',$request->user()->id)->update($userData);
                DB::commit();
                return $this->respond($data, [], true, 'Preference Updated Successfully');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }


    public function cancelBid(Request $request)
    {
        try {
            DB::beginTransaction();
            $userData['status'] =  'cancelled';
            $bid = Bid::OrderBy('id','desc')->where('status','pending')->where('user_id',$request->user()->id)->first();
            if (!$bid) {
                return $this->respondNotFound();
            }
            $data = Bid::where('id',$bid->id)->update($userData);
            DB::commit();
            return $this->respond($data, [], true, 'Bid Cancelled Successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }
}

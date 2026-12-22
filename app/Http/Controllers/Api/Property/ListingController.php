<?php

namespace App\Http\Controllers\Api\Property;

use App\Models\Bid;
use Illuminate\Http\Request;
use App\Models\PropertyListing;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\DeleteFileRequest;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\UpdatePropertyRequest;

class ListingController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $getUserData = PropertyListing::with('propertyViewRelation', 'propertyTypeRelation', 'reviews', 'user', 'tags')->where('user_id', $request->user()->id)->get();
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    private function calculateDistance($latFrom, $lonFrom, $latTo, $lonTo)
    {
        $earthRadius = 3958.8; // Radius of the Earth in miles

        $dLat = deg2rad($latTo - $latFrom);
        $dLon = deg2rad($lonTo - $lonFrom);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($latFrom)) * cos(deg2rad($latTo)) *
            sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c; // Distance in miles
    }

    public function listingByMiles(Request $request)
    {
        try {
            // Get user ID
            $userId = $request->user()->id;
            $bidId = $request->bid;

            $bid = Bid::find($bidId);

            // Check if the bid exists
            if (!$bid) {
                return $this->respondNotFound([], [], false, 'Bid not found');
            }

            // Get properties for the user
            // $properties = PropertyListing::with('propertyViewRelation', 'propertyTypeRelation', 'reviews', 'user', 'tags')
            //     ->where('user_id', $userId)
            //     ->get();
            $properties = PropertyListing::with('propertyViewRelation', 'propertyTypeRelation', 'reviews', 'user', 'tags')->where('user_id', $userId)->get();

            // Get bids with their latitude and longitude
            // $bids = Bid::select('latitude', 'longitude', 'miles')->where('user_id', $userId)->get();

            // Array to hold filtered properties
            $filteredProperties = [];

            // Check if there are bids
            // if ($bids->isEmpty()) {
            //     return $this->respond($filteredProperties, [], true, 'No bids available');
            // }

            // Loop through each property and calculate distance to bids
            foreach ($properties as $property) {
                $distance = $this->calculateDistance($property->latitude, $property->longitude, $bid->latitude, $bid->longitude);

                // Log the calculated distance for debugging
                // \Log::info("Property ID: {$property->id}, Bid ID: {$bid->id}, Distance: {$distance}, Miles: {$bid->miles}");

                // Check if the distance is less than or equal to the bid miles
                if ($distance <= $bid->miles) {
                    $filteredProperties[] = $property; // Add property if within distance
                    break; // Exit the inner loop if one bid matches
                }
            }

            // Return filtered properties
            return $this->respond($filteredProperties, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function show(Request $request)
    {
        try {
            $getUserData = PropertyListing::with('propertyViewRelation', 'propertyTypeRelation', 'reviews', 'user', 'tags')->find($request->id);
            if (!$getUserData) {
                return $this->respondNotFound();
            }
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function store(StorePropertyRequest $request)
    {
        try {
            DB::beginTransaction();
            $userData = $request->only([
                'name',
                'type',
                'city',
                'zip_code',
                'address',
                'description',
                'tags',
                'max_no_of_person',
                'max_no_of_children',
                'no_of_adults',
                'no_of_beds',
                'no_of_baths',
                'property_view',
                'price_per_night',
                'discount_price',
                'min_price_bid_consideration',
                'instruction',
                'longitude',
                'latitude',
                'miles'
            ]);
            $userData['user_id'] =  $request->user()->id;

            // Ensure these are arrays or convert them from strings
            $userData['amenities'] = is_array($request->amenities) ? json_encode($request->amenities) : json_encode(explode(',', $request->amenities));
            $userData['features'] = is_array($request->features) ? json_encode($request->features) : json_encode(explode(',', $request->features));
            $userData['safety_measures'] = is_array($request->safety_measures) ? json_encode($request->safety_measures) : json_encode(explode(',', $request->safety_measures));

            // Images
            $media = [];
            if ($request->images) {
                foreach ($request->images as $image) {
                    $fileName = rand() . 'i.' . $image->getClientOriginalExtension();
                    $image->move(public_path('uploads/property'), $fileName);
                    $media[] = "property/" . $fileName;
                }
            }
            $userData['images'] =  json_encode($media);

            // Documents
            $docu = [];
            if ($request->document) {
                foreach ($request->document as $document) {
                    $fileName2 = rand() . 'i.' . $document->getClientOriginalExtension();
                    $document->move(public_path('uploads/property'), $fileName2);
                    $docu[] = "property/" . $fileName2;
                }
            }
            $userData['document'] =  json_encode($docu);

            // Tax documents
            $taxDocu = [];
            if ($request->tax_document) {
                foreach ($request->tax_document as $tax_document) {
                    $fileName3 = rand() . 'i.' . $tax_document->getClientOriginalExtension();
                    $tax_document->move(public_path('uploads/property'), $fileName3);
                    $taxDocu[] = "property/" . $fileName3;
                }
            }
            $userData['tax_document'] =  json_encode($taxDocu);

            // Create Property Listing
            $data = PropertyListing::create($userData);
            DB::commit();
            return $this->respond($data, [], true, 'Property Listing Created Successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }


    public function update(UpdatePropertyRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = PropertyListing::where('id', $request->id)->first();
            if (!$data) {
                return $this->respondNotFound();
            }
            $preImage = $data->images;
            $preDocument = $data->document;
            $preTaxDocument = $data->tax_document;
            $userData = $request->only([
                'name',
                'type',
                'city',
                'zip_code',
                'address',
                'description',
                'tags',
                'max_no_of_person',
                'max_no_of_children',
                'no_of_adults',
                'no_of_beds',
                'no_of_baths',
                'property_view',
                'price_per_night',
                'discount_price',
                'min_price_bid_consideration',
                'instruction',
                'longitude',
                'latitude',
                'miles'
            ]);
            $userData['user_id'] =  $request->user()->id;
            $userData['amenities'] =  is_array($request->amenities) ? json_encode($request->amenities) : json_encode(explode(',', $request->amenities));
            $userData['features'] =  is_array($request->features) ? json_encode($request->features) : json_encode(explode(',', $request->features));
            $userData['safety_measures'] =  is_array($request->safety_measures) ? json_encode($request->safety_measures) : json_encode(explode(',', $request->safety_measures));
            $media = [];
            if ($request->images) {
                foreach ($request->images as $image) {
                    $fileName = rand() . 'i.' . $image->getClientOriginalExtension();
                    $image->move(public_path('uploads/property'), $fileName);
                    $media[] = "property/" . $fileName;
                }
                $d = array_merge($media, $preImage);
                $userData['images'] =  json_encode($d);
            }

            $docu = [];
            if ($request->document) {
                foreach ($request->document as $document) {
                    $fileName2 = rand() . 'i.' . $document->getClientOriginalExtension();
                    $document->move(public_path('uploads/property'), $fileName2);
                    $docu[] = "property/" . $fileName2;
                }
                $d2 = array_merge($docu, $preDocument);
                $userData['document'] =  json_encode($d2);
            }

            $taxDocu = [];
            if ($request->tax_document) {
                foreach ($request->tax_document as $tax_document) {
                    $fileName3 = rand() . 'i.' . $tax_document->getClientOriginalExtension();
                    $tax_document->move(public_path('uploads/property'), $fileName3);
                    $taxDocu[] = "property/" . $fileName3;
                }
                $d3 = array_merge($taxDocu, $preTaxDocument);
                $userData['tax_document'] =  json_encode($d3);
            }
            $data = PropertyListing::where('id', $request->id)->update($userData);
            $data = PropertyListing::where('id', $request->id)->first();
            DB::commit();
            return $this->respond($data, [], true, 'Property Listing Successfully Updated');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function delete(Request $request)
    {
        try {
            $getUserData = PropertyListing::find($request->id);
            if ($getUserData) {
                $getUserData->delete();
                return $this->respond([], [], true, 'Success');
            }
            return $this->respondNotFound();
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function deleteFile(DeleteFileRequest $request)
    {
        try {
            $getUserData = PropertyListing::find($request->id);
            $images2 = [];
            if ($getUserData) {
                if ($request->type == 'image') {
                    $images = $getUserData->images;
                    foreach ($images as $image) {
                        if ($image != $request->file) {
                            $images2[] = $image;
                        }
                    }
                    PropertyListing::where('id', $request->id)->update(['images' => json_encode($images2)]);
                } elseif ($request->type == 'document') {
                    $images = $getUserData->document;
                    foreach ($images as $image) {
                        if ($image != $request->file) {
                            $images2[] = $image;
                        }
                    }
                    PropertyListing::where('id', $request->id)->update(['document' => json_encode($images2)]);
                } elseif ($request->type == 'tax_document') {
                    $images = $getUserData->tax_document;
                    foreach ($images as $image) {
                        if ($image != $request->file) {
                            $images2[] = $image;
                        }
                    }
                    PropertyListing::where('id', $request->id)->update(['tax_document' => json_encode($images2)]);
                }
                return $this->respond([], [], true, 'Success');
            }
            return $this->respondNotFound();
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
}

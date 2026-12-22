<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController;
use App\Http\Controllers\Controller;
use App\Models\AboutUs;
use App\Models\Blog;
use App\Models\ContactUs;
use App\Models\Faq;
use App\Models\Page;
use App\Models\PropertyAmenities;
use App\Models\PropertyFeature;
use App\Models\PropertyListing;
use App\Models\PropertySafety;
use App\Models\PropertyTag;
use App\Models\PropertyType;
use App\Models\PropertyView;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SiteController extends BaseController
{
    public function showPages()
    {
        try {
            $data = Page::where('status', 'published')->get();
            return $this->respond($data, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function showSinglePage(Request $request)
    {
        try {
            $slug = $request->route('slug');
            $page = Page::whereSlug($slug)->first();
            // dd($page);
            return $this->respond($page, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function showFaq()
    {
        try {
            $data = Faq::where('status', 'published')->get();
            return $this->respond($data, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
    public function showBlog()
    {
        try {
            $data = Blog::where('status', 'published')->get();
            return $this->respond($data, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
    public function showTestimonial()
    {
        try {
            $data = Testimonial::where('status', 'published')->get();
            return $this->respond($data, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
    public function contactUs(Request $request)
    {
        DB::beginTransaction();
        try {
            $validator = Validator::make($request->all(), [
                'first_name' => 'required',
                'email' => 'required|email',
                'last_name' => 'required',
                'phone' => 'required',
                'message' => 'required',
            ]);
            if ($validator->fails()) {
                return $this->respondBadRequest($validator->errors());
            }
            $data = $request->only('first_name', 'email', 'phone', 'last_name', 'message');
            ContactUs::create($data);
            DB::commit();
            return $this->respond([], [], true, 'Thank you, We’ve received your contact query and will contact you soon.');
        } catch (Exception $e) {
            DB::rollback();
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function getSite()
    {
        try {
            $data = SiteSetting::latest()->first();
            $data['platform_fee'] = 1;
            return $this->respond($data, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
    public function getAboutUs()
    {
        try {
            $data = AboutUs::query()->first() ?? AboutUs::create();
            return $this->respond($data, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
    public function getReviews()
    {
        try {
            $data = Review::with('user')->get();
            return $this->respond($data, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function getPropertyDropdown()
    {
        try {
            $data['property_types'] = PropertyType::get();
            $data['property_tags'] = PropertyTag::get();
            $data['property_views'] = PropertyView::get();
            $data['property_features'] = PropertyFeature::get();
            $data['property_amenities'] = PropertyAmenities::get();
            $data['property_safety'] = PropertySafety::get();
            $data['properties_count'] = PropertyListing::count();
            $data['admin_fee'] = 0.10;
            return $this->respond($data, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
}

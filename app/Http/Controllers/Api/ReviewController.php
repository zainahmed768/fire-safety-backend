<?php

namespace App\Http\Controllers\Api;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ReviewController extends BaseController
{
    public function myReviews()
    {
        try {

            $reviews = Auth::user()->reviews();
            if ($reviews) {
                return $this->respond($reviews, [], true, __('Data Retrieved'));
            } else {
                return $this->respond([], "Reviews Not Found", false, __('Reviews Not Found'));
            }
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function store(Request $request)
    {
        // Validate the request data
        $validatedData = $request->validate([
            'rating' => ['required', 'numeric', 'between:1,5'],
            'content' => ['required', 'string', 'max:2000'],
            'course_id' => ['required', 'exists:courses,id'],
        ]);

        try {
            // Create the review for the authenticated user
            $review = Auth::user()->reviews()->create($validatedData);

            // Return a successful response
            return $this->respond(
                $review,
                [],
                true,
                __('Review Submitted Successfully')
            );

        } catch (Exception $e) {
            // Log the exception for debugging
            Log::error('Review submission failed: ' . $e->getMessage(), [
                'user_id' => Auth::id(),
                'data' => $validatedData,
            ]);

            // Return an internal server error response
            return $this->respondInternalError(__('Failed to submit review. Please try again later.'));
        }
    }
}

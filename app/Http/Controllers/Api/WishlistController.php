<?php

namespace App\Http\Controllers\Api;

use App\Models\Course;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends BaseController
{
    /**
     * Show the logged-in user's wishlist.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $wishlist = Wishlist::where('user_id', $userId)->with('course')->get();
        return $this->respond($wishlist, [], true, __('Wishlist retrieved successfully.'));
    }

    /**
     * Add a course to the wishlist.
     */
    public function add(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $userId = $request->user()->id;
        $courseId = $request->course_id;

        if (Wishlist::where('user_id', $userId)->where('course_id', $courseId)->exists()) {
            return $this->respond([], [], false, __('Course already added to wishlist.'));
        }

        $wishlist = Wishlist::create([
            'user_id' => $userId,
            'course_id' => $courseId,
        ]);

        return $this->respond($wishlist->load('user', 'course'), [], true, __('Course added to wishlist successfully.'));
    }

    /**
     * Remove a course from the wishlist.
     */
    public function remove(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $userId = $request->user()->id;
        $courseId = $request->course_id;

        Wishlist::where('user_id', $userId)->where('course_id', $courseId)->delete();

        return $this->respond([], [], true, __('Course removed from wishlist successfully.'));
    }
}

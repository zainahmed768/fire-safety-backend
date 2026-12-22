<?php

namespace App\Http\Controllers\Api\Course;

use App\Http\Controllers\Api\BaseController;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Order;
use App\Models\UserCourse;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Http\Request;

class CourseApiController extends BaseController
{
    public function getAllCourses(Request $request)
    {
        try {

            $search = request('search');
            $sortBy = request('sortBy');
            $allCourses = Course::published()
                ->with('chapters', 'chapters.quizes')
                ->when($search, function ($query) use ($search) {
                    $query->where('title', 'LIKE', '%' . $search . '%');
                })->when($sortBy, function ($query) use ($sortBy) {
                if ($sortBy === 'low_to_high') {
                    $query->orderBy('price', 'asc');
                } elseif ($sortBy === 'high_to_low') {
                    $query->orderBy('price', 'desc');
                }
            })->paginate(6);
            return $this->respond($allCourses, [], true, __('Data Retrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function getSingleCourse(Request $request)
    {

        try {

            $id = request('id');
            $course = Course::published()
                ->where("id", $id)
                ->with(["reviews.user", "chapters"])
                ->withAvg("reviews", "rating")
                ->first();
            if ($course) {
                return $this->respond($course, [], true, __('Data Retrieved'));
            } else {
                return $this->respond([], "Course Not Found", false, __('Course Not Found'));
            }
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    // public function myCourses()
    // {
    //     try {

    //         $courses = Order::with(['orderDetail.course', 'orderDetail.course.chapters'])
    //             ->where('user_id', auth()->id())
    //             ->get()
    //             ->pluck('orderDetail.*.course')
    //             ->filter()
    //             ->flatten()
    //             ->unique();
    //         if ($courses) {
    //             return $this->respond($courses, [], true, __('Data Retrieved'));
    //         } else {
    //             return $this->respond([], "Courses Not Found", false, __('Courses Not Found'));
    //         }
    //     } catch (\Exception $e) {
    //         return $this->respondInternalError($e->getMessage());
    //     }
    // }
    public function myCourses()
    {
        try {
            // Fetch courses associated with the user's orders
            $courses = Order::with(['orderDetail.course', 'orderDetail.course.chapters'])
                ->where('user_id', auth()->id())
                ->get()
                ->pluck('orderDetail.*.course') // Pluck courses from order details
                ->flatten() // Flatten nested arrays
                ->filter(function ($course) { // Exclude null values explicitly
                    return !is_null($course);
                })
                ->filter(function ($course) {
                    return $course->status === 'published';
                })
                ->unique();

            if ($courses->isNotEmpty()) {
                return $this->respond($courses->values(), [], true, __('Data Retrieved')); // Use values() to reindex
            } else {
                return $this->respond([], "Courses Not Found", false, __('Courses Not Found'));
            }
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function courseDetail(Course $course)
    {
        try {
            $user = auth()->user();
            if ($course->status !== 'published') {
                return $this->respond([], "Course Not Found", false, __('Course Not Found'));
            }

            $course->load([
                'certificates',
                'chapters',
                'chapters.quizes',
            ])->loadCount([
                'chapters', // Counts total chapters
                'chapters as quizzes_count' => function ($query) {
                    $query->withCount('quizes'); // Count quizzes inside chapters
                },
            ]);
            if ($course) {
                $data = [
                    'course' => $course,
                    'chaptersCovered' => $course->getChaptersCoveredForUser($user),
                    'quizTotalMarks' => $course->getQuizTotalMarksForUser($user),
                    'achievedMarks' => $course->getAchievedMarksForUser($user),
                    'quizPercentage' => $course->getQuizPercentageForUser($user),
                    'chapterScores' => $course->getChapterScoresForUser($user),
                ];
                return $this->respond($data, [], true, __('Data Retrieved'));
            } else {
                return $this->respond([], "Course Not Found", false, __('Course Not Found'));
            }
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function myCertificate()
    {
        try {
            $user = auth()->user();
            $this->ensureCertificatesForCompletedCourses($user->id);

            $certificates = $user->certificates()
                ->with(['course', 'user'])
                ->get();

            if ($certificates->isNotEmpty()) {
                return $this->respond($certificates, [], true, __('Data Retrieved'));
            } else {
                return $this->respondNotFound([], false, __('Certificates Not Found'));
            }
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    private function ensureCertificatesForCompletedCourses(int $userId): void
    {
        $completedCourses = UserCourse::where('user_id', $userId)
            ->where(function ($query) {
                $query->where('completed', true)
                    ->orWhere('progress', '>=', 100);
            })
            ->pluck('course_id');

        foreach ($completedCourses as $courseId) {
            $certificateExists = Certificate::where('user_id', $userId)
                ->where('course_id', $courseId)
                ->exists();

            if (!$certificateExists) {
                $certificateUrl = CertificateService::generate($userId, $courseId);

                Certificate::create([
                    'user_id' => $userId,
                    'course_id' => $courseId,
                    'certificate_url' => $certificateUrl,
                ]);
            }
        }
    }

}

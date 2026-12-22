<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'short_des',
        'course_img',
        'description',
        'price',
        'requirements',
        'what_you_will_learn',
        'course_includes',
        'introductory_video',
        'is_document',
        'thumbnail',
        'status',
    ];

    protected $appends = ['course_avg_rating', 'is_wishlisted', 'is_purchased', 'progress', 'is_complete'];

    protected $casts = [
        'is_document' => 'boolean',
    ];
    public function allCourses()
    {
        return self::orderBy('id', 'DESC')->get();
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function storeCourse($data = [])
    {
        return self::create($data);
    }
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
    public function chapters()
    {
        return $this->hasMany(Chapter::class);
    }
    public function deleteCourse($id)
    {
        return self::findOrFail($id)->delete();
    }
    public function findCourse($id)
    {
        return self::find($id);
    }
    public function getCourseImgAttribute()
    {
        return isset($this->attributes['course_img']) && $this->attributes['course_img']
        ? asset('uploads/front/' . $this->attributes['course_img'])
        : null;
    }

    public function getintroductoryVideoAttribute()
    {
        return isset($this->attributes['introductory_video']) && $this->attributes['introductory_video'] ? asset('uploads/front/' . $this->attributes['introductory_video']) : null;
    }

    public function getthumbnailAttribute()
    {
        return isset($this->attributes['thumbnail']) && $this->attributes['thumbnail'] ? asset('uploads/front/' . $this->attributes['thumbnail']) : null;
    }

    public function getCourseAvgRatingAttribute()
    {
        return $this->reviews()->avg('rating');
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function getIsWishlistedAttribute()
    {
        if (Auth::check()) {
            return $this->wishlists()->where('user_id', Auth::id())->exists();
        }

        return false;
    }

    public function getIsPurchasedAttribute()
    {
        if (Auth::check()) {
            return UserCourse::whereUserId(Auth::id())->whereCourseId($this->id)->exists();
        }
        return false;
    }

    public function getIsCompleteAttribute()
    {
        if (Auth::check()) {
            return UserCourse::whereUserId(Auth::id())->whereCourseId($this->id)->whereCompleted(1)->exists();
        }
        return false;
    }

    public function getProgressAttribute()
    {
        if (Auth::check()) {
            $userCourse = UserCourse::whereUserId(Auth::id())->whereCourseId($this->id)->first();
            return $userCourse ? $userCourse->progress : 0;
        }
        return false;
    }

    public function getChaptersCoveredForUser(User $user)
    {
        $totalChapters = $this->chapters->count();
        $completedChapters = $this->chapters
            ->filter(fn($chapter) => $chapter->is_completed ?? false)
            ->count();

        return "$completedChapters / $totalChapters";
    }

    public function getQuizTotalMarksForUser(User $user)
    {
        return $this->chapters->flatMap(fn($chapter) =>
            $chapter->quizes ?? []
        )->sum('total_marks');
    }

    public function getAchievedMarksForUser(User $user)
    {
        // return $this->chapters->flatMap(fn($chapter) =>
        //     $chapter->quizes->sum(fn($quiz) =>
        //         $quiz->result && $quiz->result->where('user_id', $user->id)
        //         ? $quiz->result->where('user_id', $user->id)->value('marks_obtained')
        //         : 0
        //     )
        // )->sum();

        if (!empty($this->chapters)) {
            $totalMarks = 0;
            foreach ($this->chapters as $chapter) {
                if (!empty($chapter->quizes)) {
                    foreach ($chapter->quizes as $quiz) {
                        if (!empty($quiz->result)) {
                            $totalMarks += $quiz->result->where('user_id', $user->id)->value('marks_obtained');
                        }
                    }
                }
            }
            return $totalMarks;
        }

        return 0;
    }

    public function getQuizPercentageForUser(User $user)
    {
        $totalMarks = $this->getQuizTotalMarksForUser($user);
        $achievedMarks = $this->getAchievedMarksForUser($user);
        return $totalMarks > 0 ? round(($achievedMarks / $totalMarks) * 100, 2) : 0;
    }

    public function getChapterScoresForUser(User $user)
    {
        return $this->chapters->map(function ($chapter) use ($user) {
            $totalQuizMarks = $chapter->quizes ? $chapter->quizes->sum('total_marks') : 0;
            $achievedQuizMarks = $chapter->quizes
            ? $chapter->quizes->sum(fn($quiz) =>
                $quiz->result && $quiz->result->where('user_id', $user->id)
                ? $quiz->result->where('user_id', $user->id)->value('marks_obtained')
                : 0
            )
            : 0;

            return [
                'chapter' => $chapter->title ?? 'Untitled Chapter', // Handle missing title gracefully
                'total_marks' => $totalQuizMarks,
                'achieved_marks' => $achievedQuizMarks,
            ];
        });
    }

    /**
     * Get all of the certificates for the Course
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class)->whereUserId(Auth::id());
    }

    /**
     * Get all of the userCourses for the Course
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function userCourses(): HasMany
    {
        return $this->hasMany(UserCourse::class);
    }

    /**
     * Get the user associated with the Course
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function courseResults(): HasMany
    {
        return $this->hasMany(CourseResult::class);
    }

}

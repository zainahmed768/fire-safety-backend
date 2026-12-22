<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Chapter;
use App\Models\CourseResult;
use App\Models\Quize;
use App\Models\QuizResult;
use App\Models\UserChapter;
use App\Models\UserCourse;
use Illuminate\Support\Facades\Log;

class CourseProgressService
{
    /**
     * Update course progress for a user.
     */
    // public function updateProgress($courseId, $userId)
    // {
    //     // Count total chapters in the course
    //     $totalChapters = Chapter::where('course_id', $courseId)->count();

    //     // Count completed chapters for the user
    //     $completedChapters = UserChapter::where('user_id', $userId)
    //         ->whereHas('chapter', fn($q) => $q->where('course_id', $courseId))
    //         ->where('completed', true)
    //         ->count();

    //     // Calculate progress percentage
    //     $progress = $totalChapters > 0 ? round(($completedChapters / $totalChapters) * 100, 2) : 0;

    //     // Update or create record in users_courses
    //     $userCourse = UserCourse::updateOrCreate(
    //         ['user_id' => $userId, 'course_id' => $courseId],
    //         ['progress' => $progress, 'completed' => $progress == 100]
    //     );

    //     // Generate certificate if the course is completed
    //     if ($progress == 100) {
    //         $this->generateCertificate($courseId, $userId);
    //     }

    //     return $userCourse;
    // }

    // public function updateProgress($courseId, $userId)
    // {
    //     // Fetch all chapters in the course
    //     $chapters = Chapter::where('course_id', $courseId)->get();

    //     // Initialize total video length and total watch time
    //     $totalVideoLength = $chapters->sum('video_length'); // Sum of all chapter video lengths
    //     $totalWatchTime = UserChapter::where('user_id', $userId)
    //         ->whereHas('chapter', fn($q) => $q->where('course_id', $courseId))
    //         ->sum('watch_time'); // Sum of all watched times

    //     // Calculate progress percentage based on watch time and video length
    //     $progress = $totalVideoLength > 0 ? round(($totalWatchTime / $totalVideoLength) * 100, 2) : 0;

    //     // Update or create record in users_courses
    //     $userCourse = UserCourse::updateOrCreate(
    //         ['user_id' => $userId, 'course_id' => $courseId],
    //         ['progress' => $progress > 100 ? 100 : $progress, 'completed' => $progress >= 100]
    //     );

    //     // Generate certificate if the course is completed
    //     if ($progress >= 100) {
    //         $this->generateCertificate($courseId, $userId);
    //     }

    //     return $userCourse;
    // }

    // /**
    //  * Generate a certificate for a user.
    //  */
    // private function generateCertificate($courseId, $userId)
    // {
    //     $certificateExists = Certificate::where('course_id', $courseId)
    //         ->where('user_id', $userId)
    //         ->exists();

    //     if (!$certificateExists) {
    //         // Generate and save the certificate
    //         $certificateUrl = CertificateService::generate($userId, $courseId);
    //         Certificate::create([
    //             'user_id' => $userId,
    //             'course_id' => $courseId,
    //             'certificate_url' => $certificateUrl,
    //         ]);
    //     }
    // }

    // public function updateProgress($courseId, $userId)
    // {
    //     Log::info('In course progress service');

    //     // Fetch all chapters and quizzes for the course
    //     $chapters = Chapter::where('course_id', $courseId)->get();
    //     $quizzes = Quize::whereHas('chapter', fn($q) => $q->where('course_id', $courseId))->get();

    //     // Count total chapters and quizzes
    //     $totalChapters = $chapters->count();
    //     $totalQuizzes = $quizzes->count();
    //     $totalItems = $totalChapters + $totalQuizzes; // Total items to complete

    //     // Count completed chapters (fully watched videos)
    //     $completedChapters = UserChapter::where('user_id', $userId)
    //         ->whereHas('chapter', fn($q) => $q->where('course_id', $courseId))
    //         ->whereExists(function ($query) {
    //             $query->select(DB::raw(1))
    //                 ->from('chapters')
    //                 ->whereColumn('user_chapters.chapter_id', 'chapters.id')
    //                 ->whereColumn('user_chapters.watch_time', '>=', 'chapters.video_length');
    //         })
    //         ->count();

    //     // Count attempted quizzes
    //     $attemptedQuizzes = QuizResult::where('user_id', $userId)
    //         ->whereIn('quiz_id', $quizzes->pluck('id'))
    //         ->count();

    //     // Calculate progress
    //     $progress = $totalItems > 0
    //     ? (($completedChapters + $attemptedQuizzes) / $totalItems) * 100
    //     : 0;

    //     // Update or create user course progress
    //     $userCourse = UserCourse::updateOrCreate(
    //         ['user_id' => $userId, 'course_id' => $courseId],
    //         ['progress' => $progress > 100 ? 100 : $progress, 'completed' => $progress >= 100]
    //     );

    //     // Update course results if necessary
    //     $this->updateCourseResults($courseId, $userId);

    //     // Generate certificate if progress is 100% and all conditions are met
    //     if ($progress >= 100) {
    //         $this->checkAndGenerateCertificate($courseId, $userId);
    //     }

    //     return $userCourse;
    // }

    public function updateProgress($courseId, $userId)
    {
        Log::info('In course progress service');

        // Fetch all chapters and quizzes for the course
        $chapters = Chapter::where('course_id', $courseId)->get();
        $quizzes = Quize::whereHas('chapter', fn($q) => $q->where('course_id', $courseId))->get();

        // Count total chapters and quizzes
        $totalChapters = $chapters->count();
        $totalQuizzes = $quizzes->count();
        $totalItems = $totalChapters + $totalQuizzes; // Total items to complete

        // Update chapter completion status
        foreach ($chapters as $chapter) {
            $userChapter = UserChapter::where('user_id', $userId)
                ->where('chapter_id', $chapter->id)
                ->first();

            if ($userChapter) {
                // Check if the video is fully watched
                $videoCompleted = $userChapter->watch_time >= $chapter->video_length;

                // Check if the related quiz is completed
                $quizCompleted = false;
                $quiz = $quizzes->firstWhere('chapter_id', $chapter->id);

                if ($quiz) {
                    $quizCompleted = QuizResult::where('user_id', $userId)
                        ->where('quiz_id', $quiz->id)
                        ->where('completed', true)
                        ->exists();
                } else {
                    $quizCompleted = true; // No quiz means this condition is met
                }

                // Update chapter completion status
                $userChapter->completed = $videoCompleted && $quizCompleted;
                $userChapter->save();
            }
        }

        // Count completed chapters and attempted quizzes
        $completedChapters = UserChapter::where('user_id', $userId)
            ->whereHas('chapter', fn($q) => $q->where('course_id', $courseId))
            ->where('completed', true)
            ->count();

        $attemptedQuizzes = QuizResult::where('user_id', $userId)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->count();

        // Calculate progress
        $progress = $totalItems > 0
        ? (($completedChapters + $attemptedQuizzes) / $totalItems) * 100
        : 0;

        // Update or create user course progress
        $userCourse = UserCourse::updateOrCreate(
            ['user_id' => $userId, 'course_id' => $courseId],
            ['progress' => $progress > 100 ? 100 : $progress, 'completed' => $progress >= 100]
        );

        // Update course results if necessary
        $this->updateCourseResults($courseId, $userId);

        // Generate certificate if progress is 100% and all conditions are met
        if ($progress >= 100) {
            $this->checkAndGenerateCertificate($courseId, $userId);
        }

        return $userCourse;
    }

    /**
     * Update course results for the user.
     */
    private function updateCourseResults($courseId, $userId)
    {
        // Fetch all quizzes for the course
        $quizzes = Quize::whereHas('chapter', fn($q) => $q->where('course_id', $courseId))->get();

        // Calculate total marks and obtained marks
        $totalMarks = $quizzes->sum('total_marks');
        $obtainedMarks = QuizResult::where('user_id', $userId)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->sum('marks_obtained');

        // Calculate percentage
        $percentage = $totalMarks > 0 ? ($obtainedMarks / $totalMarks) * 100 : 0;

        // Update or create course results record
        CourseResult::updateOrCreate(
            ['course_id' => $courseId, 'user_id' => $userId],
            [
                'total_marks' => $totalMarks,
                'marks_obtained' => $obtainedMarks,
                'percentage' => round($percentage, 2),
            ]
        );
    }

    /**
     * Check conditions and generate a certificate for the user.
     */
    private function checkAndGenerateCertificate($courseId, $userId)
    {
        Log::info('In check and generate certificate');
        // Check if all chapters are completed
        $allChaptersCompleted = UserChapter::where('user_id', $userId)
            ->whereHas('chapter', fn($q) => $q->where('course_id', $courseId))
            ->where('completed', true)
            ->count() == Chapter::where('course_id', $courseId)->count();

        // Check if all quizzes are attempted
        $totalQuizzes = Quize::whereHas('chapter', fn($q) => $q->where('course_id', $courseId))->count();
        $attemptedQuizzes = QuizResult::where('user_id', $userId)
            ->whereIn('quiz_id', Quize::whereHas('chapter', fn($q) => $q->where('course_id', $courseId))->pluck('id'))
            ->count();

        // Check course results percentage
        $courseResult = CourseResult::where('course_id', $courseId)
            ->where('user_id', $userId)
            ->first();

        Log::info([
            'allChaptersCompleted' => $allChaptersCompleted,
            'attemptedQuizzes' => $attemptedQuizzes,
            'totalQuizzes' => $totalQuizzes,
            'courseResult' => $courseResult,
        ]);

        if (
            $allChaptersCompleted &&
            $attemptedQuizzes == $totalQuizzes &&
            $courseResult &&
            $courseResult->percentage > 40
        ) {
            $this->generateCertificate($courseId, $userId);
        }
    }

    /**
     * Generate a certificate for a user.
     */
    private function generateCertificate($courseId, $userId)
    {
        Log::info('In generate certificate');
        $certificateExists = Certificate::where('course_id', $courseId)
            ->where('user_id', $userId)
            ->exists();

        if (!$certificateExists) {
            // Generate and save the certificate
            $certificateUrl = CertificateService::generate($userId, $courseId);
            Certificate::create([
                'user_id' => $userId,
                'course_id' => $courseId,
                'certificate_url' => $certificateUrl,
            ]);
        }
    }

}

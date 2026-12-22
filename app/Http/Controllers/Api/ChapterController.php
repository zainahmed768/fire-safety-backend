<?php

namespace App\Http\Controllers\Api;

use App\Models\Chapter;
use App\Models\UserChapter;
use App\Services\CourseProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChapterController extends BaseController
{
    protected $courseProgressService;

    public function __construct(CourseProgressService $courseProgressService)
    {
        $this->courseProgressService = $courseProgressService;
    }

    public function chapterDetail(Chapter $chapter)
    {
        $chapter->load(['course', 'quizes']);
        
        return $this->respond($chapter, [], true, __('Data Retrieved'));
    }

    // public function storeWatchTime(Request $request, Chapter $chapter)
    // {
    //     $request->validate(['watch_time' => 'required|numeric']);

    //     DB::beginTransaction();

    //     try {
    //         $userId = auth()->id();
    //         $userChapter = UserChapter::updateOrCreate(
    //             ['user_id' => $userId, 'chapter_id' => $chapter->id],
    //             ['completed' => $request->watch_time >= $chapter->video_length, 'watch_time' => $request->watch_time]
    //         );

    //         $this->courseProgressService->updateProgress($chapter->course_id, $userId);

    //         DB::commit();

    //         return $this->respond($userChapter, [], true, __('Watch Time Updated'));

    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         Log::error($e->getMessage());
    //         return $this->respondInternalError(__('An error occurred while updating watch time.'));
    //     }
    // }

    public function storeWatchTime(Request $request, Chapter $chapter)
    {
        // Validate the incoming request
        $request->validate([
            'watch_time' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            $userId = auth()->id();
            $watchTime = $request->watch_time;

            // Retrieve the user's current chapter progress and allow repeated viewing
            $userChapter = UserChapter::firstOrNew(
                ['user_id' => $userId, 'chapter_id' => $chapter->id]
            );

            // Rewatching is allowed without a paid reset. Update the chapter progress every time.
            $userChapter->watch_time = $watchTime;
            $userChapter->save();

            $this->courseProgressService->updateProgress($chapter->course_id, $userId);

            DB::commit();

            return $this->respond($userChapter, [], true, __('Watch Time Updated'));

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            return $this->respondInternalError(__('An error occurred while updating watch time.'));
        }
    }

}

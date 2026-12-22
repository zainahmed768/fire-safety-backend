<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Chapter extends Model
{
    use HasFactory;
    protected $fillable = ['course_id', 'title', 'slug', 'video', 'description', 'video_length', 'status', 'is_document'];

    protected $casts = [
        'is_document' => 'boolean',
    ];

    protected $appends = ['video', 'watch_time', 'is_completed'];
    public function Course()
    {
        return $this->belongsTo(Course::class);
    }

    public function quizes()
    {
        return $this->hasMany(Quize::class);
    }
    public function allChapters()
    {
        return self::all();
    }

    public function storeChapter($data)
    {
        return self::create($data);
    }

    public function findChapter($id)
    {
        return self::find($id);
    }




    public function deleteChapter($id)
    {
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
                $chapter = self::findOrFail($id);

                $quizIds = \Illuminate\Support\Facades\DB::table('quizes')
                    ->where('chapter_id', $chapter->id)
                    ->pluck('id');

                foreach ($quizIds as $quizId) {
                    $questionIds = \Illuminate\Support\Facades\DB::table('questions')
                        ->where('quiz_id', $quizId)
                        ->pluck('id');

                    // Options reference questions
                    \Illuminate\Support\Facades\DB::table('options')
                        ->whereIn('question_id', $questionIds)
                        ->delete();

                    // Questions reference quizzes
                    \Illuminate\Support\Facades\DB::table('questions')
                        ->where('quiz_id', $quizId)
                        ->delete();

                    // Quiz results reference quizzes
                    \Illuminate\Support\Facades\DB::table('quiz_results')
                        ->where('quiz_id', $quizId)
                        ->delete();
                }

                // Quizzes reference chapters
                \Illuminate\Support\Facades\DB::table('quizes')
                    ->where('chapter_id', $chapter->id)
                    ->delete();

                // User progress records reference chapters
                \Illuminate\Support\Facades\DB::table('user_chapters')
                    ->where('chapter_id', $chapter->id)
                    ->delete();

                // IMPORTANT: Do not delete payment records blindly.
                // Payments may be financial records and should be preserved.
                $hasPayments = \Illuminate\Support\Facades\DB::table('payments')
                    ->where('chapter_id', $chapter->id)
                    ->exists();

                if ($hasPayments) {
                    throw new \RuntimeException(
                        'This chapter has payment records. Preserve them and resolve the payment relationship before deleting the chapter.'
                    );
                }

                \Illuminate\Support\Facades\DB::table('chapters')
                    ->where('id', $chapter->id)
                    ->delete();
            });

            return [
                'success' => true,
                'message' => 'Chapter and related quiz records deleted successfully.',
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Chapter deletion failed', [
                'chapter_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Chapter delete nahi hua. Laravel log check karein.',
            ];
        }
    }



    public function whereUpdate($where = [], $data = [])
    {
        return self::where($where)->update($data);
    }


    public function getVideoAttribute()
    {
        $video = $this->attributes['video'] ?? null;

        if (empty($video)) {
            return null;
        }

        // Keep external URLs unchanged
        if (filter_var($video, FILTER_VALIDATE_URL)) {
            return $video;
        }

        // Normalize the stored file path
        $normalizedPath = preg_replace('#^(public/|storage/)#', '', $video);
        $normalizedPath = ltrim($normalizedPath, '/');

        if (empty($normalizedPath)) {
            return null;
        }

        return url('storage/' . $normalizedPath);
    }


    public function getWatchTimeAttribute()
    {
        $userId = auth()->id();
        $userChapter = UserChapter::where(['user_id' => $userId, 'chapter_id' => $this->id])->first();
        return $userChapter ? $userChapter->watch_time : 0;
    }

    public function getIsCompletedAttribute()
    {
        $userId = auth()->id();
        $userChapter = UserChapter::where(['user_id' => $userId, 'chapter_id' => $this->id])->first();
        return $userChapter && $userChapter->completed == 1 ? true : false;
    }
}

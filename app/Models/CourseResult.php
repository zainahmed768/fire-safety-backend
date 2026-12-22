<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'user_id',
        'total_marks',
        'marks_obtained',
        'percentage',
    ];

    /**
     * Get the course associated with the course result.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * Get the user who owns the course result.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get all quiz results for the course result.
     */
    public function quizResults(): HasMany
    {
        return $this->hasMany(QuizResult::class, 'user_id', 'user_id')
            ->whereHas('quiz.chapter', function ($query) {
                $query->whereColumn('chapters.course_id', 'course_results.course_id');
            });
    }
}

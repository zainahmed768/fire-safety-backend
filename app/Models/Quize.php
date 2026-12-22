<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quize extends Model
{
    use HasFactory;

    protected $appends = ['is_quiz_attempt'];

    protected $fillable = [
        'chapter_id',
        'title',
        'slug',
        'duration',
        'total_marks',
        'time_taken',
        'attempt',
        'marks_obtained',
    ];
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }
    public function allQuizes()
    {
        return self::orderBy('id', 'DESC')->get();
    }

    public function storeQuiz($data = [])
    {
        return self::create($data);
    }
    public function deleteQuiz($id)
    {
        return self::findOrFail($id)->delete();
    }

    public function findQuiz($id)
    {
        return self::find($id);
    }

    /**
     * Get all of the questions for the Quize
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'quiz_id', 'id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(QuizResult::class, 'quiz_id')
            ->where('user_id', auth()->id());
    }

    public function getIsQuizAttemptAttribute()
    {
        return $this->result()->exists();
    }

    public function isAttempted($userId)
    {
        return $this->result()->whereUserId($userId)->exists();
    }
}

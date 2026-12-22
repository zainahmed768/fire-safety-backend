<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizResult extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * Get the quiz associated with the result.
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quize::class, 'quiz_id');
    }

    /**
     * Get the user who attempted the quiz.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

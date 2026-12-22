<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    protected $fillable = ['quiz_id', 'question', 'answer', 'marks'];

    protected $with = ['options', 'answerValue'];

    public function allQuestions()
    {
        return self::orderBy('id', 'DESC')->get();
    }

    public function deleteQuestion($id)
    {
        return self::findOrFail($id)->delete();
    }

    public function findQuestion($id)
    {
        return self::find($id);
    }

    /**
     * Get all of the options for the Question
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class);
    }

    /**
     * Get all of the options for the Question
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function answerValue(): BelongsTo
    {
        return $this->belongsTo(Option::class, 'answer', 'id');
    }
}

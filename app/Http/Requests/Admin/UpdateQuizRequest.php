<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuizRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|alpha_dash|unique:quizes,slug,' . $this->route('quiz'),
            'duration' => 'required|numeric',
            'total_marks' => 'required|numeric',
            'time_taken' => 'nullable|alpha_num',
            'marks_obtained' => 'nullable|alpha_num',
        ];
    }
}

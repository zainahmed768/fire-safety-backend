<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChapterRequest extends FormRequest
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
            'course_id' => 'required|string',
            'slug' => 'required|string|max:255|alpha_dash|unique:chapters,slug,' . $this->route('chapter'),
            'video' => [
                'nullable',
                'file',
                'mimes:mp4,mov,webm,m4v',
                'max:512000',
            ],
            'is_document' => 'sometimes|boolean',
            'description' => 'nullable|string',
            'video_length' => 'nullable|string',
        ];
    }
}

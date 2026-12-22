<?php
namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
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
            'title'                 => 'required|string',
            'slug'                  => 'required|string|alpha_dash|unique:courses,slug,' . $this->route('course'),
            'short_des'             => 'nullable|string|max:200',
            'course_img	'           => 'nullable|image|max:2048',
            'description'           => 'nullable|string',
            'requirements'          => 'nullable|string',
            'price'                 => 'required|numeric|min:0',
            'what_you_will_learn'   => 'nullable|array',
            'what_you_will_learn.*' => 'string', // Each item in the array should be a string
            'course_includes'       => 'nullable|array',
            'course_includes.*'     => 'string',                                     // Each item in the array should be a string
            'previous_image'        => 'nullable|image|max:2048',                    // Optional, must be an image if provided
            'status'                => 'required|in:draft,published',                // Adjust to your possible status values
            'is_document'           => 'sometimes|boolean',
            'video'                 => 'nullable|file|mimes:mp4,mov,avi|max:102400', // Optional, must be a URL if provided
            'image'                 => 'nullable|image|max:2048',                    // Optional, must be an image if provided
        ];
    }
}

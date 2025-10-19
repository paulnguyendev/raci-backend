<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewTaskRequest extends FormRequest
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
            'action' => 'required|in:approve,request_fix,bypass',
            'mentor_comment' => 'required|string|min:3|max:2000',
            'bypass_reason' => 'required_if:action,bypass|nullable|string|max:500',
            'files' => 'nullable|array|max:5',
            'files.*' => 'file|mimes:jpeg,png,jpg,gif,pdf,doc,docx|max:10240',
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'action.required' => 'Review action is required',
            'action.in' => 'Invalid review action',
            'mentor_comment.required' => 'Mentor comment is required',
            'mentor_comment.min' => 'Comment must be at least 3 characters',
            'mentor_comment.max' => 'Comment must not exceed 2000 characters',
            'bypass_reason.required_if' => 'Bypass reason is required when action is bypass',
            'bypass_reason.max' => 'Bypass reason must not exceed 500 characters',
            'files.max' => 'Maximum 5 files allowed',
            'files.*.mimes' => 'File must be an image, PDF, or document',
            'files.*.max' => 'File must not exceed 10MB',
        ];
    }
}

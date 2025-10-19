<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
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
            'content' => 'required|string|min:2|max:1000',
            'type' => 'required|in:question,answer,note,feedback,system',
            'source' => 'required|in:internal,external',
            'external_meta' => 'nullable|json',
            'recorded_by' => 'required_if:source,external|nullable|exists:users,id',
            'files' => 'nullable|array|max:3',
            'files.*' => 'file|max:5120|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,txt,zip',
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'content.required' => 'Comment content is required',
            'content.min' => 'Comment must be at least 2 characters',
            'content.max' => 'Comment must not exceed 1000 characters',
            'type.required' => 'Comment type is required',
            'type.in' => 'Invalid comment type',
            'source.required' => 'Comment source is required',
            'source.in' => 'Invalid comment source',
            'recorded_by.required_if' => 'Recorded by user is required for external comments',
            'recorded_by.exists' => 'The specified user does not exist',
        ];
    }
}

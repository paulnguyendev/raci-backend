<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskStatusRequest extends FormRequest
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
            'status' => 'required|in:todo,doing,review,approval,reopen,done',
            'comment' => 'nullable|string|max:2000',
            'reason' => 'nullable|string|max:2000',
            'note' => 'nullable|string|max:1000',
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status is required',
            'status.in' => 'Invalid status value',
            'comment.max' => 'Comment must not exceed 2000 characters',
            'reason.max' => 'Reason must not exceed 2000 characters',
            'note.max' => 'Note must not exceed 1000 characters',
        ];
    }
}

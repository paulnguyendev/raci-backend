<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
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
            'title' => 'required|string|min:5|max:255',
            'description' => 'nullable|string|max:2000',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'responsible_id' => 'required|exists:users,id',
            'consulted_id' => 'nullable|exists:users,id',
            'accountable_id' => 'nullable|exists:users,id',
            'accountable_contact_id' => 'nullable|exists:contacts,id',
            'informed_user_ids' => 'nullable|array',
            'informed_user_ids.*' => 'exists:users,id',
            'due_date' => 'nullable|date|after_or_equal:today',
            'start_date' => 'nullable|date|before_or_equal:due_date',
            'attachments' => 'nullable|array|max:5',
            'files' => 'nullable|array|max:5',
            'files.*' => 'file|max:5120|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,txt,zip',
            'estimated_effort' => 'nullable|integer|min:0|max:999',
            'depends_on' => 'nullable|array',
            'depends_on.*' => 'exists:tasks,id',
            'acceptance_criteria' => 'nullable|string|max:5000',
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Task title is required',
            'title.min' => 'Task title must be at least 5 characters',
            'responsible_id.required' => 'Responsible user is required',
            'responsible_id.exists' => 'Selected responsible user does not exist',
            'due_date.after_or_equal' => 'Due date cannot be in the past',
            'start_date.before_or_equal' => 'Start date must be before or equal to due date',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Services\SanitizedImageStorage;
use Illuminate\Foundation\Http\FormRequest;

class StoreExcuseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'student';
    }

    protected function prepareForValidation(): void
    {
        // The start of a new request is authoritative server time, not a value
        // supplied by (or calculated on) the user's device.
        $serverTime = now()->format('H:i');
        $this->merge([
            'start_time' => $serverTime,
            'end_time' => $serverTime,
        ]);

        if (! $this->has('subject_ids') && $this->filled('subject_id')) {
            $this->merge(['subject_ids' => [$this->input('subject_id')]]);
        }
    }

    public function rules(): array
    {
        return ['attendance_type' => 'sometimes|required|in:absent,late', 'absence_date' => 'required|date', 'day_level' => 'nullable|boolean', 'subject_ids' => 'nullable|array|min:1', 'subject_ids.*' => 'integer|distinct|exists:subjects,id', 'reason_category_id' => 'required|exists:reason_categories,id', 'explanation' => 'required|string|min:20|max:3000', 'start_time' => 'required|date_format:H:i', 'end_time' => 'required|date_format:H:i', 'guardian_name' => 'nullable|string|max:255', 'guardian_contact' => 'nullable|string|max:30', 'document' => ['nullable', ...SanitizedImageStorage::validationRules()], 'declaration' => 'required_if:intent,submit|accepted'];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasSubjects = is_array($this->input('subject_ids')) && count($this->input('subject_ids')) > 0;
            $dayLevel = $this->boolean('day_level');
            if ($this->input('attendance_type') === 'late' && $this->date('absence_date')?->isFuture()) {
                $validator->errors()->add('absence_date', 'A late-arrival request can only be filed for today or an earlier date.');
            }
            if (! $hasSubjects && ! $dayLevel) {
                $validator->errors()->add('subject_ids', 'Select at least one subject or choose leave for the entire day.');
            }
            if ($hasSubjects && $dayLevel) {
                $validator->errors()->add('subject_ids', 'Choose either specific subjects or leave for the entire day, not both.');
            }
        });
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->has('subjects')) {
            return [
                'course_id' => ['required', 'exists:courses,id'],
                'semester' => ['required', 'integer', 'in:1,2,3'],
                'subjects' => ['required', 'array', 'min:1', 'max:100'],
                'subjects.*.code' => ['required', 'string', 'max:50', 'distinct:ignore_case', Rule::unique('subjects', 'code')],
                'subjects.*.name' => ['required', 'string', 'max:255'],
                'subjects.*.year_level' => ['required', 'integer', 'between:1,5'],
            ];
        }

        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('subjects', 'code')->ignore($this->route('subject'))],
            'name' => ['required', 'string', 'max:255'],
            'course_id' => ['required', 'exists:courses,id'],
            'year_level' => ['required', 'integer', 'between:1,5'],
            'semester' => ['required', 'integer', 'in:1,2,3'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'subject code',
            'course_id' => 'course',
            'year_level' => 'year level',
            'semester' => 'semester',
            'subjects' => 'subject rows',
            'subjects.*.code' => 'subject code',
            'subjects.*.name' => 'subject name',
            'subjects.*.year_level' => 'year level',
        ];
    }
}

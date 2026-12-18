<?php

namespace App\Http\Requests;

use App\Services\ActivityLogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ActivityLogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Route requires authenticated admin session.
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (! $validator->errors()->hasAny(['dari', 'sampai']) && $this->filled('dari') && $this->filled('sampai') && $this->input('sampai') < $this->input('dari')) {
                $validator->errors()->add('sampai', 'Tanggal akhir harus sama atau setelah tanggal awal.');
            }
        });
    }

    public function rules(): array
    {
        return [
            'dari' => ['bail', 'nullable', 'string', 'date_format:Y-m-d'],
            'sampai' => ['bail', 'nullable', 'string', 'date_format:Y-m-d'],
            'action' => ['bail', 'nullable', 'string', Rule::in(array_keys(ActivityLogService::LABELS))],
            'q' => ['bail', 'nullable', 'string', 'max:100'],
            'page' => ['bail', 'nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }
        throw new HttpResponseException(
            redirect()->route('activity-logs.index')->withErrors($validator)
        );
    }
}

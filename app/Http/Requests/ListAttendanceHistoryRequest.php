<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ListAttendanceHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($participant = $this->route('participant')) {
            return Gate::allows('view', $participant);
        }

        return Gate::allows('viewAttendanceHistory', $this->user());
    }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'payments_page' => ['sometimes', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}

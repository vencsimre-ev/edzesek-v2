<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ListPaymentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($participant = $this->route('participant')) {
            return Gate::allows('viewAny', [Payment::class, $participant]);
        }

        return Gate::allows('viewAttendanceHistory', $this->user());
    }

    public function rules(): array
    {
        return ['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']];
    }
}

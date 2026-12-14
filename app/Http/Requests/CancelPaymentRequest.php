<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CancelPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('cancel', $this->route('payment'));
    }

    public function rules(): array
    {
        return ['void_reason' => ['required', 'string', 'max:255']];
    }
}

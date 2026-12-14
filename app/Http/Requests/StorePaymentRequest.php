<?php

namespace App\Http\Requests;

use App\Enums\PaymentType;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', [Payment::class, $this->route('participant')]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PaymentType::class)],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(config('training.timezone'))->format('Y-m-d')],
            'source' => ['required', 'string', 'max:255'],
            'quantity' => [Rule::requiredIf($this->input('type') === PaymentType::Carryover->value), 'nullable', 'integer', 'min:1', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'submission_id' => ['required', 'uuid'],
        ];
    }
}

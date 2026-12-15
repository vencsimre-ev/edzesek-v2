<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('participant'));
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'nickname' => [
                Rule::excludeIf(! $this->routeIs('admin.participants.update') || $this->route('participant')->user_id === null),
                'sometimes', 'nullable', 'string', 'max:255',
            ],
        ];
    }
}

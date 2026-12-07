<?php

namespace App\Http\Requests;

use App\Actions\RecordRegistrationConsent;
use Illuminate\Foundation\Http\FormRequest;

class GoogleRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return RecordRegistrationConsent::rules();
    }
}

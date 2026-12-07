<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Validator;

class RecordRegistrationConsent
{
    public static function rules(): array
    {
        return [
            'privacy_accepted' => ['accepted'],
            'terms_accepted' => ['accepted'],
        ];
    }

    public function record(User $user, array $input): void
    {
        Validator::make($input, self::rules())->validate();

        $user->privacy_accepted_at = now();
        $user->terms_accepted_at = $user->privacy_accepted_at;
    }
}

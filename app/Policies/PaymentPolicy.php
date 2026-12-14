<?php

namespace App\Policies;

use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user, Participant $participant): bool
    {
        return $user->isAdmin() && $user->isApproved() && $user->hasVerifiedEmail();
    }

    public function create(User $user, Participant $participant): bool
    {
        return $this->viewAny($user, $participant) && ! $participant->trashed();
    }

    public function cancel(User $user, Payment $payment): bool
    {
        return $this->viewAny($user, $payment->participant);
    }
}

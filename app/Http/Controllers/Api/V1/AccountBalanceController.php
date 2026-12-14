<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CalculateParticipantBalance;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListPaymentsRequest;
use App\Http\Resources\AccountBalanceResource;
use App\Models\Participant;

class AccountBalanceController extends Controller
{
    public function show(ListPaymentsRequest $request, CalculateParticipantBalance $balances, ?Participant $participant = null): AccountBalanceResource
    {
        $participant = $participant ?? $request->user()->participant()->withTrashed()->first();

        return new AccountBalanceResource($balances->calculate($participant));
    }
}

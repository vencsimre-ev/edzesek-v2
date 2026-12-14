<?php

namespace App\Http\Controllers\Web;

use App\Actions\CalculateParticipantBalance;
use App\Actions\ListAttendanceHistory;
use App\Actions\ManageParticipantPayments;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListAttendanceHistoryRequest;
use Illuminate\View\View;

class MyAttendanceController extends Controller
{
    public function index(ListAttendanceHistoryRequest $request, ListAttendanceHistory $history, CalculateParticipantBalance $balances, ManageParticipantPayments $payments): View
    {
        $participant = $request->user()->participant()->withTrashed()->first();

        return view('my-attendances', [
            'balance' => $balances->calculate($participant),
            'payments' => $payments->paginate($participant, 20, $request->integer('payments_page', 1), 'payments_page')->appends($request->validated()),
            'sessions' => $history->forUser($request->user(), $request->validated()),
        ]);
    }
}

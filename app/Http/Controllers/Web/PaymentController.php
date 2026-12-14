<?php

namespace App\Http\Controllers\Web;

use App\Actions\ManageParticipantPayments;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelPaymentRequest;
use App\Http\Requests\SettleAttendanceRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Participant $participant, ManageParticipantPayments $payments): RedirectResponse
    {
        $redirect = redirect()->route('admin.participants.show', $participant);
        try {
            $payments->create($participant, $request->validated(), $request->user());
        } catch (ConflictHttpException $exception) {
            return $redirect->withErrors(['payment' => $exception->getMessage()]);
        }

        return $redirect->with('message', 'A befizetés / jóváírás rögzítve. Az egyenleg frissült.');
    }

    public function settle(SettleAttendanceRequest $request, TrainingSession $trainingSession, Attendance $attendance, ManageParticipantPayments $payments): RedirectResponse
    {
        $redirect = redirect()->route('admin.training-sessions.show', $trainingSession)->withFragment('attendances');
        try {
            $payments->settle($trainingSession, $attendance, $request->user());
        } catch (ConflictHttpException $exception) {
            return $redirect->withErrors(['payment' => $exception->getMessage()]);
        }

        return $redirect->with('message', 'Az egyszeri befizetés rögzítve.');
    }

    public function cancel(CancelPaymentRequest $request, Participant $participant, Payment $payment, ManageParticipantPayments $payments): RedirectResponse
    {
        $payments->cancel($participant, $payment, $request->validated('void_reason'), $request->user());

        return redirect()->route('admin.participants.show', $participant)->with('message', 'A tétel érvénytelenítve. Az előzménye megmaradt.');
    }
}

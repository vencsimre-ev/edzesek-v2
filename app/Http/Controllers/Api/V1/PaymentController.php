<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ManageParticipantPayments;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelPaymentRequest;
use App\Http\Requests\ListPaymentsRequest;
use App\Http\Requests\SettleAttendanceRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\TrainingSession;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function index(ListPaymentsRequest $request, ManageParticipantPayments $payments, ?Participant $participant = null): AnonymousResourceCollection
    {
        $participant = $participant ?? $request->user()->participant()->withTrashed()->first();

        return PaymentResource::collection($payments->paginate($participant, $request->integer('per_page', 20), $request->integer('page', 1))
            ->appends($request->validated()));
    }

    public function store(StorePaymentRequest $request, Participant $participant, ManageParticipantPayments $payments): PaymentResource
    {
        return new PaymentResource($payments->create($participant, $request->validated(), $request->user()));
    }

    public function settle(SettleAttendanceRequest $request, TrainingSession $trainingSession, Attendance $attendance, ManageParticipantPayments $payments): PaymentResource
    {
        return new PaymentResource($payments->settle($trainingSession, $attendance, $request->user()));
    }

    public function cancel(CancelPaymentRequest $request, Participant $participant, Payment $payment, ManageParticipantPayments $payments): PaymentResource
    {
        return new PaymentResource($payments->cancel($participant, $payment, $request->validated('void_reason'), $request->user()));
    }
}

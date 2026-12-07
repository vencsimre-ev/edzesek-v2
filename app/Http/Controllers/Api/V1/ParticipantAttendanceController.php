<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListAttendanceHistory;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListAttendanceHistoryRequest;
use App\Http\Resources\AttendanceHistoryResource;
use App\Models\Participant;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ParticipantAttendanceController extends Controller
{
    public function index(ListAttendanceHistoryRequest $request, Participant $participant, ListAttendanceHistory $history): AnonymousResourceCollection
    {
        return AttendanceHistoryResource::collection($history->paginate($participant, $request->validated()));
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListAttendanceHistory;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListAttendanceHistoryRequest;
use App\Http\Resources\AttendanceHistoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MyAttendanceController extends Controller
{
    public function index(ListAttendanceHistoryRequest $request, ListAttendanceHistory $history): AnonymousResourceCollection
    {
        return AttendanceHistoryResource::collection($history->forUser($request->user(), $request->validated()));
    }
}

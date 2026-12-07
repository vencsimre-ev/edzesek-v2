<?php

namespace App\Http\Controllers\Web;

use App\Actions\ListAttendanceHistory;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListAttendanceHistoryRequest;
use Illuminate\View\View;

class MyAttendanceController extends Controller
{
    public function index(ListAttendanceHistoryRequest $request, ListAttendanceHistory $history): View
    {
        return view('my-attendances', [
            'sessions' => $history->forUser($request->user(), $request->validated()),
        ]);
    }
}

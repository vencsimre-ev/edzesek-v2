<?php

namespace App\Http\Middleware;

use App\Actions\ManageAttendances;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToCurrentCheckIn
{
    public function __construct(private ManageAttendances $attendances) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            $session = $this->attendances->claimCheckInPrompt($request->user());
            if ($session) {
                return redirect()->route('check-in.index', ['training_session_id' => $session->id]);
            }
        }

        return $next($request);
    }
}

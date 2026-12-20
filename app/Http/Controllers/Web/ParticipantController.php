<?php

namespace App\Http\Controllers\Web;

use App\Actions\CalculateParticipantBalance;
use App\Actions\ListAttendanceHistory;
use App\Actions\ManageParticipantPayments;
use App\Actions\ManageParticipants;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListAttendanceHistoryRequest;
use App\Http\Requests\ListParticipantsRequest;
use App\Http\Requests\StoreParticipantRequest;
use App\Http\Requests\UpdateParticipantRequest;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ParticipantController extends Controller
{
    public function index(ListParticipantsRequest $request, ManageParticipants $participants): View
    {
        $page = $participants->paginate($request->validated());
        $page->load('user:id,nickname');

        return view('admin.participants.index', [
            'participants' => $page,
            'search' => $request->validated('search', ''),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Participant::class);

        return view('admin.participants.form', ['participant' => new Participant]);
    }

    public function store(StoreParticipantRequest $request, ManageParticipants $participants): RedirectResponse
    {
        $participant = $participants->create($request->validated());

        return redirect()->route('admin.participants.show', $participant)->with('message', 'A vendég résztvevő létrehozva.');
    }

    public function show(ListAttendanceHistoryRequest $request, Participant $participant, ListAttendanceHistory $history, CalculateParticipantBalance $balances, ManageParticipantPayments $payments): View
    {
        Gate::authorize('view', $participant);
        $participant->load('user');

        return view('admin.participants.show', [
            'participant' => $participant,
            'balance' => $balances->calculate($participant),
            'payments' => $payments->paginate($participant, 20, $request->integer('payments_page', 1), 'payments_page')->appends($request->validated()),
            'paymentSubmissionId' => (string) Str::uuid(),
            'today' => now(config('training.timezone'))->format('Y-m-d'),
            'sessions' => $history->paginate($participant, $request->validated()),
        ]);
    }

    public function edit(Participant $participant): View
    {
        Gate::authorize('update', $participant);
        $participant->load('user:id,nickname');

        return view('admin.participants.form', compact('participant'));
    }

    public function update(UpdateParticipantRequest $request, Participant $participant, ManageParticipants $participants): RedirectResponse
    {
        $participants->update($participant, $request->validated());

        return redirect()->route('admin.participants.show', $participant)->with('message', 'A résztvevő adatai mentve.');
    }

    public function destroy(Participant $participant, ManageParticipants $participants): RedirectResponse
    {
        Gate::authorize('delete', $participant);
        $participants->archive($participant);

        return redirect()->route('admin.participants.index')->with('message', 'A résztvevő archiválva.');
    }
}

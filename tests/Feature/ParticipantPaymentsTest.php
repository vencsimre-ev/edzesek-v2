<?php

namespace Tests\Feature;

use App\Actions\CalculateParticipantBalance;
use App\Actions\ManageAttendances;
use App\Actions\ManageParticipantPayments;
use App\Actions\ManageTrainingSessions;
use App\Enums\TrainingSessionStatus;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParticipantPaymentsTest extends TestCase
{
    use DatabaseMigrations;

    private User $admin;

    private Participant $participant;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo(now(config('training.timezone'))->setDate(2026, 12, 20)->setTime(12, 0)->utc());
        $this->admin = User::factory()->admin()->create();
        $this->student = User::factory()->approved()->create();
        $this->participant = $this->student->participant()->create(['name' => 'Minta Tanuló', 'notes' => 'PRIVATE_PARTICIPANT_NOTE']);
        $this->actingAs($this->admin, 'web');
        $this->withHeader('Origin', 'http://127.0.0.1:8000');
    }

    private function payload(string $type = 'pass', array $overrides = []): array
    {
        return array_replace([
            'type' => $type, 'occurred_on' => '2026-12-20', 'source' => 'Minta készpénzes befizetés',
            'submission_id' => (string) Str::uuid(), 'notes' => 'PRIVATE_PAYMENT_NOTE',
        ], $overrides);
    }

    private function url(?Participant $participant = null): string
    {
        return '/api/v1/participants/'.($participant ?? $this->participant)->id.'/payments';
    }

    private function payment(string $type = 'pass', array $overrides = []): Payment
    {
        $response = $this->postJson($this->url(), $this->payload($type, $overrides))->assertCreated();

        return Payment::findOrFail($response->json('data.id'));
    }

    private function attend(string $title = 'Minta edzés', string $date = '2026-12-18', TrainingSessionStatus $status = TrainingSessionStatus::Completed,
        ?Participant $participant = null): Attendance
    {
        $session = TrainingSession::factory()->create([
            'title' => $title, 'status' => $status, 'created_by' => $this->admin->id,
            'starts_at' => $date.' 17:00:00', 'ends_at' => $date.' 19:00:00',
        ]);

        return app(ManageAttendances::class)->add($session, ['participant_id' => ($participant ?? $this->participant)->id], $this->admin);
    }

    private function balance(?Participant $participant = null): array
    {
        return app(CalculateParticipantBalance::class)->calculate($participant ?? $this->participant);
    }

    private function settleUrl(Attendance $attendance, ?TrainingSession $session = null): string
    {
        return '/api/v1/training-sessions/'.($session?->id ?? $attendance->training_session_id).'/attendances/'.$attendance->id.'/settle';
    }

    public function test_prices_quantities_actor_and_timestamps_are_set_on_server(): void
    {
        $pass = $this->payment('pass', ['quantity' => 999, 'amount_huf' => 1, 'recorded_by' => $this->student->id, 'attendance_id' => 123]);
        $this->assertSame(10, $pass->quantity);
        $this->assertSame(22000, $pass->amount_huf);
        $this->assertSame($this->admin->id, $pass->recorded_by);
        $this->assertNull($pass->attendance_id);
        $this->assertNotNull($pass->created_at);
        $this->assertNotNull($pass->updated_at);
        $single = $this->payment('single', ['quantity' => 10]);
        $this->assertSame(1, $single->quantity);
        $this->assertSame(2500, $single->amount_huf);
        $carried = $this->payment('carryover', ['quantity' => 3, 'amount_huf' => 0, 'source' => 'Korábbi mintaterem']);
        $this->assertSame(3, $carried->quantity);
        $this->assertNull($carried->amount_huf);
        $this->assertSame(14, $this->balance()['available']);
    }

    public function test_two_unpaid_attendances_are_automatically_settled_from_new_pass(): void
    {
        $old = $this->attend('Korábbi edzés', '2026-12-15');
        $new = $this->attend('Újabb edzés', '2026-12-18');
        $this->assertSame(2, $this->balance()['unsettled']);
        $pass = $this->payment();
        $balance = $this->balance();
        $this->assertSame(8, $balance['available']);
        $this->assertSame(2, $balance['used']);
        $this->assertSame(0, $balance['unsettled']);
        $this->assertSame($pass->id, $balance['settlements'][$old->id]['payment_id']);
        $this->assertSame($pass->id, $balance['settlements'][$new->id]['payment_id']);
        $this->get('/admin/participants/'.$this->participant->id)->assertOk()->assertSee('8 alkalom')->assertDontSee('Rendezetlen alkalom');
        $this->actingAs($this->student)->get('/sajat-edzeseim')->assertOk()->assertSee('8 alkalom')
            ->assertSee('Rendezve')->assertDontSee('Rendezetlen')->assertDontSee('PRIVATE_PAYMENT_NOTE')->assertDontSee('PRIVATE_PARTICIPANT_NOTE');
    }

    public function test_oldest_attendances_and_credits_are_used_first_and_shortfall_is_visible(): void
    {
        $new = $this->attend('Újabb edzés', '2026-12-19');
        $old = $this->attend('Régebbi edzés', '2026-12-14');
        $carried = $this->payment('carryover', ['quantity' => 1, 'occurred_on' => '2026-12-15']);
        $balance = $this->balance();
        $this->assertSame(0, $balance['available']);
        $this->assertSame(1, $balance['used']);
        $this->assertSame(1, $balance['unsettled']);
        $this->assertSame($carried->id, $balance['settlements'][$old->id]['payment_id']);
        $this->assertSame('unsettled', $balance['settlements'][$new->id]['state']);
        $single = $this->payment('single', ['occurred_on' => '2026-12-16']);
        $this->assertSame($single->id, $this->balance()['settlements'][$new->id]['payment_id']);
        $this->assertSame(0, $this->balance()['unsettled']);
    }

    public function test_guest_cannot_receive_pass_but_can_receive_single_or_carried_credit(): void
    {
        $guest = Participant::create(['name' => 'Minta Vendég']);
        $this->postJson($this->url($guest), $this->payload())->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postJson($this->url($guest), $this->payload('single'))->assertCreated();
        $this->postJson($this->url($guest), $this->payload('carryover', ['quantity' => 2]))->assertCreated();
        $this->assertSame(3, $this->balance($guest)['available']);
        // Use another account because participant-user links are unique.
        $guest->user_id = User::factory()->approved()->create()->id;
        $guest->save();
        $this->postJson($this->url($guest), $this->payload())->assertCreated();
    }

    public function test_date_source_kind_and_carried_quantity_are_required_and_validated(): void
    {
        foreach ([['occurred_on' => null], ['occurred_on' => '2026-02-30'], ['occurred_on' => '2026-12-21'],
            ['source' => ''], ['type' => 'unknown'], ['submission_id' => 'invalid']] as $override) {
            $this->postJson($this->url(), $this->payload('single', $override))->assertUnprocessable();
        }
        foreach ([null, 0, -1, 10001, 'no', [1]] as $quantity) {
            $this->postJson($this->url(), $this->payload('carryover', ['quantity' => $quantity]))
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_repeated_form_submission_is_idempotent_and_payload_or_participant_change_is_conflict(): void
    {
        $input = $this->payload();
        $first = $this->postJson($this->url(), $input)->assertCreated();
        $this->postJson($this->url(), $input)->assertOk()->assertJsonPath('data.id', $first->json('data.id'));
        $this->postJson($this->url(), array_replace($input, ['source' => 'Másik forrás']))->assertConflict();
        $other = Participant::create(['name' => 'Másik minta']);
        $this->postJson($this->url($other), $input)->assertConflict();
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(10, $this->balance()['available']);
    }

    public function test_quick_payment_is_dedicated_to_selected_attendance_and_cannot_be_recorded_twice(): void
    {
        $old = $this->attend('Régi edzés', '2026-12-14');
        $selected = $this->attend('Kiválasztott edzés', '2026-12-18');
        $first = $this->postJson($this->settleUrl($selected))->assertCreated();
        $this->postJson($this->settleUrl($selected))->assertOk()->assertJsonPath('data.id', $first->json('data.id'));
        $this->assertDatabaseCount('payments', 1);
        $payment = Payment::sole();
        $this->assertSame($selected->id, $payment->attendance_id);
        $this->assertSame('2026-12-20', $payment->occurred_on->format('Y-m-d'));
        $balance = $this->balance();
        $this->assertSame('unsettled', $balance['settlements'][$old->id]['state']);
        $this->assertSame('settled', $balance['settlements'][$selected->id]['state']);
        $this->assertSame(1, $balance['unsettled']);
        $this->deleteJson('/api/v1/training-sessions/'.$selected->training_session_id.'/attendances/'.$selected->id)->assertConflict();
        $this->get('/admin/training-sessions/'.$selected->training_session_id)->assertOk()->assertSee('Rendezve')
            ->assertDontSee('Befizetett 2 500 Ft')->assertDontSee('Részvétel eltávolítása');
    }

    public function test_existing_pass_blocks_double_payment_and_incorrect_scoped_attendance_is_404(): void
    {
        $selected = $this->attend();
        $other = $this->attend('Másik edzés');
        $this->postJson($this->settleUrl($selected, $other->trainingSession))->assertNotFound();
        $this->payment();
        $this->postJson($this->settleUrl($selected))->assertConflict();
        $this->assertDatabaseCount('payments', 1);
        $this->get('/admin/training-sessions/'.$selected->training_session_id)->assertOk()->assertSee('Tízalkalmas bérlet')
            ->assertDontSee('Befizetett 2 500 Ft');
    }

    public function test_scheduled_single_is_reserved_until_completion_and_withdrawal_returns_credit(): void
    {
        $attendance = $this->attend(status: TrainingSessionStatus::Scheduled);
        $this->postJson($this->settleUrl($attendance))->assertCreated();
        $this->assertSame(1, $this->balance()['reserved']);
        $this->assertSame(0, $this->balance()['available']);
        $this->assertSame(0, $this->balance()['used']);
        app(ManageTrainingSessions::class)->complete($attendance->trainingSession);
        $this->assertSame(0, $this->balance()['reserved']);
        $this->assertSame(1, $this->balance()['used']);
        app(ManageAttendances::class)->withdrawAsAdmin($attendance->trainingSession, $attendance, $this->admin);
        $this->assertSame(1, $this->balance()['available']);
        $this->assertSame(0, $this->balance()['used']);
        app(ManageAttendances::class)->restore($attendance->trainingSession, $attendance, $this->admin);
        $this->assertSame(1, $this->balance()['used']);
        $this->assertSame(0, $this->balance()['available']);
    }

    public function test_withdrawn_cancelled_and_archived_attendances_cannot_be_paid(): void
    {
        $attendance = $this->attend(status: TrainingSessionStatus::Scheduled);
        app(ManageAttendances::class)->withdrawAsAdmin($attendance->trainingSession, $attendance, $this->admin);
        $this->postJson($this->settleUrl($attendance))->assertConflict();
        app(ManageTrainingSessions::class)->cancel($attendance->trainingSession);
        $this->postJson($this->settleUrl($attendance))->assertConflict();
        $active = $this->attend();
        $this->participant->delete();
        $this->postJson($this->settleUrl($active))->assertForbidden();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_pass_credit_returns_after_withdrawal_and_is_consumed_once_on_restore(): void
    {
        $attendance = $this->attend();
        $this->payment();
        $this->assertSame(9, $this->balance()['available']);
        app(ManageAttendances::class)->withdrawAsAdmin($attendance->trainingSession, $attendance, $this->admin);
        $this->assertSame(10, $this->balance()['available']);
        app(ManageAttendances::class)->restore($attendance->trainingSession, $attendance, $this->admin);
        app(ManageAttendances::class)->restore($attendance->trainingSession, $attendance, $this->admin);
        $this->assertSame(9, $this->balance()['available']);
        $this->assertSame(1, $this->balance()['used']);
    }

    public function test_own_check_in_restoration_consumes_pass_credit_once(): void
    {
        $attendance = $this->attend(date: '2026-12-20');
        $this->payment();
        $this->travelTo(now(config('training.timezone'))->setTime(20, 30));
        $this->actingAs($this->student, 'web');
        $payload = ['training_session_id' => $attendance->training_session_id];
        $this->assertSame(9, $this->balance()['available']);
        $this->postJson('/api/v1/check-ins/withdraw', $payload)->assertOk();
        $this->assertSame(10, $this->balance()['available']);
        $this->postJson('/api/v1/check-ins', $payload)->assertOk()->assertJsonPath('data.withdrawn_at', null);
        $this->postJson('/api/v1/check-ins', $payload)->assertOk();
        $this->assertSame(9, $this->balance()['available']);
        $this->assertSame(1, $this->balance()['used']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_three_carried_credits_cover_the_earliest_three_of_six_attendances(): void
    {
        $attendances = [];
        foreach ([6, 5, 4, 3, 2, 1] as $day) {
            $attendances[$day] = $this->attend('Mintaedzés', "2026-10-0{$day}");
        }
        $this->payment('carryover', ['quantity' => 3]);
        $balance = $this->balance();
        $this->assertSame(0, $balance['available']);
        $this->assertSame(3, $balance['used']);
        $this->assertSame(3, $balance['unsettled']);
        foreach ($attendances as $day => $attendance) {
            $this->assertSame($day <= 3 ? 'settled' : 'unsettled', $balance['settlements'][$attendance->id]['state']);
        }
    }

    public function test_cancellation_requires_reason_preserves_history_and_recalculates_balance_idempotently(): void
    {
        $attendance = $this->attend();
        $pass = $this->payment();
        $cancel = $this->url().'/'.$pass->id.'/cancel';
        $this->postJson($cancel, [])->assertUnprocessable()->assertJsonValidationErrors('void_reason');
        $this->postJson($cancel, ['void_reason' => 'Minta téves rögzítés'])->assertOk();
        $this->postJson($cancel, ['void_reason' => 'Második indok'])->assertOk();
        $pass->refresh();
        $this->assertSame('Minta téves rögzítés', $pass->void_reason);
        $this->assertSame($this->admin->id, $pass->voided_by);
        $this->assertNotNull($pass->voided_at);
        $this->assertSame(0, $this->balance()['available']);
        $this->assertSame(1, $this->balance()['unsettled']);
        $this->assertDatabaseCount('payments', 1);
        $other = Participant::create(['name' => 'Másik minta']);
        $this->postJson($this->url($other).'/'.$pass->id.'/cancel', ['void_reason' => 'Téves'])->assertNotFound();
        $this->postJson($this->settleUrl($attendance))->assertCreated();
        $this->assertSame(0, $this->balance()['unsettled']);
    }

    public function test_voided_quick_payment_can_be_replaced_without_double_credit(): void
    {
        $attendance = $this->attend();
        $this->postJson($this->settleUrl($attendance))->assertCreated();
        $first = Payment::sole();
        $this->postJson($this->url().'/'.$first->id.'/cancel', ['void_reason' => 'Téves'])->assertOk();
        $this->postJson($this->settleUrl($attendance))->assertCreated();
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(1, $this->balance()['used']);
        $this->assertSame(0, $this->balance()['unsettled']);
    }

    public function test_admin_and_self_api_are_paginated_explicit_and_never_leak_other_users_or_notes(): void
    {
        $this->payment('single');
        $this->payment('carryover', ['quantity' => 2]);
        $other = $this->admin->participant()->create(['name' => 'Másik minta']);
        $this->postJson($this->url($other), $this->payload('single', ['source' => 'OTHER_PRIVATE_SOURCE']))->assertCreated();
        $this->getJson($this->url().'?per_page=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2);
        $this->getJson($this->url().'?page=0&per_page=101')->assertUnprocessable()->assertJsonValidationErrors(['page', 'per_page']);
        $this->actingAs($this->student)->getJson('/api/v1/me/payments?participant_id='.$other->id)->assertOk()
            ->assertJsonCount(2, 'data')->assertDontSee('OTHER_PRIVATE_SOURCE')->assertDontSee('PRIVATE_PAYMENT_NOTE');
        $balance = $this->getJson('/api/v1/me/balance?participant_id='.$other->id)->assertOk()->assertJsonPath('data.available', 3);
        $this->assertSame(['available', 'used', 'reserved', 'unsettled', 'settlements'], array_keys($balance->json('data')));
        $this->getJson($this->url())->assertForbidden();
        $this->getJson('/api/v1/participants/'.$other->id.'/balance')->assertForbidden();
        $this->postJson($this->url(), $this->payload())->assertForbidden();
        $this->get('/sajat-edzeseim')->assertOk()->assertDontSee('OTHER_PRIVATE_SOURCE')->assertDontSee('PRIVATE_PAYMENT_NOTE');
    }

    public function test_empty_or_archived_linked_account_only_sees_its_own_credit(): void
    {
        $this->payment();
        $this->participant->delete();
        $this->actingAs($this->student)->getJson('/api/v1/me/balance')->assertOk()->assertJsonPath('data.available', 10);
        $this->get('/sajat-edzeseim')->assertOk()->assertSee('10 alkalom');
        $this->actingAs(User::factory()->approved()->create())->getJson('/api/v1/me/balance')
            ->assertOk()->assertJsonPath('data.available', 0)->assertJsonPath('data.unsettled', 0);
        $this->getJson('/api/v1/me/payments')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_guest_unverified_pending_and_student_cannot_write_payments_or_read_admin_balances(): void
    {
        $payment = $this->payment();
        $attendance = $this->attend();
        Auth::guard('web')->logout();
        Auth::forgetGuards();
        $this->getJson('/api/v1/me/balance')->assertUnauthorized();
        $this->getJson($this->url())->assertUnauthorized();
        $this->postJson($this->url(), $this->payload())->assertUnauthorized();
        foreach ([User::factory()->approved()->unverified()->create(), User::factory()->create(), $this->student] as $actor) {
            $this->actingAs($actor)->postJson($this->url(), $this->payload())->assertForbidden();
            $this->postJson($this->url().'/'.$payment->id.'/cancel', ['void_reason' => 'Téves'])->assertForbidden();
            $this->postJson($this->settleUrl($attendance))->assertForbidden();
            $this->getJson('/api/v1/participants/'.$this->participant->id.'/balance')->assertForbidden();
        }
        $this->actingAs(User::factory()->create())->getJson('/api/v1/me/balance')->assertForbidden();
        $this->actingAs(User::factory()->approved()->unverified()->create())->getJson('/api/v1/me/payments')->assertForbidden();
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_future_sessions_do_not_consume_pass(): void
    {
        $completed = $this->attend();
        $future = $this->attend('Jövőbeli', '2026-12-21', TrainingSessionStatus::Scheduled);
        $this->payment();
        $balance = $this->balance();
        $this->assertSame(9, $balance['available']);
        $this->assertSame(1, $balance['used']);
        $this->assertSame(0, $balance['reserved']);
        $this->assertArrayHasKey($completed->id, $balance['settlements']);
        $this->assertArrayNotHasKey($future->id, $balance['settlements']);
        $this->postJson($this->settleUrl($future))->assertConflict();
    }

    public function test_cancelled_session_releases_reserved_single_and_database_protects_payment_history(): void
    {
        $attendance = $this->attend(status: TrainingSessionStatus::Scheduled);
        $this->postJson($this->settleUrl($attendance))->assertCreated();
        $payment = Payment::sole();
        $this->assertSame(1, $this->balance()['reserved']);
        app(ManageAttendances::class)->withdrawAsAdmin($attendance->trainingSession, $attendance, $this->admin);
        app(ManageTrainingSessions::class)->cancel($attendance->trainingSession);
        $this->assertSame(1, $this->balance()['available']);
        $this->assertSame(0, $this->balance()['reserved']);
        $duplicate = $payment->replicate();
        $duplicate->submission_id = (string) Str::uuid();
        try {
            $duplicate->save();
            $this->fail('Two active quick payments for the same attendance must be rejected.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('payments', 1);
        }
        try {
            $attendance->delete();
            $this->fail('Attendance payment history must be protected by a foreign key.');
        } catch (QueryException) {
            $this->assertDatabaseHas('attendances', ['id' => $attendance->id]);
        }
    }

    public function test_web_payment_routes_require_admin_and_csrf(): void
    {
        $attendance = $this->attend();
        $payment = $this->payment();
        $this->actingAs($this->student)->post('/admin/participants/'.$this->participant->id.'/payments', $this->payload())->assertForbidden();
        $this->post('/admin/participants/'.$this->participant->id.'/payments/'.$payment->id.'/cancel', ['void_reason' => 'Téves'])->assertForbidden();
        $this->post('/admin/training-sessions/'.$attendance->training_session_id.'/attendances/'.$attendance->id.'/settle')->assertForbidden();
        $this->actingAs($this->admin);
        $this->app['env'] = 'local';
        $this->post('/admin/participants/'.$this->participant->id.'/payments', $this->payload())->assertStatus(419);
        $this->post('/admin/participants/'.$this->participant->id.'/payments/'.$payment->id.'/cancel', ['void_reason' => 'Téves'])->assertStatus(419);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_business_action_also_rejects_non_admin_creator(): void
    {
        $this->expectException(AuthorizationException::class);
        app(ManageParticipantPayments::class)->create($this->participant, $this->payload(), $this->student);
    }

    public function test_web_forms_save_redirect_and_render_payment_history_and_payment_button(): void
    {
        $attendance = $this->attend();
        $this->get('/admin/training-sessions/'.$attendance->training_session_id)->assertOk()->assertSee('Befizetett 2 500 Ft');
        $this->post('/admin/training-sessions/'.$attendance->training_session_id.'/attendances/'.$attendance->id.'/settle')
            ->assertRedirect(route('admin.training-sessions.show', $attendance->training_session_id).'#attendances');
        $this->post('/admin/participants/'.$this->participant->id.'/payments', $this->payload('carryover', ['quantity' => 2]))
            ->assertRedirect(route('admin.participants.show', $this->participant));
        $this->get('/admin/participants/'.$this->participant->id)->assertOk()->assertSee('2 alkalom')
            ->assertSee('Befizetések és hozott alkalmak')->assertSee('Forrás')->assertSee('Dátum')->assertSee('Nem ismert');
    }
}

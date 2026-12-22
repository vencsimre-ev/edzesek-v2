<?php

namespace Tests\Feature;

use App\Actions\ManageAttendances;
use App\Enums\ApprovalStatus;
use App\Enums\TrainingSessionStatus;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\TrainingSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo(CarbonImmutable::parse('2026-11-05 18:30', 'Europe/Budapest'));
        $this->admin = User::factory()->admin()->create();
        $this->withHeader('Origin', 'http://127.0.0.1:8000');
    }

    private function training(string $start = '2026-11-05 18:00', string $end = '2026-11-05 20:00', array $extra = []): TrainingSession
    {
        return TrainingSession::factory()->create($extra + [
            'created_by' => $this->admin->id,
            'starts_at' => CarbonImmutable::parse($start, 'Europe/Budapest')->utc(),
            'ends_at' => CarbonImmutable::parse($end, 'Europe/Budapest')->utc(),
            'location' => 'Fless!Buda boulder',
        ]);
    }

    private function guest(TrainingSession $session): array
    {
        return ['training_session_id' => $session->id, 'name' => 'Minta Vendég', 'submission_id' => (string) Str::uuid()];
    }

    private function student(): User
    {
        $user = User::factory()->approved()->create();
        $participant = Participant::create(['name' => $user->name, 'notes' => 'PRIVATE_SAMPLE_NOTE']);
        $participant->user()->associate($user);
        $participant->save();

        return $user;
    }

    public function test_student_is_redirected_once_across_both_pages_for_each_session(): void
    {
        $current = $this->training();
        $next = $this->training('2026-11-12 18:00', '2026-11-12 20:00');
        $firstStudent = $this->student();
        $secondStudent = $this->student();
        $currentPage = route('check-in.index', ['training_session_id' => $current->id]);
        $nextPage = route('check-in.index', ['training_session_id' => $next->id]);

        $this->actingAs($firstStudent, 'web')->get('/')->assertRedirect($currentPage);
        $this->get($currentPage)->assertOk();
        $this->get('/')->assertOk();
        $this->get('/sajat-edzeseim')->assertOk();
        $this->app['session']->driver()->invalidate();
        $this->actingAs($firstStudent, 'web')->get('/sajat-edzeseim')->assertOk();

        $this->actingAs($secondStudent, 'web')->get('/sajat-edzeseim')->assertRedirect($currentPage);
        $this->get('/')->assertOk();
        $this->travelTo(CarbonImmutable::parse('2026-11-12 16:00', 'Europe/Budapest'));
        $this->actingAs($firstStudent, 'web')->get('/sajat-edzeseim')->assertRedirect($nextPage);
        $this->get('/')->assertOk();
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_visiting_current_check_in_directly_satisfies_the_prompt_but_future_visit_does_not(): void
    {
        $current = $this->training();
        $future = $this->training('2026-11-12 18:00', '2026-11-12 20:00');
        $this->actingAs($this->student(), 'web');
        $this->get(route('check-in.index', ['training_session_id' => $future->id]))->assertOk();
        $this->get(route('check-in.index', ['training_session_id' => $current->id]))->assertOk();
        $this->get('/')->assertOk();
        $this->get('/sajat-edzeseim')->assertOk();
        $this->travelTo(CarbonImmutable::parse('2026-11-12 18:30', 'Europe/Budapest'));
        $this->get('/')->assertRedirect(route('check-in.index', ['training_session_id' => $future->id]));
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_prompt_requires_open_session_and_eligible_student(): void
    {
        $current = $this->training();
        $this->training('2026-11-05 15:00', '2026-11-05 18:00', ['status' => TrainingSessionStatus::Cancelled]);
        $student = $this->student();
        $page = route('check-in.index', ['training_session_id' => $current->id]);
        $this->travelTo(CarbonImmutable::parse('2026-11-05 15:59:59', 'Europe/Budapest'));
        $this->actingAs($student, 'web')->get('/')->assertOk();
        $this->get('/sajat-edzeseim')->assertOk();
        $this->travel(1)->seconds();
        $this->actingAs($this->admin, 'web')->get('/')->assertOk();
        $this->actingAs(User::factory()->create(), 'web')->get('/')->assertOk();
        $this->actingAs(User::factory()->approved()->unverified()->create(), 'web')->get('/')->assertOk();
        $this->actingAs(User::factory()->approved()->create(), 'web')->get('/')->assertOk();
        $archived = $this->student();
        $archived->participant->delete();
        $this->actingAs($archived, 'web')->get('/')->assertOk();
        $this->actingAs($student, 'web')->getJson('/api/v1/check-ins')->assertOk();
        $this->actingAs($student, 'web')->get('/')->assertRedirect($page);
        $this->travelTo(CarbonImmutable::parse('2026-11-05 22:01', 'Europe/Budapest'));
        $this->actingAs($this->student(), 'web')->get('/')->assertOk();
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_each_eligible_session_can_be_selected_but_cancelled_and_out_of_range_sessions_cannot(): void
    {
        $current = $this->training();
        $nearerStart = $this->training('2026-11-05 18:20', '2026-11-05 18:25');
        $cancelled = $this->training('2026-11-06 18:00', '2026-11-06 20:00', ['status' => TrainingSessionStatus::Cancelled]);
        $old = $this->training('2026-10-28 18:00', '2026-10-28 20:00');
        $yesterday = $this->training('2026-11-04 18:00', '2026-11-04 20:00');
        $far = $this->training('2027-01-01 18:00', '2027-01-01 20:00');
        $response = $this->getJson('/api/v1/check-ins')->assertOk()
            ->assertJsonPath('data.training_session.id', $current->id)->assertJsonCount(2, 'data.training_sessions');
        $this->assertSame([$current->id, $nearerStart->id], array_column($response->json('data.training_sessions'), 'id'));
        $this->assertSame(['id', 'date', 'starts_at', 'ends_at', 'location'], array_keys($response->json('data.training_session')));
        $this->get('/edzesre-jottem')->assertOk()->assertSee('Edzésre jöttem')->assertSee('Fless!Buda boulder');
        foreach ([$cancelled, $old, $yesterday, $far] as $invalid) {
            $this->getJson('/api/v1/check-ins?training_session_id='.$invalid->id)->assertUnprocessable();
            $this->postJson('/api/v1/check-ins', $this->guest($invalid))->assertUnprocessable();
        }
        $this->getJson('/api/v1/check-ins?training_session_id='.$nearerStart->id)->assertOk()
            ->assertJsonPath('data.training_session.id', $nearerStart->id)->assertJsonPath('data.check_in_open', true);
        $this->postJson('/api/v1/check-ins', $this->guest($nearerStart))->assertCreated();
        $this->assertDatabaseHas('attendances', ['training_session_id' => $nearerStart->id]);
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_public_landing_lists_database_sessions_with_check_in_links(): void
    {
        $current = $this->training();
        $next = $this->training('2026-11-12 18:00', '2026-11-12 20:00', ['location' => 'Minta következő helyszín']);
        $cancelled = $this->training('2026-11-19 18:00', '2026-11-19 20:00', [
            'status' => TrainingSessionStatus::Cancelled, 'cancellation_reason' => 'PRIVATE_SAMPLE_REASON',
        ]);
        $this->training('2026-11-04 18:00', '2026-11-04 20:00', ['location' => 'Régi minta helyszín']);
        $this->training('2027-02-04 18:00', '2027-02-04 20:00', ['location' => 'Távoli minta helyszín']);

        $this->get('/')->assertOk()->assertSee('Mászóedzések a Fless!Budában')->assertSee('Rólam')
            ->assertSee('Minta következő helyszín')->assertSee('class="list-state is-cancelled">Elmarad</span>', false)
            ->assertSee('Részt veszek!')
            ->assertSee(route('check-in.index', ['training_session_id' => $current->id]))
            ->assertSee(route('check-in.index', ['training_session_id' => $next->id]))
            ->assertSee(route('login'))->assertSee('images/vencsimi.jpg')
            ->assertDontSee(route('check-in.index', ['training_session_id' => $cancelled->id]))
            ->assertDontSee('PRIVATE_SAMPLE_REASON')->assertDontSee('Régi minta helyszín')->assertDontSee('Távoli minta helyszín')
            ->assertViewHas('sessions', fn ($sessions) => $sessions->pluck('id')->all() === [$current->id, $next->id, $cancelled->id]);
        $this->get(route('check-in.index', ['training_session_id' => $next->id]))->assertOk()
            ->assertViewHas('selected', fn ($selected) => $selected->id === $next->id)
            ->assertSee('type="submit" disabled>Részt veszek!', false);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_public_landing_is_available_without_sessions_and_to_restricted_accounts(): void
    {
        $this->get('/')->assertOk()->assertSee('Jelenleg nincs meghirdetett edzés.')->assertSee(route('login'));
        $this->actingAs(User::factory()->create(), 'web');
        $this->get('/')->assertOk()->assertSee('Mászóedzések a Fless!Budában')->assertSee(route('logout'));
        $this->get('/edzesre-jottem')->assertRedirect(route('approval.pending'));
    }

    public function test_public_landing_shows_only_the_signed_in_users_own_attendance_states(): void
    {
        $active = $this->training('2026-11-12 18:00', '2026-11-12 20:00');
        $withdrawn = $this->training('2026-11-19 18:00', '2026-11-19 20:00');
        $otherSession = $this->training('2026-11-26 18:00', '2026-11-26 20:00');
        $student = $this->student();
        $other = $this->student();
        $other->participant->update(['name' => 'Másik Személy Minta Neve']);
        $attendances = app(ManageAttendances::class);
        $attendances->add($active, ['participant_id' => $student->participant->id], $this->admin);
        $record = $attendances->add($withdrawn, ['participant_id' => $student->participant->id], $this->admin);
        $record->withdrawn_at = now();
        $record->save();
        $attendances->add($otherSession, ['participant_id' => $other->participant->id], $this->admin);

        $this->actingAs($student, 'web')->get('/')->assertOk()->assertSee('Résztvevőként rögzítve')
            ->assertSee('Részvétel visszavonva')->assertSee('Részvételem')
            ->assertDontSee('Másik Személy Minta Neve')->assertDontSee('PRIVATE_SAMPLE_NOTE')
            ->assertViewHas('ownAttendances', fn ($records) => $records->keys()->all() === [$active->id, $withdrawn->id]);
        Auth::forgetGuards();
        Auth::guard('web')->logout();
        $this->get('/')->assertOk()->assertDontSee('Résztvevőként rögzítve')->assertDontSee('Részvétel visszavonva')
            ->assertDontSee('Részvételem')->assertViewHas('ownAttendances', fn ($records) => $records->isEmpty());
    }

    public function test_check_in_and_landing_keep_todays_finished_session_until_local_midnight(): void
    {
        $today = $this->training();
        $next = $this->training('2026-11-12 18:00', '2026-11-12 20:00');
        $this->travelTo(CarbonImmutable::parse('2026-11-05 23:59:59', 'Europe/Budapest'));
        $this->get('/')->assertOk()->assertViewHas('sessions', fn ($sessions) => $sessions->pluck('id')->all() === [$today->id, $next->id]);
        $this->get('/edzesre-jottem')->assertOk()
            ->assertSee('value="'.$today->id.'" selected', false)
            ->assertSee('value="'.$next->id.'"', false)
            ->assertSee('Jelenleg zárva van a részvétel rögzítése.');
        $this->postJson('/api/v1/check-ins', $this->guest($next))->assertUnprocessable();
        $this->postJson('/api/v1/check-ins', $this->guest($today))->assertUnprocessable()->assertJsonValidationErrors('training_session_id');
        $this->travel(1)->seconds();
        $this->get('/edzesre-jottem')->assertOk()->assertViewHas('sessions', fn ($sessions) => $sessions->pluck('id')->all() === [$next->id]);
        $this->getJson('/api/v1/check-ins')->assertOk()->assertJsonCount(1, 'data.training_sessions')->assertJsonPath('data.training_session.id', $next->id);
        $this->getJson('/api/v1/check-ins?training_session_id='.$today->id)->assertUnprocessable();
        $this->postJson('/api/v1/check-ins', $this->guest($today))->assertUnprocessable();
        $this->from(route('check-in.index', ['training_session_id' => $today->id]))
            ->post('/edzesre-jottem', $this->guest($today))
            ->assertRedirect(route('check-in.index'))->assertSessionHasErrors('training_session_id');
        $this->get('/')->assertOk()->assertViewHas('sessions', fn ($sessions) => $sessions->pluck('id')->all() === [$next->id])
            ->assertDontSee(route('check-in.index', ['training_session_id' => $today->id]));
    }

    public function test_switching_between_current_and_future_sessions_updates_the_form_and_time_window(): void
    {
        $current = $this->training();
        $future = $this->training('2026-11-12 18:00', '2026-11-12 20:00', ['location' => 'Minta következő helyszín']);
        $currentPage = route('check-in.index', ['training_session_id' => $current->id]);
        $futurePage = route('check-in.index', ['training_session_id' => $future->id]);

        $this->get($currentPage)->assertOk()->assertViewHas('check_in_open', true)
            ->assertSee('id="check-in-picker-form"', false)
            ->assertSee('name="training_session_id" value="'.$current->id.'"', false)
            ->assertDontSee('type="submit" disabled>Részt veszek!', false);
        $this->get($futurePage)->assertOk()->assertViewHas('check_in_open', false)
            ->assertSee('Minta következő helyszín')->assertSee('2026. 11. 12. 16:00')
            ->assertSee('name="training_session_id" value="'.$future->id.'"', false)
            ->assertSee('type="submit" disabled>Részt veszek!', false);
        $this->get($currentPage)->assertOk()->assertViewHas('check_in_open', true)
            ->assertSee('2026. 11. 05. 16:00')->assertDontSee('2026. 11. 12. 16:00')
            ->assertSee('name="training_session_id" value="'.$current->id.'"', false)
            ->assertDontSee('type="submit" disabled>Részt veszek!', false);
    }

    public function test_check_in_window_is_enforced_on_web_and_api_at_both_boundaries(): void
    {
        $session = $this->training();
        $page = route('check-in.index', ['training_session_id' => $session->id]);
        $this->travelTo(CarbonImmutable::parse('2026-11-05 15:59:59', 'Europe/Budapest'));
        $this->get($page)->assertOk()->assertSee('Jelenleg zárva van a részvétel rögzítése.')
            ->assertSee('2026. 11. 05. 16:00')->assertSee('2026. 11. 05. 22:00')
            ->assertSee('type="submit" disabled>Részt veszek!', false);
        $this->getJson('/api/v1/check-ins')->assertOk()->assertJsonPath('data.check_in_open', false)
            ->assertJsonPath('data.opens_at', '2026-11-05T15:00:00.000000Z')
            ->assertJsonPath('data.closes_at', '2026-11-05T21:00:00.000000Z');
        $this->from($page)->post('/edzesre-jottem', $this->guest($session))->assertRedirect($page)
            ->assertSessionHasErrors('training_session_id');
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertUnprocessable();
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseCount('participants', 0);

        $this->travel(1)->seconds();
        $this->get($page)->assertOk()->assertDontSee('type="submit" disabled>Részt veszek!', false);
        $this->getJson('/api/v1/check-ins')->assertJsonPath('data.check_in_open', true);
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertCreated();
        $this->travelTo(CarbonImmutable::parse('2026-11-05 22:00', 'Europe/Budapest'));
        $this->post('/edzesre-jottem', $this->guest($session))->assertRedirect($page)->assertSessionHasNoErrors();
        $this->travel(1)->seconds();
        $this->getJson('/api/v1/check-ins')->assertJsonPath('data.check_in_open', false);
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertUnprocessable();
        $this->assertDatabaseCount('attendances', 2);
    }

    public function test_default_selection_prefers_an_open_session_and_closed_check_in_does_not_create_admin_participant(): void
    {
        $closed = $this->training('2026-11-05 10:00', '2026-11-05 12:00', ['status' => TrainingSessionStatus::Completed]);
        $open = $this->training();
        $this->getJson('/api/v1/check-ins')->assertOk()->assertJsonPath('data.training_session.id', $open->id);
        $this->actingAs($this->admin, 'web');
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $closed->id])->assertUnprocessable();
        $this->assertDatabaseCount('participants', 0);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_in_window_can_extend_past_local_midnight(): void
    {
        $session = $this->training('2026-11-05 23:00', '2026-11-05 23:30', ['status' => TrainingSessionStatus::Completed]);
        $this->travelTo(CarbonImmutable::parse('2026-11-06 01:30', 'Europe/Budapest'));
        $this->get('/')->assertSee(route('check-in.index', ['training_session_id' => $session->id]));
        $this->getJson('/api/v1/check-ins')->assertJsonPath('data.training_session.id', $session->id)->assertJsonPath('data.check_in_open', true);
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertCreated();
        $this->travel(1)->seconds();
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertUnprocessable();
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_empty_schedule_is_clear_and_does_not_show_a_submit_form(): void
    {
        $this->get('/edzesre-jottem')->assertOk()->assertSee('Most nincs választható edzés.')->assertDontSee('id="check-in-form"', false);
        $this->getJson('/api/v1/check-ins')->assertOk()->assertJsonPath('data.training_session', null)->assertJsonCount(0, 'data.training_sessions');
        $this->postJson('/api/v1/check-ins', ['training_session_id' => 999, 'name' => 'Minta'])->assertUnprocessable();
    }

    public function test_guest_creates_separate_person_with_null_creator_and_no_account(): void
    {
        $session = $this->training();
        $existing = Participant::create(['name' => 'Minta Vendég', 'email' => 'sample@example.test', 'notes' => 'PRIVATE_SAMPLE_NOTE']);
        $payload = $this->guest($session);
        $this->get('/edzesre-jottem');
        $this->postJson('/api/v1/check-ins', $payload)->assertCreated()
            ->assertJsonPath('data.message', 'Rögzítettük a részvételedet.')
            ->assertJsonPath('data.training_session.date', '2026-11-05')
            ->assertJsonPath('data.retry_after', 60)->assertDontSee('PRIVATE_SAMPLE_NOTE')->assertDontSee('sample@example.test');
        $attendance = Attendance::sole();
        $this->assertNull($attendance->created_by);
        $this->assertNotSame($existing->id, $attendance->participant_id);
        $this->assertNull($attendance->participant->user_id);
        $this->assertNull($attendance->participant->email);
        $this->assertNull($attendance->participant->phone);
        $this->assertDatabaseCount('users', 1);
        $this->getJson('/api/v1/check-ins')->assertDontSee('PRIVATE_SAMPLE_NOTE')->assertJsonMissingPath('data.attendances');
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/check-ins', $payload)->assertConflict();
        $this->assertDatabaseCount('participants', 2);
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_logged_in_user_uses_only_their_own_participant_and_repeat_is_harmless(): void
    {
        $session = $this->training();
        $student = $this->student();
        $this->actingAs($student, 'web');
        $this->get('/edzesre-jottem')->assertOk()->assertSee($student->name)->assertDontSee('id="check-in-name"', false);
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id])->assertCreated();
        $this->assertDatabaseHas('attendances', ['training_session_id' => $session->id, 'participant_id' => $student->participant->id, 'created_by' => $student->id]);
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id])->assertOk()
            ->assertJsonPath('data.already_recorded', true)->assertJsonPath('data.message', 'Erre az edzésre már rögzítettük a részvételedet.');
        $this->get('/edzesre-jottem')->assertSee('Erre az edzésre már rögzítettük a részvételedet.');
        foreach (['participant_id' => $this->admin->id, 'name' => 'Másik Minta', 'created_by' => $this->admin->id, 'submission_id' => (string) Str::uuid()] as $field => $value) {
            $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id, $field => $value])->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_cooldown_is_shared_by_web_and_api_but_separate_for_other_browsers(): void
    {
        $session = $this->training();
        $this->get('/edzesre-jottem');
        $this->post('/edzesre-jottem', $this->guest($session))->assertRedirect('/edzesre-jottem?training_session_id='.$session->id)
            ->assertSessionHas('message', 'Rögzítettük a részvételedet. 2026. 11. 05.');
        $this->get('/edzesre-jottem')->assertSee('data-check-in-cooldown="60"', false);
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertStatus(429)->assertHeader('Retry-After', '60');
        $this->travel(59)->seconds();
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertStatus(429);
        $this->travel(1)->seconds();
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertCreated();
        $this->assertDatabaseCount('attendances', 2);
        $this->app['session']->driver()->invalidate();
        $this->get('/edzesre-jottem');
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertCreated();
        $this->assertDatabaseCount('attendances', 3);
    }

    public function test_invalid_input_does_not_start_cooldown_and_guest_cannot_choose_someone_else(): void
    {
        $session = $this->training();
        $this->get('/edzesre-jottem');
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id, 'name' => '  ', 'submission_id' => (string) Str::uuid()])->assertUnprocessable();
        $this->postJson('/api/v1/check-ins', $this->guest($session) + ['participant_id' => 123])->assertUnprocessable();
        $this->getJson('/api/v1/check-ins')->assertJsonPath('data.retry_after', 0);
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertCreated();
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_restricted_accounts_cannot_fall_back_to_guest_check_in(): void
    {
        $session = $this->training();
        foreach ([User::factory()->create(), User::factory()->unverified()->approved()->create(),
            User::factory()->admin()->create(['approval_status' => ApprovalStatus::Pending])] as $user) {
            Auth::forgetGuards();
            $this->actingAs($user, 'web');
            $redirect = ! $user->hasVerifiedEmail() ? route('verification.notice') : route('approval.pending');
            $this->get('/edzesre-jottem')->assertRedirect($redirect);
            $this->post('/edzesre-jottem', $this->guest($session))->assertRedirect($redirect);
            $this->getJson('/api/v1/check-ins')->assertForbidden();
            $this->postJson('/api/v1/check-ins', $this->guest($session))->assertForbidden();
        }
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_missing_or_archived_own_participant_is_not_replaced_by_a_guest(): void
    {
        $session = $this->training();
        $this->actingAs(User::factory()->approved()->create(), 'web');
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id])->assertForbidden();
        $student = $this->student();
        $student->participant->delete();
        $this->actingAs($student, 'web');
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id])->assertForbidden();
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_trainer_can_check_in_and_gets_their_own_participant_only_once(): void
    {
        $session = $this->training();
        $sameName = Participant::create(['name' => $this->admin->name]);
        $this->actingAs($this->admin, 'web');
        $this->post('/edzesre-jottem', ['training_session_id' => $session->id])->assertRedirect()->assertSessionHasNoErrors();
        $participant = $this->admin->participant()->sole();
        $this->assertNotSame($sameName->id, $participant->id);
        $this->assertSame($this->admin->name, $participant->name);
        $this->assertDatabaseHas('attendances', ['training_session_id' => $session->id,
            'participant_id' => $participant->id, 'created_by' => $this->admin->id]);
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id])->assertOk()
            ->assertJsonPath('data.already_recorded', true);
        $this->assertDatabaseCount('participants', 2);
        $this->assertDatabaseCount('attendances', 1);
        $participant->delete();
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id])->assertForbidden();
        $this->assertDatabaseCount('participants', 2);
    }

    public function test_own_withdrawal_keeps_history_is_idempotent_and_changes_active_counts(): void
    {
        $session = $this->training('2026-11-12 18:00', '2026-11-12 20:00');
        $student = $this->student();
        $student->participant->update(['name' => 'Visszavont Minta Résztvevő']);
        $payload = ['training_session_id' => $session->id];
        $this->actingAs($student, 'web');
        app(ManageAttendances::class)->add($session, ['participant_id' => $student->participant->id], $this->admin);
        $attendance = Attendance::sole();
        $createdAt = $attendance->created_at;
        $page = '/edzesre-jottem?training_session_id='.$session->id;
        $this->get($page)->assertOk()->assertSee('Mégsem veszek részt');
        $this->post('/edzesre-jottem/visszavonas', $payload)->assertRedirect(route('check-in.index'))->assertSessionHasNoErrors();
        $withdrawnAt = $attendance->fresh()->withdrawn_at;
        $this->assertNotNull($withdrawnAt);
        $this->assertTrue($createdAt->equalTo($attendance->fresh()->created_at));
        $this->get($page)->assertSee('visszavontad a részvételedet')->assertDontSee('Mégsem veszek részt');
        $this->travel(1)->seconds();
        $this->postJson('/api/v1/check-ins/withdraw', $payload)->assertOk()->assertJsonPath('data.withdrawn_at', $withdrawnAt->toISOString());
        $this->postJson('/api/v1/check-ins', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseCount('participants', 1);

        $this->actingAs($this->admin, 'web');
        $this->get('/admin/training-sessions/'.$session->id)->assertOk()->assertSee('Résztvevők (0 fő)')
            ->assertSee('Visszavonva:')->assertSee('Visszavont Minta Résztvevő');
        $this->get('/admin/training-sessions')->assertOk()->assertSee('0 fő')->assertDontSee('Visszavont Minta Résztvevő');
        $adminApi = '/api/v1/training-sessions/'.$session->id;
        $this->getJson($adminApi.'/attendances')->assertOk()->assertJsonPath('data.0.withdrawn_at', $withdrawnAt->toISOString());
        $this->deleteJson($adminApi.'/attendances/'.$attendance->id)->assertConflict();
        $this->deleteJson($adminApi)->assertConflict();
        $this->postJson($adminApi.'/cancel')->assertOk();
        $this->assertDatabaseHas('attendances', ['id' => $attendance->id]);
    }

    public function test_student_can_restore_own_attendance_during_cooldown_without_duplicate_records_or_events(): void
    {
        $session = $this->training();
        $student = $this->student();
        $payload = ['training_session_id' => $session->id];
        $page = route('check-in.index', $payload);
        $this->actingAs($student, 'web');
        $this->postJson('/api/v1/check-ins', $payload)->assertCreated()->assertJsonPath('data.retry_after', 60);
        $attendance = Attendance::sole();
        $this->postJson('/api/v1/check-ins/withdraw', $payload)->assertOk();
        $this->get($page)->assertOk()->assertSee('Mégis részt veszek!')
            ->assertDontSee('type="submit" disabled>Mégis részt veszek!', false);
        $this->post($page, $payload)->assertRedirect($page)->assertSessionHasNoErrors()
            ->assertSessionHas('message', 'Újra rögzítettük a részvételedet. 2026. 11. 05.');
        $this->get($page)->assertSee('Mégsem veszek részt')->assertDontSee('Mégis részt veszek!');
        $this->get('/')->assertSee('Résztvevőként rögzítve')->assertDontSee('Részvétel visszavonva');

        $this->postJson('/api/v1/check-ins/withdraw', $payload)->assertOk();
        $this->postJson('/api/v1/check-ins', $payload)->assertOk()->assertJsonPath('data.already_recorded', true)
            ->assertJsonPath('data.withdrawn_at', null)->assertJsonPath('data.message', 'Újra rögzítettük a részvételedet.');
        $this->postJson('/api/v1/check-ins', $payload)->assertOk()
            ->assertJsonPath('data.message', 'Erre az edzésre már rögzítettük a részvételedet.');
        $this->assertDatabaseCount('attendances', 1);
        $this->assertSame($attendance->id, Attendance::sole()->id);
        $this->assertTrue($attendance->created_at->equalTo($attendance->fresh()->created_at));
        $this->assertSame($student->id, $attendance->fresh()->created_by);
        $this->assertNull($attendance->fresh()->withdrawn_at);
        $this->assertSame(['withdrawn', 'restored', 'withdrawn', 'restored'], $attendance->events->pluck('type')->map(fn ($type) => $type->value)->all());
        $this->assertSame([$student->id, $student->id, $student->id, $student->id], $attendance->events->pluck('performed_by')->all());
    }

    public function test_own_restoration_is_rejected_after_the_window_when_archived_or_if_cancelled(): void
    {
        $session = $this->training();
        $student = $this->student();
        $payload = ['training_session_id' => $session->id];
        $this->actingAs($student, 'web');
        $this->postJson('/api/v1/check-ins', $payload)->assertCreated();
        $this->postJson('/api/v1/check-ins/withdraw', $payload)->assertOk();
        $attendance = Attendance::sole();
        $this->travelTo(CarbonImmutable::parse('2026-11-05 22:01', 'Europe/Budapest'));
        $this->get(route('check-in.index', $payload))->assertSee('type="submit" disabled>Mégis részt veszek!', false);
        $this->postJson('/api/v1/check-ins', $payload)->assertUnprocessable();
        $this->travelTo(CarbonImmutable::parse('2026-11-05 18:31', 'Europe/Budapest'));
        $student->participant->delete();
        $this->postJson('/api/v1/check-ins', $payload)->assertForbidden();
        $student->participant->restore();
        $session->status = TrainingSessionStatus::Cancelled;
        $session->save();
        $this->postJson('/api/v1/check-ins', $payload)->assertUnprocessable();
        $this->assertNotNull($attendance->fresh()->withdrawn_at);
        $this->assertDatabaseCount('attendance_events', 1);
    }

    public function test_withdrawal_is_own_only_and_available_for_completed_sessions_too(): void
    {
        $session = $this->training('2026-11-05 16:00', '2026-11-05 18:00', ['status' => TrainingSessionStatus::Completed]);
        $student = $this->student();
        $this->actingAs($student, 'web');
        $this->postJson('/api/v1/check-ins', ['training_session_id' => $session->id])->assertCreated();
        $other = $this->student();
        $this->actingAs($other, 'web');
        $this->postJson('/api/v1/check-ins/withdraw', ['training_session_id' => $session->id])->assertNotFound();
        $this->postJson('/api/v1/check-ins/withdraw', ['training_session_id' => $session->id, 'participant_id' => $student->participant->id])
            ->assertUnprocessable()->assertJsonValidationErrors('participant_id');
        $this->assertNull(Attendance::sole()->withdrawn_at);
        $this->actingAs($student, 'web');
        $this->postJson('/api/v1/check-ins/withdraw', ['training_session_id' => $session->id])->assertOk();
        $this->assertNotNull(Attendance::sole()->withdrawn_at);
    }

    public function test_withdrawal_requires_an_approved_verified_session_and_csrf(): void
    {
        $session = $this->training();
        $payload = ['training_session_id' => $session->id];
        $this->postJson('/api/v1/check-ins/withdraw', $payload)->assertUnauthorized();
        $this->post('/edzesre-jottem/visszavonas', $payload)->assertRedirect(route('login'));
        foreach ([User::factory()->create(), User::factory()->approved()->unverified()->create()] as $user) {
            Auth::forgetGuards();
            $this->actingAs($user, 'web');
            $this->postJson('/api/v1/check-ins/withdraw', $payload)->assertForbidden();
            $this->post('/edzesre-jottem/visszavonas', $payload)->assertRedirect(
                route($user->hasVerifiedEmail() ? 'approval.pending' : 'verification.notice'));
        }
        $this->actingAs($this->admin, 'web');
        $this->app['env'] = 'local';
        $this->post('/edzesre-jottem/visszavonas', $payload)->assertStatus(419);
        $this->postJson('/api/v1/check-ins/withdraw', $payload)->assertStatus(419);
    }

    public function test_public_access_does_not_open_admin_endpoints_and_all_writes_require_csrf(): void
    {
        $session = $this->training();
        $this->getJson('/api/v1/training-sessions/'.$session->id.'/attendances')->assertUnauthorized();
        $this->postJson('/api/v1/training-sessions/'.$session->id.'/attendances', $this->guest($session))->assertUnauthorized();
        $this->app['env'] = 'local';
        $this->post('/edzesre-jottem', $this->guest($session))->assertStatus(419);
        $this->postJson('/api/v1/check-ins', $this->guest($session))->assertStatus(419);
        $this->assertDatabaseCount('attendances', 0);
        $this->withSession(['_token' => 'sample-csrf-token']);
        $this->postJson('/api/v1/check-ins', $this->guest($session) + ['_token' => 'sample-csrf-token'])->assertCreated();
        $this->assertDatabaseCount('attendances', 1);
    }
}

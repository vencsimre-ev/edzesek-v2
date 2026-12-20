<?php

namespace Tests\Feature;

use App\Enums\TrainingSessionStatus;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AttendanceHistoryTest extends TestCase
{
    use DatabaseMigrations;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo(now()->startOfSecond());
        $this->admin = User::factory()->admin()->create();
    }

    private function participant(?User $user = null): Participant
    {
        $participant = new Participant;
        $participant->name = 'Minta Résztvevő';
        $participant->notes = 'PRIVATE_SAMPLE_NOTE';
        $participant->user_id = $user?->id;
        $participant->save();

        return $participant;
    }

    private function attendance(Participant $participant, string $title, int $daysAgo = 1,
        TrainingSessionStatus $status = TrainingSessionStatus::Completed, bool $withdrawn = false): TrainingSession
    {
        $session = TrainingSession::factory()->create([
            'title' => $title, 'created_by' => $this->admin->id, 'status' => $status,
            'starts_at' => now()->subDays($daysAgo)->subHour(), 'ends_at' => now()->subDays($daysAgo),
        ]);
        $attendance = new Attendance;
        $attendance->participant_id = $participant->id;
        $attendance->training_session_id = $session->id;
        $attendance->created_by = $this->admin->id;
        $attendance->withdrawn_at = $withdrawn ? now() : null;
        $attendance->save();

        return $session;
    }

    public function test_admin_sees_only_completed_non_withdrawn_attendances_on_participant_page_and_api(): void
    {
        $participant = $this->participant();
        $old = $this->attendance($participant, 'Régebbi mintaedzés', 10);
        $new = $this->attendance($participant, 'Újabb mintaedzés', 2);
        $this->attendance($participant, 'Visszavont mintaedzés', withdrawn: true);
        $this->attendance($participant, 'Tervezett mintaedzés', status: TrainingSessionStatus::Scheduled);
        $this->attendance($participant, 'Elmaradt mintaedzés', status: TrainingSessionStatus::Cancelled);
        $this->attendance($this->participant(), 'Más résztvevő edzése');

        $this->actingAs($this->admin)->get('/admin/participants/'.$participant->id)->assertOk()
            ->assertSee('Tanítvány adatai')->assertSee('Tanítványok')
            ->assertSee('attendance-entry session-entry')->assertSee('attendance-settlement is-unsettled')
            ->assertSee('2 alkalom')->assertSeeInOrder([$new->title, $old->title])
            ->assertSee(route('admin.training-sessions.show', $new))
            ->assertDontSee('Visszavont mintaedzés')->assertDontSee('Tervezett mintaedzés')
            ->assertDontSee('Elmaradt mintaedzés')->assertDontSee('Más résztvevő edzése');
        $this->getJson('/api/v1/participants/'.$participant->id.'/attendances')->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $new->id)->assertJsonPath('data.1.id', $old->id)
            ->assertJsonPath('data.0.status', 'completed')->assertDontSee('PRIVATE_SAMPLE_NOTE');
    }

    public function test_user_can_only_see_own_history_even_if_other_participant_is_requested(): void
    {
        $user = User::factory()->approved()->create();
        $participant = $this->participant($user);
        $own = $this->attendance($participant, 'Saját mintaedzés');
        $other = $this->participant();
        $this->attendance($other, 'Másik felhasználó edzése');
        $this->attendance($participant, 'Visszavont saját edzés', withdrawn: true);
        $this->actingAs($user)->get('/sajat-edzeseim?participant_id='.$other->id)->assertOk()
            ->assertSee('1 alkalom')->assertSee($own->title)->assertDontSee('Másik felhasználó edzése')
            ->assertDontSee('Visszavont saját edzés')->assertDontSee('PRIVATE_SAMPLE_NOTE')
            ->assertDontSee('Tanítványok')->assertDontSee(route('admin.training-sessions.show', $own));
        $response = $this->getJson('/api/v1/me/attendances?participant_id='.$other->id)->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own->id);
        $this->assertSame(['id', 'title', 'location', 'starts_at', 'ends_at', 'status', 'created_at', 'updated_at'],
            array_keys($response->json('data.0')));
        $this->get('/admin/participants/'.$other->id)->assertForbidden();
        $this->get('/admin/participants/'.$participant->id)->assertForbidden();
        $this->getJson('/api/v1/participants/'.$other->id.'/attendances')->assertForbidden();
        $this->getJson('/api/v1/participants/'.$participant->id.'/attendances')->assertForbidden();
    }

    public function test_pagination_keeps_total_count_and_stable_newest_first_order(): void
    {
        $user = User::factory()->approved()->create();
        $participant = $this->participant($user);
        $first = $this->attendance($participant, 'Első mintaedzés');
        $second = $this->attendance($participant, 'Második mintaedzés');
        $third = $this->attendance($participant, 'Harmadik mintaedzés');
        $this->actingAs($user)->get('/sajat-edzeseim?per_page=2&page=2')->assertOk()
            ->assertSee('3 alkalom')->assertSee($first->title)->assertDontSee($second->title)->assertDontSee($third->title);
        $this->getJson('/api/v1/me/attendances?per_page=2')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)->assertJsonPath('data.0.id', $third->id)->assertJsonPath('data.1.id', $second->id);
        $this->getJson('/api/v1/me/attendances?per_page=2&page=2')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 3)->assertJsonPath('data.0.id', $first->id);
        $this->actingAs($this->admin)->get('/admin/participants/'.$participant->id.'?per_page=2&page=2')->assertOk()
            ->assertSee('3 alkalom')->assertSee($first->title)->assertDontSee($third->title);
        $this->getJson('/api/v1/participants/'.$participant->id.'/attendances?per_page=2&page=2')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 3)->assertJsonPath('data.0.id', $first->id);
    }

    public function test_user_without_linked_participant_gets_empty_history_without_matching_by_name_or_email(): void
    {
        $user = User::factory()->approved()->create();
        $guest = $this->participant();
        $guest->update(['name' => $user->name, 'email' => $user->email]);
        $this->attendance($guest, 'Nem kapcsolt vendég edzése');
        $this->actingAs($user)->get('/sajat-edzeseim')->assertOk()->assertSee('0 alkalom')
            ->assertSee('Még nincs rögzített részvétel')->assertDontSee('Nem kapcsolt vendég edzése');
        $this->getJson('/api/v1/me/attendances')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
        $this->actingAs($this->admin)->get('/admin/participants/'.$this->participant()->id)
            ->assertOk()->assertSee('0 alkalom');
    }

    public function test_own_history_remains_readable_for_archived_linked_participant(): void
    {
        $user = User::factory()->approved()->create();
        $participant = $this->participant($user);
        $session = $this->attendance($participant, 'Archiválás előtti edzés');
        $participant->delete();
        $this->actingAs($user)->get('/sajat-edzeseim')->assertOk()->assertSee($session->title)->assertSee('1 alkalom');
        $this->getJson('/api/v1/me/attendances')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_guests_unverified_and_pending_users_cannot_access_history(): void
    {
        $participant = $this->participant();
        $this->get('/sajat-edzeseim')->assertRedirect(route('login'));
        $this->getJson('/api/v1/me/attendances')->assertUnauthorized();
        $this->getJson('/api/v1/participants/'.$participant->id.'/attendances')->assertUnauthorized();
        $this->get('/admin/participants/'.$participant->id)->assertRedirect(route('login'));
        foreach ([User::factory()->approved()->unverified()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->get('/sajat-edzeseim')->assertRedirect(
                route($user->hasVerifiedEmail() ? 'approval.pending' : 'verification.notice'));
            $this->getJson('/api/v1/me/attendances')->assertForbidden();
            $this->getJson('/api/v1/participants/'.$participant->id.'/attendances')->assertForbidden();
        }
        $this->actingAs(User::factory()->admin()->unverified()->create())
            ->getJson('/api/v1/participants/'.$participant->id.'/attendances')->assertForbidden();
    }

    public function test_pagination_parameters_are_validated_and_missing_participant_returns_404(): void
    {
        $participant = $this->participant();
        $this->actingAs($this->admin);
        foreach (['/api/v1/me/attendances', '/api/v1/participants/'.$participant->id.'/attendances'] as $url) {
            $this->getJson($url.'?page=0&per_page=101')->assertUnprocessable()->assertJsonValidationErrors(['page', 'per_page']);
            $this->getJson($url.'?page[]=1&per_page=no')->assertUnprocessable()->assertJsonValidationErrors(['page', 'per_page']);
        }
        $this->from('/sajat-edzeseim')->get('/sajat-edzeseim?page=0')->assertRedirect('/sajat-edzeseim')
            ->assertSessionHasErrors('page');
        $this->getJson('/api/v1/participants/999999/attendances')->assertNotFound();
    }

    public function test_counts_follow_changes_to_attendance_and_session_status(): void
    {
        $user = User::factory()->approved()->create();
        $participant = $this->participant($user);
        $session = $this->attendance($participant, 'Változó edzés', status: TrainingSessionStatus::Scheduled);
        $this->actingAs($user)->getJson('/api/v1/me/attendances')->assertJsonPath('meta.total', 0);
        $session->status = TrainingSessionStatus::Completed;
        $session->save();
        $this->getJson('/api/v1/me/attendances')->assertJsonPath('meta.total', 1);
        $session->attendances()->update(['withdrawn_at' => now()]);
        $this->getJson('/api/v1/me/attendances')->assertJsonPath('meta.total', 0);
        $session->attendances()->update(['withdrawn_at' => null]);
        $this->getJson('/api/v1/me/attendances')->assertJsonPath('meta.total', 1);
        $session->status = TrainingSessionStatus::Cancelled;
        $session->save();
        $this->getJson('/api/v1/me/attendances')->assertJsonPath('meta.total', 0);
    }
}

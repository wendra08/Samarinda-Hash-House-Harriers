<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\MembershipHistory;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MajorEventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('public');
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function event(array $attributes = []): Event
    {
        $category = Category::firstOrCreate(['name' => 'Major Events'], ['slug' => 'major-events', 'is_active' => true]);

        return Event::create(array_merge([
            'category_id' => $category->id, 'title' => 'Major Event Test',
            'start_date' => now()->addDays(10), 'end_date' => now()->addDays(11),
            'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDays(9),
            'quota' => 10, 'price' => 0, 'status' => 'publish', 'is_free_for_members' => false,
        ], $attributes));
    }

    private function guest(array $overrides = []): array
    {
        return array_merge(['name' => 'Peserta Umum', 'email' => 'guest@example.test', 'phone' => '08123456789',
            'gender' => 'female', 'jersey_size' => 'M', 'address' => 'Samarinda',
            'emergency_contact' => 'Kontak', 'emergency_phone' => '08123456780', 'community' => 'Komunitas Lari Samarinda', 'consent' => true], $overrides);
    }

    public function test_guest_can_register_without_an_account_and_check_status_with_secret(): void
    {
        $event = $this->event();
        $response = $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest());
        $response->assertCreated()->assertJsonPath('data.payment_status', 'confirmed');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('participants', ['email' => 'guest@example.test', 'user_id' => null, 'membership_type' => 'none']);
        $token = $response->json('data.guest_access_token');
        $this->assertSame(64, strlen($token));
        $this->postJson("/api/v1/major-events/{$event->id}/guest-status", ['email' => 'guest@example.test', 'guest_access_token' => $token])
            ->assertOk()->assertJsonPath('data.payment_status', 'confirmed');
        $this->postJson("/api/v1/major-events/{$event->id}/guest-status", ['email' => 'guest@example.test', 'guest_access_token' => str_repeat('x', 64)])->assertForbidden();
        $this->assertArrayNotHasKey('guest_access_token', Participant::first()->toArray());
    }

    public function test_guest_paid_registration_requires_proof_and_rolls_back_missing_proof(): void
    {
        $event = $this->event(['price' => 150000]);
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest())
            ->assertUnprocessable()->assertJsonValidationErrors('payment_proof');
        $this->assertDatabaseCount('participants', 0);
        $this->assertDatabaseCount('event_participants', 0);
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest(['payment_proof' => UploadedFile::fake()->image('proof.png'), 'amount' => 0]))
            ->assertCreated()->assertJsonPath('data.payment_status', 'pending')->assertJsonPath('data.amount', '150000.00')->assertJsonPath('data.ticket_code', null);
        $this->assertDatabaseHas('payments', ['amount' => 150000, 'status' => 'pending']);
    }

    public function test_member_registers_with_existing_profile_without_identity_form(): void
    {
        $event = $this->event();
        $user = User::factory()->create(['role' => 'participant']);
        $participant = Participant::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);
        $this->postJson("/api/v1/major-events/{$event->id}/register", ['consent' => true, 'community' => 'Fake', 'hash_number' => 'Fake'])->assertCreated()
            ->assertJsonPath('data.hash_number', $participant->hash_id)->assertJsonPath('data.community', 'SH3');
        $this->assertDatabaseCount('participants', 1);
        $this->postJson("/api/v1/major-events/{$event->id}/register", ['consent' => true])->assertUnprocessable();
        $this->assertDatabaseCount('event_participants', 1);
    }

    public function test_valid_membership_benefit_is_applied_on_server(): void
    {
        $event = $this->event(['price' => 250000, 'member_price' => 150000]);
        $user = User::factory()->create(['role' => 'participant']);
        $participant = Participant::factory()->create(['user_id' => $user->id]);
        MembershipHistory::create(['participant_id' => $participant->id, 'membership_type' => 'tahunan',
            'start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'status' => 'active', 'price' => 100000]);
        Sanctum::actingAs($user);
        $this->postJson("/api/v1/major-events/{$event->id}/register", [
            'consent' => true,
            'payment_proof' => UploadedFile::fake()->image('member-proof.png'),
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '150000.00')
            ->assertJsonPath('data.payment_status', 'pending');
        $this->assertDatabaseHas('payments', ['participant_id' => $participant->id, 'amount' => 150000, 'status' => 'pending']);
    }

    public function test_closed_full_and_draft_events_reject_registrations(): void
    {
        foreach ([['registration_end_date' => now()->subHour()], ['registration_start_date' => now()->addDay()], ['status' => 'completed']] as $attributes) {
            $event = $this->event($attributes);
            $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest())->assertUnprocessable();
        }
        $draft = $this->event(['status' => 'draft']);
        $this->getJson("/api/v1/major-events/{$draft->id}")->assertNotFound();
        $this->postJson("/api/v1/major-events/{$draft->id}/guest-register", $this->guest())->assertNotFound();
        $event = $this->event(['quota' => 1]);
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest())->assertCreated();
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest(['email' => 'other@example.test']))->assertUnprocessable();
        $this->assertDatabaseCount('participants', 1);
    }

    public function test_unlimited_quota_is_not_treated_as_full(): void
    {
        $event = $this->event(['quota' => null]);
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest())->assertCreated();
    }

    public function test_existing_email_cannot_be_used_to_impersonate_another_participant(): void
    {
        $event = $this->event();
        $participant = Participant::factory()->create(['email' => 'guest@example.test']);
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest())->assertUnprocessable();
        $this->assertDatabaseCount('event_participants', 0);
    }

    public function test_returning_guest_can_register_other_events_only_with_access_token(): void
    {
        $event = $this->event();
        $token = $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest())->json('data.guest_access_token');
        $other = $this->event();
        $this->postJson("/api/v1/major-events/{$other->id}/guest-register", $this->guest())->assertUnprocessable();
        $this->postJson("/api/v1/major-events/{$other->id}/guest-register", $this->guest(['guest_access_token' => $token]))->assertCreated();
        $this->assertDatabaseCount('participants', 1);
        $this->assertDatabaseCount('event_participants', 2);

    }

    public function test_public_entries_do_not_expose_contact_details_or_tickets(): void
    {
        $event = $this->event();
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest())->assertCreated();
        $response = $this->getJson("/api/v1/major-events/{$event->id}/entries")->assertOk();
        $this->assertSame(['name' => 'Peserta Umum', 'hash_number' => 'Umum', 'community' => 'Komunitas Lari Samarinda', 'run_category' => null], $response->json('data.0'));
        $response->assertJsonPath('pagination.last_page', 1);
    }

    public function test_run_category_must_belong_to_event_and_is_saved_as_snapshot(): void
    {
        $event = $this->event(['run_categories' => [['id' => 'short', 'name' => 'Short']]]);
        foreach ([null, 'other-event-category'] as $category) {
            $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest(['run_category_id' => $category]))
                ->assertUnprocessable()->assertJsonValidationErrors('run_category_id');
        }
        $this->assertDatabaseCount('participants', 0);
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest(['run_category_id' => 'short']))
            ->assertCreated()->assertJsonPath('data.run_category', 'Short');
        $event->update(['run_categories' => []]);
        $this->getJson("/api/v1/major-events/{$event->id}/entries")->assertOk()->assertJsonPath('data.0.run_category', 'Short');
    }

    public function test_member_also_selects_run_category(): void
    {
        $event = $this->event(['run_categories' => [['id' => 'long', 'name' => 'SuperLong']]]);
        $user = User::factory()->create(['role' => 'participant']);
        Participant::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);
        $this->postJson("/api/v1/major-events/{$event->id}/register", ['consent' => true])->assertUnprocessable();
        $this->postJson("/api/v1/major-events/{$event->id}/register", ['consent' => true, 'run_category_id' => 'long'])
            ->assertCreated()->assertJsonPath('data.run_category', 'SuperLong');
        $this->getJson('/api/v1/my-events')->assertOk()->assertJsonPath('data.0.order.run_category', 'SuperLong');
    }

    public function test_shared_contact_creates_separate_guests_and_private_receipts(): void
    {
        $event = $this->event();
        $contact = ['email' => null, 'contact_email' => 'parent@example.test'];
        $first = $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest($contact + ['name' => 'Anak Pertama', 'guest_access_token' => str_repeat('a', 64)]))->assertCreated();
        $second = $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest($contact + ['name' => 'Anak Kedua', 'guest_access_token' => str_repeat('b', 64)]))->assertCreated();
        $this->assertNotSame($first->json('data.event_participant_id'), $second->json('data.event_participant_id'));
        $this->assertNotSame($first->json('data.ticket_code'), $second->json('data.ticket_code'));
        $this->assertDatabaseCount('participants', 2);
        $this->assertDatabaseCount('users', 0);
        foreach (['a' => 'Anak Pertama', 'b' => 'Anak Kedua'] as $token => $name) {
            $this->postJson("/api/v1/major-events/{$event->id}/guest-status", ['email' => 'parent@example.test', 'guest_access_token' => str_repeat($token, 64)])
                ->assertOk()->assertJsonPath('data.participant_name', $name);
        }
        $this->postJson("/api/v1/major-events/{$event->id}/guest-status", ['email' => 'wrong@example.test', 'guest_access_token' => str_repeat('a', 64)])->assertForbidden();
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $this->guest($contact + ['guest_access_token' => str_repeat('a', 64)]))->assertUnprocessable();
        $this->assertDatabaseCount('event_participants', 2);
        $guest = Participant::where('contact_email', 'parent@example.test')->firstOrFail();
        $this->actingAs(User::factory()->create(['role' => 'admin_member']));
        $this->get(route('admin.participants.edit', $guest))->assertOk()->assertSee('Kontak pendaftaran');
        $this->put(route('admin.participants.update', $guest), ['name' => $guest->name, 'email' => null, 'phone' => '08123456789'])
            ->assertSessionHasNoErrors()->assertRedirect();

    }

    public function test_member_contact_does_not_grant_guest_membership_or_modify_member(): void
    {
        $event = $this->event(['price' => 250000, 'member_price' => 150000]);
        $user = User::factory()->create(['role' => 'participant', 'email' => 'parent@example.test']);
        $member = Participant::factory()->create(['user_id' => $user->id, 'email' => $user->email]);
        MembershipHistory::create(['participant_id' => $member->id, 'membership_type' => 'tahunan',
            'start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'status' => 'active', 'price' => 100000]);
        Sanctum::actingAs($user);
        $payload = $this->guest(['email' => null, 'contact_email' => $user->email, 'name' => 'Teman Member']);
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $payload)->assertUnprocessable()->assertJsonValidationErrors('payment_proof');
        $this->assertDatabaseCount('participants', 1);
        $this->postJson("/api/v1/major-events/{$event->id}/guest-register", $payload + ['payment_proof' => UploadedFile::fake()->image('proof.png')])
            ->assertCreated()->assertJsonPath('data.amount', '250000.00')->assertJsonPath('data.hash_number', 'Umum')
            ->assertJsonPath('data.payment_status', 'pending');
        $this->assertSame($member->name, $member->fresh()->name);
        $this->assertDatabaseHas('participants', ['name' => 'Teman Member', 'user_id' => null, 'email' => null, 'contact_email' => $user->email]);
    }
}

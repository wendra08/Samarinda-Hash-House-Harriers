<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_with_payment_cannot_be_deleted_and_returns_explanation(): void
    {
        $admin = User::factory()->create(['role' => 'admin_full_access']);
        $participant = Participant::factory()->create();
        $payment = Payment::factory()->create(['participant_id' => $participant->id]);
        $this->actingAs($admin)->from(route('admin.participants.index'))
            ->delete(route('admin.participants.destroy', $participant))->assertRedirect(route('admin.participants.index'))->assertSessionHas('error');
        $this->assertDatabaseHas('participants', ['id' => $participant->id]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    }

    public function test_unused_profile_can_be_deleted(): void
    {
        $participant = Participant::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'admin_member']))
            ->delete(route('admin.participants.destroy', $participant))->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
    }

    public function test_participant_login_edit_preserves_role_and_rejects_admin_role(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $this->actingAs(User::factory()->create(['role' => 'admin_full_access']));
        $this->get(route('admin.users.edit', $user))->assertOk()->assertSee('Edit Akun Peserta')->assertDontSee('name="role"', false);
        $payload = ['name' => 'Nama Peserta Baru', 'email' => $user->email, 'is_active' => 1];
        $this->put(route('admin.users.update', $user), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('participant', $user->fresh()->role);
        $this->assertSame('Nama Peserta Baru', $user->fresh()->name);
        $this->put(route('admin.users.update', $user), $payload + ['role' => 'admin_full_access'])->assertSessionHasErrors('role');
        $this->assertSame('participant', $user->fresh()->role);
    }

    public function test_deleted_profile_leaves_login_visible_in_participant_accounts(): void
    {
        $user = User::factory()->create(['role' => 'participant', 'username' => 'orphan_login']);
        $profile = Participant::factory()->create(['user_id' => $user->id]);
        $this->actingAs(User::factory()->create(['role' => 'admin_full_access']));
        $this->delete(route('admin.participants.destroy', $profile))->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'username' => 'orphan_login']);
        $this->get(route('admin.users.index', ['scope' => 'members']))->assertOk()->assertSee('orphan_login');
        $this->get(route('admin.users.index'))->assertOk()->assertDontSee('orphan_login');
    }

    public function test_account_profiles_and_event_entries_are_separate_and_filterable(): void
    {
        $member = Participant::factory()->create(['user_id' => User::factory()->create(['role' => 'participant'])->id, 'name' => 'Member Account Example']);
        $guest = Participant::factory()->create(['user_id' => null, 'name' => 'Major Guest Example']);
        $category = Category::create(['name' => 'Major Events', 'slug' => 'major-events', 'is_active' => true]);
        $event = Event::factory()->create(['category_id' => $category->id]);
        EventParticipant::factory()->create(['event_id' => $event->id, 'participant_id' => $member->id]);
        EventParticipant::factory()->create(['event_id' => $event->id, 'participant_id' => $guest->id]);
        $this->actingAs(User::factory()->create(['role' => 'admin_member']));
        $this->get(route('admin.participants.index'))->assertOk()->assertSee($member->name)->assertDontSee($guest->name);
        $this->get(route('admin.participants.index', ['scope' => 'guests']))->assertOk()->assertSee($guest->name)->assertDontSee($member->name);
        $this->get(route('admin.major-registrations.index'))->assertOk()->assertSee($guest->name)->assertSee($member->name);
        $this->get(route('admin.major-registrations.index', ['kind' => 'guest', 'event_id' => $event->id]))->assertOk()->assertSee($guest->name)->assertDontSee($member->name);
        $this->actingAs(User::factory()->create(['role' => 'participant']));
        $this->get(route('admin.major-registrations.index'))->assertForbidden();
    }
}

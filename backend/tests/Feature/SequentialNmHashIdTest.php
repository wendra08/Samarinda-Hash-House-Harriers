<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuthService;
use App\Services\PaymentService;
use App\Services\UserService;
use Database\Seeders\Sh3ParticipantImportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SequentialNmHashIdTest extends TestCase
{
    use RefreshDatabase;

    private function makeEvent(string $title, int $price = 0): Event
    {
        $category = Category::firstOrCreate(
            ['name' => 'Weekly Run'],
            ['slug' => 'weekly-run', 'is_active' => true]
        );

        return Event::create([
            'category_id' => $category->id,
            'title' => $title,
            'slug' => \Illuminate\Support\Str::slug($title).'-'.\Illuminate\Support\Str::random(4),
            'description' => 'Test event',
            'location' => 'Samarinda',
            'start_date' => now()->addDays(2),
            'end_date' => now()->addDays(2)->addHours(3),
            'registration_start_date' => now()->subDay(),
            'registration_end_date' => now()->addDay(),
            'price' => $price,
            'status' => Event::STATUS_PUBLISH,
        ]);
    }

    public function test_new_registered_accounts_receive_sequential_nm_hash_id_after_seeder_max(): void
    {
        $maxSeeded = Sh3ParticipantImportSeeder::maxSeededHashNumber();
        $this->assertSame(4299, $maxSeeded);

        $auth = app(AuthService::class);

        $user1 = $auth->register([
            'name' => 'Runner Pertama',
            'username' => 'runner_pertama',
            'email' => 'pertama@example.com',
            'password' => 'secret123',
        ]);
        $p1 = $user1->participants()->firstOrFail();

        $user2 = $auth->register([
            'name' => 'Runner Kedua',
            'username' => 'runner_kedua',
            'email' => 'kedua@example.com',
            'password' => 'secret123',
        ]);
        $p2 = $user2->participants()->firstOrFail();

        $this->assertSame('NM 4300', $p1->hash_id);
        $this->assertSame('NM 4300', $p1->displayMemberId());
        $this->assertSame('NM 4301', $p2->hash_id);
    }

    public function test_guest_participants_do_not_consume_official_hash_id_sequence(): void
    {
        $auth = app(AuthService::class);

        $user1 = $auth->register([
            'name' => 'Akun Satu',
            'username' => 'akun_satu',
            'email' => 'akunsatu@example.com',
            'password' => 'secret123',
        ]);
        $this->assertSame('NM 4300', $user1->participants()->firstOrFail()->hash_id);

        // Guest Major Event participant without user_id (carries guest_access_token)
        $guest = Participant::create([
            'name' => 'Tamu Umum',
            'email' => 'tamu@example.com',
            'user_id' => null,
            'guest_access_token' => hash('sha256', 'guest-token-1'),
            'is_active' => true,
        ]);
        $this->assertStringStartsWith('GUEST-', $guest->hash_id);

        // Next account must still get NM 4301 (not NM 4302)
        $user2 = $auth->register([
            'name' => 'Akun Dua',
            'username' => 'akun_dua',
            'email' => 'akundua@example.com',
            'password' => 'secret123',
        ]);
        $this->assertSame('NM 4301', $user2->participants()->firstOrFail()->hash_id);
    }

    public function test_nm_prefix_is_automatically_removed_after_two_confirmed_events(): void
    {
        $auth = app(AuthService::class);
        $user = $auth->register([
            'name' => 'Runner Lulus',
            'username' => 'runner_lulus',
            'email' => 'lulus@example.com',
            'password' => 'secret123',
        ]);
        $participant = $user->participants()->firstOrFail();
        $this->assertSame('NM 4300', $participant->hash_id);

        $event1 = $this->makeEvent('Weekly Run 1', 0);
        $event2 = $this->makeEvent('Weekly Run 2', 25000);

        // 1st confirmed event -> still keeps "NM 4300"
        EventParticipant::create([
            'event_id' => $event1->id,
            'participant_id' => $participant->id,
            'registration_type' => 'free',
            'amount' => 0,
            'payment_status' => 'confirmed',
            'hash_number' => $participant->hash_id,
        ]);
        $this->assertSame('NM 4300', $participant->fresh()->hash_id);
        $this->assertSame(1, $participant->fresh()->total_events_participated);

        // 2nd event initially pending -> still keeps "NM 4300"
        $ep2 = EventParticipant::create([
            'event_id' => $event2->id,
            'participant_id' => $participant->id,
            'registration_type' => 'paid',
            'amount' => 25000,
            'payment_status' => 'pending',
            'hash_number' => $participant->hash_id,
        ]);
        $this->assertSame('NM 4300', $participant->fresh()->hash_id);

        // Bendahara confirms payment for 2nd event -> automatically removes "NM " -> "4300"
        $bendahara = User::factory()->create(['role' => 'bendahara']);
        $payment = Payment::create([
            'participant_id' => $participant->id,
            'paymentable_type' => EventParticipant::class,
            'paymentable_id' => $ep2->id,
            'payment_type' => 'event_registration',
            'amount' => 25000,
            'payment_method' => 'transfer',
            'invoice_number' => 'INV/TEST/GRAD01',
            'status' => 'pending',
        ]);
        $ep2->update(['payment_id' => $payment->id]);

        app(PaymentService::class)->confirmPayment($payment, $bendahara->id);

        $this->assertSame('4300', $participant->fresh()->hash_id);
        $this->assertSame(2, $participant->fresh()->total_events_participated);
        $this->assertSame('4300', $ep2->fresh()->hash_number);
    }

    public function test_admin_created_participant_user_also_gets_nm_hash_id_and_password_reset_accepts_nm_space(): void
    {
        $user = app(UserService::class)->createUser([
            'name' => 'Dibuat Admin',
            'username' => 'dibuat_admin',
            'email' => 'dibuatadmin@example.com',
            'password' => 'secret123',
            'role' => 'participant',
            'is_active' => true,
        ]);

        $participant = $user->participants()->first();
        $this->assertNotNull($participant);
        $this->assertSame('NM 4300', $participant->hash_id);

        // Forgot password verify endpoint must accept "NM 4300" with space
        $this->postJson('/api/v1/participant/auth/verify-reset', [
            'username' => 'dibuat_admin',
            'hash_id' => 'NM 4300',
        ])->assertOk()->assertJsonPath('success', true);
    }
}

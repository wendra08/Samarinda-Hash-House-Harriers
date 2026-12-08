<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Participant;
use App\Models\User;
use App\Services\QRCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QrCheckInAndMemberOtsTest extends TestCase
{
    use RefreshDatabase;

    private function createOrganizer(): User
    {
        return User::factory()->create([
            'username' => 'admin_scanner',
            'email' => 'scanner.admin@sh3.test',
            'password' => Hash::make('secret123'),
            'role' => 'organizer',
            'is_active' => true,
        ]);
    }

    public function test_event_ticket_qr_from_event_a_is_rejected_on_event_b(): void
    {
        $organizer = $this->createOrganizer();
        $cat = Category::firstOrCreate(['slug' => 'weekly-run'], ['name' => 'Weekly Run', 'is_active' => true]);

        $eventA = Event::factory()->create([
            'category_id' => $cat->id,
            'title' => 'Weekly Run A',
            'price' => 25000,
            'status' => 'publish',
        ]);
        $eventB = Event::factory()->create([
            'category_id' => $cat->id,
            'title' => 'Weekly Run B',
            'price' => 25000,
            'status' => 'publish',
        ]);

        $memberUser = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $participant = Participant::create([
            'user_id' => $memberUser->id,
            'name' => 'Wendra Member',
            'hash_id' => '4300',
            'email' => $memberUser->email,
            'is_active' => true,
        ]);

        $epA = EventParticipant::create([
            'event_id' => $eventA->id,
            'participant_id' => $participant->id,
            'registration_type' => 'paid',
            'amount' => 25000,
            'payment_status' => 'confirmed',
        ]);
        $qrCodeA = app(QRCodeService::class)->generate($epA);

        // 1) Admin web scanner rejects Event A ticket on Event B
        $this->actingAs($organizer, 'web')
            ->postJson(route('admin.attendance.scan.process'), [
                'qr_code' => $qrCodeA,
                'event_id' => $eventB->id,
                'action' => 'check_in',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data peserta tidak terdaftar di event ini. QR tiket ini diterbitkan untuk event lain.');

        // 2) API scanner rejects Event A ticket on Event B
        $token = $this->postJson('/api/v1/scanner/login', [
            'email' => $organizer->email,
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/attendance/scan', [
                'qr_code' => $qrCodeA,
                'event_id' => $eventB->id,
                'action' => 'check_in',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('qr_code');

        // 3) Mobile sync-up skips Event A ticket when submitted under Event B
        $this->withToken($token)
            ->postJson('/api/v1/attendance/sync-up', [
                'attendances' => [
                    [
                        'event_id' => $eventB->id,
                        'qr_code' => $qrCodeA,
                        'check_in_time' => now()->toIso8601String(),
                    ],
                ],
                'ots_registrations' => [],
            ])
            ->assertOk()
            ->assertJsonPath('synced_attendance_count', 0);

        $this->assertDatabaseMissing('event_participants', [
            'event_id' => $eventB->id,
            'participant_id' => $participant->id,
        ]);
    }

    public function test_registered_member_can_check_in_with_profile_qr_or_event_ticket_qr(): void
    {
        $organizer = $this->createOrganizer();
        $cat = Category::firstOrCreate(['slug' => 'weekly-run'], ['name' => 'Weekly Run', 'is_active' => true]);

        $event = Event::factory()->create([
            'category_id' => $cat->id,
            'title' => 'Weekly Run Dual QR',
            'price' => 25000,
            'status' => 'publish',
        ]);

        // Member 1 checks in using Profile QR ("4301|Cohan Luchas")
        $u1 = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $p1 = Participant::create([
            'user_id' => $u1->id,
            'name' => 'Cohan Luchas',
            'hash_id' => '4301',
            'email' => $u1->email,
            'is_active' => true,
        ]);
        $ep1 = EventParticipant::create([
            'event_id' => $event->id,
            'participant_id' => $p1->id,
            'registration_type' => 'paid',
            'amount' => 25000,
            'payment_status' => 'confirmed',
        ]);
        app(QRCodeService::class)->generate($ep1);

        $this->actingAs($organizer, 'web')
            ->postJson(route('admin.attendance.scan.process'), [
                'qr_code' => '4301|Cohan Luchas',
                'event_id' => $event->id,
                'action' => 'check_in',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant_name', 'Cohan Luchas');

        // Member 2 checks in using Event Ticket QR
        $u2 = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $p2 = Participant::create([
            'user_id' => $u2->id,
            'name' => 'Riri Runner',
            'hash_id' => '4302',
            'email' => $u2->email,
            'is_active' => true,
        ]);
        $ep2 = EventParticipant::create([
            'event_id' => $event->id,
            'participant_id' => $p2->id,
            'registration_type' => 'paid',
            'amount' => 25000,
            'payment_status' => 'confirmed',
        ]);
        $ticketQr2 = app(QRCodeService::class)->generate($ep2);

        $this->actingAs($organizer, 'web')
            ->postJson(route('admin.attendance.scan.process'), [
                'qr_code' => $ticketQr2,
                'event_id' => $event->id,
                'action' => 'check_in',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant_name', 'Riri Runner');
    }

    public function test_unregistered_member_account_can_register_ots_cash_via_profile_qr_without_becoming_non_member(): void
    {
        $organizer = $this->createOrganizer();
        $cat = Category::firstOrCreate(['slug' => 'weekly-run'], ['name' => 'Weekly Run', 'is_active' => true]);

        $event = Event::factory()->create([
            'category_id' => $cat->id,
            'title' => 'Weekly Run Member OTS',
            'price' => 30000,
            'status' => 'publish',
        ]);

        // Member A: has SH3 account (user_id != null), did NOT register on website -> Web Scanner OTS Cash
        $uA = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $pA = Participant::create([
            'user_id' => $uA->id,
            'name' => 'Ahmad Punya Akun',
            'hash_id' => '4410',
            'email' => $uA->email,
            'is_active' => true,
        ]);

        // Step 1: Scanning Profile QR returns 422 + ots_candidate for 1-click OTS Cash popup
        $this->actingAs($organizer, 'web')
            ->postJson(route('admin.attendance.scan.process'), [
                'qr_code' => '4410|Ahmad Punya Akun',
                'event_id' => $event->id,
                'action' => 'check_in',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'member_not_registered')
            ->assertJsonPath('ots_candidate.participant.id', $pA->id)
            ->assertJsonPath('ots_candidate.participant.hash_id', '4410')
            ->assertJsonPath('ots_candidate.event.price', 30000);

        // Step 2: Admin confirms OTS Cash -> registers real member + cash payment + ledger + attendance
        $this->actingAs($organizer, 'web')
            ->postJson(route('admin.attendance.scan.ots-member'), [
                'event_id' => $event->id,
                'participant_id' => $pA->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant_name', 'Ahmad Punya Akun')
            ->assertJsonPath('data.hash_id', '4410');

        // Verify NOT duplicated as Non Member / OTS-xxxx
        $this->assertSame(1, Participant::where('name', 'Ahmad Punya Akun')->count());
        $this->assertFalse($pA->fresh()->isOtsNonMember());

        $this->assertDatabaseHas('payments', [
            'participant_id' => $pA->id,
            'payment_method' => 'cash',
            'status' => 'confirmed',
            'amount' => 30000,
        ]);
        $this->assertDatabaseHas('sh3_finance_ledgers', [
            'source_type' => 'event_payment',
            'payment_method' => 'cash',
            'amount' => 30000,
        ]);

        // Admin Rekap Kehadiran & User Participants list show real Hash ID "4410" (NOT "Non Member")
        $this->actingAs($organizer, 'web')
            ->get(route('admin.attendance.by-event', $event->id))
            ->assertOk()
            ->assertSee('Ahmad Punya Akun')
            ->assertSee('4410');

        $this->getJson('/api/v1/events/'.$event->id.'/participants')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Ahmad Punya Akun',
                'hash_id' => '4410',
            ]);

        // Member B: Mobile sync-up OTS with Profile QR ("4411|Dewi Mobile OTS") preserves real Member account
        $uB = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $pB = Participant::create([
            'user_id' => $uB->id,
            'name' => 'Dewi Mobile OTS',
            'hash_id' => '4411',
            'email' => $uB->email,
            'is_active' => true,
        ]);

        $token = $this->postJson('/api/v1/scanner/login', [
            'email' => $organizer->email,
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/attendance/sync-up', [
                'attendances' => [],
                'ots_registrations' => [
                    [
                        'event_id' => $event->id,
                        'qr_code' => '4411|Dewi Mobile OTS',
                        'payment_method' => 'cash',
                        'check_in_time' => now()->toIso8601String(),
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('synced_ots_count', 1);

        $this->assertSame(1, Participant::where('name', 'Dewi Mobile OTS')->count());
        $this->getJson('/api/v1/events/'.$event->id.'/participants')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Dewi Mobile OTS',
                'hash_id' => '4411',
            ]);
    }

    public function test_active_membership_auto_enrolls_and_passes_with_profile_qr_on_weekly_run(): void
    {
        $organizer = $this->createOrganizer();
        $cat = Category::firstOrCreate(['slug' => 'weekly-run'], ['name' => 'Weekly Run', 'is_active' => true]);

        $weeklyEvent = Event::factory()->create([
            'category_id' => $cat->id,
            'title' => 'Weekly Run Auto Membership',
            'price' => 25000,
            'status' => 'publish',
        ]);

        $memberUser = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $participant = Participant::create([
            'user_id' => $memberUser->id,
            'name' => 'Surya Membership Aktif',
            'hash_id' => '4500',
            'email' => $memberUser->email,
            'is_active' => true,
            'membership_type' => 'yearly',
            'membership_start_date' => now()->subDays(10)->toDateString(),
            'membership_end_date' => now()->addMonths(6)->toDateString(),
            'wallet_balance' => 500000,
        ]);

        // Participant did NOT register manually on website -> scans Profile QR
        $this->assertDatabaseMissing('event_participants', [
            'event_id' => $weeklyEvent->id,
            'participant_id' => $participant->id,
        ]);

        $this->actingAs($organizer, 'web')
            ->postJson(route('admin.attendance.scan.process'), [
                'qr_code' => '4500|Surya Membership Aktif',
                'event_id' => $weeklyEvent->id,
                'action' => 'check_in',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant_name', 'Surya Membership Aktif');

        $this->assertDatabaseHas('event_participants', [
            'event_id' => $weeklyEvent->id,
            'participant_id' => $participant->id,
            'is_attended' => true,
        ]);
    }

    public function test_major_event_payment_confirmation_issues_qr_for_member_and_registered_other_person(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $organizer = $this->createOrganizer();
        $majorCat = Category::firstOrCreate(['slug' => 'major-events'], ['name' => 'Major Events', 'is_active' => true]);

        $majorEvent = Event::factory()->create([
            'category_id' => $majorCat->id,
            'title' => 'Samarinda Hash Major 2026',
            'price' => 250000,
            'member_price' => 200000,
            'status' => 'publish',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'run_categories' => [
                ['id' => 'short', 'name' => 'Short', 'subtitle' => '5K', 'description' => 'Fun'],
            ],
        ]);

        // 1) Member registers self for Major Event
        $memberUser = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $memberParticipant = Participant::create([
            'user_id' => $memberUser->id,
            'name' => 'Budi Member Major',
            'hash_id' => '4600',
            'email' => $memberUser->email,
            'is_active' => true,
        ]);

        $proof1 = \Illuminate\Http\UploadedFile::fake()->image('proof1.jpg');
        $selfReg = $this->actingAs($memberUser, 'sanctum')
            ->post('/api/v1/major-events/'.$majorEvent->id.'/register', [
                'city' => 'Samarinda',
                'run_category_id' => 'short',
                'payment_method' => 'transfer',
                'payment_proof' => $proof1,
                'consent' => '1',
            ])
            ->assertCreated();

        $this->assertNull($selfReg->json('data.ticket_code'));
        $selfEpId = $selfReg->json('data.event_participant_id');

        // Pending: /my-events does not expose active QR yet
        $this->actingAs($memberUser, 'sanctum')
            ->getJson('/api/v1/my-events')
            ->assertOk()
            ->assertJsonPath('data.0.order.ticket_code', null)
            ->assertJsonPath('data.0.order.qr_code', null);

        // Confirm member payment
        $selfEp = EventParticipant::findOrFail($selfEpId);
        app(\App\Services\PaymentService::class)->confirmPayment($selfEp->payment, $organizer->id);

        $myEventsRes = $this->actingAs($memberUser, 'sanctum')
            ->getJson('/api/v1/my-events')
            ->assertOk();
        $memberQr = $myEventsRes->json('data.0.order.ticket_code');
        $this->assertNotEmpty($memberQr);
        $this->assertSame($memberQr, $myEventsRes->json('data.0.order.qr_code'));
        $this->assertStringStartsWith('SH3-'.$majorEvent->id.'-', $memberQr);

        // Member's Major Event Ticket QR passes check-in on Major Event scanner
        $this->actingAs($organizer, 'web')
            ->postJson(route('admin.attendance.scan.process'), [
                'qr_code' => $memberQr,
                'event_id' => $majorEvent->id,
                'action' => 'check_in',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant_name', 'Budi Member Major');

        // 2) Registering another person ("Daftarkan orang lain") via guest-register
        $guestToken = bin2hex(random_bytes(32));
        $proof2 = \Illuminate\Http\UploadedFile::fake()->image('proof2.jpg');
        $otherReg = $this->post('/api/v1/major-events/'.$majorEvent->id.'/guest-register', [
            'name' => 'Ani Didaftarkan Orang Lain',
            'gender' => 'female',
            'jersey_size' => 'M',
            'address' => 'Samarinda',
            'city' => 'Samarinda',
            'community' => 'Komunitas Lari',
            'emergency_contact' => 'Budi',
            'emergency_phone' => '081234567890',
            'contact_email' => 'kontak.budi@sh3.test',
            'phone' => '081234567890',
            'guest_access_token' => $guestToken,
            'run_category_id' => 'short',
            'payment_method' => 'transfer',
            'payment_proof' => $proof2,
            'consent' => '1',
        ])->assertCreated();

        $this->assertNull($otherReg->json('data.ticket_code'));
        $otherEpId = $otherReg->json('data.event_participant_id');

        // Pending guest-status returns null ticket_code
        $this->postJson('/api/v1/major-events/'.$majorEvent->id.'/guest-status', [
            'email' => 'kontak.budi@sh3.test',
            'guest_access_token' => $guestToken,
        ])->assertOk()->assertJsonPath('data.ticket_code', null);

        // Confirm payment for the other person
        $otherEp = EventParticipant::findOrFail($otherEpId);
        app(\App\Services\PaymentService::class)->confirmPayment($otherEp->payment, $organizer->id);

        // Confirmed guest-status returns active QR code
        $guestStatusRes = $this->postJson('/api/v1/major-events/'.$majorEvent->id.'/guest-status', [
            'email' => 'kontak.budi@sh3.test',
            'guest_access_token' => $guestToken,
        ])->assertOk();
        $otherQr = $guestStatusRes->json('data.ticket_code');
        $this->assertNotEmpty($otherQr);
        $this->assertSame($otherQr, $guestStatusRes->json('data.qr_code'));
        $this->assertStringStartsWith('SH3-'.$majorEvent->id.'-', $otherQr);

        // The registered other person's QR also passes check-in on Major Event scanner
        $this->actingAs($organizer, 'web')
            ->postJson(route('admin.attendance.scan.process'), [
                'qr_code' => $otherQr,
                'event_id' => $majorEvent->id,
                'action' => 'check_in',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant_name', 'Ani Didaftarkan Orang Lain');
    }
}

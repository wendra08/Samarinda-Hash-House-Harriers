<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MajorEventPaymentsSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_major_event_payments_are_separated_from_regular_payments_and_managed_under_major_event_finance(): void
    {
        $bendahara = User::factory()->create([
            'username' => 'bendahara_test',
            'email' => 'bendahara@sh3.test',
            'password' => Hash::make('secret123'),
            'role' => 'bendahara',
            'is_active' => true,
        ]);

        $weeklyCat = Category::firstOrCreate(['slug' => 'weekly-run'], ['name' => 'Weekly Run', 'is_active' => true]);
        $majorCat = Category::firstOrCreate(['slug' => 'major-events'], ['name' => 'Major Events', 'is_active' => true]);

        $weeklyEvent = Event::factory()->create([
            'category_id' => $weeklyCat->id,
            'title' => 'Weekly Run Reguler',
            'price' => 25000,
            'status' => 'publish',
        ]);
        $majorEvent = Event::factory()->create([
            'category_id' => $majorCat->id,
            'title' => 'Samarinda Major Run 2026',
            'price' => 250000,
            'status' => 'publish',
        ]);

        $user = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $participant = Participant::create([
            'user_id' => $user->id,
            'name' => 'Peserta Uji Pisah',
            'hash_id' => '4700',
            'email' => $user->email,
            'is_active' => true,
        ]);

        $weeklyEp = EventParticipant::create([
            'event_id' => $weeklyEvent->id,
            'participant_id' => $participant->id,
            'registration_type' => 'paid',
            'amount' => 25000,
            'payment_status' => 'pending',
        ]);
        $weeklyPayment = Payment::create([
            'participant_id' => $participant->id,
            'invoice_number' => 'INV-WEEKLY-001',
            'payment_type' => 'event_registration',
            'paymentable_type' => EventParticipant::class,
            'paymentable_id' => $weeklyEp->id,
            'amount' => 25000,
            'payment_method' => 'transfer',
            'status' => 'pending',
        ]);
        $weeklyEp->update(['payment_id' => $weeklyPayment->id]);

        $majorEp = EventParticipant::create([
            'event_id' => $majorEvent->id,
            'participant_id' => $participant->id,
            'registration_type' => 'paid',
            'amount' => 250000,
            'payment_status' => 'pending',
            'run_category_name' => 'Short',
        ]);
        $majorPayment = Payment::create([
            'participant_id' => $participant->id,
            'invoice_number' => 'INV-MAJOR-001',
            'payment_type' => 'event_registration',
            'paymentable_type' => EventParticipant::class,
            'paymentable_id' => $majorEp->id,
            'amount' => 250000,
            'payment_method' => 'transfer',
            'status' => 'pending',
        ]);
        $majorEp->update(['payment_id' => $majorPayment->id]);

        // Scopes cleanly separate regular vs major event payments
        $this->assertSame(1, Payment::regular()->count());
        $this->assertSame(1, Payment::majorEvent()->count());
        $this->assertFalse($weeklyPayment->isMajorEventPayment());
        $this->assertTrue($majorPayment->isMajorEventPayment());

        // Regular Pemasukan page shows weekly invoice, NOT major event invoice
        $this->actingAs($bendahara, 'web')
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('INV-WEEKLY-001')
            ->assertDontSee('INV-MAJOR-001');

        // Dedicated Major Event Payments page under Keuangan Major Event shows major invoice, NOT weekly invoice
        $this->actingAs($bendahara, 'web')
            ->get(route('admin.finances.major-events.payments'))
            ->assertOk()
            ->assertSee('INV-MAJOR-001')
            ->assertSee('Samarinda Major Run 2026')
            ->assertDontSee('INV-WEEKLY-001');

        // Keuangan Major Event main page links to Konfirmasi Pembayaran Major Event
        $this->actingAs($bendahara, 'web')
            ->get(route('admin.finances.major-events'))
            ->assertOk()
            ->assertSee('Konfirmasi Pembayaran Major Event');

        // Confirming Major Event payment activates QR and updates status
        $this->actingAs($bendahara, 'web')
            ->put(route('admin.payments.confirm', $majorPayment->id))
            ->assertRedirect();

        $this->assertSame('confirmed', $majorPayment->fresh()->status);
        $this->assertSame('confirmed', $majorEp->fresh()->payment_status);
        $this->assertNotEmpty($majorEp->fresh()->qr_code);
    }

    public function test_pemasukan_includes_membership_deductions_supports_type_and_weekly_filters_and_exports_excel(): void
    {
        $bendahara = User::factory()->create([
            'username' => 'bendahara_rekap',
            'email' => 'rekap@sh3.test',
            'password' => Hash::make('secret123'),
            'role' => 'bendahara',
            'is_active' => true,
        ]);

        $user = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $participant = Participant::create([
            'user_id' => $user->id,
            'name' => 'Member Potong Saldo',
            'hash_id' => '4750',
            'email' => $user->email,
            'is_active' => true,
            'wallet_balance' => 500000,
        ]);

        $monday = now()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
        $sunday = now()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY);

        // 1) Confirmed event payment inside this week
        Payment::create([
            'participant_id' => $participant->id,
            'invoice_number' => 'INV-WEEK-IN',
            'payment_type' => 'event_registration',
            'paymentable_type' => EventParticipant::class,
            'paymentable_id' => 9991,
            'amount' => 30000,
            'payment_method' => 'transfer',
            'status' => 'confirmed',
            'paid_at' => $monday->copy()->addDay(),
            'created_at' => $monday->copy()->addDay(),
        ]);

        // 2) Membership deduction inside this week
        $deduction = \App\Models\MembershipWalletTransaction::create([
            'participant_id' => $participant->id,
            'type' => 'DEBIT',
            'amount' => 22500,
            'balance_after' => 477500,
            'description' => 'Potongan mingguan membership Member Potong Saldo',
            'created_at' => $monday->copy()->addDays(2),
        ]);

        // 3) Old payment outside this week (2 weeks ago)
        Payment::create([
            'participant_id' => $participant->id,
            'invoice_number' => 'INV-OLD-OUT',
            'payment_type' => 'merchandise',
            'paymentable_type' => \App\Models\MerchandiseOrder::class,
            'paymentable_id' => 9992,
            'amount' => 100000,
            'payment_method' => 'transfer',
            'status' => 'confirmed',
            'paid_at' => $monday->copy()->subDays(14),
            'created_at' => $monday->copy()->subDays(14),
        ]);

        // Unfiltered shows regular payment + membership deduction (with Tipe: Pendaftaran Event, Method: POTONGAN MEMBERSHIP)
        $this->actingAs($bendahara, 'web')
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('INV-WEEK-IN')
            ->assertSee('POTONGAN MEMBERSHIP')
            ->assertSee('Pendaftaran Event')
            ->assertSee('POT-MEM-'.str_pad((string) $deduction->id, 5, '0', STR_PAD_LEFT));

        // Filter by type=event_registration shows BOTH manual event payment & membership deduction
        $this->actingAs($bendahara, 'web')
            ->get(route('admin.payments.index', ['type' => 'event_registration']))
            ->assertOk()
            ->assertSee('INV-WEEK-IN')
            ->assertSee('POTONGAN MEMBERSHIP')
            ->assertDontSee('INV-OLD-OUT');

        // Filter by method=potongan_membership shows ONLY membership deduction
        $this->actingAs($bendahara, 'web')
            ->get(route('admin.payments.index', ['method' => 'potongan_membership']))
            ->assertOk()
            ->assertSee('POTONGAN MEMBERSHIP')
            ->assertDontSee('INV-WEEK-IN');

        // Weekly filter (Monday - Sunday) includes this week & excludes 2 weeks ago
        $this->actingAs($bendahara, 'web')
            ->get(route('admin.payments.index', [
                'start_date' => $monday->toDateString(),
                'end_date' => $sunday->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('INV-WEEK-IN')
            ->assertSee('POTONGAN MEMBERSHIP')
            ->assertDontSee('INV-OLD-OUT');

        // Export Excel for the filtered Monday - Sunday range returns valid XLSX
        $this->actingAs($bendahara, 'web')
            ->get(route('admin.payments.export', [
                'start_date' => $monday->toDateString(),
                'end_date' => $sunday->toDateString(),
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\MembershipHistory;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Sh3Expense;
use App\Models\Sh3FinanceLedger;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\MembershipService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MajorEventFinanceSeparationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role' => 'admin_full_access',
            'is_active' => true,
        ]);
    }

    public function test_major_event_finances_are_isolated_from_regular_sh3_finances(): void
    {
        $regularCategory = Category::firstOrCreate(
            ['slug' => 'weekly-run'],
            ['name' => 'Weekly Run', 'is_active' => true]
        );
        $majorCategory = Category::firstOrCreate(
            ['slug' => 'major-events'],
            ['name' => 'Major Events', 'is_active' => true]
        );

        $regularEvent = Event::factory()->create([
            'category_id' => $regularCategory->id,
            'title' => 'Weekly Run #1',
            'price' => 25000,
            'status' => 'publish',
        ]);

        $majorEvent = Event::factory()->create([
            'category_id' => $majorCategory->id,
            'title' => 'Borneo Major Hash 2026',
            'price' => 350000,
            'payment_bank_name' => 'Bank BCA',
            'payment_account_number' => '1234567890',
            'payment_account_holder' => 'Panitia Borneo Major Hash',
            'status' => 'publish',
        ]);

        $participant = Participant::factory()->create();

        // Confirm regular event payment (25.000)
        $regEp = EventParticipant::create([
            'event_id' => $regularEvent->id,
            'participant_id' => $participant->id,
            'registration_type' => 'paid',
            'amount' => 25000,
            'payment_status' => 'pending',
        ]);
        $regPay = Payment::create([
            'invoice_number' => 'INV-REG-001',
            'participant_id' => $participant->id,
            'payment_type' => 'event_registration',
            'paymentable_type' => EventParticipant::class,
            'paymentable_id' => $regEp->id,
            'amount' => 25000,
            'payment_method' => 'transfer',
            'status' => 'pending',
        ]);
        app(PaymentService::class)->confirmPayment($regPay, $this->admin->id);

        // Confirm major event payment (350.000)
        $majorEp = EventParticipant::create([
            'event_id' => $majorEvent->id,
            'participant_id' => $participant->id,
            'registration_type' => 'paid',
            'amount' => 350000,
            'payment_status' => 'pending',
        ]);
        $majorPay = Payment::create([
            'invoice_number' => 'INV-MAJ-001',
            'participant_id' => $participant->id,
            'payment_type' => 'event_registration',
            'paymentable_type' => EventParticipant::class,
            'paymentable_id' => $majorEp->id,
            'amount' => 350000,
            'payment_method' => 'transfer',
            'status' => 'pending',
        ]);
        app(PaymentService::class)->confirmPayment($majorPay, $this->admin->id);

        // Record 1 regular expense (10.000) and 1 major event expense (100.000)
        $finance = app(FinanceService::class);
        $finance->recordExpense([
            'category' => 'konsumsi',
            'amount' => 10000,
            'expense_date' => now()->toDateString(),
            'description' => 'Air mineral mingguan',
            'event_id' => $regularEvent->id,
        ], $this->admin->id);

        $finance->recordExpense([
            'category' => 'logistik',
            'amount' => 100000,
            'expense_date' => now()->toDateString(),
            'description' => 'Stage & sound Major Event',
            'event_id' => $majorEvent->id,
        ], $this->admin->id);

        // Assert regular dashboard excludes Major Event completely
        $regularSummary = $finance->getDashboardSummary((int) date('Y'), false);
        $this->assertSame(25000, $regularSummary['total_sh3_inflow']);
        $this->assertSame(10000, $regularSummary['total_sh3_expense']);
        $this->assertSame(15000, $regularSummary['sh3_available_balance']);

        // Assert Major Event summary only counts Major Event transactions
        $majorSummary = $finance->getMajorEventSummary($majorEvent->id, (int) date('Y'), false);
        $this->assertSame(350000, $majorSummary['ticket_inflow']);
        $this->assertSame(100000, $majorSummary['total_expense']);
        $this->assertSame(250000, $majorSummary['net_balance']);

        // Verify ledger scopes
        $this->assertDatabaseHas('sh3_finance_ledgers', [
            'reference' => 'INV-MAJ-001',
            'scope' => Sh3FinanceLedger::SCOPE_MAJOR_EVENT,
            'event_id' => $majorEvent->id,
        ]);
        $this->assertDatabaseHas('sh3_expenses', [
            'event_id' => $majorEvent->id,
            'scope' => Sh3Expense::SCOPE_MAJOR_EVENT,
        ]);

        // Verify admin page & Excel export respond 200
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.finances.major-events', ['event_id' => $majorEvent->id]))
            ->assertOk()
            ->assertSee('Borneo Major Hash 2026')
            ->assertSee('Bank BCA')
            ->assertSee('1234567890');

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.finances.major-events.export', ['event_id' => $majorEvent->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Verify Major Event API exposes bank fields
        $this->getJson('/api/v1/major-events/' . $majorEvent->id)
            ->assertOk()
            ->assertJsonPath('data.payment_bank_name', 'Bank BCA')
            ->assertJsonPath('data.payment_account_number', '1234567890')
            ->assertJsonPath('data.payment_account_holder', 'Panitia Borneo Major Hash');
    }

    public function test_membership_stats_separate_active_one_year_and_six_months(): void
    {
        $p1 = Participant::factory()->create();
        $p2 = Participant::factory()->create();
        $p3 = Participant::factory()->create();

        MembershipHistory::create([
            'participant_id' => $p1->id,
            'membership_type' => 'tahunan',
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->addMonths(11)->toDateString(),
            'price' => 1192500,
            'status' => MembershipHistory::STATUS_ACTIVE,
        ]);

        MembershipHistory::create([
            'participant_id' => $p2->id,
            'membership_type' => 'setengah_tahun',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addMonths(5)->toDateString(),
            'price' => 617500,
            'status' => MembershipHistory::STATUS_ACTIVE,
        ]);

        MembershipHistory::create([
            'participant_id' => $p3->id,
            'membership_type' => 'tahunan',
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'price' => 1192500,
            'status' => MembershipHistory::STATUS_EXPIRED,
        ]);

        $stats = app(MembershipService::class)->stats();
        $this->assertSame(2, $stats['active']);
        $this->assertSame(1, $stats['active_1_year']);
        $this->assertSame(1, $stats['active_6_months']);
    }
}

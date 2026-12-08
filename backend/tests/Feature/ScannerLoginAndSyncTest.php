<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Sh3FinanceLedger;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ScannerLoginAndSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_login_via_scanner_endpoint_and_sync_attendance(): void
    {
        $organizer = User::factory()->create([
            'username' => 'petugas_scan',
            'email' => 'scanner@sh3.test',
            'password' => Hash::make('secret123'),
            'role' => 'organizer',
            'is_active' => true,
        ]);

        // Login with email
        $loginRes = $this->postJson('/api/v1/scanner/login', [
            'email' => $organizer->email,
            'password' => 'secret123',
        ])->assertOk()
            ->assertJsonPath('user.role', 'organizer')
            ->assertJsonStructure(['message', 'token', 'user' => ['id', 'name', 'username', 'email', 'role']]);

        $token = $loginRes->json('token');

        // Use Bearer token to call sync-down and sync-up
        $this->withToken($token)
            ->getJson('/api/v1/attendance/sync-down')
            ->assertOk();

        $this->withToken($token)
            ->postJson('/api/v1/attendance/sync-up', [
                'attendances' => [],
                'ots_registrations' => [],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_participant_is_rejected_from_scanner_login(): void
    {
        User::factory()->create([
            'username' => 'pelari_biasa',
            'email' => 'pelari@sh3.test',
            'password' => Hash::make('secret123'),
            'role' => 'participant',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/scanner/login', [
            'username' => 'pelari_biasa',
            'password' => 'secret123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_ots_sync_creates_non_member_participant_and_separates_cash_inflow(): void
    {
        $organizer = User::factory()->create([
            'username' => 'panitia_ots',
            'email' => 'ots.admin@sh3.test',
            'password' => Hash::make('secret123'),
            'role' => 'organizer',
            'is_active' => true,
        ]);

        $cat = Category::firstOrCreate(['slug' => 'weekly-run'], ['name' => 'Weekly Run', 'is_active' => true]);
        $event = Event::factory()->create([
            'category_id' => $cat->id,
            'title' => 'Weekly Run OTS Test',
            'price' => 25000,
            'status' => 'publish',
        ]);

        $token = $this->postJson('/api/v1/scanner/login', [
            'email' => $organizer->email,
            'password' => 'secret123',
        ])->assertOk()->json('token');

        // Upload OTS with ONLY member_name + event_id (cash default) and 1 non-cash OTS (qris)
        $this->withToken($token)
            ->postJson('/api/v1/attendance/sync-up', [
                'attendances' => [],
                'ots_registrations' => [
                    [
                        'event_id' => $event->id,
                        'member_name' => 'Budi Walk-In Tunai',
                        'payment_method' => 'cash',
                        'check_in_time' => now()->toIso8601String(),
                    ],
                    [
                        'event_id' => $event->id,
                        'member_name' => 'Siti Walk-In QRIS',
                        'payment_method' => 'qris',
                        'check_in_time' => now()->toIso8601String(),
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('synced_ots_count', 2);

        $budi = Participant::where('name', 'Budi Walk-In Tunai')->firstOrFail();
        $this->assertTrue($budi->isOtsNonMember());
        $this->assertSame('Non Member', $budi->displayHashId());
        $this->assertStringStartsWith('OTS-', $budi->hash_id);

        // API participants endpoint exposes "Non Member" as hash_id
        $this->getJson('/api/v1/events/'.$event->id.'/participants')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Budi Walk-In Tunai',
                'hash_id' => 'Non Member',
            ]);

        // Finance summary separates Tunai (25.000) vs Non-Tunai (25.000)
        $summary = app(FinanceService::class)->getDashboardSummary((int) date('Y'), false);
        $this->assertSame(50000, $summary['total_sh3_inflow']);
        $this->assertSame(25000, $summary['inflow_cash']);
        $this->assertSame(25000, $summary['inflow_non_cash']);

        $this->assertDatabaseHas('sh3_finance_ledgers', [
            'source_type' => 'event_payment',
            'payment_method' => 'cash',
            'amount' => 25000,
        ]);
        $this->assertDatabaseHas('sh3_finance_ledgers', [
            'source_type' => 'event_payment',
            'payment_method' => 'qris',
            'amount' => 25000,
        ]);

        // Admin Rekap Kehadiran displays Hash ID column with "Non Member"
        $this->actingAs($organizer, 'web')
            ->get(route('admin.attendance.by-event', $event->id))
            ->assertOk()
            ->assertSee('Hash ID')
            ->assertSee('Budi Walk-In Tunai')
            ->assertSee('Non Member');

        // OTS upload on a Major Event also appears in Major Event Entry List with "Non Member"
        $majorCat = Category::firstOrCreate(['slug' => 'major-events'], ['name' => 'Major Events', 'is_active' => true]);
        $majorEvent = Event::factory()->create([
            'category_id' => $majorCat->id,
            'title' => 'Major Event OTS Entry List',
            'price' => 250000,
            'status' => 'publish',
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/attendance/sync-up', [
                'attendances' => [],
                'ots_registrations' => [
                    [
                        'event_id' => $majorEvent->id,
                        'member_name' => 'Andi Major OTS',
                        'payment_method' => 'cash',
                        'check_in_time' => now()->toIso8601String(),
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('synced_ots_count', 1);

        $this->getJson('/api/v1/major-events/'.$majorEvent->id.'/entries')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Andi Major OTS',
                'hash_number' => 'Non Member',
            ]);
    }
}

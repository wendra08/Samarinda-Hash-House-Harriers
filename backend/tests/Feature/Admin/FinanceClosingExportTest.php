<?php

namespace Tests\Feature\Admin;

use App\Models\Event;
use App\Models\MembershipHistory;
use App\Models\MembershipWalletTransaction;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Sh3Expense;
use App\Models\Sh3FinanceLedger;
use App\Models\Sponsor;
use App\Models\SponsorContribution;
use App\Models\User;
use App\Services\FinanceExportService;
use Database\Seeders\MembershipPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class FinanceClosingExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MembershipPlanSeeder::class);
    }

    public function test_unauthenticated_and_unauthorized_roles_cannot_download_finance_export(): void
    {
        $this->get('/admin/finances/export?year=2026')->assertRedirect('/login');

        foreach (['organizer', 'participant', 'sponsor', 'admin_laman'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/admin/finances/export?year=2026')->assertForbidden();
        }
    }

    public function test_finance_dashboard_and_expenses_pages_render_export_buttons(): void
    {
        $bendahara = User::factory()->create(['role' => 'bendahara']);

        $this->actingAs($bendahara)
            ->get('/admin/finances?year=2026')
            ->assertOk()
            ->assertSee('Download Laporan Tutup Buku Tahun 2026 (.xlsx)')
            ->assertSee(route('admin.finances.export', ['year' => 2026]), false);

        $this->actingAs($bendahara)
            ->get('/admin/finances/expenses?year=2026')
            ->assertOk()
            ->assertSee('Download Excel Tutup Buku')
            ->assertSee(route('admin.finances.export', ['year' => 2026]), false);
    }

    public function test_annual_closing_excel_export_contains_all_6_sheets_and_reconciled_totals(): void
    {
        $bendahara = User::factory()->create(['name' => 'Bendahara SH3', 'role' => 'bendahara']);
        $memberUser = User::factory()->create(['role' => 'participant']);
        $participant = Participant::factory()->create([
            'user_id' => $memberUser->id,
            'name' => 'Budi Hasher',
            'email' => 'budi.hasher@example.com',
            'membership_type' => 'tahunan',
            'membership_start_date' => '2026-01-04',
            'membership_end_date' => '2027-01-04',
            'wallet_balance' => 1125000,
        ]);

        $history = MembershipHistory::factory()->create([
            'participant_id' => $participant->id,
            'membership_type' => 'tahunan',
            'start_date' => '2026-01-04',
            'end_date' => '2027-01-04',
            'normal_end_date' => '2027-01-04',
            'price' => 1170000,
            'wallet_balance' => 1125000,
            'status' => MembershipHistory::STATUS_ACTIVE,
        ]);

        // Prevent automatic Sunday deduction loop from creating extra 2026 rows beyond our deterministic test dataset
        $history->update(['wallet_balance' => 0]);

        $txCredit = MembershipWalletTransaction::create([
            'participant_id' => $participant->id,
            'membership_history_id' => $history->id,
            'type' => 'CREDIT',
            'amount' => 1170000,
            'balance_after' => 1170000,
            'description' => 'Deposit E-Wallet Membership (Tahunan)',
        ]);
        $txCredit->forceFill([
            'created_at' => '2026-01-04 09:00:00',
            'updated_at' => '2026-01-04 09:00:00',
        ])->saveQuietly();

        $txDebit = MembershipWalletTransaction::create([
            'participant_id' => $participant->id,
            'membership_history_id' => $history->id,
            'type' => 'DEBIT',
            'amount' => 45000,
            'balance_after' => 1125000,
            'description' => 'Potongan mingguan membership',
        ]);
        $txDebit->forceFill([
            'created_at' => '2026-02-01 08:00:00',
            'updated_at' => '2026-02-01 08:00:00',
        ])->saveQuietly();

        // 2025 Opening balance records: +200,000 - 50,000 = 150,000 opening balance for 2026
        Sh3FinanceLedger::create([
            'type' => 'IN',
            'source_type' => 'event_payment',
            'amount' => 200000,
            'reference' => 'INV/20251220/OLD01',
            'description' => 'Sisa event akhir tahun 2025',
            'recorded_at' => '2025-12-20 10:00:00',
            'created_by' => $bendahara->id,
        ]);
        Sh3FinanceLedger::create([
            'type' => 'OUT',
            'source_type' => 'operational_expense',
            'amount' => 50000,
            'reference' => 'EXP-00001',
            'description' => 'Pengeluaran 2025',
            'recorded_at' => '2025-12-28 10:00:00',
            'created_by' => $bendahara->id,
        ]);

        // 2026 Inflows: 45,000 + 100,000 + 500,000 + 150,000 = 795,000
        Sh3FinanceLedger::create([
            'type' => 'IN',
            'source_type' => 'membership_deduction',
            'source_id' => $history->id,
            'amount' => 45000,
            'reference' => 'WK-MBR-TEST-20260201',
            'description' => 'Potongan mingguan membership Budi Hasher',
            'recorded_at' => '2026-02-01 08:00:00',
            'created_by' => $bendahara->id,
        ]);
        Sh3FinanceLedger::create([
            'type' => 'IN',
            'source_type' => 'event_payment',
            'amount' => 100000,
            'reference' => 'INV/20260315/EVT01',
            'description' => 'Pendaftaran Event Mingguan',
            'recorded_at' => '2026-03-15 09:30:00',
            'created_by' => $bendahara->id,
        ]);
        Sh3FinanceLedger::create([
            'type' => 'IN',
            'source_type' => 'sponsor_contribution',
            'amount' => 500000,
            'reference' => 'CTR-20260510-001',
            'description' => 'Kontribusi Sponsor Tunai',
            'recorded_at' => '2026-05-10 14:00:00',
            'created_by' => $bendahara->id,
        ]);
        Sh3FinanceLedger::create([
            'type' => 'IN',
            'source_type' => 'merchandise_sale',
            'amount' => 150000,
            'reference' => 'INV/20261231/MRC01',
            'description' => 'Penjualan Jersey SH3 Tutup Tahun',
            'recorded_at' => '2026-12-31 16:00:00',
            'created_by' => $bendahara->id,
        ]);

        // 2026 Expense: 225,000
        $event = Event::factory()->create(['title' => 'Year End Hash Run']);
        $expense = Sh3Expense::create([
            'category' => 'konsumsi',
            'event_id' => $event->id,
            'amount' => 225000,
            'expense_date' => '2026-12-31',
            'description' => 'Konsumsi On-On Tutup Tahun',
            'recorded_by' => $bendahara->id,
        ]);
        Sh3FinanceLedger::create([
            'type' => 'OUT',
            'source_type' => 'operational_expense',
            'source_id' => $expense->id,
            'amount' => 225000,
            'reference' => 'EXP-' . str_pad((string) $expense->id, 5, '0', STR_PAD_LEFT),
            'description' => '[Konsumsi & On-On] Konsumsi On-On Tutup Tahun',
            'recorded_at' => '2026-12-31 18:00:00',
            'created_by' => $bendahara->id,
        ]);

        // Payment & Sponsor Contribution
        $payment = Payment::factory()->create([
            'participant_id' => $participant->id,
            'payment_type' => 'event_registration',
            'amount' => 100000,
            'payment_method' => 'transfer',
            'status' => 'confirmed',
            'confirmed_by' => $bendahara->id,
            'paid_at' => '2026-03-15 09:30:00',
        ]);
        $payment->forceFill(['created_at' => '2026-03-15 09:30:00'])->saveQuietly();

        $sponsor = Sponsor::factory()->create(['name' => 'PT Maju Lari']);
        $contribution = SponsorContribution::create([
            'sponsor_id' => $sponsor->id,
            'participant_id' => $participant->id,
            'event_id' => $event->id,
            'kind' => 'money',
            'value' => 500000,
            'description' => 'Sponsor event tahunan',
            'reference' => 'CTR-20260510-001',
            'point_rate' => 25000,
            'points' => 20,
            'created_by' => $bendahara->id,
        ]);
        $contribution->forceFill(['created_at' => '2026-05-10 14:00:00'])->saveQuietly();

        $response = $this->actingAs($bendahara)
            ->get('/admin/finances/export?year=2026');

        $response->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );

        /** @var BinaryFileResponse $baseResponse */
        $baseResponse = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $baseResponse);

        $filePath = $baseResponse->getFile()->getPathname();
        $this->assertFileExists($filePath);

        $reader = new Reader();
        $reader->open($filePath);

        $sheetsData = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            $sheetsData[$sheet->getName()] = $rows;
        }
        $reader->close();
        @unlink($filePath);

        $this->assertSame([
            '1. Ringkasan Tutup Buku',
            '2. Buku Kas (Ledger)',
            '3. Rincian Pengeluaran',
            '4. Rekap E-Wallet Member',
            '5. Mutasi E-Wallet',
            '6. Pembayaran & Sponsor',
        ], array_keys($sheetsData));

        // Verify Summary Sheet values: Opening 150,000 | Inflow 795,000 | Expense 225,000 | Surplus 570,000 | Closing 720,000
        $summaryRows = $sheetsData['1. Ringkasan Tutup Buku'];
        $flatSummary = collect($summaryRows)->map(fn ($r) => implode(' | ', array_map('strval', $r)))->implode("\n");
        $this->assertStringContainsString('SAMARINDA HASH HOUSE HARRIERS (SH3)', $flatSummary);
        $this->assertStringNotContainsString('SURABAYA', $flatSummary);
        $this->assertStringContainsString('Tutup Buku 31 Desember 2026', $flatSummary);
        $this->assertStringContainsString('150000', $flatSummary);
        $this->assertStringContainsString('795000', $flatSummary);
        $this->assertStringContainsString('225000', $flatSummary);
        $this->assertStringContainsString('570000', $flatSummary);
        $this->assertStringContainsString('720000', $flatSummary);

        // Verify Ledger Sheet closing row has 795,000 IN, 225,000 OUT, and 720,000 running balance
        $ledgerRows = $sheetsData['2. Buku Kas (Ledger)'];
        $lastLedgerRow = end($ledgerRows);
        $this->assertSame(795000, $lastLedgerRow[6]);
        $this->assertSame(225000, $lastLedgerRow[7]);
        $this->assertSame(720000, $lastLedgerRow[8]);

        // Verify Expenses Sheet total
        $expenseRows = $sheetsData['3. Rincian Pengeluaran'];
        $lastExpenseRow = end($expenseRows);
        $this->assertSame(225000, $lastExpenseRow[6]);

        // Verify Member Wallet Sheet includes Budi Hasher and 1,125,000 remaining wallet
        $memberFlat = collect($sheetsData['4. Rekap E-Wallet Member'])->map(fn ($r) => implode(' | ', array_map('strval', $r)))->implode("\n");
        $this->assertStringContainsString('Budi Hasher', $memberFlat);
        $this->assertStringContainsString('1125000', $memberFlat);

        // Verify Wallet Transactions Sheet includes CREDIT 1,170,000 and DEBIT 45,000
        $txFlat = collect($sheetsData['5. Mutasi E-Wallet'])->map(fn ($r) => implode(' | ', array_map('strval', $r)))->implode("\n");
        $this->assertStringContainsString('1170000', $txFlat);
        $this->assertStringContainsString('45000', $txFlat);

        // Verify Payments & Sponsor Sheet
        $psFlat = collect($sheetsData['6. Pembayaran & Sponsor'])->map(fn ($r) => implode(' | ', array_map('strval', $r)))->implode("\n");
        $this->assertStringContainsString('PT Maju Lari', $psFlat);
        $this->assertStringContainsString('CTR-20260510-001', $psFlat);
        $this->assertStringContainsString('100000', $psFlat);

        // Also test export for all years via service
        $allYearsExport = app(FinanceExportService::class)->exportAnnualClosing(null, true, 'Admin Full');
        $this->assertFileExists($allYearsExport['path']);
        @unlink($allYearsExport['path']);
    }
}
<?php

namespace App\Services;

use App\Models\MembershipWalletTransaction;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Sh3Expense;
use App\Models\Sh3FinanceLedger;
use App\Models\SponsorContribution;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderStyle;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;

class FinanceExportService
{
    private const INFLOW_SOURCES = [
        'membership_deduction',
        'event_payment',
        'sponsor_contribution',
        'merchandise_sale',
    ];

    private const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private Style $titleStyle;
    private Style $subtitleStyle;
    private Style $metaLabelStyle;
    private Style $metaValueStyle;
    private Style $sectionHeaderStyle;
    private Style $tableHeaderStyle;
    private Style $tableHeaderRightStyle;
    private Style $tableHeaderCenterStyle;
    private Style $cellStyle;
    private Style $cellCenterStyle;
    private Style $currencyStyle;
    private Style $positiveCurrencyStyle;
    private Style $negativeCurrencyStyle;
    private Style $percentStyle;
    private Style $totalLabelStyle;
    private Style $totalCurrencyStyle;
    private Style $totalCenterStyle;

    public function __construct(
        private FinanceService $financeService,
        private MemberWalletService $memberWalletService,
    ) {}

    /**
     * Generate comprehensive Annual Book Closing (Tutup Buku 31 Desember) Excel workbook.
     *
     * @return array{path: string, filename: string}
     */
    public function exportAnnualClosing(?int $year = null, bool $allYears = false, ?string $printedBy = null): array
    {
        if (! isset($this->titleStyle)) {
            $this->initStyles();
        }

        $this->memberWalletService->processWeeklySundayDeductions();

        if (! $allYears && $year === null) {
            $year = (int) date('Y');
        }

        $summary = $this->financeService->getDashboardSummary($allYears ? null : $year, $allYears);

        $openingCashBalance = $this->calculateOpeningCashBalance($year, $allYears);
        $ledgers = $this->fetchLedgers($year, $allYears);
        $expenses = $this->fetchExpenses($year, $allYears);
        $members = $this->fetchMemberWallets();
        $walletTransactions = $this->fetchWalletTransactions($year, $allYears);
        $payments = $this->fetchPayments($year, $allYears);
        $sponsorContributions = $this->fetchSponsorContributions($year, $allYears);

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $periodSlug = $allYears ? 'Semua_Tahun' : "Tahun_{$year}";
        $filename = "Laporan_Tutup_Buku_SH3_{$periodSlug}_" . now()->format('Ymd_His') . '.xlsx';
        $tempPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('tutup_buku_', true) . '.xlsx';

        $options = new Options(
            tempFolder: $tempDir,
            properties: new Properties(
                title: "Laporan Tutup Buku Keuangan Samarinda Hash House Harriers (SH3) - {$periodSlug}",
                subject: 'Laporan Tutup Buku Tahunan 31 Desember - Samarinda Hash House Harriers (SH3)',
                creator: $printedBy ?: 'Admin / Bendahara SH3',
                lastModifiedBy: $printedBy ?: 'Admin / Bendahara SH3',
            ),
        );

        $writer = new Writer($options);
        $writer->openToFile($tempPath);

        $this->writeSummarySheet(
            $writer,
            $year,
            $allYears,
            $printedBy,
            $summary,
            $openingCashBalance,
            $ledgers,
            $expenses
        );
        $this->writeLedgerSheet($writer, $year, $allYears, $openingCashBalance, $ledgers);
        $this->writeExpensesSheet($writer, $year, $allYears, $expenses);
        $this->writeMemberWalletSummarySheet($writer, $year, $allYears, $members);
        $this->writeWalletTransactionsSheet($writer, $year, $allYears, $walletTransactions);
        $this->writePaymentsAndSponsorsSheet($writer, $year, $allYears, $payments, $sponsorContributions);

        $writer->close();

        return [
            'path' => $tempPath,
            'filename' => $filename,
        ];
    }

    private function initStyles(): void
    {
        $thinBorder = new Border(
            new BorderPart(BorderName::TOP, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::BOTTOM, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::LEFT, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::RIGHT, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
        );

        $headerBorder = new Border(
            new BorderPart(BorderName::TOP, '065F46', BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::BOTTOM, '065F46', BorderWidth::MEDIUM, BorderStyle::SOLID),
            new BorderPart(BorderName::LEFT, '065F46', BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::RIGHT, '065F46', BorderWidth::THIN, BorderStyle::SOLID),
        );

        $totalBorder = new Border(
            new BorderPart(BorderName::TOP, '0F172A', BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::BOTTOM, '0F172A', BorderWidth::THIN, BorderStyle::DOUBLE),
            new BorderPart(BorderName::LEFT, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::RIGHT, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
        );

        $this->titleStyle = new Style(
            fontBold: true,
            fontSize: 14,
            fontColor: '064E3B',
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
        );

        $this->subtitleStyle = new Style(
            fontItalic: true,
            fontSize: 10,
            fontColor: '475569',
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
        );

        $this->metaLabelStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: '334155',
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
        );

        $this->metaValueStyle = new Style(
            fontSize: 10,
            fontColor: '0F172A',
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
        );

        $this->sectionHeaderStyle = new Style(
            fontBold: true,
            fontSize: 11,
            fontColor: '065F46',
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            backgroundColor: Color::toARGB('ECFDF5'),
        );

        $this->tableHeaderStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: Color::WHITE,
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            border: $headerBorder,
            backgroundColor: Color::toARGB('047857'),
        );

        $this->tableHeaderRightStyle = $this->tableHeaderStyle->withCellAlignment(CellAlignment::RIGHT);
        $this->tableHeaderCenterStyle = $this->tableHeaderStyle->withCellAlignment(CellAlignment::CENTER);

        $this->cellStyle = new Style(
            fontSize: 10,
            fontColor: '0F172A',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            border: $thinBorder,
        );

        $this->cellCenterStyle = $this->cellStyle->withCellAlignment(CellAlignment::CENTER);

        $this->currencyStyle = new Style(
            fontSize: 10,
            fontColor: '0F172A',
            cellAlignment: CellAlignment::RIGHT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: $thinBorder,
            format: '#,##0',
        );

        $this->positiveCurrencyStyle = $this->currencyStyle->withFontColor('047857');
        $this->negativeCurrencyStyle = $this->currencyStyle->withFontColor('BE123C');

        $this->percentStyle = new Style(
            fontSize: 10,
            fontColor: '334155',
            cellAlignment: CellAlignment::RIGHT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: $thinBorder,
            format: '0.0"%"',
        );

        $this->totalLabelStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: '0F172A',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: $totalBorder,
            backgroundColor: Color::toARGB('F1F5F9'),
        );

        $this->totalCurrencyStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: '0F172A',
            cellAlignment: CellAlignment::RIGHT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: $totalBorder,
            backgroundColor: Color::toARGB('F1F5F9'),
            format: '#,##0',
        );

        $this->totalCenterStyle = $this->totalLabelStyle->withCellAlignment(CellAlignment::CENTER);
    }

    private function calculateOpeningCashBalance(?int $year, bool $allYears): int
    {
        if ($allYears || $year === null) {
            return 0;
        }

        $cutoff = Carbon::create($year, 1, 1, 0, 0, 0);

        $inflow = (int) Sh3FinanceLedger::regular()
            ->where('type', 'IN')
            ->whereIn('source_type', self::INFLOW_SOURCES)
            ->where('recorded_at', '<', $cutoff)
            ->sum('amount');

        $outflow = (int) Sh3FinanceLedger::regular()
            ->where('type', 'OUT')
            ->where('recorded_at', '<', $cutoff)
            ->sum('amount');

        return $inflow - $outflow;
    }

    private function fetchLedgers(?int $year, bool $allYears): Collection
    {
        $query = Sh3FinanceLedger::regular()->with('creator')
            ->where('source_type', '!=', 'membership_forfeit');

        if (! $allYears && $year !== null) {
            $query->whereYear('recorded_at', $year);
        }

        return $query->orderBy('recorded_at')->orderBy('id')->get();
    }

    private function fetchExpenses(?int $year, bool $allYears): Collection
    {
        $query = Sh3Expense::regular()->with(['recorder', 'event']);

        if (! $allYears && $year !== null) {
            $query->whereYear('expense_date', $year);
        }

        return $query->orderBy('expense_date')->orderBy('id')->get();
    }

    private function fetchMemberWallets(): Collection
    {
        return Participant::query()
            ->with(['membershipPlan', 'membershipHistories.plan', 'eventParticipants', 'walletTransactions'])
            ->where(function ($q) {
                $q->whereNotIn('membership_type', ['none', 'non_member'])
                    ->orWhere('wallet_balance', '>', 0)
                    ->orWhereHas('membershipHistories')
                    ->orWhereHas('walletTransactions');
            })
            ->orderBy('name')
            ->get();
    }

    private function fetchWalletTransactions(?int $year, bool $allYears): Collection
    {
        $query = MembershipWalletTransaction::with(['participant', 'membershipHistory.plan']);

        if (! $allYears && $year !== null) {
            $query->whereYear('created_at', $year);
        }

        return $query->orderBy('created_at')->orderBy('id')->get();
    }

    private function fetchPayments(?int $year, bool $allYears): Collection
    {
        $query = Payment::with(['participant', 'confirmedBy']);

        if (! $allYears && $year !== null) {
            $query->whereYear('created_at', $year);
        }

        return $query->orderBy('created_at')->orderBy('id')->get();
    }

    private function fetchSponsorContributions(?int $year, bool $allYears): Collection
    {
        $query = SponsorContribution::with(['sponsor', 'participant', 'event']);

        if (! $allYears && $year !== null) {
            $query->whereYear('created_at', $year);
        }

        return $query->orderBy('created_at')->orderBy('id')->get();
    }

    private function writeSummarySheet(
        Writer $writer,
        ?int $year,
        bool $allYears,
        ?string $printedBy,
        array $summary,
        int $openingCashBalance,
        Collection $ledgers,
        Collection $expenses
    ): void {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('1. Ringkasan Tutup Buku');
        $sheet->setColumnWidth(6, 1);
        $sheet->setColumnWidth(48, 2);
        $sheet->setColumnWidth(56, 3);
        $sheet->setColumnWidth(24, 4);
        $sheet->setColumnWidth(24, 5);
        $sheet->setColumnWidth(26, 6);
        $sheet->setColumnWidth(24, 7);
        $sheet->setColumnWidth(24, 8);
        $sheet->setColumnWidth(28, 9);
        $sheet->setColumnWidth(26, 10);

        $periodLabel = $allYears
            ? 'Seluruh Tahun Pembukuan'
            : "Periode: 1 Januari {$year} s/d 31 Desember {$year} (Tutup Buku 31 Desember {$year})";

        $writer->addRow(Row::fromValuesWithStyle([
            'LAPORAN TUTUP BUKU KEUANGAN TAHUNAN - SAMARINDA HASH HOUSE HARRIERS (SH3)',
        ], $this->titleStyle, 28));
        $writer->addRow(Row::fromValuesWithStyle([$periodLabel], $this->subtitleStyle));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            'Tanggal Unduh: ' . now()->format('d M Y H:i'),
            'Dicetak Oleh: ' . $this->safeText($printedBy, 'Admin / Bendahara'),
        ], [
            0 => $this->metaLabelStyle,
            1 => $this->metaLabelStyle,
            2 => $this->metaLabelStyle,
        ]));
        $writer->addRow(Row::fromValues([]));

        // Section A: Posisi Kas & Tutup Buku Akhir Tahun
        $writer->addRow(Row::fromValuesWithStyle([
            'A. POSISI KAS & TUTUP BUKU AKHIR TAHUN (PER 31 DESEMBER)',
            '',
            '',
            '',
            '',
        ], $this->sectionHeaderStyle, 24));
        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Komponen Keuangan SH3',
            'Keterangan',
            'Nominal (Rp)',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderStyle,
            2 => $this->tableHeaderStyle,
            3 => $this->tableHeaderRightStyle,
        ], 24));

        $periodInflow = (int) $summary['total_sh3_inflow'];
        $periodExpense = (int) $summary['total_sh3_expense'];
        $periodSurplus = $periodInflow - $periodExpense;
        $closingCashBalance = $openingCashBalance + $periodSurplus;
        $periodAvailableBalance = (int) $summary['sh3_available_balance'];
        $memberWalletBalance = (int) $summary['total_member_wallet_balance'];
        $estimatedPhysicalBank = max(0, $closingCashBalance) + $memberWalletBalance;

        $positionRows = [
            [
                1,
                $allYears ? 'Saldo Awal Kas SH3' : "Saldo Awal Kas SH3 (Sebelum 1 Jan {$year})",
                $allYears ? 'Pembukuan seluruh tahun dimulai dari nol' : "Akumulasi kas bersih s/d 31 Des " . ($year - 1),
                $openingCashBalance,
            ],
            [
                2,
                'Total Pemasukan Kas SH3 Periode Berjalan',
                'Membership mingguan, event mingguan, sponsor tunai, & merchandise',
                $periodInflow,
            ],
            [
                3,
                'Total Pengeluaran Operasional SH3 Periode Berjalan',
                'Seluruh pengeluaran kas yang tercatat di buku kas SH3',
                $periodExpense,
            ],
            [
                4,
                'Surplus / (Defisit) Periode Berjalan',
                'Total Pemasukan - Total Pengeluaran pada periode terpilih',
                $periodSurplus,
            ],
            [
                5,
                'Saldo Kas Bersih Periode Ini (Siap Pakai)',
                'Sesuai metrik Dashboard Keuangan untuk periode terpilih',
                $periodAvailableBalance,
            ],
            [
                6,
                $allYears ? 'Saldo Akhir Kas Bersih SH3' : "Saldo Akhir Kas SH3 Akumulatif (Per 31 Des {$year})",
                'Saldo Awal + Surplus/(Defisit) Periode Berjalan',
                $closingCashBalance,
            ],
            [
                7,
                'Total Saldo E-Wallet Member Mengendap (Saat Ini)',
                'Dana titipan membership aktif yang belum terpotong mingguan',
                $memberWalletBalance,
            ],
        ];

        foreach ($positionRows as $pos) {
            $writer->addRow(Row::fromValuesWithStyles($pos, [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $pos[3] < 0 ? $this->negativeCurrencyStyle : $this->currencyStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            'ESTIMASI TOTAL DANA FISIK DI REKENING BANK',
            'Saldo Akhir Kas SH3 + Saldo E-Wallet Member Mengendap',
            $estimatedPhysicalBank,
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalCurrencyStyle,
        ], 22));

        $writer->addRow(Row::fromValues([]));

        // Section B: Rincian Sumber Pemasukan SH3
        $writer->addRow(Row::fromValuesWithStyle([
            'B. RINCIAN SUMBER PEMASUKAN SH3 (IN)',
            '',
            '',
            '',
            '',
            '',
        ], $this->sectionHeaderStyle, 24));
        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Sumber Pemasukan',
            'Kode Sumber',
            'Jumlah Transaksi',
            'Total Nominal (Rp)',
            'Persentase (%)',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderStyle,
            2 => $this->tableHeaderStyle,
            3 => $this->tableHeaderCenterStyle,
            4 => $this->tableHeaderRightStyle,
            5 => $this->tableHeaderRightStyle,
        ], 24));

        $inflowLedgers = $ledgers->where('type', 'IN');
        $totalInflowCount = 0;
        $totalInflowAmount = 0;

        foreach (self::INFLOW_SOURCES as $idx => $sourceKey) {
            $matching = $inflowLedgers->where('source_type', $sourceKey);
            $count = $matching->count();
            $amount = (int) $matching->sum('amount');
            $pct = $periodInflow > 0 ? round(($amount / $periodInflow) * 100, 1) : 0.0;

            $totalInflowCount += $count;
            $totalInflowAmount += $amount;

            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                Sh3FinanceLedger::SOURCE_LABELS[$sourceKey] ?? $sourceKey,
                $sourceKey,
                $count,
                $amount,
                $pct,
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $this->cellCenterStyle,
                4 => $this->positiveCurrencyStyle,
                5 => $this->percentStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            'TOTAL PEMASUKAN',
            '-',
            $totalInflowCount,
            $totalInflowAmount,
            $totalInflowAmount > 0 ? 100.0 : 0.0,
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalCenterStyle,
            4 => $this->totalCurrencyStyle,
            5 => $this->totalCurrencyStyle->withFormat('0.0"%"'),
        ], 22));

        $writer->addRow(Row::fromValues([]));

        // Section C: Rincian Pengeluaran Operasional per Kategori
        $writer->addRow(Row::fromValuesWithStyle([
            'C. RINCIAN PENGELUARAN OPERASIONAL PER KATEGORI (OUT)',
            '',
            '',
            '',
            '',
            '',
        ], $this->sectionHeaderStyle, 24));
        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Kategori Pengeluaran',
            'Kode Kategori',
            'Jumlah Transaksi',
            'Total Nominal (Rp)',
            'Persentase (%)',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderStyle,
            2 => $this->tableHeaderStyle,
            3 => $this->tableHeaderCenterStyle,
            4 => $this->tableHeaderRightStyle,
            5 => $this->tableHeaderRightStyle,
        ], 24));

        $totalExpenseTableAmount = (int) $expenses->sum('amount');
        $totalExpenseTableCount = 0;
        $catIndex = 1;

        foreach (Sh3Expense::CATEGORIES as $catKey => $catLabel) {
            $matching = $expenses->where('category', $catKey);
            $count = $matching->count();
            $amount = (int) $matching->sum('amount');
            $pct = $totalExpenseTableAmount > 0 ? round(($amount / $totalExpenseTableAmount) * 100, 1) : 0.0;
            $totalExpenseTableCount += $count;

            $writer->addRow(Row::fromValuesWithStyles([
                $catIndex++,
                $catLabel,
                $catKey,
                $count,
                $amount,
                $pct,
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $this->cellCenterStyle,
                4 => $this->negativeCurrencyStyle,
                5 => $this->percentStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            'TOTAL PENGELUARAN',
            '-',
            $totalExpenseTableCount,
            $totalExpenseTableAmount,
            $totalExpenseTableAmount > 0 ? 100.0 : 0.0,
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalCenterStyle,
            4 => $this->totalCurrencyStyle,
            5 => $this->totalCurrencyStyle->withFormat('0.0"%"'),
        ], 22));

        $writer->addRow(Row::fromValues([]));

        // Section D: Rekapitulasi Arus Kas Bulanan
        $writer->addRow(Row::fromValuesWithStyle([
            'D. REKAPITULASI ARUS KAS BULANAN',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ], $this->sectionHeaderStyle, 24));
        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Bulan',
            'Pemasukan Membership (Rp)',
            'Pemasukan Event (Rp)',
            'Sumbangan Sponsor (Rp)',
            'Penjualan Merchandise (Rp)',
            'Total Pemasukan (Rp)',
            'Total Pengeluaran (Rp)',
            'Surplus / Defisit Bulanan (Rp)',
            'Saldo Kas Kumulatif (Rp)',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderStyle,
            2 => $this->tableHeaderRightStyle,
            3 => $this->tableHeaderRightStyle,
            4 => $this->tableHeaderRightStyle,
            5 => $this->tableHeaderRightStyle,
            6 => $this->tableHeaderRightStyle,
            7 => $this->tableHeaderRightStyle,
            8 => $this->tableHeaderRightStyle,
            9 => $this->tableHeaderRightStyle,
        ], 28));

        $monthlyBuckets = $this->buildMonthlyBuckets($year, $allYears, $ledgers);
        $cumulative = $openingCashBalance;

        $sumMembership = 0;
        $sumEvent = 0;
        $sumSponsor = 0;
        $sumMerch = 0;
        $sumIn = 0;
        $sumOut = 0;
        $monthIdx = 1;

        foreach ($monthlyBuckets as $bucket) {
            $inTotal = $bucket['membership_deduction'] + $bucket['event_payment'] + $bucket['sponsor_contribution'] + $bucket['merchandise_sale'];
            $outTotal = $bucket['expense'];
            $net = $inTotal - $outTotal;
            $cumulative += $net;

            $sumMembership += $bucket['membership_deduction'];
            $sumEvent += $bucket['event_payment'];
            $sumSponsor += $bucket['sponsor_contribution'];
            $sumMerch += $bucket['merchandise_sale'];
            $sumIn += $inTotal;
            $sumOut += $outTotal;

            $writer->addRow(Row::fromValuesWithStyles([
                $monthIdx++,
                $bucket['label'],
                $bucket['membership_deduction'],
                $bucket['event_payment'],
                $bucket['sponsor_contribution'],
                $bucket['merchandise_sale'],
                $inTotal,
                $outTotal,
                $net,
                $cumulative,
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->currencyStyle,
                3 => $this->currencyStyle,
                4 => $this->currencyStyle,
                5 => $this->currencyStyle,
                6 => $this->positiveCurrencyStyle,
                7 => $this->negativeCurrencyStyle,
                8 => $net < 0 ? $this->negativeCurrencyStyle : $this->positiveCurrencyStyle,
                9 => $cumulative < 0 ? $this->negativeCurrencyStyle : $this->currencyStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            'TOTAL PERIODE',
            $sumMembership,
            $sumEvent,
            $sumSponsor,
            $sumMerch,
            $sumIn,
            $sumOut,
            $sumIn - $sumOut,
            $cumulative,
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalCurrencyStyle,
            3 => $this->totalCurrencyStyle,
            4 => $this->totalCurrencyStyle,
            5 => $this->totalCurrencyStyle,
            6 => $this->totalCurrencyStyle,
            7 => $this->totalCurrencyStyle,
            8 => $this->totalCurrencyStyle,
            9 => $this->totalCurrencyStyle,
        ], 22));
    }

    private function buildMonthlyBuckets(?int $year, bool $allYears, Collection $ledgers): array
    {
        $buckets = [];

        if (! $allYears && $year !== null) {
            foreach (self::MONTH_NAMES as $monthNum => $monthName) {
                $key = sprintf('%04d-%02d', $year, $monthNum);
                $buckets[$key] = [
                    'label' => "{$monthName} {$year}",
                    'membership_deduction' => 0,
                    'event_payment' => 0,
                    'sponsor_contribution' => 0,
                    'merchandise_sale' => 0,
                    'expense' => 0,
                ];
            }
        }

        foreach ($ledgers as $ledger) {
            if (! $ledger->recorded_at) {
                continue;
            }
            $dt = Carbon::parse($ledger->recorded_at);
            $key = $dt->format('Y-m');

            if (! isset($buckets[$key])) {
                $monthLabel = (self::MONTH_NAMES[(int) $dt->month] ?? $dt->format('M')) . ' ' . $dt->year;
                $buckets[$key] = [
                    'label' => $monthLabel,
                    'membership_deduction' => 0,
                    'event_payment' => 0,
                    'sponsor_contribution' => 0,
                    'merchandise_sale' => 0,
                    'expense' => 0,
                ];
            }

            if ($ledger->type === 'IN' && in_array($ledger->source_type, self::INFLOW_SOURCES, true)) {
                $buckets[$key][$ledger->source_type] += (int) $ledger->amount;
            } elseif ($ledger->type === 'OUT') {
                $buckets[$key]['expense'] += (int) $ledger->amount;
            }
        }

        ksort($buckets);

        return $buckets;
    }

    private function writeLedgerSheet(
        Writer $writer,
        ?int $year,
        bool $allYears,
        int $openingCashBalance,
        Collection $ledgers
    ): void {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('2. Buku Kas (Ledger)');
        $sheet->setColumnWidth(6, 1);
        $sheet->setColumnWidth(18, 2);
        $sheet->setColumnWidth(20, 3);
        $sheet->setColumnWidth(12, 4);
        $sheet->setColumnWidth(28, 5);
        $sheet->setColumnWidth(44, 6);
        $sheet->setColumnWidth(18, 7, 8, 9);
        $sheet->setColumnWidth(22, 10);

        $periodTitle = $allYears ? 'Semua Tahun' : "Tahun {$year} (Tutup Buku 31 Des {$year})";
        $writer->addRow(Row::fromValuesWithStyle(["BUKU KAS SH3 (LEDGER KEUANGAN) - {$periodTitle}"], $this->titleStyle, 26));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Tanggal & Waktu',
            'No. Referensi',
            'Arus',
            'Sumber / Kategori',
            'Keterangan',
            'Uang Masuk (Rp)',
            'Uang Keluar (Rp)',
            'Saldo Berjalan (Rp)',
            'Dicatat Oleh',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderStyle,
            2 => $this->tableHeaderStyle,
            3 => $this->tableHeaderCenterStyle,
            4 => $this->tableHeaderStyle,
            5 => $this->tableHeaderStyle,
            6 => $this->tableHeaderRightStyle,
            7 => $this->tableHeaderRightStyle,
            8 => $this->tableHeaderRightStyle,
            9 => $this->tableHeaderStyle,
        ], 24));

        $runningBalance = $openingCashBalance;

        $writer->addRow(Row::fromValuesWithStyles([
            '-',
            $allYears ? '-' : "01/01/{$year} 00:00",
            'SALDO-AWAL',
            '-',
            'Saldo Awal Periode',
            $allYears ? 'Saldo awal pembukuan keseluruhan' : "Saldo bawaan sebelum 1 Januari {$year}",
            0,
            0,
            $runningBalance,
            'System',
        ], [
            0 => $this->cellCenterStyle,
            1 => $this->cellStyle,
            2 => $this->cellStyle,
            3 => $this->cellCenterStyle,
            4 => $this->cellStyle,
            5 => $this->cellStyle,
            6 => $this->currencyStyle,
            7 => $this->currencyStyle,
            8 => $runningBalance < 0 ? $this->negativeCurrencyStyle : $this->currencyStyle,
            9 => $this->cellStyle,
        ]));

        $totalIn = 0;
        $totalOut = 0;

        foreach ($ledgers as $idx => $ledger) {
            $isIn = $ledger->type === 'IN';
            $inAmount = $isIn ? (int) $ledger->amount : 0;
            $outAmount = ! $isIn ? (int) $ledger->amount : 0;

            $totalIn += $inAmount;
            $totalOut += $outAmount;
            $runningBalance += ($inAmount - $outAmount);

            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                $ledger->recorded_at?->format('d/m/Y H:i') ?? '-',
                $this->safeText($ledger->reference, '-'),
                $isIn ? 'MASUK' : 'KELUAR',
                $this->safeText($ledger->sourceLabel(), '-'),
                $this->safeText($ledger->description, '-'),
                $inAmount,
                $outAmount,
                $runningBalance,
                $this->safeText($ledger->creator?->name, 'System'),
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $this->cellCenterStyle->withFontColor($isIn ? '047857' : 'BE123C')->withFontBold(true),
                4 => $this->cellStyle,
                5 => $this->cellStyle,
                6 => $this->positiveCurrencyStyle,
                7 => $this->negativeCurrencyStyle,
                8 => $runningBalance < 0 ? $this->negativeCurrencyStyle : $this->currencyStyle,
                9 => $this->cellStyle,
            ]));
        }

        $closingLabel = $allYears
            ? 'TOTAL & SALDO AKHIR TUTUP BUKU'
            : "TOTAL & SALDO AKHIR TUTUP BUKU (31 DESEMBER {$year})";

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            '',
            '',
            $closingLabel,
            "Total {$ledgers->count()} transaksi pada periode ini",
            $totalIn,
            $totalOut,
            $runningBalance,
            '',
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalCenterStyle,
            4 => $this->totalLabelStyle,
            5 => $this->totalLabelStyle,
            6 => $this->totalCurrencyStyle,
            7 => $this->totalCurrencyStyle,
            8 => $this->totalCurrencyStyle,
            9 => $this->totalLabelStyle,
        ], 22));
    }

    private function writeExpensesSheet(Writer $writer, ?int $year, bool $allYears, Collection $expenses): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('3. Rincian Pengeluaran');
        $sheet->setColumnWidth(6, 1);
        $sheet->setColumnWidth(18, 2, 3);
        $sheet->setColumnWidth(28, 4, 5);
        $sheet->setColumnWidth(44, 6);
        $sheet->setColumnWidth(20, 7);
        $sheet->setColumnWidth(22, 8);
        $sheet->setColumnWidth(26, 9);

        $periodTitle = $allYears ? 'Semua Tahun' : "Tahun {$year}";
        $writer->addRow(Row::fromValuesWithStyle(["RINCIAN PENGELUARAN OPERASIONAL SH3 - {$periodTitle}"], $this->titleStyle, 26));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Tanggal Pengeluaran',
            'No. Referensi',
            'Kategori',
            'Event Terkait',
            'Keterangan / Rincian',
            'Jumlah Pengeluaran (Rp)',
            'Dicatat Oleh',
            'Bukti Nota',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderCenterStyle,
            2 => $this->tableHeaderStyle,
            3 => $this->tableHeaderStyle,
            4 => $this->tableHeaderStyle,
            5 => $this->tableHeaderStyle,
            6 => $this->tableHeaderRightStyle,
            7 => $this->tableHeaderStyle,
            8 => $this->tableHeaderStyle,
        ], 24));

        $totalExpense = 0;

        foreach ($expenses as $idx => $exp) {
            $amount = (int) $exp->amount;
            $totalExpense += $amount;
            $ref = 'EXP-' . str_pad((string) $exp->id, 5, '0', STR_PAD_LEFT);
            $proofLabel = $exp->receipt_proof ? 'Ada (' . basename((string) $exp->receipt_proof) . ')' : 'Tidak Ada';

            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                $exp->expense_date?->format('d/m/Y') ?? '-',
                $ref,
                $this->safeText($exp->categoryLabel(), '-'),
                $this->safeText($exp->event?->title, '-'),
                $this->safeText($exp->description, '-'),
                $amount,
                $this->safeText($exp->recorder?->name, 'Admin'),
                $this->safeText($proofLabel, '-'),
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellCenterStyle,
                2 => $this->cellStyle,
                3 => $this->cellStyle,
                4 => $this->cellStyle,
                5 => $this->cellStyle,
                6 => $this->negativeCurrencyStyle,
                7 => $this->cellStyle,
                8 => $this->cellStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            '',
            'TOTAL PENGELUARAN',
            '',
            "Total {$expenses->count()} transaksi pengeluaran",
            $totalExpense,
            '',
            '',
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalCenterStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalLabelStyle,
            4 => $this->totalLabelStyle,
            5 => $this->totalLabelStyle,
            6 => $this->totalCurrencyStyle,
            7 => $this->totalLabelStyle,
            8 => $this->totalLabelStyle,
        ], 22));
    }

    private function writeMemberWalletSummarySheet(Writer $writer, ?int $year, bool $allYears, Collection $members): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('4. Rekap E-Wallet Member');
        $sheet->setColumnWidth(6, 1);
        $sheet->setColumnWidth(14, 2);
        $sheet->setColumnWidth(26, 3, 4);
        $sheet->setColumnWidth(16, 5);
        $sheet->setColumnWidth(22, 6);
        $sheet->setColumnWidth(18, 7);
        $sheet->setColumnWidth(15, 8, 9);
        $sheet->setColumnWidth(20, 10, 11, 12, 13);
        $sheet->setColumnWidth(16, 14);

        $periodTitle = $allYears ? 'Semua Tahun' : "Tahun {$year}";
        $writer->addRow(Row::fromValuesWithStyle(["REKAP SALDO E-WALLET & POTONGAN MINGGUAN MEMBER - {$periodTitle}"], $this->titleStyle, 26));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Hash ID',
            'Nama Member',
            'Email',
            'No. Telepon',
            'Paket Membership',
            'Status Membership',
            'Tanggal Mulai',
            'Tanggal Berakhir',
            'Total Deposit Membership (Rp)',
            'Potongan Mingguan Periode Ini (Rp)',
            'Total Akumulasi Potongan ke SH3 (Rp)',
            'Sisa Saldo E-Wallet (Rp)',
            'Jumlah Event Diikuti',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderCenterStyle,
            2 => $this->tableHeaderStyle,
            3 => $this->tableHeaderStyle,
            4 => $this->tableHeaderStyle,
            5 => $this->tableHeaderStyle,
            6 => $this->tableHeaderCenterStyle,
            7 => $this->tableHeaderCenterStyle,
            8 => $this->tableHeaderCenterStyle,
            9 => $this->tableHeaderRightStyle,
            10 => $this->tableHeaderRightStyle,
            11 => $this->tableHeaderRightStyle,
            12 => $this->tableHeaderRightStyle,
            13 => $this->tableHeaderCenterStyle,
        ], 28));

        $sumDeposit = 0;
        $sumPeriodDebit = 0;
        $sumTotalDebit = 0;
        $sumRemaining = 0;
        $sumEvents = 0;

        foreach ($members as $idx => $member) {
            $latestHistory = $member->membershipHistories->sortByDesc('id')->first();
            $isActive = $member->isMembershipActive();

            $planLabel = $member->membership_type && ! in_array($member->membership_type, ['none', 'non_member'], true)
                ? $member->membershipTypeLabel()
                : ($latestHistory?->planLabel() ?? 'Non Member');

            $startDate = $member->membership_start_date?->format('d/m/Y')
                ?? $latestHistory?->start_date?->format('d/m/Y')
                ?? '-';
            $endDate = $member->membership_end_date?->format('d/m/Y')
                ?? $latestHistory?->end_date?->format('d/m/Y')
                ?? '-';

            $totalDeposit = (int) $member->walletTransactions
                ->where('type', 'CREDIT')
                ->sum('amount');

            $periodDebit = (int) $member->walletTransactions
                ->where('type', 'DEBIT')
                ->filter(fn ($tx) => $allYears || ($tx->created_at && (int) $tx->created_at->year === $year))
                ->sum('amount');

            $totalDebit = (int) $member->walletTransactions
                ->where('type', 'DEBIT')
                ->sum('amount');

            $remainingWallet = (int) $member->wallet_balance;
            $eventsCount = $member->eventParticipants->count();

            $sumDeposit += $totalDeposit;
            $sumPeriodDebit += $periodDebit;
            $sumTotalDebit += $totalDebit;
            $sumRemaining += $remainingWallet;
            $sumEvents += $eventsCount;

            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                $this->safeText($member->hash_id, '-'),
                $this->safeText($member->name, '-'),
                $this->safeText($member->email, '-'),
                $this->safeText($member->phone, '-'),
                $this->safeText($planLabel, '-'),
                $isActive ? 'Aktif' : 'Tidak Aktif',
                $startDate,
                $endDate,
                $totalDeposit,
                $periodDebit,
                $totalDebit,
                $remainingWallet,
                $eventsCount,
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellCenterStyle,
                2 => $this->cellStyle,
                3 => $this->cellStyle,
                4 => $this->cellStyle,
                5 => $this->cellStyle,
                6 => $this->cellCenterStyle->withFontColor($isActive ? '047857' : '64748B'),
                7 => $this->cellCenterStyle,
                8 => $this->cellCenterStyle,
                9 => $this->currencyStyle,
                10 => $this->positiveCurrencyStyle,
                11 => $this->positiveCurrencyStyle,
                12 => $this->currencyStyle,
                13 => $this->cellCenterStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            'TOTAL KESELURUHAN',
            '',
            '',
            "{$members->count()} member",
            '',
            '',
            '',
            $sumDeposit,
            $sumPeriodDebit,
            $sumTotalDebit,
            $sumRemaining,
            $sumEvents,
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalCenterStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalLabelStyle,
            4 => $this->totalLabelStyle,
            5 => $this->totalLabelStyle,
            6 => $this->totalCenterStyle,
            7 => $this->totalCenterStyle,
            8 => $this->totalCenterStyle,
            9 => $this->totalCurrencyStyle,
            10 => $this->totalCurrencyStyle,
            11 => $this->totalCurrencyStyle,
            12 => $this->totalCurrencyStyle,
            13 => $this->totalCenterStyle,
        ], 22));
    }

    private function writeWalletTransactionsSheet(Writer $writer, ?int $year, bool $allYears, Collection $transactions): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('5. Mutasi E-Wallet');
        $sheet->setColumnWidth(6, 1);
        $sheet->setColumnWidth(18, 2);
        $sheet->setColumnWidth(14, 3);
        $sheet->setColumnWidth(26, 4);
        $sheet->setColumnWidth(22, 5);
        $sheet->setColumnWidth(14, 6);
        $sheet->setColumnWidth(18, 7, 8);
        $sheet->setColumnWidth(46, 9);

        $periodTitle = $allYears ? 'Semua Tahun' : "Tahun {$year}";
        $writer->addRow(Row::fromValuesWithStyle(["RIWAYAT MUTASI E-WALLET MEMBERSHIP - {$periodTitle}"], $this->titleStyle, 26));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Tanggal & Waktu',
            'Hash ID',
            'Nama Member',
            'Paket Membership',
            'Tipe Mutasi',
            'Nominal (Rp)',
            'Saldo Setelah Mutasi (Rp)',
            'Keterangan',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderStyle,
            2 => $this->tableHeaderCenterStyle,
            3 => $this->tableHeaderStyle,
            4 => $this->tableHeaderStyle,
            5 => $this->tableHeaderCenterStyle,
            6 => $this->tableHeaderRightStyle,
            7 => $this->tableHeaderRightStyle,
            8 => $this->tableHeaderStyle,
        ], 24));

        $totalCredit = 0;
        $totalDebit = 0;

        foreach ($transactions as $idx => $tx) {
            $amount = (int) $tx->amount;
            $type = strtoupper((string) $tx->type);

            if ($type === 'CREDIT' || $type === 'REFUND') {
                $totalCredit += $amount;
            } else {
                $totalDebit += $amount;
            }

            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                $tx->created_at?->format('d/m/Y H:i') ?? '-',
                $this->safeText($tx->participant?->hash_id, '-'),
                $this->safeText($tx->participant?->name, '-'),
                $this->safeText($tx->membershipHistory?->planLabel(), '-'),
                $type,
                $amount,
                (int) $tx->balance_after,
                $this->safeText($tx->description, '-'),
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellCenterStyle,
                3 => $this->cellStyle,
                4 => $this->cellStyle,
                5 => $this->cellCenterStyle->withFontColor($type === 'CREDIT' ? '047857' : 'B45309')->withFontBold(true),
                6 => $type === 'CREDIT' ? $this->positiveCurrencyStyle : $this->currencyStyle,
                7 => $this->currencyStyle,
                8 => $this->cellStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            '',
            'TOTAL DEPOSIT (CREDIT)',
            '',
            'CREDIT',
            $totalCredit,
            0,
            'Akumulasi deposit e-wallet membership pada periode ini',
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalCenterStyle,
            3 => $this->totalLabelStyle,
            4 => $this->totalLabelStyle,
            5 => $this->totalCenterStyle,
            6 => $this->totalCurrencyStyle,
            7 => $this->totalCurrencyStyle,
            8 => $this->totalLabelStyle,
        ], 22));

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            '',
            'TOTAL POTONGAN (DEBIT)',
            '',
            'DEBIT',
            $totalDebit,
            0,
            'Akumulasi potongan e-wallet masuk ke kas SH3 pada periode ini',
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalCenterStyle,
            3 => $this->totalLabelStyle,
            4 => $this->totalLabelStyle,
            5 => $this->totalCenterStyle,
            6 => $this->totalCurrencyStyle,
            7 => $this->totalCurrencyStyle,
            8 => $this->totalLabelStyle,
        ], 22));
    }

    private function writePaymentsAndSponsorsSheet(
        Writer $writer,
        ?int $year,
        bool $allYears,
        Collection $payments,
        Collection $sponsorContributions
    ): void {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('6. Pembayaran & Sponsor');
        $sheet->setColumnWidth(6, 1);
        $sheet->setColumnWidth(18, 2);
        $sheet->setColumnWidth(22, 3);
        $sheet->setColumnWidth(24, 4);
        $sheet->setColumnWidth(16, 5);
        $sheet->setColumnWidth(24, 6);
        $sheet->setColumnWidth(18, 7);
        $sheet->setColumnWidth(16, 8);
        $sheet->setColumnWidth(18, 9);
        $sheet->setColumnWidth(22, 10);
        $sheet->setColumnWidth(36, 11);

        $periodTitle = $allYears ? 'Semua Tahun' : "Tahun {$year}";
        $writer->addRow(Row::fromValuesWithStyle(["RIWAYAT PEMBAYARAN & KONTRIBUSI SPONSOR - {$periodTitle}"], $this->titleStyle, 26));
        $writer->addRow(Row::fromValues([]));

        // Part 1: Payments
        $writer->addRow(Row::fromValuesWithStyle([
            'A. RIWAYAT PEMBAYARAN PESERTA (PAYMENTS)',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ], $this->sectionHeaderStyle, 24));
        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Tanggal Bayar',
            'No. Invoice',
            'Nama Peserta',
            'Hash ID',
            'Jenis Pembayaran',
            'Metode Pembayaran',
            'Status',
            'Nominal (Rp)',
            'Dikonfirmasi Oleh',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderStyle,
            2 => $this->tableHeaderStyle,
            3 => $this->tableHeaderStyle,
            4 => $this->tableHeaderCenterStyle,
            5 => $this->tableHeaderStyle,
            6 => $this->tableHeaderCenterStyle,
            7 => $this->tableHeaderCenterStyle,
            8 => $this->tableHeaderRightStyle,
            9 => $this->tableHeaderStyle,
        ], 24));

        $paymentTypeLabels = [
            'event_registration' => 'Pendaftaran Event',
            'merchandise' => 'Pembelian Merchandise',
            'membership' => 'Langganan Membership',
            'membership_subscription' => 'Langganan Membership',
        ];

        $confirmedPaymentsTotal = 0;
        $allPaymentsTotal = 0;

        foreach ($payments as $idx => $payment) {
            $amount = (int) round((float) $payment->amount);
            $allPaymentsTotal += $amount;
            if ($payment->status === 'confirmed') {
                $confirmedPaymentsTotal += $amount;
            }

            $dateValue = ($payment->paid_at ?? $payment->created_at)?->format('d/m/Y H:i') ?? '-';
            $typeLabel = $paymentTypeLabels[$payment->payment_type] ?? ucwords(str_replace('_', ' ', (string) $payment->payment_type));

            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                $dateValue,
                $this->safeText($payment->invoice_number, '-'),
                $this->safeText($payment->participant?->name, '-'),
                $this->safeText($payment->participant?->hash_id, '-'),
                $typeLabel,
                strtoupper((string) $payment->payment_method),
                strtoupper((string) $payment->status),
                $amount,
                $this->safeText($payment->confirmedBy?->name, '-'),
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $this->cellStyle,
                4 => $this->cellCenterStyle,
                5 => $this->cellStyle,
                6 => $this->cellCenterStyle,
                7 => $this->cellCenterStyle->withFontColor($payment->status === 'confirmed' ? '047857' : '64748B'),
                8 => $this->currencyStyle,
                9 => $this->cellStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            '',
            'TOTAL PEMBAYARAN TERKONFIRMASI (CONFIRMED)',
            '',
            '',
            '',
            'CONFIRMED',
            $confirmedPaymentsTotal,
            '',
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalLabelStyle,
            4 => $this->totalCenterStyle,
            5 => $this->totalLabelStyle,
            6 => $this->totalCenterStyle,
            7 => $this->totalCenterStyle,
            8 => $this->totalCurrencyStyle,
            9 => $this->totalLabelStyle,
        ], 22));

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            '',
            'TOTAL SELURUH DATA PEMBAYARAN',
            '',
            '',
            '',
            'ALL',
            $allPaymentsTotal,
            "{$payments->count()} invoice",
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalLabelStyle,
            4 => $this->totalCenterStyle,
            5 => $this->totalLabelStyle,
            6 => $this->totalCenterStyle,
            7 => $this->totalCenterStyle,
            8 => $this->totalCurrencyStyle,
            9 => $this->totalLabelStyle,
        ], 22));

        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues([]));

        // Part 2: Sponsor Contributions
        $writer->addRow(Row::fromValuesWithStyle([
            'B. KONTRIBUSI SPONSOR (SPONSOR CONTRIBUTIONS)',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ], $this->sectionHeaderStyle, 24));
        $writer->addRow(Row::fromValuesWithStyles([
            'No',
            'Tanggal',
            'No. Referensi',
            'Nama Sponsor',
            'Member Pengaju',
            'Event Terkait',
            'Jenis Kontribusi',
            'Nilai (Rp)',
            'Poin Sponsor',
            'Status',
            'Keterangan',
        ], [
            0 => $this->tableHeaderCenterStyle,
            1 => $this->tableHeaderStyle,
            2 => $this->tableHeaderStyle,
            3 => $this->tableHeaderStyle,
            4 => $this->tableHeaderStyle,
            5 => $this->tableHeaderStyle,
            6 => $this->tableHeaderCenterStyle,
            7 => $this->tableHeaderRightStyle,
            8 => $this->tableHeaderCenterStyle,
            9 => $this->tableHeaderCenterStyle,
            10 => $this->tableHeaderStyle,
        ], 24));

        $totalMoneyActive = 0;
        $totalGoodsActive = 0;

        foreach ($sponsorContributions as $idx => $sc) {
            $value = (int) round((float) $sc->value);
            $isVoided = $sc->voided_at !== null;
            $isMoney = $sc->kind === 'money';

            if (! $isVoided) {
                if ($isMoney) {
                    $totalMoneyActive += $value;
                } else {
                    $totalGoodsActive += $value;
                }
            }

            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                $sc->created_at?->format('d/m/Y H:i') ?? '-',
                $this->safeText($sc->reference, '-'),
                $this->safeText($sc->sponsor?->name, '-'),
                $this->safeText($sc->participant?->name, '-'),
                $this->safeText($sc->event?->title, '-'),
                $isMoney ? 'Uang Tunai' : 'Barang / Jasa',
                $value,
                (int) $sc->points,
                $isVoided ? 'Dibatalkan (Void)' : 'Sah / Aktif',
                $this->safeText($sc->description, '-'),
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $this->cellStyle,
                4 => $this->cellStyle,
                5 => $this->cellStyle,
                6 => $this->cellCenterStyle,
                7 => $this->currencyStyle,
                8 => $this->cellCenterStyle,
                9 => $this->cellCenterStyle->withFontColor($isVoided ? 'BE123C' : '047857'),
                10 => $this->cellStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            '',
            'TOTAL KONTRIBUSI UANG TUNAI AKTIF',
            '',
            '',
            'Uang Tunai',
            $totalMoneyActive,
            '',
            'Aktif',
            'Masuk ke pos Sumbangan Sponsor di Buku Kas SH3',
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalLabelStyle,
            4 => $this->totalLabelStyle,
            5 => $this->totalLabelStyle,
            6 => $this->totalCenterStyle,
            7 => $this->totalCurrencyStyle,
            8 => $this->totalCenterStyle,
            9 => $this->totalCenterStyle,
            10 => $this->totalLabelStyle,
        ], 22));

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            '',
            '',
            'TOTAL KONTRIBUSI BARANG / JASA AKTIF',
            '',
            '',
            'Barang / Jasa',
            $totalGoodsActive,
            '',
            'Aktif',
            'Kontribusi non-tunai (tidak masuk kas tunai bank)',
        ], [
            0 => $this->totalCenterStyle,
            1 => $this->totalLabelStyle,
            2 => $this->totalLabelStyle,
            3 => $this->totalLabelStyle,
            4 => $this->totalLabelStyle,
            5 => $this->totalLabelStyle,
            6 => $this->totalCenterStyle,
            7 => $this->totalCurrencyStyle,
            8 => $this->totalCenterStyle,
            9 => $this->totalCenterStyle,
            10 => $this->totalLabelStyle,
        ], 22));
    }

    /**
     * Generate isolated Excel workbook for Major Event finances.
     *
     * @return array{path: string, filename: string}
     */
    public function exportMajorEventClosing(?int $eventId = null, ?int $year = null, bool $allYears = true, ?string $printedBy = null): array
    {
        if (! isset($this->titleStyle)) {
            $this->initStyles();
        }

        $selectedEvent = $eventId ? \App\Models\Event::find($eventId) : null;
        $summary = $this->financeService->getMajorEventSummary($selectedEvent?->id, $year, $allYears);

        $ledgerQuery = Sh3FinanceLedger::majorEvent()->with(['creator', 'event']);
        $expenseQuery = Sh3Expense::majorEvent()->with(['recorder', 'event']);
        if ($selectedEvent) {
            $ledgerQuery->where('event_id', $selectedEvent->id);
            $expenseQuery->where('event_id', $selectedEvent->id);
        }
        if (! $allYears && $year !== null) {
            $ledgerQuery->whereYear('recorded_at', $year);
            $expenseQuery->whereYear('expense_date', $year);
        }

        $ledgers = $ledgerQuery->orderBy('recorded_at')->orderBy('id')->get();
        $expenses = $expenseQuery->orderBy('expense_date')->orderBy('id')->get();

        $periodLabel = $allYears ? 'Semua Tahun' : 'Tahun ' . $year;
        $eventSlug = $selectedEvent ? \Illuminate\Support\Str::slug($selectedEvent->title) : 'semua-major-event';
        $filename = sprintf('Laporan_Keuangan_Major_Event_%s_%s.xlsx', $eventSlug, $allYears ? 'Semua_Tahun' : (string) $year);

        $tempDir = storage_path('app/private/exports');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $filePath = $tempDir . DIRECTORY_SEPARATOR . uniqid('sh3_major_finance_', true) . '.xlsx';

        $options = new Options();
        $writer = new Writer($options);
        $writer->openToFile($filePath);

        // Sheet 1: Ringkasan Major Event
        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('1. Ringkasan Major Event');
        $sheet1->setColumnWidth(36, 1);
        $sheet1->setColumnWidth(26, 2);
        $sheet1->setColumnWidth(44, 3);

        $writer->addRow(Row::fromValuesWithStyle(['LAPORAN KEUANGAN MAJOR EVENT — SH3'], $this->titleStyle, 28));
        $writer->addRow(Row::fromValuesWithStyle([
            'Event: ' . ($selectedEvent ? $selectedEvent->title : 'Semua Major Event') . ' | Periode: ' . $periodLabel . ' | Dicetak oleh: ' . ($printedBy ?? 'Admin'),
        ], $this->subtitleStyle, 20));
        $writer->addRow(Row::fromValues(['']));

        if ($selectedEvent && ($selectedEvent->payment_bank_name || $selectedEvent->payment_account_number)) {
            $writer->addRow(Row::fromValuesWithStyle(['REKENING KHUSUS MAJOR EVENT', '', ''], $this->sectionHeaderStyle, 22));
            $writer->addRow(Row::fromValuesWithStyles(['Bank', $this->safeText($selectedEvent->payment_bank_name, '-'), ''], [0 => $this->metaLabelStyle, 1 => $this->metaValueStyle, 2 => $this->cellStyle], 20));
            $writer->addRow(Row::fromValuesWithStyles(['Nomor Rekening', $this->safeText($selectedEvent->payment_account_number, '-'), ''], [0 => $this->metaLabelStyle, 1 => $this->metaValueStyle, 2 => $this->cellStyle], 20));
            $writer->addRow(Row::fromValuesWithStyles(['Atas Nama', $this->safeText($selectedEvent->payment_account_holder, 'Perkumpulan Samarinda Hidup Hutan Hijau'), ''], [0 => $this->metaLabelStyle, 1 => $this->metaValueStyle, 2 => $this->cellStyle], 20));
            $writer->addRow(Row::fromValues(['']));
        }

        $writer->addRow(Row::fromValuesWithStyles(['KOMPONEN KEUANGAN', 'NOMINAL (Rp)', 'KETERANGAN'], [
            0 => $this->tableHeaderStyle,
            1 => $this->tableHeaderRightStyle,
            2 => $this->tableHeaderStyle,
        ], 22));

        $summaryRows = [
            ['Pemasukan Tiket Major Event', $summary['ticket_inflow'], 'Pembayaran pendaftaran peserta Major Event terkonfirmasi', $this->positiveCurrencyStyle],
            ['Kontribusi Sponsor Major Event', $summary['sponsor_inflow'], 'Sponsor uang tunai khusus Major Event', $this->positiveCurrencyStyle],
            ['Total Pemasukan Major Event', $summary['total_inflow'], 'Akumulasi seluruh pemasukan Major Event', $this->totalCurrencyStyle],
            ['Total Pengeluaran Major Event', $summary['total_expense'], 'Akumulasi seluruh pengeluaran operasional Major Event', $this->negativeCurrencyStyle],
            ['SALDO BERSIH MAJOR EVENT', $summary['net_balance'], 'Total Pemasukan - Total Pengeluaran (terpisah dari kas reguler SH3)', $this->totalCurrencyStyle],
        ];

        foreach ($summaryRows as [$label, $val, $note, $valStyle]) {
            $isBoldRow = str_starts_with($label, 'Total Pemasukan') || str_starts_with($label, 'SALDO BERSIH');
            $writer->addRow(Row::fromValuesWithStyles([$label, $val, $note], [
                0 => $isBoldRow ? $this->totalLabelStyle : $this->cellStyle,
                1 => $valStyle,
                2 => $isBoldRow ? $this->totalLabelStyle : $this->cellStyle,
            ], 22));
        }

        // Sheet 2: Buku Kas Major Event
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('2. Buku Kas Major Event');
        $sheet2->setColumnWidth(6, 1);
        $sheet2->setColumnWidth(20, 2);
        $sheet2->setColumnWidth(26, 3);
        $sheet2->setColumnWidth(28, 4);
        $sheet2->setColumnWidth(22, 5);
        $sheet2->setColumnWidth(18, 6);
        $sheet2->setColumnWidth(18, 7);
        $sheet2->setColumnWidth(20, 8);
        $sheet2->setColumnWidth(44, 9);

        $writer->addRow(Row::fromValuesWithStyle(['BUKU KAS (LEDGER) MAJOR EVENT'], $this->titleStyle, 26));
        $writer->addRow(Row::fromValuesWithStyles(
            ['No', 'Tanggal', 'Major Event', 'Sumber', 'Referensi', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo (Rp)', 'Keterangan'],
            [
                0 => $this->tableHeaderCenterStyle,
                1 => $this->tableHeaderStyle,
                2 => $this->tableHeaderStyle,
                3 => $this->tableHeaderStyle,
                4 => $this->tableHeaderStyle,
                5 => $this->tableHeaderRightStyle,
                6 => $this->tableHeaderRightStyle,
                7 => $this->tableHeaderRightStyle,
                8 => $this->tableHeaderStyle,
            ],
            22
        ));

        $running = 0;
        foreach ($ledgers as $idx => $entry) {
            $in = $entry->type === 'IN' ? (int) $entry->amount : 0;
            $out = $entry->type === 'OUT' ? (int) $entry->amount : 0;
            $running += ($in - $out);
            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                optional($entry->recorded_at)->format('d/m/Y H:i') ?? '-',
                $this->safeText($entry->event?->title, '-'),
                $entry->sourceLabel(),
                $this->safeText($entry->reference, '-'),
                $in,
                $out,
                $running,
                $this->safeText($entry->description, '-'),
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $this->cellStyle,
                4 => $this->cellStyle,
                5 => $this->positiveCurrencyStyle,
                6 => $this->negativeCurrencyStyle,
                7 => $this->currencyStyle,
                8 => $this->cellStyle,
            ], 20));
        }

        // Sheet 3: Pengeluaran Major Event
        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('3. Pengeluaran Major Event');
        $sheet3->setColumnWidth(6, 1);
        $sheet3->setColumnWidth(16, 2);
        $sheet3->setColumnWidth(26, 3);
        $sheet3->setColumnWidth(26, 4);
        $sheet3->setColumnWidth(20, 5);
        $sheet3->setColumnWidth(44, 6);
        $sheet3->setColumnWidth(22, 7);

        $writer->addRow(Row::fromValuesWithStyle(['RINCIAN PENGELUARAN MAJOR EVENT'], $this->titleStyle, 26));
        $writer->addRow(Row::fromValuesWithStyles(
            ['No', 'Tanggal', 'Major Event', 'Kategori', 'Nominal (Rp)', 'Keterangan', 'Dicatat Oleh'],
            [
                0 => $this->tableHeaderCenterStyle,
                1 => $this->tableHeaderStyle,
                2 => $this->tableHeaderStyle,
                3 => $this->tableHeaderStyle,
                4 => $this->tableHeaderRightStyle,
                5 => $this->tableHeaderStyle,
                6 => $this->tableHeaderStyle,
            ],
            22
        ));

        foreach ($expenses as $idx => $exp) {
            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                optional($exp->expense_date)->format('d/m/Y') ?? '-',
                $this->safeText($exp->event?->title, '-'),
                $exp->categoryLabel(),
                (int) $exp->amount,
                $this->safeText($exp->description, '-'),
                $this->safeText($exp->recorder?->name, '-'),
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $this->cellStyle,
                4 => $this->negativeCurrencyStyle,
                5 => $this->cellStyle,
                6 => $this->cellStyle,
            ], 20));
        }

        $writer->close();

        return [
            'path' => $filePath,
            'filename' => $filename,
        ];
    }

    /**
     * Export filtered/weekly Pemasukan (regular payments + membership deductions) recap to Excel (.xlsx).
     *
     * @param  Collection<int, object>  $items
     * @param  array<string, mixed>  $recap
     * @param  array{period_label?: string, type_label?: string, status_label?: string, printed_by?: ?string}  $meta
     * @return array{path: string, filename: string}
     */
    public function exportInflowRecap(Collection $items, array $recap, array $meta = []): array
    {
        if (! isset($this->titleStyle)) {
            $this->initStyles();
        }

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $periodLabel = $meta['period_label'] ?? 'Semua Periode';
        $typeLabel = $meta['type_label'] ?? 'Semua Tipe';
        $statusLabel = $meta['status_label'] ?? 'Semua Status';
        $printedBy = $meta['printed_by'] ?? 'Admin / Bendahara SH3';

        $filename = 'Rekap_Pemasukan_SH3_'.now()->format('Ymd_His').'.xlsx';
        $filePath = $tempDir.DIRECTORY_SEPARATOR.uniqid('rekap_pemasukan_', true).'.xlsx';

        $options = new Options(
            tempFolder: $tempDir,
            properties: new Properties(
                title: 'Rekap Pemasukan SH3 - '.$periodLabel,
                subject: 'Rekap Pemasukan Mingguan & Pemotongan Membership SH3',
                creator: $printedBy,
                lastModifiedBy: $printedBy,
            ),
        );

        $writer = new Writer($options);
        $writer->openToFile($filePath);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Rekap Pemasukan SH3');
        $sheet->setColumnWidth(7, 1);
        $sheet->setColumnWidth(18, 2);
        $sheet->setColumnWidth(24, 3);
        $sheet->setColumnWidth(28, 4);
        $sheet->setColumnWidth(24, 5);
        $sheet->setColumnWidth(22, 6);
        $sheet->setColumnWidth(14, 7);
        $sheet->setColumnWidth(20, 8);
        $sheet->setColumnWidth(42, 9);

        $writer->addRow(Row::fromValuesWithStyle(['REKAP PEMASUKAN SAMARINDA HASH HOUSE HARRIERS (SH3)'], $this->titleStyle, 28));
        $writer->addRow(Row::fromValuesWithStyle(['Periode: '.$periodLabel.' | Tipe: '.$typeLabel.' | Status: '.$statusLabel], $this->subtitleStyle, 20));
        $writer->addRow(Row::fromValuesWithStyles([
            'Dicetak Oleh:',
            $this->safeText($printedBy, '-'),
            'Waktu Cetak:',
            now()->format('d/m/Y H:i').' WITA',
        ], [
            0 => $this->metaLabelStyle,
            1 => $this->metaValueStyle,
            2 => $this->metaLabelStyle,
            3 => $this->metaValueStyle,
        ], 18));
        $writer->addRow(Row::fromValues(['']));

        // Summary by type
        $writer->addRow(Row::fromValuesWithStyle(['RINGKASAN PEMASUKAN TERKONFIRMASI'], $this->sectionHeaderStyle, 22));
        $writer->addRow(Row::fromValuesWithStyles(
            ['Tipe Pemasukan', 'Jumlah Transaksi', 'Total Nominal (Rp)'],
            [
                0 => $this->tableHeaderStyle,
                1 => $this->tableHeaderCenterStyle,
                2 => $this->tableHeaderRightStyle,
            ],
            22
        ));

        foreach (($recap['by_type'] ?? []) as $bucket) {
            $writer->addRow(Row::fromValuesWithStyles([
                $bucket['label'] ?? '-',
                (int) ($bucket['count'] ?? 0),
                (int) ($bucket['amount'] ?? 0),
            ], [
                0 => $this->cellStyle,
                1 => $this->cellCenterStyle,
                2 => $this->positiveCurrencyStyle,
            ], 20));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            'TOTAL PEMASUKAN TERKONFIRMASI',
            (int) ($recap['confirmed_count'] ?? 0),
            (int) ($recap['confirmed_amount'] ?? 0),
        ], [
            0 => $this->totalLabelStyle,
            1 => $this->totalCenterStyle,
            2 => $this->totalCurrencyStyle,
        ], 22));

        $writer->addRow(Row::fromValues(['']));

        // Detail table
        $writer->addRow(Row::fromValuesWithStyle(['RINCIAN TRANSAKSI PEMASUKAN'], $this->sectionHeaderStyle, 22));
        $writer->addRow(Row::fromValuesWithStyles(
            ['No', 'Tanggal', 'Invoice / Referensi', 'Peserta', 'Tipe Pemasukan', 'Metode', 'Status', 'Nominal (Rp)', 'Keterangan'],
            [
                0 => $this->tableHeaderCenterStyle,
                1 => $this->tableHeaderStyle,
                2 => $this->tableHeaderStyle,
                3 => $this->tableHeaderStyle,
                4 => $this->tableHeaderStyle,
                5 => $this->tableHeaderStyle,
                6 => $this->tableHeaderCenterStyle,
                7 => $this->tableHeaderRightStyle,
                8 => $this->tableHeaderStyle,
            ],
            22
        ));

        foreach ($items as $idx => $row) {
            $writer->addRow(Row::fromValuesWithStyles([
                $idx + 1,
                optional($row->recorded_at)->format('d/m/Y H:i') ?? '-',
                $this->safeText($row->invoice_number ?? '-', '-'),
                $this->safeText($row->participant_name ?? '-', '-'),
                $this->safeText($row->payment_type_label ?? '-', '-'),
                $this->safeText($row->payment_method ?? '-', '-'),
                ucfirst((string) ($row->status ?? '-')),
                (int) ($row->amount ?? 0),
                $this->safeText($row->description ?? '-', '-'),
            ], [
                0 => $this->cellCenterStyle,
                1 => $this->cellStyle,
                2 => $this->cellStyle,
                3 => $this->cellStyle,
                4 => $this->cellStyle,
                5 => $this->cellStyle,
                6 => $this->cellCenterStyle,
                7 => $this->positiveCurrencyStyle,
                8 => $this->cellStyle,
            ], 20));
        }

        $writer->close();

        return [
            'path' => $filePath,
            'filename' => $filename,
        ];
    }

    private function safeText(?string $value, string $fallback = ''): string
    {
        if ($value === null) {
            return $fallback;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return $fallback;
        }

        // Neutralize Excel formula injection and prevent OpenSpout from treating '=' as FormulaCell.
        if (in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'" . $trimmed;
        }

        return $trimmed;
    }
}
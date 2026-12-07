<?php

namespace App\Livewire;

use App\Models\EventParticipant;
use App\Models\MembershipWalletTransaction;
use App\Models\Participant;
use App\Services\MemberWalletService;
use Livewire\Component;
use Livewire\WithPagination;

class FinanceMemberMonitor extends Component
{
    use WithPagination;

    public string $search = '';
    public string $membershipFilter = '';
    public string $statusFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedMembershipFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->membershipFilter = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function render()
    {
        app(MemberWalletService::class)->processWeeklySundayDeductions();

        $query = Participant::query()
            ->with([
                'membershipHistories' => fn ($q) => $q->latest('id'),
                'eventParticipants.event.category',
                'walletTransactions' => fn ($q) => $q->with(['eventParticipant.event', 'membershipHistory.plan'])->latest('id'),
            ])
            ->where(function ($q) {
                $q->whereNotIn('membership_type', ['none', 'non_member'])
                  ->orWhere('wallet_balance', '>', 0)
                  ->orWhereHas('membershipHistories', fn ($h) => $h->whereIn('status', ['active', 'pending']));
            });

        $search = trim(mb_substr($this->search, 0, 100));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                  ->orWhere('email', 'like', $like)
                  ->orWhere('phone', 'like', $like)
                  ->orWhere('hash_id', 'like', $like);
            });
        }

        if ($this->membershipFilter !== '') {
            $query->where('membership_type', $this->membershipFilter);
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true)
                ->whereNotIn('membership_type', ['none', 'non_member'])
                ->whereDate('membership_end_date', '>=', now());
        } elseif ($this->statusFilter === 'inactive') {
            $query->where(function ($q) {
                $q->where('is_active', false)
                    ->orWhereNull('membership_end_date')
                    ->orWhereDate('membership_end_date', '<', now());
            });
        }

        $participants = $query->orderByDesc('wallet_balance')
            ->paginate(15);

        // Calculate member deductions for each participant
        $participants->getCollection()->transform(function (Participant $p) {
            $p->total_event_deducted = (int) $p->walletTransactions->where('type', 'DEBIT')->sum('amount');
            return $p;
        });

        $activeBaseQuery = Participant::where('is_active', true)
            ->where('membership_type', '!=', 'none')
            ->where('membership_type', '!=', 'non_member')
            ->whereDate('membership_end_date', '>=', now());

        $totalActiveMembers = (clone $activeBaseQuery)->count();
        $activeOneYearCount = (clone $activeBaseQuery)->where('membership_type', 'tahunan')->count();
        $activeSixMonthsCount = (clone $activeBaseQuery)->where('membership_type', 'setengah_tahun')->count();

        $totalFloatingWallet = (int) Participant::sum('wallet_balance');
        $totalRealizedFromMembers = (int) MembershipWalletTransaction::where('type', 'DEBIT')->sum('amount');

        return view('livewire.finance-member-monitor', [
            'participants' => $participants,
            'totalActiveMembers' => $totalActiveMembers,
            'activeOneYearCount' => $activeOneYearCount,
            'activeSixMonthsCount' => $activeSixMonthsCount,
            'totalFloatingWallet' => $totalFloatingWallet,
            'totalRealizedFromMembers' => $totalRealizedFromMembers,
        ]);
    }
}


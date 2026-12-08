<?php

namespace App\Livewire;

use App\Repositories\PaymentRepository;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AdminPaymentsInflow extends Component
{
    use WithPagination;

    #[Url(as: 'type', except: '')]
    public string $type = '';

    #[Url(as: 'method', except: '')]
    public string $method = '';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    #[Url(as: 'start_date', except: '')]
    public string $start_date = '';

    #[Url(as: 'end_date', except: '')]
    public string $end_date = '';

    #[Url(as: 'search', except: '')]
    public string $search = '';

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function updatedMethod(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedStartDate(): void
    {
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectThisWeek(): void
    {
        $this->start_date = now()->startOfWeek(Carbon::MONDAY)->toDateString();
        $this->end_date = now()->endOfWeek(Carbon::SUNDAY)->toDateString();
        $this->resetPage();
    }

    public function selectLastWeek(): void
    {
        $this->start_date = now()->subWeek()->startOfWeek(Carbon::MONDAY)->toDateString();
        $this->end_date = now()->subWeek()->endOfWeek(Carbon::SUNDAY)->toDateString();
        $this->resetPage();
    }

    public function clearDates(): void
    {
        $this->start_date = '';
        $this->end_date = '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->type = '';
        $this->method = '';
        $this->status = '';
        $this->start_date = '';
        $this->end_date = '';
        $this->search = '';
        $this->resetPage();
    }

    public function render(PaymentRepository $paymentRepository)
    {
        $filters = [
            'type' => trim($this->type),
            'method' => trim($this->method),
            'status' => trim($this->status),
            'start_date' => trim($this->start_date),
            'end_date' => trim($this->end_date),
            'search' => trim($this->search),
        ];

        $result = $paymentRepository->paginateUnifiedInflows($filters, 15, $this->getPage());

        $thisWeekStart = now()->startOfWeek(Carbon::MONDAY)->toDateString();
        $thisWeekEnd = now()->endOfWeek(Carbon::SUNDAY)->toDateString();
        $lastWeekStart = now()->subWeek()->startOfWeek(Carbon::MONDAY)->toDateString();
        $lastWeekEnd = now()->subWeek()->endOfWeek(Carbon::SUNDAY)->toDateString();

        $exportParams = array_filter($filters, fn ($v) => $v !== '');
        $exportUrl = route('admin.payments.export', $exportParams);

        return view('livewire.admin-payments-inflow', [
            'payments' => $result['payments'],
            'recap' => $result['recap'],
            'filters' => $filters,
            'thisWeekStart' => $thisWeekStart,
            'thisWeekEnd' => $thisWeekEnd,
            'lastWeekStart' => $lastWeekStart,
            'lastWeekEnd' => $lastWeekEnd,
            'exportUrl' => $exportUrl,
        ]);
    }
}

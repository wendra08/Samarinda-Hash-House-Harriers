<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParticipantRequest;
use App\Repositories\ParticipantRepository;
use App\Services\UserService;

class ParticipantController extends Controller
{
    public function __construct(
        private ParticipantRepository $participantRepository,
        private UserService $userService,
    ) {}

    public function index()
    {
        $scope = request('scope', 'accounts');
        if (!in_array($scope, ['accounts', 'guests', 'all'], true)) $scope = 'accounts';
        $search = request('search');
        $participants = $this->participantRepository->paginateWithMembership(
            15,
            $scope,
            is_string($search) ? $search : null,
        );

        return view('participants.index', compact('participants', 'scope'));
    }

    public function create()
    {
        return view('participants.create');
    }

    public function store(ParticipantRequest $request)
    {
        $participant = $this->participantRepository->create($request->validated());

        $this->userService->logActivity(auth()->user(), 'create_participant', ['participant_id' => $participant->id, 'name' => $participant->name]);

        return redirect()->route('admin.participants.index')->with('success', 'Peserta berhasil ditambahkan');
    }

    public function show(int $id)
    {
        app(\App\Services\MemberWalletService::class)->processWeeklySundayDeductions();

        $participant = $this->participantRepository->findById($id, [
            'membershipHistories.plan',
            'eventParticipants.event',
            'membershipPlan',
            'walletTransactions.eventParticipant.event',
            'walletTransactions.membershipHistory.plan',
        ]);

        $rewards = $participant->user_id ? app(\App\Services\RewardService::class)->summary($participant) : null;
        return view('participants.show', compact('participant', 'rewards'));
    }

    public function edit(int $id)
    {
        $participant = $this->participantRepository->findById($id);

        return view('participants.edit', compact('participant'));
    }

    public function update(int $id, ParticipantRequest $request)
    {
        $participant = $this->participantRepository->findById($id);
        $this->participantRepository->update($participant, $request->validated());

        $this->userService->logActivity(auth()->user(), 'update_participant', ['participant_id' => $participant->id, 'name' => $participant->name]);

        return redirect()->route('admin.participants.index')->with('success', 'Data peserta berhasil diupdate');
    }

    public function destroy(int $id)
    {
        $participant = $this->participantRepository->findById($id);
        if (\App\Models\SponsorApplication::where('participant_id',$participant->id)->exists() || \App\Models\PointTransaction::where('participant_id',$participant->id)->exists() || \App\Models\SponsorContribution::where('participant_id',$participant->id)->exists() || $participant->payments()->exists() || $participant->eventParticipants()->exists() || $participant->membershipHistories()->exists() || $participant->merchandiseOrders()->exists()) {
            return back()->with('error', 'Profil tidak dapat dihapus karena memiliki riwayat event, pembayaran, membership, atau pesanan. Kelola pendaftarannya pada halaman Peserta Major Event. Pembayaran yang sudah tercatat tetap disimpan.');
        }
        try {
            $this->participantRepository->delete($participant);
        } catch (\Illuminate\Database\QueryException $exception) {
            $isForeignKeyViolation = $exception->getCode() === '23000'
                || (string) ($exception->errorInfo[1] ?? '') === '1451';
            if (!$isForeignKeyViolation) throw $exception;

            return back()->with('error', 'Profil masih digunakan oleh data lain sehingga tidak dapat dihapus. Riwayat peserta tetap disimpan.');
        }

        $this->userService->logActivity(auth()->user(), 'delete_participant', ['participant_id' => $id, 'name' => $participant->name]);

        return redirect()->route('admin.participants.index')->with('success', $participant->user_id
            ? 'Profil peserta berhasil dihapus. Akun login dan username masih ada; kelola melalui Users > Akun Login Peserta.'
            : 'Profil peserta berhasil dihapus.');
    }
}

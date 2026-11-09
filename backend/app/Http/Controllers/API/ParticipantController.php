<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParticipantRequest;
use App\Repositories\ParticipantRepository;
use App\Repositories\EventParticipantRepository;
use Illuminate\Http\JsonResponse;

class ParticipantController extends Controller
{
    public function __construct(
        private ParticipantRepository $participantRepository,
        private EventParticipantRepository $eventParticipantRepository,
    ) {}

    private function authorizeParticipant(int $id): \App\Models\Participant
    {
        $user = auth()->user();
        $participant = $this->participantRepository->findById($id, ['user', 'membershipHistories']);
        if (! $participant) {
            abort(404, 'Peserta tidak ditemukan.');
        }

        if ($user->role === 'participant' && $participant->user_id !== $user->id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        return $participant;
    }

    public function index(): JsonResponse
    {
        $user = auth()->user();
        if ($user->role === 'participant') {
            $participants = $user->participants()->with('user')->paginate(15);
            return response()->json($participants);
        }

        $participants = $this->participantRepository->paginate(15, ['user']);

        return response()->json($participants);
    }

    public function show(int $id): JsonResponse
    {
        $participant = $this->authorizeParticipant($id);

        return response()->json(['data' => $participant]);
    }

    public function update(int $id, ParticipantRequest $request): JsonResponse
    {
        $participant = $this->authorizeParticipant($id);
        $user = auth()->user();
        $data = $request->validated();

        if ($user->role === 'participant') {
            unset($data['membership_type'], $data['membership_start_date'], $data['membership_end_date'], $data['user_id'], $data['is_active']);
        }

        $this->participantRepository->update($participant, $data);

        return response()->json(['data' => $participant->fresh(), 'message' => 'Data berhasil diupdate']);
    }

    public function events(int $id): JsonResponse
    {
        $this->authorizeParticipant($id);
        $registrations = $this->eventParticipantRepository->findEventsByParticipant($id);

        return response()->json(['data' => $registrations]);
    }

    public function attendance(int $id): JsonResponse
    {
        $participant = $this->authorizeParticipant($id);

        return response()->json(['data' => $participant->eventParticipants]);
    }
}

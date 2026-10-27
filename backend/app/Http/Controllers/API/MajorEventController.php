<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\MajorEventRegistrationRequest;
use App\Http\Resources\EventResource;
use App\Services\MajorEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MajorEventController extends Controller
{
    public function __construct(private MajorEventService $events) {}

    public function show(int $id): EventResource
    {
        return new EventResource($this->events->findPublic($id));
    }

    public function entries(int $id): JsonResponse
    {
        $entries = $this->events->entries($id);

        return response()->json(['data' => $entries->items(), 'pagination' => ['last_page' => $entries->lastPage(), 'current_page' => $entries->currentPage()]]);
    }

    public function register(int $id, MajorEventRegistrationRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->events->register($id, $request->validated(), $request->user(), $request->file('payment_proof')), 'message' => 'Pendaftaran berhasil.'], 201);
    }

    public function guestRegister(int $id, MajorEventRegistrationRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->events->register($id, $request->validated(), null, $request->file('payment_proof')), 'message' => 'Pendaftaran berhasil.'], 201);
    }

    public function guestStatus(int $id, Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'guest_access_token' => ['required', 'string', 'size:64']]);

        return response()->json(['data' => $this->events->guestStatus($id, $data['email'], $data['guest_access_token'])]);
    }
}

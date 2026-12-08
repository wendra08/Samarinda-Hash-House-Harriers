<?php

namespace App\Http\Controllers\API;

use App\Helpers\ImageHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Http\Resources\EventResource;
use App\Models\EventParticipant;
use App\Models\Payment;
use App\Repositories\EventParticipantRepository;
use App\Repositories\EventRepository;
use App\Services\EventService;
use App\Services\FileService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    public function __construct(
        private EventRepository $eventRepository,
        private EventParticipantRepository $eventParticipantRepository,
        private EventService $eventService,
        private PaymentService $paymentService,
        private FileService $fileService,
    ) {}

    public function index(): JsonResponse
    {
        $cached = Cache::get('api:events:list');

        if ($cached) {
            return response()->json($cached);
        }

        $events = $this->eventRepository->findPublic(['category']);
        $resource = EventResource::collection($events);
        // Fully resolve the resource tree (nested resources + Carbon/Carbon dates) into a
        // plain array before caching. Caching the JsonResource/Collection object, or its
        // toArray() (which leaves nested CategoryResource/Carbon as objects), serializes them
        // and produces __PHP_Incomplete_Class on cache HIT. json_encode() triggers full
        // recursive JsonSerializable resolution, so the cached value is a plain array.
        $payload = ['data' => json_decode(json_encode($resource), true)];

        Cache::put('api:events:list', $payload, 60);

        return response()->json($payload);
    }

    public function show(int $id): JsonResponse
    {
        $event = $this->eventRepository->findById($id, ['category', 'schedules', 'createdBy', 'galleries']);

        return response()->json(['data' => new EventResource($event)]);
    }

    public function store(EventRequest $request): JsonResponse
    {
        $data = $request->validated();
        unset($data['remove_event_logo'], $data['remove_rundown_pdf']);
        foreach (['image', 'banner', 'event_logo', 'rundown_pdf'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $this->fileService->upload($request->file($field), 'events');
            }
        }
        $event = $this->eventRepository->create($data);
        Cache::forget('api:events:list');
        Cache::forget('api:events:upcoming');

        return response()->json(['data' => new EventResource($event), 'message' => 'Event berhasil dibuat'], 201);
    }

    public function update(int $id, EventRequest $request): JsonResponse
    {
        $event = $this->eventRepository->findById($id);
        $data = $request->validated();
        foreach (['event_logo', 'rundown_pdf'] as $field) {
            if ($request->boolean('remove_'.$field)) {
                $this->fileService->delete($event->{$field});
                $event->{$field} = null;
            }
            unset($data['remove_'.$field]);
        }
        foreach (['image', 'banner', 'event_logo', 'rundown_pdf'] as $field) {
            $data[$field] = $this->fileService->uploadOrReplace($event->{$field}, $request->file($field), 'events');
        }
        $this->eventRepository->update($event, $data);
        Cache::forget('api:events:list');
        Cache::forget('api:events:upcoming');

        return response()->json(['data' => new EventResource($event->fresh()), 'message' => 'Event berhasil diupdate']);
    }

    public function destroy(int $id): JsonResponse
    {
        $event = $this->eventRepository->findById($id);
        if (\App\Models\SponsorApplication::where('event_id',$id)->exists()) return response()->json(['message'=>'Event memiliki pengajuan sponsor dan tidak dapat dihapus.'],422);
        if (\App\Models\SponsorContribution::where('event_id',$id)->exists()) return response()->json(['message'=>'Event memiliki riwayat kontribusi sponsor dan tidak dapat dihapus.'],422);
        $this->eventRepository->delete($event);
        Cache::forget('api:events:list');
        Cache::forget('api:events:upcoming');

        return response()->json(['message' => 'Event berhasil dihapus']);
    }

    public function cancel(int $id): JsonResponse
    {
        $event = $this->eventRepository->findById($id);
        $this->eventService->cancelEvent($event);
        Cache::forget('api:events:list');
        Cache::forget('api:events:upcoming');

        return response()->json(['message' => 'Event berhasil dibatalkan']);
    }

    public function register(Request $request, int $eventId): JsonResponse
    {
        $event = $this->eventRepository->findById($eventId);
        $participant = auth()->user()->participants()->first();

        if (!$participant) {
            return response()->json(['message' => 'Data peserta tidak ditemukan'], 404);
        }

        $this->eventService->registerParticipant($event, $participant, null);

        $registration = $this->eventParticipantRepository->findByEventAndParticipant(
            $event->id, $participant->id
        );

        if ($registration->amount > 0) {
            $validated = $request->validate([
                'payment_method' => ['nullable', 'in:transfer,cash,qris'],
                'payment_proof' => ['nullable', 'image', 'max:5120'],
            ]);

            $paymentProof = null;
            if ($request->hasFile('payment_proof')) {
                $paymentProof = $this->fileService->upload($request->file('payment_proof'), 'payments');
            }

            $payment = $this->paymentService->createPayment([
                'participant_id' => $participant->id,
                'payment_type' => 'event_registration',
                'paymentable_type' => EventParticipant::class,
                'paymentable_id' => $registration->id,
                'amount' => $registration->amount,
                'payment_method' => $validated['payment_method'] ?? 'transfer',
                'payment_proof' => $paymentProof,
                'status' => 'pending',
            ]);

            $registration->update(['payment_id' => $payment->id]);
        }

        Cache::forget('api:events:list');
        Cache::forget('api:events:upcoming');

        return response()->json([
            'data' => $this->registrationPayload($registration->fresh('payment')),
            'message' => 'Pendaftaran berhasil',
        ]);
    }

    public function checkoutPreview(int $eventId): JsonResponse
    {
        $event = $this->eventRepository->findById($eventId);
        $participant = auth()->user()?->participants()->first();

        if (! $participant) {
            $basePrice = (int) round((float) $event->price);
            return response()->json([
                'data' => [
                    'base_price' => $basePrice,
                    'discount_percentage' => 0,
                    'discount_amount' => 0,
                    'final_price' => $basePrice,
                    'available_wallet' => 0,
                    'wallet_deducted' => 0,
                    'cash_due' => $basePrice,
                    'is_fully_paid_by_wallet' => ($basePrice === 0),
                    'is_member' => false,
                    'membership_type' => null,
                ],
            ]);
        }

        $calc = app(\App\Services\MemberWalletService::class)->calculateEventCheckout($event, $participant);
        $calc['is_member'] = $participant->isMembershipActive();
        $calc['membership_type'] = $participant->membership_type;

        return response()->json(['data' => $calc]);
    }

    public function myEvents(): JsonResponse
    {
        $participant = auth()->user()->participants()->first();

        if (!$participant) {
            return response()->json(['data' => []]);
        }

        $registrations = $this->eventParticipantRepository->findEventsByParticipant($participant->id);

        $data = $registrations->map(function (EventParticipant $ep) {
            $event = $ep->event;
            $isConfirmed = $ep->payment_status === 'confirmed';
            if ($isConfirmed && empty($ep->qr_code)) {
                app(\App\Services\QRCodeService::class)->generate($ep);
                $ep->refresh();
            }
            $confirmedQr = $isConfirmed ? $ep->qr_code : null;

            return [
                'id' => $event->id,
                'title' => $event->title,
                'description' => $event->description,
                'location' => $event->location,
                'image_url' => ImageHelper::getUrl($event->image),
                'start_date' => $event->start_date,
                'end_date' => $event->end_date,
                'status' => $event->status,
                'price' => $event->price,
                'category' => $event->category ? [
                    'id' => $event->category->id,
                    'name' => $event->category->name,
                ] : null,
                'event_participant_id' => $ep->id,
                'order' => [
                    'id' => $ep->id,
                    'status' => $this->orderStatus($ep),
                    'payment_status' => $ep->payment_status,
                    'registration_type' => $ep->registration_type,
                    'amount' => $ep->amount,
                    'wallet_deducted' => (int) ($ep->wallet_deducted ?? 0),
                    'discount_amount' => (int) ($ep->discount_amount ?? 0),
                    'hash_number' => $ep->hash_number,
                    'community' => $ep->community,
                    'run_category' => $ep->run_category_name,
                    'invoice_number' => $ep->payment?->invoice_number,
                    'ticket_code' => $confirmedQr,
                    'qr_code' => $confirmedQr,
                    'attendance' => [
                        'qr_code' => $confirmedQr,
                    ],
                ],
            ];
        });

        return response()->json(['data' => $data->values()]);
    }

    private function orderStatus(EventParticipant $ep): string
    {
        return match ($ep->payment_status) {
            'confirmed' => $ep->is_membership_free ? 'paid' : ($ep->amount > 0 ? 'paid' : 'free'),
            'pending' => 'pending',
            'rejected' => 'rejected',
            'refunded' => 'cancelled',
            default => 'pending',
        };
    }

    private function registrationPayload(EventParticipant $ep): array
    {
        return [
            'event_participant_id' => $ep->id,
            'payment_status' => $ep->payment_status,
            'registration_type' => $ep->registration_type,
            'amount' => $ep->amount,
            'qr_code' => $ep->qr_code,
            'invoice_number' => $ep->payment?->invoice_number,
            'ticket_code' => $ep->qr_code,
        ];
    }

    public function participants(int $eventId): JsonResponse
    {
        $event = $this->eventRepository->findById($eventId, ['eventParticipants.participant']);

        $event->eventParticipants->each(function (EventParticipant $ep) {
            if ($ep->participant && $ep->participant->isOtsNonMember()) {
                $ep->participant->setAttribute('hash_id', $ep->participant->displayMemberId());
            }
        });

        return response()->json(['data' => $event->eventParticipants]);
    }

    public function upcoming(): JsonResponse
    {
        $cached = Cache::get('api:events:upcoming');

        if ($cached) {
            return response()->json($cached);
        }

        $events = $this->eventRepository->findUpcoming(['category']);

        $resource = EventResource::collection($events);
        $payload = ['data' => json_decode(json_encode($resource), true)];

        Cache::put('api:events:upcoming', $payload, 60);

        return response()->json($payload);
    }

    public function qrCodes(int $eventId): JsonResponse
    {
        $event = $this->eventRepository->findById($eventId, ['eventParticipants.participant']);

        $data = $event->eventParticipants->map(function (EventParticipant $ep) {
            return [
                'event_participant_id' => $ep->id,
                'participant_id' => $ep->participant_id,
                'participant_name' => $ep->participant?->name,
                'registration_type' => $ep->registration_type,
                'payment_status' => $ep->payment_status,
                'qr_code' => $ep->qr_code,
            ];
        });

        return response()->json(['data' => $data]);
    }
}

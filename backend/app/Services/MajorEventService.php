<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MajorEventService
{
    public function __construct(private EventService $events, private PaymentService $payments) {}

    public function findPublic(int $id): Event
    {
        return Event::with(['category', 'schedules', 'galleries', 'sponsors'])
            ->whereHas('category', fn ($query) => $query->where('name', 'Major Events'))
            ->whereIn('status', ['publish', 'ongoing', 'completed'])
            ->findOrFail($id);
    }

    public function entries(int $id)
    {
        $event = $this->findPublic($id);

        return $event->eventParticipants()->where('payment_status', 'confirmed')
            ->with('participant:id,name,hash_id,user_id')->orderBy('id')->paginate(30)
            ->through(function ($entry) {
                $participant = $entry->participant;
                $isOts = $participant?->isOtsNonMember() ?? false;

                return [
                    'name' => $participant?->name ?? 'Peserta',
                    'hash_number' => $isOts
                        ? 'Non Member'
                        : ($entry->hash_number ?? ($participant?->user_id ? $participant->displayHashId() : 'Non Member')),
                    'community' => $entry->community ?? ($participant?->user_id ? 'SH3' : ($isOts ? 'OTS' : null)),
                    'run_category' => $entry->run_category_name,
                ];
            });
    }

    public function guestStatus(int $id, string $email, string $token): array
    {
        $event = $this->findPublic($id);
        $participant = Participant::whereNull('user_id')->where('guest_access_token', hash('sha256', $token))
            ->where(fn ($query) => $query->where('email', Str::lower(trim($email)))->orWhere('contact_email', Str::lower(trim($email))))->first();
        abort_unless($participant && $participant->guest_access_token && hash_equals($participant->guest_access_token, hash('sha256', $token)), 403, 'Akses pendaftaran tidak valid. Hubungi panitia jika bukti akses sudah tidak tersedia.');
        $registration = EventParticipant::where('event_id', $event->id)->where('participant_id', $participant->id)->firstOrFail();

        $isConfirmed = $registration->payment_status === 'confirmed';
        if ($isConfirmed && empty($registration->qr_code)) {
            app(QRCodeService::class)->generate($registration);
            $registration->refresh();
        }
        $ticketCode = $isConfirmed ? $registration->qr_code : null;

        return [
            'event_participant_id' => $registration->id,
            'event_title' => $event->title,
            'participant_name' => $participant->name,
            'hash_number' => $registration->hash_number,
            'community' => $registration->community,
            'run_category' => $registration->run_category_name,
            'payment_status' => $registration->payment_status,
            'amount' => $registration->amount,
            'invoice_number' => $registration->payment?->invoice_number,
            'ticket_code' => $ticketCode,
            'qr_code' => $ticketCode,
        ];
    }

    public function register(int $id, array $data, ?User $user = null, ?UploadedFile $proof = null): array
    {
        $proofPath = null;
        try {
            $result = DB::transaction(function () use ($id, $data, $user, $proof, &$proofPath) {
                // Serialize registrations for this event so concurrent requests cannot exceed quota.
                $event = Event::whereKey($this->findPublic($id)->id)->lockForUpdate()->firstOrFail();
                if (! in_array($event->status, ['publish', 'ongoing'], true) || $event->end_date->isPast()) {
                    throw ValidationException::withMessages(['event' => 'Event ini tidak menerima pendaftaran.']);
                }

                $guestToken = null;
                $runCategories = collect($event->run_categories ?? []);
                $runCategory = $runCategories->firstWhere('id', $data['run_category_id'] ?? null);
                if (($runCategories->isNotEmpty() || ! empty($data['run_category_id'])) && ! $runCategory) {
                    throw ValidationException::withMessages(['run_category_id' => 'Pilih kategori lari yang tersedia untuk event ini.']);
                }
                if ($user) {
                    $participant = $user->participants()->first();
                    if (! $participant || ! $participant->is_active) {
                        throw ValidationException::withMessages(['participant' => 'Akun ini tidak memiliki profil peserta aktif.']);
                    }
                } elseif (! empty($data['contact_email'])) {
                    // A contact can register multiple people, including using a member's email.
                    // Never look up or claim a participant by that contact address.
                    $guestToken = $data['guest_access_token'] ?? Str::random(64);
                    $participant = Participant::where('guest_access_token', hash('sha256', $guestToken))->first();
                    if ($participant) {
                        throw ValidationException::withMessages(['participant' => 'Formulir ini sudah digunakan. Buka bukti pendaftaran atau pilih Daftarkan Peserta Lain.']);
                    }
                    $participant = Participant::create([
                        ...array_intersect_key($data, array_flip(['name', 'phone', 'gender', 'jersey_size', 'address', 'emergency_contact', 'emergency_phone'])),
                        'email' => null,
                        'contact_email' => Str::lower(trim($data['contact_email'])),
                        'user_id' => null,
                        'membership_type' => 'none',
                        'is_active' => true,
                        'guest_access_token' => hash('sha256', $guestToken),
                    ]);
                } else {
                    $email = Str::lower(trim($data['email']));
                    $participant = Participant::where('email', $email)->first();
                    if (User::where('email', $email)->exists() || ($participant && ($participant->user_id || ! $participant->is_active || ! $participant->guest_access_token || ! hash_equals($participant->guest_access_token, hash('sha256', $data['guest_access_token'] ?? ''))))) {
                        throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar. Masuk dengan akun SH3, gunakan browser pendaftaran sebelumnya, atau hubungi panitia.']);
                    }
                    if (! $participant) {
                        $guestToken = Str::random(64);
                        $participant = Participant::create([
                            ...array_intersect_key($data, array_flip(['name', 'phone', 'gender', 'jersey_size', 'address', 'emergency_contact', 'emergency_phone'])),
                            'email' => $email,
                            'user_id' => null,
                            'membership_type' => 'none',
                            'is_active' => true,
                            'guest_access_token' => hash('sha256', $guestToken),
                        ]);
                    }
                }

                $this->events->registerParticipant($event, $participant);
                $registration = EventParticipant::where('event_id', $event->id)->where('participant_id', $participant->id)->firstOrFail();
                // Identity is assigned by the server, never from a submitted member/hash claim.
                $registration->update([
                    'hash_number' => $user ? $participant->hash_id : 'Umum',
                    'community' => $user ? 'SH3' : ($data['community'] ?? null),
                    'run_category_id' => $runCategory['id'] ?? null,
                    'run_category_name' => $runCategory['name'] ?? null,
                    'participant_city' => $data['city'] ?? null,
                    'jersey_size' => $participant->jersey_size,
                ]);
                if ($registration->amount > 0) {
                    if (! $proof) {
                        throw ValidationException::withMessages(['payment_proof' => 'Upload bukti pembayaran untuk event berbayar.']);
                    }
                    $proofPath = $proof->store('payments', 'public');
                    $payment = $this->payments->createPayment([
                        'participant_id' => $participant->id,
                        'payment_type' => 'event_registration',
                        'paymentable_type' => EventParticipant::class,
                        'paymentable_id' => $registration->id,
                        'amount' => $registration->amount,
                        'payment_method' => $data['payment_method'] ?? 'transfer',
                        'payment_proof' => $proofPath,
                        'status' => 'pending',
                    ]);
                    $registration->update(['payment_id' => $payment->id]);
                }

                $confirmedTicket = $registration->payment_status === 'confirmed' ? $registration->qr_code : null;

                return [
                    'event_participant_id' => $registration->id,
                    'event_title' => $event->title,
                    'participant_name' => $participant->name,
                    'hash_number' => $registration->hash_number,
                    'community' => $registration->community,
                    'run_category' => $registration->run_category_name,
                    'payment_status' => $registration->payment_status,
                    'amount' => $registration->amount,
                    'invoice_number' => $registration->payment?->invoice_number,
                    'ticket_code' => $confirmedTicket,
                    'qr_code' => $confirmedTicket,
                    'guest_access_token' => $guestToken,
                ];
            });
        } catch (\Throwable $exception) {
            if ($proofPath) Storage::disk('public')->delete($proofPath);
            throw $exception;
        }

        Cache::forget('api:events:list');
        Cache::forget('api:events:upcoming');

        return $result;
    }
}

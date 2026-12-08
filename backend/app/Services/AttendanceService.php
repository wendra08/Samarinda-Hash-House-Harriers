<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Sh3FinanceLedger;
use App\Repositories\AttendanceRepository;
use App\Repositories\EventParticipantRepository;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private EventParticipantRepository $eventParticipantRepository,
        private AttendanceRepository $attendanceRepository,
        private QRCodeService $qrCodeService,
        private NotificationService $notificationService,
    ) {}

    public function checkIn(Event $event, Participant $participant, array $data = [], ?int $scannedBy = null, ?string $ipAddress = null): void
    {
        DB::transaction(function () use ($event, $participant, $data, $scannedBy, $ipAddress) {
            $registration = $this->eventParticipantRepository->findByEventAndParticipant(
                $event->id, $participant->id
            );

            if (! $registration) {
                throw ValidationException::withMessages([
                    'participant' => ['Peserta tidak terdaftar di event ini.'],
                ]);
            }

            if (! in_array($registration->payment_status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'participant' => ['Pendaftaran ini ditolak/dibatalkan dan tidak dapat digunakan untuk check-in.'],
                ]);
            }

            $attendance = $this->attendanceRepository->findByEventParticipant($registration->id);

            if ($attendance && $attendance->check_in_time) {
                throw ValidationException::withMessages([
                    'participant' => ['Peserta sudah melakukan check-in.'],
                ]);
            }

            if (! $attendance) {
                try {
                    $attendance = $this->attendanceRepository->create([
                        'event_participant_id' => $registration->id,
                        'status' => 'present',
                        'check_in_method' => $data['method'] ?? 'qr_code',
                        'latitude' => $data['latitude'] ?? null,
                        'longitude' => $data['longitude'] ?? null,
                        'notes' => $data['notes'] ?? null,
                    ]);
                } catch (UniqueConstraintViolationException $e) {
                    // Concurrent check-in race: the UNIQUE(event_participant_id)
                    // guard already let another request create the row. Re-query
                    // and treat this as an idempotent success instead of a 500.
                    $attendance = $this->attendanceRepository->findByEventParticipant($registration->id);

                    if (! $attendance) {
                        throw $e;
                    }
                }
            }

            $attendance->update([
                'check_in_time' => now(),
                'status' => 'present',
            ]);

            $registration->update([
                'is_attended' => true,
                'check_in_at' => now(),
            ]);

            $this->logAttendance($registration, 'check_in', $data, $scannedBy, $ipAddress);

            $this->notificationService->notifyRoles(
                ['admin_full_access', 'admin_laman'],
                'Peserta check-in',
                $participant->name.' check-in di event '.$event->title.'.',
                'check',
                route('admin.attendance.by-event', $event->id),
            );
        });
    }

    /**
     * Attendance-invalidation lifecycle (audit findings H2 / V11 / V12).
     *
     * Marks an attendance invalid (audited: who/why/when). Idempotent:
     * re-calling on an already-invalid attendance is a clean no-op.
     *
     * @return array{attendance_invalid: bool, message: string}
     */
    public function invalidateAttendance(int $attendanceId, ?int $invalidatedBy = null, ?string $reason = null): array
    {
        $attendance = Attendance::findOrFail($attendanceId);

        if ($attendance->is_invalid) {
            return [
                'attendance_invalid' => true,
                'message' => 'Attendance sudah tidak berlaku (idempoten).',
            ];
        }

        $attendance->update([
            'is_invalid' => true,
            'invalidated_by' => $invalidatedBy,
            'invalidated_at' => now(),
            'invalidation_reason' => $reason,
        ]);

        return [
            'attendance_invalid' => true,
            'message' => 'Kehadiran dibatalkan.',
        ];
    }

    /**
     * Admin QR scan: locate the registration by its unique ticket QR or legacy
     * participant QR, validate it belongs to the scanned event, then auto-check-in.
     */
    public function scanAndCheckInAdmin(int $eventId, string $qrCode): array
    {
        $registration = $this->resolveScannable($eventId, $qrCode);

        $this->checkIn(
            $registration->event,
            $registration->participant,
            ['method' => 'qr_code'],
        );

        return [
            'participant_name' => $registration->participant->name,
            'event_title' => $registration->event->title,
            'check_in_time' => now()->format('d/m/Y H:i:s'),
            'already_checked_in' => false,
        ];
    }

    /**
     * Admin QR scan: locate the registration by its unique ticket QR or legacy
     * participant QR, validate it belongs to the scanned event, then check-out.
     * Returns the result array with participant/event info for the controller response.
     */
    public function scanAndCheckOutAdmin(int $eventId, string $qrCode): array
    {
        $registration = $this->resolveScannable($eventId, $qrCode);

        $this->checkOut(
            $registration->event,
            $registration->participant,
        );

        return [
            'participant_name' => $registration->participant->name,
            'event_title' => $registration->event->title,
            'check_out_time' => now()->format('d/m/Y H:i:s'),
        ];
    }

    /**
     * Decode QR, resolve the event participant registration, and validate it
     * belongs to the scanned event (shared by check-in/check-out admin scans).
     *
     * Rules:
     * - Ticket QR (SH3-{eventId}-...) ONLY works for its own event (Point 10).
     * - Registered members can check in with EITHER their Ticket QR or Profile QR (Point 11).
     * - Active Membership accounts on a Weekly Run pass automatically via Profile QR (Point 12).
     */
    private function resolveScannable(int $eventId, string $qrData): EventParticipant
    {
        $qrData = trim($qrData);
        $decoded = $this->qrCodeService->decode($qrData);

        // 1. Primary path: Event-scoped Ticket QR (SH3-{eventId}-...)
        $registration = $this->eventParticipantRepository->findByQrCode($qrData);

        if ($registration) {
            if ((int) $registration->event_id !== $eventId) {
                throw ValidationException::withMessages([
                    'qr_code' => ['Data peserta tidak terdaftar di event ini. QR tiket ini diterbitkan untuk event lain.'],
                ]);
            }

            return $registration;
        }

        if ($decoded && ($decoded['type'] ?? null) === 'ticket') {
            $ticketEventId = (int) ($decoded['event_id'] ?? 0);
            if ($ticketEventId !== $eventId) {
                throw ValidationException::withMessages([
                    'qr_code' => ['Data peserta tidak terdaftar di event ini. QR tiket ini diterbitkan untuk event lain.'],
                ]);
            }

            throw ValidationException::withMessages([
                'qr_code' => ['Data peserta tidak terdaftar di event ini.'],
            ]);
        }

        // 2. Profile QR ("{hashId}|{name}" or plain "{hashId}")
        if ($decoded && array_key_exists('hash_id', $decoded)) {
            $participant = $this->findParticipantByAnyCode($decoded['hash_id']);

            if ($participant) {
                $profileRegistration = $this->eventParticipantRepository->findByEventAndParticipant(
                    $eventId,
                    $participant->id,
                );

                if ($profileRegistration) {
                    return $profileRegistration;
                }

                // Point 12: Active Membership on a Weekly Run auto-enrolls & passes seamlessly via Profile QR
                /** @var Event|null $event */
                $event = Event::with('category')->find($eventId);
                if ($event && ! $event->isMajorEvent() && $participant->isMembershipActive()) {
                    $autoEnrolled = app(MemberWalletService::class)
                        ->ensureActiveMembershipWeeklyEnrollment($event, $participant);
                    if ($autoEnrolled) {
                        return $autoEnrolled;
                    }
                }

                throw ValidationException::withMessages([
                    'qr_code' => ['Data peserta tidak terdaftar di event ini.'],
                ]);
            }
        }

        throw ValidationException::withMessages([
            'qr_code' => ['Kode peserta tidak dikenal.'],
        ]);
    }

    /**
     * Inspect whether a failed scan was a Profile QR of an existing SH3 account
     * who has not yet registered for this event — eligible for 1-click Member OTS (Cash).
     */
    public function findProfileMemberForOts(int $eventId, string $qrData): ?array
    {
        $decoded = $this->qrCodeService->decode(trim($qrData));
        if (! $decoded || ($decoded['type'] ?? null) !== 'profile' || empty($decoded['hash_id'])) {
            return null;
        }

        $participant = $this->findParticipantByAnyCode($decoded['hash_id']);
        if (! $participant || $participant->isOtsNonMember()) {
            return null;
        }

        $alreadyRegistered = $this->eventParticipantRepository->findByEventAndParticipant($eventId, $participant->id);
        if ($alreadyRegistered) {
            return null;
        }

        /** @var Event|null $event */
        $event = Event::with('category')->find($eventId);
        if (! $event) {
            return null;
        }

        $effectivePrice = ($event->isMajorEvent() && $participant->isMembershipActive() && $event->member_price !== null)
            ? (int) round((float) $event->member_price)
            : (int) round((float) ($event->price ?? 0));

        return [
            'participant' => [
                'id' => $participant->id,
                'name' => $participant->name,
                'hash_id' => $participant->displayHashId(),
                'is_membership_active' => $participant->isMembershipActive(),
            ],
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'price' => $effectivePrice,
                'is_major_event' => $event->isMajorEvent(),
            ],
        ];
    }

    /**
     * Point 11: Register an existing SH3 Member account OTS (Cash) via their Profile QR
     * and immediately check them in — preserving their real Member identity & Hash ID
     * (never recorded as "Non Member").
     */
    public function registerOtsMemberAndCheckIn(int $eventId, int $participantId, ?int $actorId = null): array
    {
        return DB::transaction(function () use ($eventId, $participantId, $actorId): array {
            /** @var Event $event */
            $event = Event::with('category')->findOrFail($eventId);
            /** @var Participant $participant */
            $participant = Participant::lockForUpdate()->findOrFail($participantId);

            $effectivePrice = ($event->isMajorEvent() && $participant->isMembershipActive() && $event->member_price !== null)
                ? (int) round((float) $event->member_price)
                : (int) round((float) ($event->price ?? 0));

            $registration = EventParticipant::firstOrCreate(
                [
                    'event_id' => $event->id,
                    'participant_id' => $participant->id,
                ],
                [
                    'registration_type' => $effectivePrice > 0 ? 'paid' : 'free',
                    'amount' => $effectivePrice,
                    'payment_status' => 'confirmed',
                    'is_attended' => true,
                    'check_in_at' => now(),
                    'hash_number' => $participant->displayHashId(),
                    'community' => 'SH3',
                    'run_category_name' => $event->isMajorEvent() ? 'On The Spot' : null,
                ]
            );

            if (empty($registration->qr_code)) {
                $this->qrCodeService->generate($registration);
            }

            if ($registration->wasRecentlyCreated) {
                $participant->increment('total_events_participated');
            }

            // Record confirmed Cash payment + Finance Ledger (Tunai) + Points
            $existingPayment = Payment::where('paymentable_type', EventParticipant::class)
                ->where('paymentable_id', $registration->id)
                ->first();

            if (! $existingPayment && $effectivePrice > 0) {
                $invoiceNumber = 'INV-OTS-'.strtoupper(Str::random(8));
                $payment = Payment::create([
                    'participant_id' => $participant->id,
                    'invoice_number' => $invoiceNumber,
                    'payment_type' => 'event_registration',
                    'paymentable_type' => EventParticipant::class,
                    'paymentable_id' => $registration->id,
                    'amount' => $effectivePrice,
                    'payment_method' => 'cash',
                    'payment_proof' => null,
                    'status' => 'confirmed',
                    'confirmed_by' => $actorId ?? Auth::id(),
                    'paid_at' => now(),
                ]);

                $registration->update(['payment_id' => $payment->id]);

                $isMajorEvent = $event->isMajorEvent();
                app(FinanceService::class)->recordInflow(
                    'event_payment',
                    $effectivePrice,
                    $invoiceNumber,
                    ($isMajorEvent ? "Pemasukan OTS Member Major Event ({$event->title})" : "Pemasukan OTS Member ({$event->title})")
                        ." [Tunai] oleh {$participant->name} ({$participant->displayHashId()})",
                    $payment->id,
                    $actorId ?? Auth::id(),
                    $isMajorEvent ? Sh3FinanceLedger::SCOPE_MAJOR_EVENT : Sh3FinanceLedger::SCOPE_REGULAR,
                    $event->id,
                    'cash'
                );

                try {
                    app(RewardService::class)->awardPayment($payment);
                } catch (\Throwable) {
                    // Keep OTS check-in resilient
                }
            }

            // Check in attendance
            $attendance = Attendance::firstOrCreate(
                ['event_participant_id' => $registration->id],
                [
                    'check_in_time' => now(),
                    'status' => 'present',
                    'check_in_method' => 'qr_code',
                    'notes' => 'OTS Member Tunai: '.$participant->displayHashId(),
                ]
            );

            if (! $attendance->check_in_time) {
                $attendance->update([
                    'check_in_time' => now(),
                    'status' => 'present',
                ]);
            }

            $registration->update([
                'is_attended' => true,
                'check_in_at' => $registration->check_in_at ?? now(),
                'payment_status' => 'confirmed',
            ]);

            $this->logAttendance($registration, 'check_in', [], $actorId ?? Auth::id());
            app(ParticipantCodeService::class)->graduateIfEligible($participant);

            return [
                'participant_name' => $participant->name,
                'hash_id' => $participant->fresh()->displayHashId(),
                'event_title' => $event->title,
                'amount' => $effectivePrice,
                'payment_method' => 'cash',
                'check_in_time' => now()->format('d/m/Y H:i:s'),
                'already_checked_in' => false,
                'is_ots_member' => true,
            ];
        });
    }

    public function checkOut(Event $event, Participant $participant, ?int $scannedBy = null, ?string $ipAddress = null): void
    {
        DB::transaction(function () use ($event, $participant, $scannedBy, $ipAddress) {
            $registration = $this->eventParticipantRepository->findByEventAndParticipant(
                $event->id, $participant->id
            );

            if (! $registration) {
                throw ValidationException::withMessages([
                    'participant' => ['Peserta tidak terdaftar di event ini.'],
                ]);
            }

            if (! in_array($registration->payment_status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'participant' => ['Pendaftaran ini ditolak/dibatalkan dan tidak dapat digunakan untuk check-out.'],
                ]);
            }

            $attendance = $this->attendanceRepository->findByEventParticipant($registration->id);

            if (! $attendance || ! $attendance->check_in_time) {
                throw ValidationException::withMessages([
                    'participant' => ['Peserta belum melakukan check-in.'],
                ]);
            }

            $attendance->update(['check_out_time' => now()]);
            $registration->update(['check_out_at' => now()]);

            $this->logAttendance($registration, 'check_out', [], $scannedBy, $ipAddress);
        });
    }

    public function scanQRCode(string $qrData, ?int $eventId = null): array
    {
        $qrData = trim($qrData);

        // Primary path: the QR payload is a unique event-participant ticket code.
        $registration = $this->eventParticipantRepository->findByQrCode($qrData);

        if ($registration) {
            if ($eventId !== null && (int) $registration->event_id !== $eventId) {
                throw ValidationException::withMessages([
                    'qr_code' => ['Data peserta tidak terdaftar di event ini. QR tiket ini diterbitkan untuk event lain.'],
                ]);
            }

            // No event context: return participant-level info + registered events.
            if ($eventId === null) {
                return $this->buildScanResult(null, null, $registration->participant);
            }

            return $this->buildScanResult($registration, $eventId);
        }

        // Decode Profile QR ("{hashId}|{name}" or plain "{hashId}") or unrecognized Ticket QR
        $decoded = $this->qrCodeService->decode($qrData);

        if ($decoded && ($decoded['type'] ?? null) === 'ticket') {
            throw ValidationException::withMessages([
                'qr_code' => ['Data peserta tidak terdaftar di event ini. QR tiket ini diterbitkan untuk event lain.'],
            ]);
        }

        if ($decoded && array_key_exists('hash_id', $decoded)) {
            $participant = $this->findParticipantByAnyCode($decoded['hash_id']);

            if (! $participant) {
                throw ValidationException::withMessages([
                    'participant' => ['Kode peserta tidak dikenal.'],
                ]);
            }

            $registration = $eventId !== null
                ? $this->eventParticipantRepository->findByEventAndParticipant($eventId, $participant->id)
                : null;

            if ($eventId !== null && ! $registration) {
                /** @var Event|null $event */
                $event = Event::with('category')->find($eventId);
                if ($event && ! $event->isMajorEvent() && $participant->isMembershipActive()) {
                    $registration = app(MemberWalletService::class)
                        ->ensureActiveMembershipWeeklyEnrollment($event, $participant);
                }
            }

            if ($eventId !== null && ! $registration) {
                throw ValidationException::withMessages([
                    'participant' => ['Data peserta tidak terdaftar di event ini.'],
                ]);
            }

            return $this->buildScanResult($registration, $eventId, $participant);
        }

        throw ValidationException::withMessages([
            'qr_code' => ['QR Code tidak valid.'],
        ]);
    }

    private function buildScanResult(?EventParticipant $registration, ?int $eventId, ?Participant $participant = null): array
    {
        $participant = $participant ?? $registration?->participant;

        if (! $participant) {
            throw ValidationException::withMessages([
                'qr_code' => ['Kode peserta tidak dikenal.'],
            ]);
        }

        $status = $participant->membership_type === 'none' ? 'non_member' : 'member';

        if ($registration) {
            return [
                'hash_id' => $participant->hash_id,
                'participant_id' => $participant->id,
                'name' => $participant->name,
                'status' => $status,
                'event_id' => $eventId,
                'registration_status' => $registration->payment_status,
                'is_attended' => (bool) $registration->is_attended,
                'check_in_time' => $registration->check_in_at?->toISOString(),
            ];
        }

        return [
            'hash_id' => $participant->hash_id,
            'name' => $participant->name,
            'status' => $status,
            'registered_events' => $this->eventParticipantRepository
                ->findEventsByParticipant($participant->id)
                ->map(function ($ep) {
                    /** @var EventParticipant $ep */
                    return [
                        'event_id' => $ep->event_id,
                        'event_title' => $ep->event?->title,
                        'payment_status' => $ep->payment_status,
                        'is_attended' => (bool) $ep->is_attended,
                    ];
                })
                ->values()
                ->all(),
        ];
    }

    public function report(array $filters = []): array
    {
        return $this->attendanceRepository->reportStats($filters)->all();
    }

    public function syncDown(array $filters = []): array
    {
        // Ensure active Membership accounts are auto-enrolled in due Weekly Runs before mobile sync-down (Point 12)
        app(MemberWalletService::class)->processWeeklySundayDeductions();

        return $this->attendanceRepository->findSyncDown($filters)
            ->map(function ($attendance) {
                /** @var Attendance $attendance */
                return [
                    'event_id' => $attendance->eventParticipant?->event_id,
                    'participant_id' => $attendance->eventParticipant?->participant_id,
                    'hash_id' => $attendance->eventParticipant?->participant?->hash_id,
                    'status' => $attendance->status,
                    'check_in_time' => $attendance->check_in_time?->toISOString(),
                    'check_out_time' => $attendance->check_out_time?->toISOString(),
                    'check_in_method' => $attendance->check_in_method,
                    'latitude' => $attendance->latitude,
                    'longitude' => $attendance->longitude,
                    'notes' => $attendance->notes,
                    'updated_at' => $attendance->updated_at?->toISOString(),
                ];
            })
            ->values()
            ->all();
    }

    public function syncUp(array $records, ?int $scannedBy = null, ?string $ipAddress = null): array
    {
        $processed = 0;
        $skipped = 0;
        $details = [];

        foreach ($records as $record) {
            $registration = $this->eventParticipantRepository->findByEventAndParticipant(
                $record['event_id'],
                $record['participant_id'],
            );

            if (! $registration) {
                $skipped++;
                $details[] = [
                    'event_id' => $record['event_id'],
                    'participant_id' => $record['participant_id'],
                    'type' => $record['type'],
                    'status' => 'skipped',
                    'reason' => 'Peserta tidak terdaftar di event ini.',
                ];

                continue;
            }

            try {
                $event = $registration->event;
                $participant = $registration->participant;

                if ($record['type'] === 'check_out') {
                    $this->checkOut($event, $participant, $scannedBy, $ipAddress);
                } else {
                    $this->checkIn($event, $participant, $record, $scannedBy, $ipAddress);
                }

                $processed++;
                $details[] = [
                    'event_id' => $record['event_id'],
                    'participant_id' => $record['participant_id'],
                    'type' => $record['type'],
                    'status' => 'processed',
                    'reason' => null,
                ];
            } catch (ValidationException $e) {
                $skipped++;
                $details[] = [
                    'event_id' => $record['event_id'],
                    'participant_id' => $record['participant_id'],
                    'type' => $record['type'],
                    'status' => 'skipped',
                    'reason' => collect($e->errors())->flatten()->first(),
                ];
            }
        }

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'details' => $details,
        ];
    }

    /**
     * Sync offline attendance data — handles both regular attendance updates
     * and OTS (On The Spot) registrations with full participant/payment creation.
     */
    public function syncUpOffline(array $attendances, array $otsRegistrations): array
    {
        return DB::transaction(function () use ($attendances, $otsRegistrations) {
            $savedAttCount = 0;
            $savedOtsCount = 0;

            // ============================================================
            // 1. UPDATE DATA ATTENDANCE REGULER
            // ============================================================
            foreach ($attendances as $att) {
                $attEventId = isset($att['event_id']) ? (int) $att['event_id'] : 0;
                $rawQr = trim((string) ($att['qr_code'] ?? ''));
                $rawAttHash = trim((string) ($att['hash_id'] ?? ''));

                if ($attEventId <= 0 || ($rawAttHash === '' && $rawQr === '')) {
                    continue;
                }

                // Point 10: Reject event-scoped Ticket QR belonging to a different event
                if ($rawQr !== '') {
                    $decodedQr = $this->qrCodeService->decode($rawQr);
                    if ($decodedQr && ($decodedQr['type'] ?? null) === 'ticket' && (int) $decodedQr['event_id'] !== $attEventId) {
                        Log::warning('Sync ditolak: QR tiket milik event lain', [
                            'qr_code' => $rawQr,
                            'ticket_event_id' => $decodedQr['event_id'],
                            'target_event_id' => $attEventId,
                        ]);

                        continue;
                    }
                }

                $eventParticipant = null;
                if ($rawQr !== '') {
                    $foundByQr = $this->eventParticipantRepository->findByQrCode($rawQr);
                    if ($foundByQr) {
                        if ((int) $foundByQr->event_id !== $attEventId) {
                            Log::warning('Sync ditolak: QR tiket tidak sesuai event', [
                                'qr_code' => $rawQr,
                                'target_event_id' => $attEventId,
                            ]);

                            continue;
                        }
                        $eventParticipant = $foundByQr;
                    }
                }

                if (! $eventParticipant && $rawAttHash !== '') {
                    $decodedHash = $this->qrCodeService->decode($rawAttHash);
                    $lookupCode = ($decodedHash && ! empty($decodedHash['hash_id'])) ? $decodedHash['hash_id'] : $rawAttHash;
                    $matchedParticipant = $this->findParticipantByAnyCode($lookupCode);

                    if ($matchedParticipant) {
                        $eventParticipant = EventParticipant::where('event_id', $attEventId)
                            ->where('participant_id', $matchedParticipant->id)
                            ->first();

                        // Point 12: Auto-enroll active Membership on Weekly Run if scanned via Profile QR
                        if (! $eventParticipant && $matchedParticipant->isMembershipActive()) {
                            /** @var Event|null $attEvent */
                            $attEvent = Event::with('category')->find($attEventId);
                            if ($attEvent && ! $attEvent->isMajorEvent()) {
                                $eventParticipant = app(MemberWalletService::class)
                                    ->ensureActiveMembershipWeeklyEnrollment($attEvent, $matchedParticipant);
                            }
                        }
                    }
                }

                if (! $eventParticipant) {
                    Log::warning('Reguler tidak ditemukan', [
                        'hash_id' => $rawAttHash,
                        'qr_code' => $rawQr,
                        'event_id' => $attEventId,
                    ]);

                    continue;
                }

                $checkIn = Carbon::parse($att['check_in_time'])->format('Y-m-d H:i:s');
                $checkOut = ! empty($att['check_out_time'])
                    ? Carbon::parse($att['check_out_time'])->format('Y-m-d H:i:s')
                    : null;

                $eventParticipant->update([
                    'check_in_at' => $checkIn,
                    'check_out_at' => $checkOut,
                    'is_attended' => true,
                ]);

                $attendanceRecord = Attendance::where('event_participant_id', $eventParticipant->id)->first();

                if ($attendanceRecord) {
                    $existingCheckOut = $attendanceRecord->check_out_time;
                    if ($existingCheckOut) {
                        $attendanceRecord->update([
                            'check_in_time' => $checkIn,
                            'status' => 'present',
                        ]);
                    } else {
                        $attendanceRecord->update([
                            'check_in_time' => $checkIn,
                            'check_out_time' => $checkOut,
                            'status' => 'present',
                        ]);
                    }
                } else {
                    try {
                        Attendance::create([
                            'event_participant_id' => $eventParticipant->id,
                            'check_in_time' => $checkIn,
                            'check_out_time' => $checkOut,
                            'status' => 'present',
                            'check_in_method' => 'qr_code',
                        ]);
                    } catch (UniqueConstraintViolationException) {
                        // Concurrent sync race: another request already created
                        // the attendance row. Fall through to re-query below.
                    }
                }

                $savedAttCount++;
            }

            // ============================================================
            // 2. OTS (ON THE SPOT): PENDAFTARAN LANGSUNG DARI MOBILE
            //    - Cukup input nama (hash_id opsional)
            //    - Harga otomatis mengambil harga event
            //    - Hash ID tampil sebagai "Non Member" (tidak memakai urutan NM <nomor>)
            //    - Pembayaran tercatat di Payment & Buku Kas (Tunai / Non-Tunai)
            // ============================================================
            $actorId = Auth::id();
            /** @var ParticipantCodeService $codeService */
            $codeService = app(ParticipantCodeService::class);
            /** @var FinanceService $financeService */
            $financeService = app(FinanceService::class);

            foreach ($otsRegistrations as $ots) {
                $eventId = isset($ots['event_id']) ? (int) $ots['event_id'] : 0;
                if ($eventId <= 0) {
                    continue;
                }

                /** @var Event|null $event */
                $event = Event::with('category')->find($eventId);
                if (! $event) {
                    continue;
                }

                $rawHash = trim((string) ($ots['hash_id'] ?? $ots['qr_code'] ?? ''));
                $decodedOts = $rawHash !== '' ? $this->qrCodeService->decode($rawHash) : null;
                $resolvedCode = ($decodedOts && ! empty($decodedOts['hash_id'])) ? $decodedOts['hash_id'] : $rawHash;

                $memberName = trim((string) ($ots['member_name'] ?? $ots['name'] ?? ($decodedOts['name'] ?? '')));
                $upperHash = strtoupper($resolvedCode);
                $isWalkInNonMember = $resolvedCode === ''
                    || in_array($upperHash, [
                        Participant::OTS_AGGREGATOR_CODE,
                        'NON MEMBER',
                        'NON_MEMBER',
                        'NON-MEMBER',
                        'OTS',
                        'UMUM',
                    ], true);

                // Point 11: Jika OTS membawa QR Profil / Hash ID milik Member berakun yang sudah terdaftar,
                // gunakan akun & Hash ID asli member tersebut (BUKAN dibuatkan Non Member).
                $member = ! $isWalkInNonMember ? $this->findParticipantByAnyCode($resolvedCode) : null;

                if (! $member) {
                    $otsCode = $codeService->nextOtsCode();
                    $displayName = $memberName !== '' ? $memberName : 'Peserta OTS';

                    $member = Participant::create([
                        'user_id' => null,
                        'hash_id' => $otsCode,
                        'name' => $displayName,
                        'email' => 'ots.'.strtolower($otsCode).'@sh3.local',
                        'membership_type' => 'none',
                        'is_active' => true,
                    ]);
                }

                $participantId = $member->id;
                $eventPrice = (int) round((float) ($event->price ?? 0));
                $rawMethod = strtolower(trim((string) ($ots['payment_method'] ?? 'cash')));
                $paymentMethod = in_array($rawMethod, ['cash', 'transfer', 'qris'], true) ? $rawMethod : 'cash';

                // 1. Dapatkan atau buat EventParticipant
                $eventParticipant = EventParticipant::firstOrCreate(
                    [
                        'event_id' => $event->id,
                        'participant_id' => $participantId,
                    ],
                    [
                        'qr_code' => 'OTS-'.$member->hash_id.'-EV'.$event->id,
                        'registration_type' => $eventPrice > 0 ? 'paid' : 'free',
                        'amount' => $eventPrice,
                        'payment_status' => 'confirmed',
                        'is_attended' => true,
                        'check_in_at' => null,
                        'check_out_at' => null,
                        'hash_number' => $member->displayHashId(),
                        'community' => ! empty($ots['community']) ? trim((string) $ots['community']) : ($member->user_id ? 'SH3' : 'OTS'),
                        'run_category_name' => ! empty($ots['run_category']) ? trim((string) $ots['run_category']) : ($event->isMajorEvent() ? 'On The Spot' : null),
                    ]
                );

                if ($eventParticipant->wasRecentlyCreated) {
                    $member->increment('total_events_participated');
                    if (! $member->isOtsNonMember()) {
                        $codeService->graduateIfEligible($member);
                    }
                }

                // 2. Buat Payment & catat ke Buku Kas (idempoten per EventParticipant)
                $existingPayment = Payment::where('paymentable_type', EventParticipant::class)
                    ->where('paymentable_id', $eventParticipant->id)
                    ->first();

                if (! $existingPayment && $eventPrice > 0) {
                    $invoiceNumber = 'INV-OTS-'.strtoupper(Str::random(8));
                    $payment = Payment::create([
                        'participant_id' => $participantId,
                        'invoice_number' => $invoiceNumber,
                        'payment_type' => 'event_registration',
                        'paymentable_type' => EventParticipant::class,
                        'paymentable_id' => $eventParticipant->id,
                        'amount' => $eventPrice,
                        'payment_method' => $paymentMethod,
                        'payment_proof' => null,
                        'status' => 'confirmed',
                        'confirmed_by' => $actorId,
                        'paid_at' => now(),
                    ]);

                    $eventParticipant->update(['payment_id' => $payment->id]);

                    $isMajorEvent = $event->isMajorEvent();
                    $methodLabel = $paymentMethod === 'cash' ? 'Tunai' : strtoupper($paymentMethod);
                    $financeService->recordInflow(
                        'event_payment',
                        $eventPrice,
                        $invoiceNumber,
                        ($isMajorEvent ? "Pemasukan OTS Major Event ({$event->title})" : "Pemasukan OTS ({$event->title})")
                            ." [{$methodLabel}] oleh {$member->name}",
                        $payment->id,
                        $actorId,
                        $isMajorEvent ? Sh3FinanceLedger::SCOPE_MAJOR_EVENT : Sh3FinanceLedger::SCOPE_REGULAR,
                        $event->id,
                        $paymentMethod
                    );
                }

                // 3. Buat atau update Attendance
                $checkInOts = ! empty($ots['check_in_time'])
                    ? Carbon::parse($ots['check_in_time'])->format('Y-m-d H:i:s')
                    : now()->format('Y-m-d H:i:s');
                $checkOutOts = ! empty($ots['check_out_time'])
                    ? Carbon::parse($ots['check_out_time'])->format('Y-m-d H:i:s')
                    : null;

                $attendance = Attendance::where('event_participant_id', $eventParticipant->id)->first();

                if ($attendance) {
                    $attendance->update([
                        'check_in_time' => $attendance->check_in_time ?? $checkInOts,
                        'check_out_time' => $checkOutOts ?? $attendance->check_out_time,
                        'status' => 'present',
                    ]);
                } else {
                    Attendance::create([
                        'event_participant_id' => $eventParticipant->id,
                        'check_in_time' => $checkInOts,
                        'check_out_time' => $checkOutOts,
                        'status' => 'present',
                        'check_in_method' => 'manual',
                        'notes' => 'OTS '.($paymentMethod === 'cash' ? 'Tunai' : 'Non-Tunai').': '.$member->name,
                    ]);
                }

                // 4. Update check_in_at / check_out_at di EventParticipant
                $eventParticipant->update([
                    'check_in_at' => $checkInOts,
                    'check_out_at' => $checkOutOts,
                ]);

                $savedOtsCount++;
            }

            return [
                'att_count' => $savedAttCount,
                'ots_count' => $savedOtsCount,
            ];
        });
    }

    /**
     * Legacy codes may carry either the Permanent Member Hash ID or the NM
     * non-member code (pre-migration identity), so match both columns.
     */
    private function findParticipantByAnyCode(string $code): ?Participant
    {
        $trimmed = trim($code);
        $candidates = [$trimmed];

        if (preg_match('/^(?:NM\s*)?(\d+)$/i', $trimmed, $matches)) {
            $digits = $matches[1];
            $candidates[] = $digits;
            $candidates[] = 'NM '.$digits;
            $candidates[] = 'NM'.$digits;
        }

        $candidates = array_values(array_unique($candidates));

        return Participant::whereIn('hash_id', $candidates)
            ->orWhereIn('non_member_code', $candidates)
            ->first();
    }

    private function logAttendance(EventParticipant $registration, string $type, array $data = [], ?int $scannedBy = null, ?string $ipAddress = null): void
    {
        AttendanceLog::updateOrCreate(
            [
                'event_id' => $registration->event_id,
                'participant_id' => $registration->participant_id,
                'type' => $type,
            ],
            [
                'scan_time' => now(),
                'scanned_by' => $scannedBy,
                'qr_code' => $data['qr_code'] ?? $registration->qr_code,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'ip_address' => $ipAddress,
            ],
        );
    }
}
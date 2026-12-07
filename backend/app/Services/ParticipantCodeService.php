<?php

namespace App\Services;

use App\Models\Participant;
use Database\Seeders\Sh3ParticipantImportSeeder;
use Illuminate\Support\Facades\DB;
use OverflowException;

class ParticipantCodeService
{
    public const MIN_EVENTS_FOR_GRADUATION = 2;

    public function next(string $prefix): string
    {
        return DB::transaction(function () use ($prefix): string {
            $row = DB::table('participant_code_sequences')
                ->where('prefix', $prefix)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                DB::table('participant_code_sequences')->insert(['prefix' => $prefix, 'last_value' => 0]);
                $row = DB::table('participant_code_sequences')
                    ->where('prefix', $prefix)
                    ->lockForUpdate()
                    ->first();
            }

            $next = (int) $row->last_value;
            $code = '';

            do {
                $next++;

                if ($next > 999999) {
                    throw new OverflowException("Participant code sequence exhausted for prefix '{$prefix}': max 999999.");
                }

                $code = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            } while ($this->codeInUse($code));

            DB::table('participant_code_sequences')
                ->where('prefix', $prefix)
                ->update(['last_value' => $next]);

            return $code;
        });
    }

    /**
     * Allocate the next sequential Hash ID for a newly created account/participant.
     * Continues strictly after the highest numeric hash_id in Sh3ParticipantImportSeeder
     * and the participants table, prefixed with "NM " (e.g. "NM 4300").
     */
    public function nextNewAccountHashId(bool $useSeederFloor = true): string
    {
        return DB::transaction(function () use ($useSeederFloor): string {
            $row = DB::table('participant_code_sequences')
                ->where('prefix', '')
                ->lockForUpdate()
                ->first();

            if (! $row) {
                DB::table('participant_code_sequences')->insert(['prefix' => '', 'last_value' => 0]);
                $row = DB::table('participant_code_sequences')
                    ->where('prefix', '')
                    ->lockForUpdate()
                    ->first();
            }

            $floor = max(
                (int) $row->last_value,
                $this->maxDatabaseHashNumber(),
                $useSeederFloor ? Sh3ParticipantImportSeeder::maxSeededHashNumber() : 0
            );

            $next = $floor;

            do {
                $next++;

                if ($next > 999999) {
                    throw new OverflowException('Participant Hash ID sequence exhausted: max 999999.');
                }

                $padded = str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            } while ($this->numberInUse($padded));

            DB::table('participant_code_sequences')
                ->where('prefix', '')
                ->update(['last_value' => $next]);

            return 'NM '.$padded;
        });
    }

    /**
     * Allocate an internal code for unauthenticated Major Event guests
     * so guest entries never consume official SH3 Hash ID numbers.
     */
    public function nextGuestCode(): string
    {
        return DB::transaction(function (): string {
            $row = DB::table('participant_code_sequences')
                ->where('prefix', 'G')
                ->lockForUpdate()
                ->first();

            if (! $row) {
                DB::table('participant_code_sequences')->insert(['prefix' => 'G', 'last_value' => 0]);
                $row = DB::table('participant_code_sequences')
                    ->where('prefix', 'G')
                    ->lockForUpdate()
                    ->first();
            }

            $next = (int) $row->last_value;

            do {
                $next++;
                $code = 'GUEST-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            } while ($this->codeInUse($code));

            DB::table('participant_code_sequences')
                ->where('prefix', 'G')
                ->update(['last_value' => $next]);

            return $code;
        });
    }

    /**
     * Allocate an internal unique code for On-The-Spot (OTS) walk-in non-members
     * so OTS entries never consume sequential SH3/NM Hash ID numbers, while
     * displaying as "Non Member" in both Admin and User interfaces.
     */
    public function nextOtsCode(): string
    {
        return DB::transaction(function (): string {
            $row = DB::table('participant_code_sequences')
                ->where('prefix', 'O')
                ->lockForUpdate()
                ->first();

            if (! $row) {
                DB::table('participant_code_sequences')->insert(['prefix' => 'O', 'last_value' => 0]);
                $row = DB::table('participant_code_sequences')
                    ->where('prefix', 'O')
                    ->lockForUpdate()
                    ->first();
            }

            $next = (int) $row->last_value;

            do {
                $next++;
                $code = 'OTS-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            } while ($this->codeInUse($code));

            DB::table('participant_code_sequences')
                ->where('prefix', 'O')
                ->update(['last_value' => $next]);

            return $code;
        });
    }

    /**
     * Ensure the primary sequence floor is at least the given value (or max DB hash).
     */
    public function syncSequenceFloor(?int $minimum = null): int
    {
        return DB::transaction(function () use ($minimum): int {
            $row = DB::table('participant_code_sequences')
                ->where('prefix', '')
                ->lockForUpdate()
                ->first();

            if (! $row) {
                DB::table('participant_code_sequences')->insert(['prefix' => '', 'last_value' => 0]);
                $row = DB::table('participant_code_sequences')
                    ->where('prefix', '')
                    ->lockForUpdate()
                    ->first();
            }

            $target = max(
                (int) $row->last_value,
                $this->maxDatabaseHashNumber(),
                $minimum ?? Sh3ParticipantImportSeeder::maxSeededHashNumber()
            );

            if ($target > (int) $row->last_value) {
                DB::table('participant_code_sequences')
                    ->where('prefix', '')
                    ->update(['last_value' => $target]);
            }

            return $target;
        });
    }

    /**
     * Automatically remove the "NM " prefix from a participant's hash_id once they
     * have participated in at least MIN_EVENTS_FOR_GRADUATION (2) distinct confirmed events.
     */
    public function graduateIfEligible(Participant $participant): bool
    {
        return DB::transaction(function () use ($participant): bool {
            $p = Participant::lockForUpdate()->find($participant->id);
            if (! $p) {
                return false;
            }

            $confirmedEventsCount = (int) DB::table('event_participants')
                ->where('participant_id', $p->id)
                ->where('payment_status', 'confirmed')
                ->distinct('event_id')
                ->count('event_id');

            if ((int) $p->total_events_participated !== $confirmedEventsCount) {
                $p->total_events_participated = $confirmedEventsCount;
                $p->saveQuietly();
            }

            $currentHash = trim((string) $p->hash_id);
            if ($currentHash === '' || strcasecmp($currentHash, Participant::OTS_AGGREGATOR_CODE) === 0) {
                return false;
            }

            if ($confirmedEventsCount < self::MIN_EVENTS_FOR_GRADUATION) {
                return false;
            }

            if (! preg_match('/^NM\s*(\d+)$/i', $currentHash, $matches)) {
                return false;
            }

            $graduatedHash = $matches[1];

            $collision = DB::table('participants')
                ->where('id', '!=', $p->id)
                ->where('hash_id', $graduatedHash)
                ->exists();

            if ($collision) {
                return false;
            }

            $oldHash = $p->hash_id;
            $p->hash_id = $graduatedHash;
            $p->saveQuietly();

            DB::table('event_participants')
                ->where('participant_id', $p->id)
                ->where('hash_number', $oldHash)
                ->update(['hash_number' => $graduatedHash]);

            return true;
        });
    }

    /**
     * Highest numeric hash_id currently present in participants table (ignoring NM0000 and GUEST codes).
     */
    public function maxDatabaseHashNumber(): int
    {
        $max = 0;
        $codes = DB::table('participants')->pluck('hash_id');

        foreach ($codes as $code) {
            $code = trim((string) $code);
            if ($code === '' || strcasecmp($code, Participant::OTS_AGGREGATOR_CODE) === 0) {
                continue;
            }

            if (preg_match('/^(?:NM\s*)?(\d+)$/i', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        return $max;
    }

    /**
     * Normalize a hash_id code for flexible matching (e.g. "nm 4300", "NM4300", "4300").
     */
    public static function normalizeCode(string $code): string
    {
        $clean = strtoupper(trim($code));
        $clean = preg_replace('/\s+/', '', $clean);

        return (string) $clean;
    }

    /**
     * Check whether a numeric hash value (with or without NM prefix) is already in use.
     */
    private function numberInUse(string $paddedNumber): bool
    {
        return DB::table('participants')
            ->whereIn('hash_id', [$paddedNumber, 'NM '.$paddedNumber, 'NM'.$paddedNumber])
            ->orWhereIn('non_member_code', [$paddedNumber, 'NM '.$paddedNumber, 'NM'.$paddedNumber])
            ->exists();
    }

    /**
     * Codes imported from legacy systems bypass the sequence, so every fresh
     * allocation skips values already present in either identity column.
     */
    private function codeInUse(string $code): bool
    {
        return DB::table('participants')
            ->where('hash_id', $code)
            ->orWhere('non_member_code', $code)
            ->exists();
    }
}

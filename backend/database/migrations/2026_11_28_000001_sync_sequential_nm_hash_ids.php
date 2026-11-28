<?php

use App\Models\Participant;
use App\Services\ParticipantCodeService;
use Database\Seeders\Sh3ParticipantImportSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $seededHashes = collect((new Sh3ParticipantImportSeeder())->sourceData())
            ->pluck('hash_id')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->all();

        $maxSeeded = Sh3ParticipantImportSeeder::maxSeededHashNumber();

        /** @var ParticipantCodeService $codeService */
        $codeService = app(ParticipantCodeService::class);
        $codeService->syncSequenceFloor($maxSeeded);

        // Migrate any existing post-seeder account participants that received legacy small numbers (e.g. 0001)
        $legacyPostSeeder = Participant::query()
            ->whereNotNull('user_id')
            ->where('hash_id', '!=', Participant::OTS_AGGREGATOR_CODE)
            ->orderBy('id')
            ->get()
            ->filter(function (Participant $p) use ($seededHashes, $maxSeeded) {
                $raw = trim((string) $p->hash_id);
                if (in_array($raw, $seededHashes, true)) {
                    return false;
                }

                if (preg_match('/^(?:NM\s*)?(\d+)$/i', $raw, $m)) {
                    return (int) $m[1] <= $maxSeeded;
                }

                return false;
            });

        foreach ($legacyPostSeeder as $participant) {
            $oldHash = $participant->hash_id;
            $newNmHash = $codeService->nextNewAccountHashId();

            DB::transaction(function () use ($participant, $oldHash, $newNmHash, $codeService) {
                $participant->hash_id = $newNmHash;
                $participant->saveQuietly();

                DB::table('event_participants')
                    ->where('participant_id', $participant->id)
                    ->where('hash_number', $oldHash)
                    ->update(['hash_number' => $newNmHash]);

                // Immediately graduate to plain numeric hash if already >= 2 confirmed events
                $codeService->graduateIfEligible($participant);
            });
        }
    }

    public function down(): void
    {
        // Non-destructive data sync migration; no automatic rollback.
    }
};

<?php

namespace App\Http\Controllers\API;

use App\Helpers\ImageHelper;
use App\Http\Controllers\Controller;
use App\Models\PointTransaction;
use App\Services\RewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RewardController extends Controller
{
    public function show(RewardService $rewards)
    {
        abort_unless(auth()->user()->role === 'participant', 403);
        $p = auth()->user()->participants()->firstOrFail();

        return response()->json([
            'data' => $rewards->summary($p),
            'history' => PointTransaction::where('participant_id', $p->id)
                ->latest('id')
                ->paginate(15, ['id', 'type', 'amount', 'reward_category', 'note', 'created_at']),
        ]);
    }

    public function rankings(Request $request, RewardService $rewards)
    {
        $category = $request->validate(['category' => 'sometimes|in:member,sponsor'])['category'] ?? 'member';

        if ($category === 'member') {
            $paginator = $rewards->memberRanking()->paginate(25);
            $tiers = collect($rewards->settings()->tiers)->sortBy('minimum');

            $paginator->getCollection()->transform(function ($item) use ($tiers) {
                $tier = $tiers->filter(fn ($t) => ($item->tier_points ?? $item->points) >= $t['minimum'])->last();
                $item->tier = $tier['name'] ?? 'Bronze';
                return $item;
            });

            return response()->json($paginator);
        }

        // Sponsor category
        $paginator = $rewards->sponsorRanking()->paginate(25);

        $paginator->getCollection()->transform(function ($item) {
            $rawName = trim((string) $item->name);

            // Cek apakah sponsor ini adalah user / member
            // 1. Cek apakah ada kontribusi yang terhubung ke participant_id untuk sponsor ini
            $hasParticipant = DB::table('sponsor_contributions')
                ->where('sponsor_id', $item->id)
                ->whereNotNull('participant_id')
                ->whereNull('voided_at')
                ->exists();

            // 2. Cek apakah nama sponsor cocok dengan nama participant atau user
            $matchesParticipant = DB::table('participants')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($rawName)])
                ->exists();

            $matchesUser = DB::table('users')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($rawName)])
                ->exists();

            // 3. Cek apakah nama sponsor berformat korporasi (PT, CV, Bank, dsb)
            $isCorporate = (bool) preg_match('/\b(pt|cv|ud|fa|tbk|corp|inc|ltd|bank|yayasan|koperasi|club|komunitas)\b/i', $rawName);

            $isUser = ($hasParticipant || $matchesParticipant || $matchesUser) && !$isCorporate;

            if ($isUser) {
                $item->is_user = true;
                $item->original_name_masked = true;
                $item->name = $this->maskToInitials($rawName);
            } else {
                $item->is_user = false;
                $item->original_name_masked = false;
            }

            // Generate full accessible URL for logo
            $item->logo_url = $item->logo ? ImageHelper::getUrl($item->logo) : null;

            return $item;
        });

        return response()->json($paginator);
    }

    private function maskToInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name));
        $initials = [];

        foreach ($words as $word) {
            $clean = preg_replace('/[^\p{L}\p{N}]/u', '', $word);
            if ($clean === '') continue;
            $char = mb_substr($clean, 0, 1);
            $initials[] = mb_strtoupper($char) . '.';
        }

        return !empty($initials) ? implode(' ', $initials) : $name;
    }
}

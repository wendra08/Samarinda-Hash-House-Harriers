<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\PointTransaction;
use App\Services\RewardService;
use Illuminate\Http\Request;

class RewardController extends Controller
{
    public function show(RewardService $rewards)
    {
        abort_unless(auth()->user()->role === 'participant', 403);
        $p = auth()->user()->participants()->firstOrFail();

        return response()->json(['data' => $rewards->summary($p),
            'history' => PointTransaction::where('participant_id', $p->id)->latest('id')->paginate(15, ['id', 'type', 'amount', 'reward_category', 'note', 'created_at'])]);
    }

    public function rankings(Request $request, RewardService $rewards)
    {
        $category = $request->validate(['category' => 'sometimes|in:member,sponsor'])['category'] ?? 'member';
        $query = $category === 'member' ? $rewards->memberRanking() : $rewards->sponsorRanking();

        return response()->json($query->paginate(25));
    }
}

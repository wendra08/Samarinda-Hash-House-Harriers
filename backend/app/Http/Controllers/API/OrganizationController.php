<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizationMemberResource;
use App\Repositories\OrganizationMemberRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OrganizationController extends Controller
{
    public function __construct(
        private OrganizationMemberRepository $organizationMemberRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 100);
        $members = $this->organizationMemberRepository->search([
            'search' => $request->query('search'),
            'year' => $request->query('year'),
            'level' => $request->query('level'),
        ], $perPage);

        return OrganizationMemberResource::collection($members)->response();
    }

    public function show(string $id): JsonResponse
    {
        $member = $this->organizationMemberRepository->findByIdWithHolder((int) $id);

        return response()->json(['data' => new OrganizationMemberResource($member)]);
    }

    public function stats(): JsonResponse
    {
        return response()->json(['data' => $this->organizationMemberRepository->stats()]);
    }

    public function tree(\Illuminate\Http\Request $request): JsonResponse
    {
        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $cacheKey = $year ? "api:org:tree:{$year}" : 'api:org:tree';
        $data = Cache::remember($cacheKey, 3600, fn () => $this->organizationMemberRepository->tree($year));

        return response()->json([
            'data' => [
                'tree' => $data,
            ],
        ]);
    }

    public function years(): JsonResponse
    {
        $data = Cache::remember('api:org:years', 3600, fn () => $this->organizationMemberRepository->years());

        return response()->json(['data' => $data]);
    }
}

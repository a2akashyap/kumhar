<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'group' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Member::listed()->with('area');

        if (! empty($filters['q'])) {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('profession', 'like', $like)
                    ->orWhereHas('area', fn ($a) => $a->where('name', 'like', $like));
            });
        }
        if (! empty($filters['area'])) {
            $query->whereHas('area', fn ($a) => $a->where('name', $filters['area']));
        }
        if (! empty($filters['group']) && $filters['group'] !== 'All') {
            $query->where('profession_group', $filters['group']);
        }

        // Chip counts cover the whole directory, not the current search.
        $groups = Member::listed()->whereNotNull('profession_group')
            ->selectRaw('profession_group as name, count(*) as total')
            ->groupBy('profession_group')->orderBy('name')->pluck('total', 'name');

        return response()->json([
            'data' => MemberResource::collection($query->orderBy('id')->get()),
            'meta' => ['total' => Member::listed()->count(), 'groups' => $groups],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessResource;
use App\Models\Business;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Business::query();

        if (! empty($filters['q'])) {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)->orWhere('owner', 'like', $like)
                    ->orWhere('description', 'like', $like)->orWhere('address', 'like', $like)
                    ->orWhere('category', 'like', $like);
            });
        }
        if (! empty($filters['category']) && $filters['category'] !== 'All') {
            $query->where('category', $filters['category']);
        }

        $categories = Business::selectRaw('category as name, count(*) as total')
            ->groupBy('category')->orderBy('name')->pluck('total', 'name');

        return response()->json([
            'data' => BusinessResource::collection($query->orderBy('id')->get()),
            'meta' => ['total' => Business::count(), 'categories' => $categories],
        ]);
    }
}

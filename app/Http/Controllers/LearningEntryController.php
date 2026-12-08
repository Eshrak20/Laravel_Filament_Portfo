<?php

namespace App\Http\Controllers;

use App\Models\LearningEntry;
use App\Support\ApiListFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LearningEntryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['sometimes', Rule::in(array_keys(LearningEntry::TYPES))],
            'is_featured' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $entries = ApiListFilters::apply(
            LearningEntry::query(),
            $request,
            ['created_at', 'updated_at'],
            ['title', 'slug', 'provider', 'short_description', 'description'],
        )
            ->when(isset($filters['type']), fn ($query) => $query->where('type', $filters['type']))
            ->when(isset($filters['is_featured']), fn ($query) => $query->where('is_featured', $request->boolean('is_featured')))
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'success' => true,
            'message' => 'Courses and certifications fetched successfully',
            'data' => $entries->items(),
            'meta' => [
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Entry fetched successfully',
            'data' => LearningEntry::where('slug', $slug)->firstOrFail(),
        ]);
    }
}

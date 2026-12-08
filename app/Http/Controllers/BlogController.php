<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Support\ApiListFilters;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->integer('per_page', 20);
        $status = $request->input('status');
        $categoryId = $request->input('category_id');
        $sort = $request->input('sort', 'latest');

        $blogs = ApiListFilters::apply(
            Blog::query(),
            $request,
            ['published_at', 'created_at', 'updated_at'],
            ['title', 'title_bng', 'slug', 'summary', 'summary_bng', 'content', 'content_bng'],
        )
                // Status filter
                ->when($status, function ($query) use ($status) {
                    $query->where('status', $status);

                    if ($status === 'published') {
                        $query->whereNotNull('published_at');
                    }
                })

                // Category filter
                ->when($categoryId, function ($query) use ($categoryId) {
                    $query->where('category_id', $categoryId);
                })

                ->with([
                        'category:id,name',
                        'staff' => function ($query) {
                            $query->with('user');
                        },
                ])

                // Always keep published blogs before drafts
                ->orderByRaw("
                CASE
                    WHEN status = 'published' THEN 0
                    ELSE 1
                END
            ")

                // Sorting
                ->when($sort === 'latest', function ($query) {
                    $query
                            ->orderByDesc('published_at')
                            ->orderByDesc('sort_order');
                })

                ->when($sort === 'oldest', function ($query) {
                    $query
                            ->orderBy('published_at')
                            ->orderByDesc('sort_order');
                })

                ->when($sort === 'featured', function ($query) {
                    $query
                            ->orderByDesc('is_featured')
                            ->orderByDesc('sort_order')
                            ->orderByDesc('published_at');
                })

                ->when($sort === 'not_featured', function ($query) {
                    $query
                            ->orderBy('is_featured')
                            ->orderByDesc('sort_order')
                            ->orderByDesc('published_at');
                })

                ->paginate($perPage);

        return response()->json([
                'success' => true,
                'data' => $blogs->items(),
                'meta' => [
                        'current_page' => $blogs->currentPage(),
                        'last_page' => $blogs->lastPage(),
                        'per_page' => $blogs->perPage(),
                        'total' => $blogs->total(),
                ],
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $status = $request->input('status');

        $blog = Blog::query()
                ->where('slug', $slug)

                ->when($status, function ($query) use ($status) {
                    $query->where('status', $status);

                    if ($status === 'published') {
                        $query->whereNotNull('published_at');
                    }
                })

                ->with([
                        'category:id,name',
                        'staff' => function ($query) {
                            $query->with('user');
                        },
                ])

                ->firstOrFail();

        return response()->json([
                'success' => true,
                'data' => $blog,
        ]);
    }
}
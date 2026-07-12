<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    // Get blogs with filters
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $status = $request->input('status', 'published'); // published by default

        $blogs = Blog::query()
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);

                // Only require published_at for published blogs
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
            ->orderByDesc('published_at') // Sort by publish date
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

    // Get single blog by slug
    public function show(string $slug)
    {
        $status = request()->input('status', 'published');

        $blog = Blog::where('slug', $slug)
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
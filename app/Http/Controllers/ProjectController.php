<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);

        $projects = Project::query()

            // Status
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })

            // Featured
            ->when($request->filled('is_featured'), function ($query) use ($request) {
                $query->where('is_featured', filter_var($request->is_featured, FILTER_VALIDATE_BOOLEAN));
            })

            // Start Date
            ->when($request->filled('start_date'), function ($query) use ($request) {
                $query->whereDate('start_date', $request->start_date);
            })

            // Handover Date
            ->when($request->filled('handover_date'), function ($query) use ($request) {
                $query->whereDate('handover_date', $request->handover_date);
            })

            // Updated Date
            ->when($request->filled('updated_at'), function ($query) use ($request) {
                $query->whereDate('updated_at', $request->updated_at);
            })

            ->latest('updated_at')
            ->paginate($perPage);

        $projects->getCollection()->transform(function ($p) {
            return [
                'id' => $p->id,

                // Core
                'project_name'     => $p->project_name,
                'slug'             => $p->slug,
                'project_type'     => $p->project_type,
                'project_category' => $p->project_category,
                'status'           => $p->status,
                'is_featured'      => $p->is_featured,

                // Descriptions
                'short_description' => $p->short_description,
                'description'       => $p->description,

                // Tech Stack
                'frontend_tech' => $p->frontend_tech,
                'backend_tech'  => $p->backend_tech,
                'database_tech' => $p->database_tech,
                'tools'         => $p->tools,

                // Client
                'client_name'    => $p->client_name,
                'client_company' => $p->client_company,
                'client_review'  => $p->client_review,
                'client_rating'  => $p->client_rating,

                // Media
                'banner'    => $p->banner,
                'thumbnail' => $p->thumbnail,
                'gallery_images' => collect($p->gallery_images ?? [])
                    ->map(fn ($img) => $this->storageUrl($img))
                    ->values(),

                'project_video' => $p->project_video,
                'live_url'      => $p->live_url,
                'github_url'    => $p->github_url,

                // Timeline
                'start_date'    => $p->start_date,
                'handover_date' => $p->handover_date,

                // SEO
                'seo_title'       => $p->seo_title,
                'seo_description' => $p->seo_description,

                // Timestamps
                'created_at' => $p->created_at,
                'updated_at' => $p->updated_at,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Projects fetched successfully',
            'data' => $projects->items(),
            'meta' => [
                'current_page' => $projects->currentPage(),
                'last_page'    => $projects->lastPage(),
                'per_page'     => $projects->perPage(),
                'total'        => $projects->total(),
            ],
        ]);
    }

    public function getProjectById(Request $request, string $slug)
    {
        $project = Project::query()
            ->where('slug', $slug)

            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))

            ->when($request->filled('is_featured'), function ($q) use ($request) {
                $q->where('is_featured', filter_var($request->is_featured, FILTER_VALIDATE_BOOLEAN));
            })

            ->when($request->filled('start_date'), fn($q) => $q->whereDate('start_date', $request->start_date))

            ->when($request->filled('handover_date'), fn($q) => $q->whereDate('handover_date', $request->handover_date))

            ->when($request->filled('updated_at'), fn($q) => $q->whereDate('updated_at', $request->updated_at))

            ->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Project fetched successfully',
            'data' => [
                'id' => $project->id,

                'project_name'     => $project->project_name,
                'slug'             => $project->slug,
                'project_type'     => $project->project_type,
                'project_category' => $project->project_category,
                'status'           => $project->status,
                'is_featured'      => $project->is_featured,

                'short_description' => $project->short_description,
                'description'       => $project->description,

                'frontend_tech' => $project->frontend_tech,
                'backend_tech'  => $project->backend_tech,
                'database_tech' => $project->database_tech,
                'tools'         => $project->tools,

                'client_name'    => $project->client_name,
                'client_company' => $project->client_company,
                'client_review'  => $project->client_review,
                'client_rating'  => $project->client_rating,

                'banner'    => $project->banner,
                'thumbnail' => $project->thumbnail,
                'gallery_images' => collect($project->gallery_images ?? [])
                    ->map(fn ($img) => $this->storageUrl($img))
                    ->values(),

                'project_video' => $project->project_video,
                'live_url'      => $project->live_url,
                'github_url'    => $project->github_url,

                'start_date'    => $project->start_date,
                'handover_date' => $project->handover_date,

                'seo_title'       => $project->seo_title,
                'seo_description' => $project->seo_description,

                'created_at' => $project->created_at,
                'updated_at' => $project->updated_at,
            ],
        ]);
    }

    private function storageUrl($path)
    {
        return $path ? asset('storage/' . $path) : null;
    }
}
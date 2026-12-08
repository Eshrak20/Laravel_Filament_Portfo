<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\ApiListFilters;
use App\Support\CloudinaryImages;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(
            (int)$request->input('per_page', 20),
            100
        );

        $query = ApiListFilters::apply(
            Project::query()->where('is_published', true),
            $request,
            ['start_date', 'handover_date', 'created_at', 'updated_at'],
            ['project_name', 'slug', 'short_description', 'description'],
        )
            ->when($request->filled('project_type'), function ($query) use ($request) {
                $query->where('project_type', $request->project_type);
            })
            ->when($request->filled('project_category'), function ($query) use ($request) {
                $query->where('project_category', $request->project_category);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('is_featured'), function ($query) use ($request) {
                $query->where(
                    'is_featured',
                    filter_var($request->is_featured, FILTER_VALIDATE_BOOLEAN)
                );
            });

        /*
         * Sorting
         */
        switch ($request->input('sort', 'latest')) {

            case 'oldest':
                $query
                    ->orderBy('updated_at', 'asc')
                    ->orderBy('id', 'asc');
                break;

            case 'featured':
                $query
                    ->orderByDesc('is_featured')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id');
                break;

            case 'not_featured':
                $query
                    ->orderBy('is_featured', 'asc')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id');
                break;

            case 'latest':
            default:
                /*
                 * Featured first,
                 * then latest updated.
                 */
                $query
                    ->orderByDesc('is_featured')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id');
                break;
        }

        $projects = $query->paginate($perPage);

        $projects->getCollection()->transform(function ($project) {
            return $this->formatProject($project);
        });

        return response()->json([
            'success' => true,
            'message' => 'Projects fetched successfully',
            'data' => $projects->items(),
            'meta' => [
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'per_page' => $projects->perPage(),
                'total' => $projects->total(),
            ],
        ]);
    }

    public function getProjectById(Request $request, string $slug)
    {
        $project = Project::query()
            ->where('is_published', true)
            ->where('slug', $slug)

            // Status
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->status);
            })

            // Featured
            ->when($request->filled('is_featured'), function ($q) use ($request) {
                $q->where(
                    'is_featured',
                    filter_var($request->is_featured, FILTER_VALIDATE_BOOLEAN)
                );
            })

            // Start Date
            ->when($request->filled('start_date'), function ($q) use ($request) {
                $q->whereDate('start_date', $request->start_date);
            })

            // Handover Date
            ->when($request->filled('handover_date'), function ($q) use ($request) {
                $q->whereDate('handover_date', $request->handover_date);
            })

            // Updated Date
            ->when($request->filled('updated_at'), function ($q) use ($request) {
                $q->whereDate('updated_at', $request->updated_at);
            })
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Project fetched successfully',
            'data' => $this->formatProject($project),
        ]);
    }

    /**
     * Format project response.
     */
    private function formatProject(Project $project): array
    {
        return [
            'id' => $project->id,

            'project_name' => $project->project_name,
            'slug' => $project->slug,

            'project_type' => $project->project_type,
            'project_category' => $project->project_category,

            'sort_order' => $project->sort_order,
            'is_featured' => $project->is_featured,

            'status' => $project->status,

            'short_description' => $project->short_description,
            'description' => $project->description,

            'frontend_tech' => $project->frontend_tech,
            'backend_tech' => $project->backend_tech,
            'database_tech' => $project->database_tech,
            'tools' => $project->tools,

            'client_name' => $project->client_name,
            'client_company' => $project->client_company,
            'client_review' => $project->client_review,
            'client_rating' => $project->client_rating,

            'banner' => $project->banner,
            'thumbnail' => $project->thumbnail,

            'gallery_images' => collect(
                $project->gallery_images ?? []
            )
                ->map(CloudinaryImages::url(...))
                ->values(),

            'project_video' => $project->project_video,
            'live_url' => $project->live_url,
            'github_url' => $project->github_url,

            'start_date' => $project->start_date,
            'handover_date' => $project->handover_date,

            'seo_title' => $project->seo_title,
            'seo_description' => $project->seo_description,

            'created_at' => $project->created_at,
            'updated_at' => $project->updated_at,
        ];
    }
}

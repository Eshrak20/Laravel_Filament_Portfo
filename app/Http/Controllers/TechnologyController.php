<?php

namespace App\Http\Controllers;

use App\Http\Requests\TechnologyRequest;
use App\Http\Resources\TechnologyCategoryResource;
use App\Http\Resources\TechnologyResource;
use App\Models\Technology;
use App\Models\TechnologyCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TechnologyController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['category' => ['sometimes', 'string', 'max:255'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $categories = TechnologyCategory::query()->active()->orderBy('sort_order')->orderBy('id')->get();
        $technologies = Technology::query()->active()->whereHas('category', function ($q) use ($filters): void {
            $q->active()->when(isset($filters['category']), fn ($q) => $q->where(fn ($q) => $q->where('slug', $filters['category'])->orWhere('name', $filters['category'])));
        })->with(['category' => fn ($q) => $q->active()])->orderBy('sort_order')->orderBy('id')->paginate($filters['per_page'] ?? 20);

        return response()->json(['data' => TechnologyResource::collection($technologies->items()), 'categories' => TechnologyCategoryResource::collection($categories), 'links' => ['first' => $technologies->url(1), 'last' => $technologies->url($technologies->lastPage()), 'next' => $technologies->nextPageUrl(), 'prev' => $technologies->previousPageUrl()], 'meta' => ['current_page' => $technologies->currentPage(), 'last_page' => $technologies->lastPage(), 'per_page' => $technologies->perPage(), 'total' => $technologies->total()]]);
    }

    public function show(Technology $technology): TechnologyResource
    {
        return new TechnologyResource($technology->load('category'));
    }

    public function store(TechnologyRequest $request): TechnologyResource
    {
        return new TechnologyResource(Technology::create($this->data($request))->load('category'));
    }

    public function update(TechnologyRequest $request, Technology $technology): TechnologyResource
    {
        $technology->update($this->data($request, $technology));

        return new TechnologyResource($technology->refresh()->load('category'));
    }

    public function destroy(Technology $technology)
    {
        if ($technology->image && ! filter_var($technology->image, FILTER_VALIDATE_URL)) {
            Storage::disk('public')->delete($technology->image);
        } $technology->delete();

        return response()->json(['message' => 'Technology deleted successfully']);
    }

    private function data(TechnologyRequest $request, ?Technology $technology = null): array
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('technologies', 'public');
        } elseif ($technology && ! array_key_exists('image', $data)) {
            $data['image'] = $technology->image;
        }

        return $data;
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\TechnologyCategoryRequest;
use App\Http\Resources\TechnologyCategoryResource;
use App\Models\TechnologyCategory;

class TechnologyCategoryController extends Controller
{
    public function index()
    {
        return TechnologyCategoryResource::collection(TechnologyCategory::query()->orderBy('sort_order')->orderBy('id')->paginate(100));
    }

    public function show(TechnologyCategory $technologyCategory): TechnologyCategoryResource
    {
        return new TechnologyCategoryResource($technologyCategory);
    }

    public function store(TechnologyCategoryRequest $request): TechnologyCategoryResource
    {
        return new TechnologyCategoryResource(TechnologyCategory::create($request->validated()));
    }

    public function update(TechnologyCategoryRequest $request, TechnologyCategory $technologyCategory): TechnologyCategoryResource
    {
        $technologyCategory->update($request->validated());

        return new TechnologyCategoryResource($technologyCategory->refresh());
    }

    public function destroy(TechnologyCategory $technologyCategory)
    {
        $technologyCategory->delete();

        return response()->json(['message' => 'Technology category deleted successfully']);
    }
}

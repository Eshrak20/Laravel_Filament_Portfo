<?php

namespace App\Http\Controllers;

use App\Http\Requests\EducationItemRequest;
use App\Http\Resources\EducationItemResource;
use App\Models\EducationItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EducationItemController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['type' => ['sometimes', Rule::in(EducationItem::TYPES)], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $items = EducationItem::query()->active()->when(isset($filters['type']), fn ($q) => $q->where('type', $filters['type']))->orderBy('sort_order')->orderBy('id')->paginate($filters['per_page'] ?? 20);

        return EducationItemResource::collection($items);
    }

    public function show(EducationItem $educationItem): EducationItemResource
    {
        return new EducationItemResource($educationItem);
    }

    public function store(EducationItemRequest $request): EducationItemResource
    {
        return new EducationItemResource(EducationItem::create($request->validated()));
    }

    public function update(EducationItemRequest $request, EducationItem $educationItem): EducationItemResource
    {
        $educationItem->update($request->validated());

        return new EducationItemResource($educationItem->refresh());
    }

    public function destroy(EducationItem $educationItem)
    {
        $educationItem->delete();

        return response()->json(['message' => 'Education item deleted successfully']);
    }
}

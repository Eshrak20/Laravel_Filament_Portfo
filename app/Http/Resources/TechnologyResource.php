<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class TechnologyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'name' => $this->name,
            'image' => $this->imageUrl($this->image), 'color_name' => $this->color_name,
            'hex_code' => $this->hex_code, 'description' => $this->description,
            'category' => new TechnologyCategoryResource($this->whenLoaded('category')),
            'sort_order' => $this->sort_order, 'is_active' => $this->is_active,
        ];
    }

    private function imageUrl(string $value): string
    {
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        $path = ltrim($value, '/');
        $path = str_starts_with($path, 'storage/') ? substr($path, 8) : $path;

        return url(Storage::disk('public')->url($path));
    }
}

<?php

namespace App\Http\Resources;

use App\Support\CloudinaryImages;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EducationItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'subtitle' => $this->subtitle,
            'status' => $this->status, 'icon' => $this->icon, 'start_year' => $this->start_year,
            'end_year' => $this->end_year, 'description' => $this->description,
            'institution' => $this->institution, 'credential_url' => $this->credential_url,
            'type' => $this->type, 'logo' => $this->logo ? $this->absoluteAssetUrl($this->logo) : null,
            'sort_order' => $this->sort_order, 'is_active' => $this->is_active,
        ];
    }

    private function absoluteAssetUrl(string $value): string
    {
        return filter_var($value, FILTER_VALIDATE_URL) ? $value : CloudinaryImages::url($value);
    }
}

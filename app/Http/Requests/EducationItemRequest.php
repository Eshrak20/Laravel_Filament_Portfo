<?php

namespace App\Http\Requests;

use App\Models\EducationItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EducationItemRequest extends FormRequest
{
    public function rules(): array
    {
        $currentYear = (int) date('Y') + 10;

        return [
            'title' => ['required', 'string', 'max:255'], 'subtitle' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:255'], 'icon' => ['required', 'string', 'max:100'],
            'start_year' => ['required', 'integer', 'min:1900', 'max:'.$currentYear],
            'end_year' => ['nullable', 'integer', 'min:1900', 'max:'.$currentYear, 'gte:start_year'],
            'description' => ['nullable', 'string'], 'institution' => ['nullable', 'string', 'max:255'],
            'credential_url' => ['nullable', 'url:http,https', 'max:2048'],
            'type' => ['required', Rule::in(EducationItem::TYPES)],
            'logo' => ['nullable', 'string', 'max:2048'], 'sort_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}

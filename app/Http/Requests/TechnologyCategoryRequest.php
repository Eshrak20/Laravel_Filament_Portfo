<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TechnologyCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        $category = $this->route('technology_category');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('technology_categories', 'slug')->ignore($category)],
            'sort_order' => ['required', 'integer', 'min:1'], 'is_active' => ['required', 'boolean'],
        ];
    }
}

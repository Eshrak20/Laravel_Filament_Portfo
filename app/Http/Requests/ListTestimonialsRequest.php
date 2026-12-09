<?php

namespace App\Http\Requests;

use App\Services\TestimonialCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListTestimonialsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'sort' => [Rule::in(array_keys(TestimonialCatalog::SORTS))],
            'star' => ['integer', 'between:1,5'],
            'per_page' => ['integer', 'between:1,100'],
            'page' => ['integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}

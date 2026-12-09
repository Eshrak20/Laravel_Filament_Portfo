<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TechnologyRequest extends FormRequest
{
    public function rules(): array
    {
        $update = $this->isMethod('put') || $this->isMethod('patch');
        $imageRule = Rule::when($this->hasFile('image'), ['file', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'], ['string', 'max:2048']);

        return [
            'technology_category_id' => ['required', 'integer', 'exists:technology_categories,id'],
            'name' => ['required', 'string', 'max:255'], 'image' => [$update ? 'sometimes' : 'required', $imageRule],
            'color_name' => ['nullable', 'string', 'max:100'], 'hex_code' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'description' => ['nullable', 'string'], 'sort_order' => ['required', 'integer', 'min:1'], 'is_active' => ['required', 'boolean'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Testimonial;
use Illuminate\Foundation\Http\FormRequest;

class StoreTestimonialRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'star' => ['required', 'integer', 'between:1,5'],
            'description' => ['required', 'string', 'max:' . Testimonial::MAX_DESCRIPTION_LENGTH],
            'images' => ['sometimes', 'array', 'list', 'max:' . Testimonial::MAX_IMAGES],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:' . Testimonial::MAX_IMAGE_KILOBYTES],
        ];
    }
}

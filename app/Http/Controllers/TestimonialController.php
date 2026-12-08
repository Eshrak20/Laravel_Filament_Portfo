<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListTestimonialsRequest;
use App\Http\Requests\StoreTestimonialRequest;
use App\Services\SubmitTestimonial;
use App\Services\TestimonialCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class TestimonialController extends Controller
{
    public function index(ListTestimonialsRequest $request, TestimonialCatalog $catalog): JsonResponse
    {
        $testimonials = $catalog->list($request->validated());
        $paginated = $testimonials instanceof LengthAwarePaginator;

        $response = $this->response(
            true,
            'Testimonial information fetched successfully',
            $paginated ? $testimonials->items() : $testimonials,
            200,
        );

        if ($paginated) {
            $response->setData([
                ...$response->getData(true),
                'meta' => [
                    'current_page' => $testimonials->currentPage(),
                    'last_page' => $testimonials->lastPage(),
                    'per_page' => $testimonials->perPage(),
                    'total' => $testimonials->total(),
                ],
            ]);
        }

        return $response;
    }

    public function store(StoreTestimonialRequest $request, SubmitTestimonial $submission): JsonResponse
    {
        $testimonial = $submission->submit(
            $request->safe()->only(['name', 'star', 'description']),
            $request->file('images', []),
        );

        return $this->response(true, 'Feedback submitted for review', [
            'id' => $testimonial->getKey(),
            'status' => 'pending',
        ], 201)->setStatusCode(201);
    }
}

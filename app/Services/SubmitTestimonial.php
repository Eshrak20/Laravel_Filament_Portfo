<?php

namespace App\Services;

use App\Models\Testimonial;
use App\Support\CloudinaryImageCleanup;
use App\Support\CloudinaryImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SubmitTestimonial
{
    public function __construct(
        private CloudinaryImages $cloudinary,
        private CloudinaryImageCleanup $cleanup,
    ) {}

    /** @param list<UploadedFile> $files */
    public function submit(array $feedback, array $files): Testimonial
    {
        $publicIds = [];
        $images = [];
        $testimonial = new Testimonial(['image_folder_key' => (string) Str::ulid()]);
        $directory = $testimonial->imageDirectory() . '/review-images';

        try {
            foreach ($files as $file) {
                $publicId = $this->cloudinary->imagePublicId($directory, 'testimonial', 'review-photo', (string) Str::ulid());
                $publicIds[] = $publicId;
                $images[] = $this->upload($file, $publicId);
            }

            $testimonial->fill($feedback);
            $testimonial->images = $images;
            $testimonial->is_published = false;
            $testimonial->saveOrFail();

            return $testimonial;
        } catch (Throwable $exception) {
            foreach ($publicIds as $publicId) {
                $this->cleanup->deleteUnused($publicId, $testimonial->getConnection()->getName());
            }

            throw $exception;
        }
    }

    private function upload(UploadedFile $file, string $publicId): string
    {
        $stream = fopen($file->getPathname(), 'rb');

        if ($stream === false) {
            throw new RuntimeException('The uploaded feedback image could not be read.');
        }

        try {
            return $this->cloudinary->upload($stream, 'feedback.' . $file->guessExtension(), $publicId);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}

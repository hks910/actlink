<?php

namespace App\Traits;

use Illuminate\Http\UploadedFile;

trait HandlesImages
{
    /**
     * Convert an uploaded image file to Base64 encoded string.
     *
     * @param \Illuminate\Http\UploadedFile|null $imageFile
     * @return string|null
     */
    protected function convertImageToBase64(?UploadedFile $imageFile): ?string
    {
        if (!$imageFile) {
            return null;
        }

        $fileContents = file_get_contents($imageFile->getRealPath());
        return base64_encode($fileContents);
    }

    /**
     * Store an uploaded image and return the storage path.
     *
     * @param \Illuminate\Http\UploadedFile $imageFile
     * @param string $directory
     * @return string
     */
    protected function storeImage(UploadedFile $imageFile, string $directory = 'images'): string
    {
        return $imageFile->store($directory);
    }
}

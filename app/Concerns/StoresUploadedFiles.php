<?php

namespace App\Concerns;

use Illuminate\Http\UploadedFile;
use RuntimeException;

trait StoresUploadedFiles
{
    /**
     * Store the upload under a generated name and return its path.
     *
     * @throws RuntimeException when the disk refuses the write (disks are configured not to throw).
     */
    protected function storeUpload(UploadedFile $file, string $directory, string $disk): string
    {
        $path = $file->store($directory, $disk);

        if ($path === false) {
            throw new RuntimeException("Unable to store the uploaded file on the [{$disk}] disk.");
        }

        return $path;
    }
}

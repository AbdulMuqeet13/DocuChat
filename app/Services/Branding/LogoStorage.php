<?php

namespace App\Services\Branding;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class LogoStorage
{
    public const string DISK = 'public';

    /**
     * Store an uploaded logo on the public disk and remove the file it replaces.
     */
    public function replace(UploadedFile $logo, string $directory, ?string $previousPath = null): string
    {
        $path = $logo->store($directory, self::DISK);

        if ($path === false) {
            throw new RuntimeException('The logo could not be stored.');
        }

        $this->delete($previousPath);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}

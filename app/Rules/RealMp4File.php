<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class RealMp4File implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Le fichier vidéo fourni est invalide.');

            return;
        }

        $path = $value->getRealPath();

        if (! is_string($path) || ! is_file($path)) {
            $fail('Le fichier vidéo fourni est invalide.');

            return;
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            $fail('Le fichier vidéo fourni est illisible.');

            return;
        }

        $header = fread($handle, 12);
        fclose($handle);

        if (! is_string($header) || strlen($header) < 12 || substr($header, 4, 4) !== 'ftyp') {
            $fail('Le fichier doit être une vidéo MP4 valide.');
        }
    }
}

<?php

namespace App\Services;

use App\Models\HeroMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class HeroMediaService
{
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4'];

    public function active(): ?HeroMedia
    {
        if (! Schema::hasTable('hero_media')) {
            return null;
        }

        $media = HeroMedia::query()->active()->first();

        return $media && $this->fileExists($media) ? $media : null;
    }

    public function previous(): ?HeroMedia
    {
        if (! Schema::hasTable('hero_media')) {
            return null;
        }

        return HeroMedia::query()->previous()->first();
    }

    public function history(int $limit = 20): Collection
    {
        if (! Schema::hasTable('hero_media')) {
            return collect();
        }

        return HeroMedia::query()
            ->orderByDesc('is_active')
            ->orderByDesc('is_previous')
            ->orderByDesc('activated_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function store(UploadedFile $file, string $type, ?string $alt, int $uploadedBy): HeroMedia
    {
        $type = $type === 'video' ? 'video' : 'image';
        $mime = $this->detectMime($file, $type);
        $extension = $type === 'video'
            ? 'mp4'
            : match ($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };

        $realPath = $file->getRealPath();
        $checksum = is_string($realPath) ? hash_file('sha256', $realPath) : false;
        $checksum = is_string($checksum) ? $checksum : hash('sha256', (string) $file->getContent());

        $existing = HeroMedia::query()->where('checksum', $checksum)->first();

        if ($existing && $this->fileExists($existing)) {
            return $existing;
        }

        $filename = $checksum.'-'.Str::lower(Str::random(6)).'.'.$extension;
        $path = 'hero-media/'.$filename;
        $width = null;
        $height = null;

        if ($type === 'image' && is_string($realPath)) {
            $size = @getimagesize($realPath);

            if (is_array($size)) {
                $width = (int) $size[0];
                $height = (int) $size[1];
            }
        }

        $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $originalName = strlen($originalName) > 255 ? substr($originalName, 0, 255) : $originalName;
        $alt = is_string($alt) && trim($alt) !== '' ? trim($alt) : null;

        Storage::disk('local')->putFileAs('hero-media', $file, $filename, 'private');

        try {
            return HeroMedia::query()->create([
                'type' => $type,
                'path' => $path,
                'original_name' => $originalName,
                'alt' => $alt,
                'mime_type' => $mime,
                'size_bytes' => (int) $file->getSize(),
                'checksum' => $checksum,
                'width' => $width,
                'height' => $height,
                'duration_seconds' => null,
                'uploaded_by' => $uploadedBy,
                'is_active' => false,
                'is_previous' => false,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
    }

    public function activate(HeroMedia $media): void
    {
        DB::transaction(function () use ($media): void {
            $current = HeroMedia::query()->active()->lockForUpdate()->first();

            HeroMedia::query()->where('is_previous', true)->update(['is_previous' => false]);
            HeroMedia::query()
                ->where('is_active', true)
                ->where('id', '!=', $media->id)
                ->update(['is_active' => false, 'activated_at' => null]);

            if ($current && $current->id !== $media->id) {
                HeroMedia::query()->whereKey($current->id)->update(['is_previous' => true]);
            }

            HeroMedia::query()->whereKey($media->id)->update([
                'is_active' => true,
                'is_previous' => false,
                'activated_at' => now(),
            ]);
        });
    }

    public function rollback(): void
    {
        DB::transaction(function (): void {
            $previous = HeroMedia::query()->previous()->lockForUpdate()->first();

            if (! $previous || ! $this->fileExists($previous)) {
                HeroMedia::query()->active()->update(['is_active' => false, 'activated_at' => null]);
                HeroMedia::query()->where('is_previous', true)->update(['is_previous' => false]);

                return;
            }

            $current = HeroMedia::query()->active()->lockForUpdate()->first();

            HeroMedia::query()->active()->update(['is_active' => false, 'activated_at' => null]);
            HeroMedia::query()->where('is_previous', true)->update(['is_previous' => false]);

            if ($current && $current->id !== $previous->id) {
                HeroMedia::query()->whereKey($current->id)->update(['is_previous' => true]);
            }

            HeroMedia::query()->whereKey($previous->id)->update([
                'is_active' => true,
                'is_previous' => false,
                'activated_at' => now(),
            ]);
        });
    }

    public function response(HeroMedia $media, bool $preview = false): Response
    {
        abort_unless(in_array($media->mime_type, self::ALLOWED_MIMES, true), 404);
        abort_unless($this->fileExists($media), 404);

        return response()->file(Storage::disk('local')->path((string) $media->path), [
            'Content-Type' => (string) $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $preview ? 'private, no-store' : 'public, max-age=86400',
        ]);
    }

    private function detectMime(UploadedFile $file, string $type): string
    {
        $path = $file->getRealPath();

        if (is_string($path) && is_file($path)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($path);

            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        return $type === 'video' ? 'video/mp4' : (string) $file->getMimeType();
    }

    private function fileExists(HeroMedia $media): bool
    {
        return $media->fileExists();
    }
}

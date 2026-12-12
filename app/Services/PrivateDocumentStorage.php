<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrivateDocumentStorage
{
    public function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'local');
    }

    public function delete(?string $path): void
    {
        if (! $this->isSafeRelativePath($path)) {
            return;
        }

        foreach (['local', 'public'] as $disk) {
            if ($this->resolveWithinDisk($disk, $path) !== null) {
                Storage::disk($disk)->delete($path);
            }
        }
    }

    public function resolveFullPath(?string $path): ?string
    {
        if (! $this->isSafeRelativePath($path)) {
            return null;
        }

        $localPath = $this->resolveWithinDisk('local', $path);
        if ($localPath !== null) {
            return $localPath;
        }

        // Fallback untuk berkas lama/seeder sebelum migrasi ke disk privat
        return $this->resolveWithinDisk('public', $path);
    }

    public function inlineResponse(?string $path, string $notFoundMessage = 'Berkas tidak ditemukan di server.'): BinaryFileResponse
    {
        $fullPath = $this->resolveFullPath($path);

        if (! $fullPath || ! is_file($fullPath)) {
            abort(404, $notFoundMessage);
        }

        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($fullPath)) ?: 'dokumen';
        $ext = strtolower(pathinfo($safeFilename, PATHINFO_EXTENSION));
        $disposition = $ext === 'pdf' ? 'inline' : 'attachment';

        return response()->file($fullPath, [
            'Content-Disposition' => $disposition.'; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    protected function resolveWithinDisk(string $disk, string $relativePath): ?string
    {
        if (! Storage::disk($disk)->exists($relativePath)) {
            return null;
        }

        $root = realpath(Storage::disk($disk)->path(''));
        $candidate = realpath(Storage::disk($disk)->path($relativePath));

        if ($root === false || $candidate === false) {
            return null;
        }

        $normalizedRoot = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $compareRoot = DIRECTORY_SEPARATOR === '\\' ? strtolower($normalizedRoot) : $normalizedRoot;
        $compareCandidate = DIRECTORY_SEPARATOR === '\\' ? strtolower($candidate) : $candidate;

        if (! str_starts_with($compareCandidate, $compareRoot)) {
            return null;
        }

        return $candidate;
    }

    protected function isSafeRelativePath(?string $path): bool
    {
        if (! $path || trim($path) === '') {
            return false;
        }

        return ! str_contains($path, '..')
            && ! str_contains($path, ':')
            && ! str_contains($path, "\0")
            && preg_match('/[\x00-\x1F\x7F]/', $path) !== 1
            && ! str_starts_with($path, '/')
            && ! str_starts_with($path, '\\');
    }
}

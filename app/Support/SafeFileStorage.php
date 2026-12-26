<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Hardened server-side file upload & private download primitive.
 *
 * - Never trusts client-supplied filename extensions (`getClientOriginalExtension()`).
 * - Resolves canonical extensions strictly from server-detected MIME magic bytes (`finfo`).
 * - Stores user-uploaded attachments on the non-public `local` disk with UUID filenames.
 * - Serves downloads strictly as `Content-Disposition: attachment` with `nosniff` and
 *   `Content-Security-Policy: default-src 'none'; sandbox` to neutralize polyglot XSS.
 */
final class SafeFileStorage
{
    /**
     * Canonical server-detected MIME -> safe extension map.
     *
     * @var array<string, string>
     */
    private const MIME_EXTENSION_MAP = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'multipart/x-zip' => 'zip',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/plain' => 'txt',
    ];

    /**
     * Security headers enforced on every user-uploaded file download response.
     *
     * @return array<string, string>
     */
    public static function downloadSecurityHeaders(): array
    {
        return [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Frame-Options' => 'DENY',
        ];
    }

    /**
     * Resolve a safe canonical extension from server-detected MIME bytes only.
     *
     * @param  list<string>  $allowedExtensions
     */
    public static function resolveSafeExtension(UploadedFile $file, array $allowedExtensions): string
    {
        $normalizedAllowed = array_values(array_unique(array_map(
            static fn (string $ext): string => strtolower(ltrim(trim($ext), '.')),
            $allowedExtensions
        )));

        $detectedMime = self::detectServerMimeType($file);
        $candidate = self::MIME_EXTENSION_MAP[$detectedMime] ?? '';
        if ($candidate === '') {
            $fallbackMime = strtolower((string) ($file->getMimeType() ?? ''));
            $candidate = self::MIME_EXTENSION_MAP[$fallbackMime] ?? strtolower((string) ($file->extension() ?? ''));
        }

        if ($candidate === 'jpeg' && in_array('jpg', $normalizedAllowed, true) && ! in_array('jpeg', $normalizedAllowed, true)) {
            $candidate = 'jpg';
        } elseif ($candidate === 'jpg' && in_array('jpeg', $normalizedAllowed, true) && ! in_array('jpg', $normalizedAllowed, true)) {
            $candidate = 'jpeg';
        }

        if ($candidate === '' || ! in_array($candidate, $normalizedAllowed, true)) {
            throw ValidationException::withMessages([
                'file' => __('Format berkas tidak diizinkan atau tidak sesuai dengan tipe konten sebenarnya.'),
            ]);
        }

        return $candidate;
    }

    private static function detectServerMimeType(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if (is_string($realPath) && $realPath !== '' && is_file($realPath) && filesize($realPath) > 0 && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $rawMime = finfo_file($finfo, $realPath);
                finfo_close($finfo);
                if (is_string($rawMime) && $rawMime !== '' && $rawMime !== 'application/octet-stream' && $rawMime !== 'inode/x-empty') {
                    return strtolower($rawMime);
                }
            }
        }

        return strtolower((string) ($file->getMimeType() ?? ''));
    }

    /**
     * Store an uploaded file on the private `local` disk using a server-derived extension and UUID name.
     *
     * @param  list<string>  $allowedExtensions
     */
    public static function storePrivate(
        UploadedFile $file,
        string $directory,
        array $allowedExtensions,
        ?string $slugPrefix = null,
    ): string {
        $extension = self::resolveSafeExtension($file, $allowedExtensions);
        $cleanPrefix = $slugPrefix !== null ? trim(Str::slug($slugPrefix), '-') : '';
        $fileName = ($cleanPrefix !== '' ? substr($cleanPrefix, 0, 48).'_' : '').Str::uuid().'.'.$extension;

        $stored = $file->storeAs(trim($directory, '/'), $fileName, 'local');
        if ($stored === false) {
            throw ValidationException::withMessages([
                'file' => __('Gagal menyimpan berkas unggahan secara aman.'),
            ]);
        }

        return $stored;
    }

    /**
     * Serve a stored attachment safely as `Content-Disposition: attachment` with anti-XSS headers,
     * checking private `local` disk first, then legacy `public` disk, then optional legacy `public_path` roots.
     *
     * @param  list<string>  $legacyPublicDirectories
     */
    public static function downloadResponse(
        ?string $relativePath,
        ?string $downloadBaseName = null,
        array $legacyPublicDirectories = [],
    ): StreamedResponse|BinaryFileResponse {
        $cleanPath = trim((string) $relativePath);
        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
            abort(404, __('Berkas lampiran tidak ditemukan.'));
        }

        $safeName = self::buildSafeDownloadFilename($cleanPath, $downloadBaseName);
        $headers = self::downloadSecurityHeaders();

        $localDisk = Storage::disk('local');
        if ($localDisk->exists($cleanPath)) {
            return $localDisk->download($cleanPath, $safeName, $headers);
        }

        $publicDisk = Storage::disk('public');
        if ($publicDisk->exists($cleanPath)) {
            return $publicDisk->download($cleanPath, $safeName, $headers);
        }

        foreach ($legacyPublicDirectories as $legacyDir) {
            $publicRoot = realpath(public_path(trim($legacyDir, '/')));
            $candidate = realpath(public_path(ltrim($cleanPath, '/')));
            if (
                $publicRoot !== false
                && $candidate !== false
                && str_starts_with($candidate, rtrim($publicRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
                && is_file($candidate)
            ) {
                return response()->download($candidate, $safeName, $headers);
            }
        }

        abort(404, __('Berkas lampiran tidak ditemukan.'));
    }

    private static function buildSafeDownloadFilename(string $storedPath, ?string $downloadBaseName): string
    {
        $ext = strtolower(pathinfo($storedPath, PATHINFO_EXTENSION));
        $allowedDownloadExts = array_values(array_unique([...array_values(self::MIME_EXTENSION_MAP), 'jpeg', 'csv']));
        $safeExt = in_array($ext, $allowedDownloadExts, true) ? $ext : 'bin';

        if ($downloadBaseName !== null && trim($downloadBaseName) !== '') {
            $slug = Str::slug(pathinfo($downloadBaseName, PATHINFO_FILENAME));
            if ($slug !== '') {
                return substr($slug, 0, 80).'.'.$safeExt;
            }
        }

        $baseSlug = Str::slug(pathinfo($storedPath, PATHINFO_FILENAME));

        return ($baseSlug !== '' ? substr($baseSlug, 0, 80) : 'lampiran').'.'.$safeExt;
    }
}

<?php

namespace App\Support;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Helper keamanan unggahan gambar privat (KTP, bukti keluhan, foto meteran).
 * Invariant:
 * - Memeriksa magic bytes/MIME (`image`, `mimes`, `mimetypes`) sekaligus dimensi & konstanta tipe
 *   gambar asli via `getimagesize()` agar berkas dummy/script yang di-rename menjadi `.jpg` ditolak.
 * - Menyajikan berkas privat dengan header `X-Content-Type-Options: nosniff`.
 */
class SecureUpload
{
    /** Aturan validasi standar untuk berkas gambar wajib atau opsional. */
    public static function imageRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:2048',
            static::realImageRule(),
        ];
    }

    /** Closure validator yang memastikan file benar-benar berisi piksel gambar JPEG/PNG/WEBP valid. */
    public static function realImageRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $value instanceof UploadedFile || ! $value->isValid()) {
                $fail('Berkas gambar tidak valid.');

                return;
            }

            $info = @getimagesize($value->getRealPath());
            $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

            if ($info === false || empty($info[0]) || empty($info[1]) || ! in_array($info[2], $allowedTypes, true)) {
                $fail('Isi berkas bukan gambar JPEG, PNG, atau WEBP yang valid.');
            }
        };
    }

    /** Sajikan berkas gambar dari disk privat dengan header anti-sniffing. */
    public static function streamPrivateImage(string $disk, ?string $path): StreamedResponse
    {
        abort_unless($path && Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}

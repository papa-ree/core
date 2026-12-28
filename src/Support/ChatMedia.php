<?php

namespace Bale\Core\Support;

use Bale\Core\Services\ImageService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Aturan jenis, nama, dan kompresi media chat WhatsApp. Package turunan
 * menentukan disk, batas ukuran, folder, dan URL.
 */
abstract class ChatMedia
{
    /** Allowlist per jenis; ekstensi lain ditolak. Video & stiker ditunda. */
    public const EXTENSIONS = [
        // `jfif`: GOWA menamai hasil unduhan JPEG dengan ekstensi ini.
        'image' => ['jpg', 'jpeg', 'jfif', 'png', 'webp'],
        'audio' => ['ogg', 'mp3'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
    ];

    public const MIMES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'jfif' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'ogg' => 'audio/ogg',
        'mp3' => 'audio/mpeg',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    abstract public static function disk(): string;

    public static function typeFor(string $filename): ?string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        foreach (self::EXTENSIONS as $type => $extensions) {
            if (in_array($extension, $extensions, true)) {
                return $type;
            }
        }

        return null;
    }

    public static function allows(?string $type, string $filename): bool
    {
        return $type !== null && self::typeFor($filename) === $type;
    }

    public static function mimeFor(string $filename): string
    {
        return self::MIMES[strtolower(pathinfo($filename, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }

    /**
     * Nama objek mempertahankan nama asli (sudah dibersihkan) karena GOWA
     * mengambil nama dokumen yang dikirim dari segmen terakhir URL.
     *
     * @return array{path: string, name: string, mime: string, size: int}
     */
    protected static function store(string $contents, string $directory, string $filename): array
    {
        $name = self::sanitize($filename);
        $type = self::typeFor($name);

        $webp = $type === 'image' ? self::toWebp($contents) : null;

        if ($webp !== null) {
            $name = pathinfo($name, PATHINFO_FILENAME).'.webp';
            $contents = $webp;
        }

        $path = $directory.'/'.$name;

        Storage::disk(static::disk())->put($path, $contents);

        return [
            'path' => $path,
            'name' => $filename,
            'mime' => self::mimeFor($name),
            'size' => strlen($contents),
        ];
    }

    /**
     * Gambar chat dikompres ke WebP. Berkas rusak atau sangat besar dibiarkan
     * apa adanya supaya pesan tetap tersimpan.
     */
    protected static function toWebp(string $contents): ?string
    {
        $size = @getimagesizefromstring($contents);

        // shortcut: gambar di atas 20 MP tidak dikonversi agar worker tidak kehabisan memori; naikkan bila memori worker mencukupi.
        if (is_array($size) && $size[0] * $size[1] > 20_000_000) {
            return null;
        }

        try {
            $encoded = app(ImageService::class)->encodeWebp($contents, 80, 1600);
        } catch (Throwable) {
            return null;
        }

        return $encoded !== null ? (string) $encoded : null;
    }

    public static function sanitize(string $filename): string
    {
        $filename = basename(str_replace('\\', '/', $filename));
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) ?? '';
        $filename = trim($filename, '._-');

        if ($filename === '') {
            $filename = 'media';
        }

        $extension = pathinfo($filename, PATHINFO_EXTENSION) ?: 'bin';

        return Str::limit(pathinfo($filename, PATHINFO_FILENAME), 80, '').'.'.$extension;
    }
}

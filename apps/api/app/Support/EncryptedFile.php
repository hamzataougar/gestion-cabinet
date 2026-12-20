<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/** Fichiers sensibles : chiffrés avant l'écriture sur le disque, déchiffrés seulement à la lecture par l'API. */
class EncryptedFile
{
    public static function put(string $disk, string $path, string $contents): void
    {
        throw_unless(Storage::disk($disk)->put($path, Crypt::encryptString($contents)), \RuntimeException::class, 'Écriture impossible.');
    }

    public static function get(string $disk, string $path): ?string
    {
        $raw = Storage::disk($disk)->get($path);

        return $raw === null ? null : Crypt::decryptString($raw);
    }
}

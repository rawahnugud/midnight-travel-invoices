<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;

class LetterMarks
{
    public static function path(User $actor, string $kind): string
    {
        abort_unless($actor->allowsLetters() && in_array($kind, ['signature','stamp'], true), 403);
        $folder = $kind === 'stamp' ? 'letter-stamps' : 'bank-signatures';
        return storage_path('app/private/'.$folder.'/'.(int) $actor->id.'.enc');
    }

    public static function image(User $actor, string $kind): ?string
    {
        $path = self::path($actor, $kind);
        return is_file($path) ? Crypt::decryptString(File::get($path)) : null;
    }
}

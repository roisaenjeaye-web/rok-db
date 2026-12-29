<?php

namespace App\Services\General;

use Illuminate\Contracts\Auth\Authenticatable;

class GeneralAccess
{
    public static function allows(?Authenticatable $user): bool
    {
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }
        $ownerEmail = mb_strtolower(trim((string) config('general.owner_email', '')));
        if ($ownerEmail !== '' && mb_strtolower(trim((string) ($user->email ?? ''))) === $ownerEmail) {
            return true;
        }
        $owner = (array) config('general.owner', []);
        $id = $user->getAuthIdentifier();
        if ($id !== null && in_array((int) $id, array_map('intval', (array) ($owner['ids'] ?? [])), true)) {
            return true;
        }

        return false;
    }

    public static function denyResponse(): \Illuminate\Http\Response
    {
        return response('Forbidden — modul General hanya untuk owner.', 403);
    }
}

<?php

namespace App\Services\General;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Gate akses modul General: hanya owner.
 * Tidak mengasumsikan skema users tertentu — semua pengecekan defensif.
 */
class GeneralAccess
{
    public static function allows(?Authenticatable $user): bool
    {
        if ($user === null) {
            return false;
        }

        $owner = (array) config('general.owner', []);

        $id = $user->getAuthIdentifier();
        $email = strtolower((string) ($user->email ?? ''));

        if ($id !== null && in_array((int) $id, array_map('intval', (array) ($owner['ids'] ?? [])), true)) {
            return true;
        }

        if ($email !== '' && in_array($email, array_map(fn ($e) => strtolower(trim((string) $e)), (array) ($owner['emails'] ?? [])), true)) {
            return true;
        }

        /* Atribut opsional bila ada di model User rois-os */
        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }

        foreach (['is_owner', 'is_admin', 'is_superadmin'] as $flag) {
            if ((bool) ($user->{$flag} ?? false) === true) {
                return true;
            }
        }

        $role = $user->role ?? null;

        if (is_string($role) && in_array(strtolower($role), ['owner', 'superadmin', 'admin'], true)) {
            return true;
        }

        if (method_exists($user, 'hasRole')) {
            foreach (['owner', 'superadmin', 'admin'] as $candidate) {
                try {
                    if ($user->hasRole($candidate)) {
                        return true;
                    }
                } catch (\Throwable) {
                    break;
                }
            }
        }

        return false;
    }

    public static function denyResponse(): \Illuminate\Http\Response
    {
        return response('Forbidden — modul General hanya untuk owner.', 403);
    }
}

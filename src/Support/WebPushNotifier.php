<?php

namespace Bale\Core\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Titik tunggal pengiriman web push ke pemegang permission.
 *
 * Model pengguna diambil dari konfigurasi auth agar paket tidak terikat ke
 * App\Models\User. Diam bila model tidak memakai Spatie atau penerima kosong.
 */
final class WebPushNotifier
{
    public static function toPermission(string $permission, Notification $notification): void
    {
        $model = config('auth.providers.users.model');

        if (! is_string($model) || ! class_exists($model) || ! method_exists($model, 'scopePermission')) {
            return;
        }

        try {
            $users = $model::permission($permission)->get();
        } catch (PermissionDoesNotExist) {
            // Permission belum di-seed pada lingkungan ini; tidak ada penerima.
            return;
        }

        if ($users->isNotEmpty()) {
            NotificationFacade::send($users, $notification);
        }
    }
}

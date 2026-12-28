<?php

namespace Bale\Core\Livewire\SharedComponents;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class PushNotifications extends Component
{
    public string $vapidPublicKey = '';

    public function mount(): void
    {
        $this->vapidPublicKey = (string) config('webpush.vapid.public_key');
    }

    /**
     * Simpan langganan push perangkat. Kunci & token berasal dari browser,
     * bukan rahasia server, jadi cukup divalidasi bentuknya.
     */
    public function saveSubscription(array $subscription): bool
    {
        $user = Auth::user();

        $endpoint = $subscription['endpoint'] ?? null;
        $key = $subscription['keys']['p256dh'] ?? null;
        $token = $subscription['keys']['auth'] ?? null;

        if (
            $user === null
            || ! method_exists($user, 'updatePushSubscription')
            || ! is_string($endpoint) || $endpoint === ''
            || ! filter_var($endpoint, FILTER_VALIDATE_URL)
            || \strlen($endpoint) > 1024
            || ! is_string($key) || $key === ''
            || ! is_string($token) || $token === ''
        ) {
            return false;
        }

        $user->updatePushSubscription($endpoint, $key, $token);

        return true;
    }

    public function deleteSubscription(string $endpoint): void
    {
        $user = Auth::user();

        if ($user !== null && method_exists($user, 'deletePushSubscription')) {
            $user->deletePushSubscription($endpoint);
        }
    }

    public function render()
    {
        return view('core::livewire.shared-components.push-notifications');
    }
}

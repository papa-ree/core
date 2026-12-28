<?php

use App\Models\User;
use Bale\Core\Livewire\SharedComponents\PushNotifications;
use Livewire\Livewire;

it('menyajikan service worker di root domain tanpa login', function () {
    $response = $this->get('/sw.js')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/javascript')
        ->and($response->baseResponse->getFile()->getContent())->toContain("addEventListener('push'");
});

it('memindahkan langganan ke akun yang sedang login', function () {
    $subscription = ['endpoint' => 'https://push.example.test/a', 'keys' => ['p256dh' => 'key', 'auth' => 'token']];
    [$old, $new] = User::factory()->count(2)->create();

    foreach ([$old, $new] as $user) {
        Livewire::actingAs($user)->test(PushNotifications::class)
            ->call('saveSubscription', $subscription)
            ->assertReturned(true);
    }

    expect($old->pushSubscriptions()->count())->toBe(0)
        ->and($new->pushSubscriptions()->count())->toBe(1);
});

it('memberi tahu browser bila langganan ditolak', function () {
    Livewire::actingAs(User::factory()->create())->test(PushNotifications::class)
        ->call('saveSubscription', ['endpoint' => 'bukan-url'])
        ->assertReturned(false);
});

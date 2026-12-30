<?php

use App\Models\User;
use Bale\Core\Livewire\SharedComponents\SessionPopup;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SsoUser;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('tidak memasang cookie ingat saya saat login SSO', function () {
    Role::findOrCreate('guest', 'web');

    $sso = (new SsoUser)->setRaw([])->map([
        'id' => 'sso-uuid-1', 'nickname' => 'pegawai1', 'name' => 'Pegawai Satu', 'email' => 'pegawai1@example.test',
    ]);
    Socialite::shouldReceive('driver->user')->andReturn($sso);

    $this->get('/login/keycloak/callback')
        ->assertRedirect(route('dashboard'))
        ->assertCookieMissing(Auth::guard('web')->getRecallerName());

    $this->assertAuthenticatedAs(User::firstWhere('username', 'pegawai1'));
});

it('tidak menyimpan token Keycloak di sesi, hanya penanda login SSO', function () {
    Role::findOrCreate('guest', 'web');

    $sso = (new SsoUser)->setRaw([])->map([
        'id' => 'sso-uuid-2', 'nickname' => 'pegawai2', 'name' => 'Pegawai Dua', 'email' => 'pegawai2@example.test',
    ]);
    $sso->accessTokenResponseBody = [
        'id_token' => 'rahasia-id', 'access_token' => 'rahasia-akses', 'refresh_token' => 'rahasia-refresh', 'expires_in' => 300,
    ];
    Socialite::shouldReceive('driver->user')->andReturn($sso);

    $this->get('/login/keycloak/callback')->assertRedirect(route('dashboard'));

    expect(json_encode(session()->all()))->not->toContain('rahasia-');

    Livewire::test(SessionPopup::class)->assertSet('isSso', true);
});

it('login tanpa SSO tidak ditandai sebagai SSO', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(SessionPopup::class)->assertSet('isSso', false);
});

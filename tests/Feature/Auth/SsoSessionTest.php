<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SsoUser;
use Spatie\Permission\Models\Role;

it('tidak memasang cookie ingat saya saat login SSO', function () {
    Role::findOrCreate('guest', 'web');

    $sso = (new SsoUser)->setRaw([])->map([
        'id' => 'sso-uuid-1', 'nickname' => 'pegawai1', 'name' => 'Pegawai Satu', 'email' => 'pegawai1@example.test',
    ]);
    $sso->accessTokenResponseBody = ['expires_in' => 300];
    Socialite::shouldReceive('driver->user')->andReturn($sso);

    $this->get('/login/keycloak/callback')
        ->assertRedirect(route('dashboard'))
        ->assertCookieMissing(Auth::guard('web')->getRecallerName());

    $this->assertAuthenticatedAs(User::firstWhere('username', 'pegawai1'));
});

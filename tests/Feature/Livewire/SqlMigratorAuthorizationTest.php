<?php

use App\Models\User;
use Bale\Core\Livewire\Pages\WpTools\SqlMigrator\Index;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::findOrCreate('wp-tool.read', 'web');
    Permission::findOrCreate('wp-tool.create', 'web');
});

it('menolak halaman impor bagi pemegang izin baca saja', function () {
    $user = User::factory()->create()->givePermissionTo('wp-tool.read');

    $this->actingAs($user)->get(route('wp-tools.sql-migrator'))->assertForbidden();
    Livewire::actingAs($user)->test(Index::class)->assertForbidden();
});

it('memeriksa izin impor lagi di setiap permintaan', function (string $method, array $arguments) {
    $user = User::factory()->create()->givePermissionTo('wp-tool.create');
    $component = Livewire::actingAs($user)->test(Index::class)->assertOk();

    $user->revokePermissionTo('wp-tool.create')->refresh();

    $component->{$method}(...$arguments)->assertForbidden();
})->with([
    'impor' => ['call', ['import']],
    'daftar user tenant' => ['set', ['selectedBaleId', 'bale-lain']],
]);

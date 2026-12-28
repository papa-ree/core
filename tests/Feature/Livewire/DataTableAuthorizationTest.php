<?php

use App\Models\User;
use Bale\Core\Livewire\Pages\EntranceGate\Section\EntranceGateTable;
use Bale\Core\Livewire\Pages\UserManagement\Index as UserIndex;
use Bale\Core\Models\EntranceGateAllowlist;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function dataTableUser(string ...$permissions): User
{
    $user = User::factory()->create();

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    return $user;
}

function userDataTable(User $actor, array $props = [])
{
    return Livewire::actingAs($actor)->test('core-shared-components::data-table', [
        'model' => User::class,
        'rowView' => 'core::livewire.pages.user-management.section.user-admin-row',
        ...$props,
    ]);
}

it('tidak menghapus apa pun bila halaman tidak mengirim izin hapus', function () {
    $victim = User::factory()->create();

    userDataTable(dataTableUser('user-management.delete'))->call('deleteItem', $victim->id);

    expect(User::find($victim->id))->not->toBeNull();
});

it('menolak hapus dari user tanpa izin', function () {
    $victim = User::factory()->create();

    userDataTable(dataTableUser('user-management.read'), ['deletePermission' => 'user-management.delete'])
        ->call('deleteItem', $victim->id)
        ->assertForbidden();

    expect(User::find($victim->id))->not->toBeNull();
});

it('menghapus bila user memiliki izin yang dikirim halaman', function () {
    $victim = User::factory()->create();

    userDataTable(dataTableUser('user-management.delete'), ['deletePermission' => 'user-management.delete'])
        ->call('deleteItem', $victim->id)
        ->assertDispatched('toast');

    expect(User::find($victim->id))->toBeNull();
});

it('memuat ulang baris setelah halaman induk menghapus', function () {
    $actor = dataTableUser('user-management.read', 'user-management.delete');
    $victim = User::factory()->create(['name' => 'Korban Hapus']);
    $table = userDataTable($actor)->assertSee('Korban Hapus');

    Livewire::actingAs($actor)->test(UserIndex::class)
        ->call('deleteUser', $victim->id)
        ->assertDispatched('paginated');

    $table->dispatch('paginated')->assertDontSee('Korban Hapus');
});

it('mengunci properti konfigurasi tabel dari browser', function (string $property, mixed $value) {
    $actor = dataTableUser();

    expect(fn () => userDataTable($actor, ['constraints' => ['id' => $actor->id]])->set($property, $value))
        ->toThrow(CannotUpdateLockedPropertyException::class);
})->with([
    ['constraints', []],
    ['queryUsing', 'Kelas::metode'],
    ['filterUsing', 'Kelas::metode'],
    ['searchUsing', 'Kelas::metode'],
    ['rowView', 'welcome'],
    ['cardView', 'welcome'],
    ['connection', 'mysql'],
    ['connectionResolver', 'Kelas::metode'],
    ['with', ['roles']],
    ['withCount', ['roles']],
    ['searchable', ['password']],
    ['columns', []],
    ['filterOptions', []],
    ['deletePermission', 'dashboard'],
]);

it('trait hapus menolak panggilan deleteItem langsung tanpa izin', function () {
    $entry = EntranceGateAllowlist::create(['ip_address' => '192.168.1.10', 'is_active' => true]);

    Livewire::actingAs(dataTableUser('entrance-gate.read'))
        ->test(EntranceGateTable::class)
        ->call('deleteItem', $entry->id)
        ->assertForbidden();

    expect(EntranceGateAllowlist::find($entry->id))->not->toBeNull();
});

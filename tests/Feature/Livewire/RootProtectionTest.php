<?php

use App\Models\User;
use Bale\Core\Livewire\Pages\RoleManagement\Edit as RoleEdit;
use Bale\Core\Livewire\Pages\RoleManagement\Index as RoleIndex;
use Bale\Core\Livewire\Pages\UserManagement\Edit as UserEdit;
use Bale\Core\Livewire\Pages\UserManagement\Index as UserIndex;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $permissions = collect([
        'user-management.read', 'user-management.update', 'user-management.delete',
        'role.read', 'role.update', 'role.delete',
    ])->map(fn ($name) => Permission::findOrCreate($name, 'web'));

    $this->rootRole = Role::findOrCreate('root', 'web')->givePermissionTo($permissions);
    Role::findOrCreate('admin', 'web')->givePermissionTo($permissions);

    $this->root = User::factory()->create()->assignRole('root');
    $this->admin = User::factory()->create()->assignRole('admin');
    $this->member = User::factory()->create();
});

it('menolak role root dari admin, baik lewat nama maupun id', function () {
    foreach (['root', $this->rootRole->id] as $role) {
        Livewire::actingAs($this->admin)
            ->test(UserEdit::class, ['id' => $this->member->id])
            ->set('selectedRoles', [$role])
            ->call('updateRoles')
            ->assertHasErrors('selectedRoles.0');
    }

    expect($this->member->fresh()->hasRole('root'))->toBeFalse();
});

it('tetap mengizinkan admin memberi role biasa dan root memberi role root', function () {
    Livewire::actingAs($this->admin)
        ->test(UserEdit::class, ['id' => $this->member->id])
        ->set('selectedRoles', ['admin'])
        ->call('updateRoles')
        ->assertHasNoErrors();

    expect($this->member->fresh()->hasRole('admin'))->toBeTrue();

    Livewire::actingAs($this->root)
        ->test(UserEdit::class, ['id' => $this->member->id])
        ->set('selectedRoles', ['root'])
        ->call('updateRoles')
        ->assertHasNoErrors();

    expect($this->member->fresh()->hasRole('root'))->toBeTrue();
});

it('menolak admin memberi role yang izinnya tidak ia miliki, tetapi mempertahankan role lama', function () {
    Permission::findOrCreate('bale-post.delete', 'web');
    Role::findOrCreate('editor', 'web')->givePermissionTo('bale-post.delete');

    Livewire::actingAs($this->admin)
        ->test(UserEdit::class, ['id' => $this->admin->id])
        ->set('selectedRoles', ['admin', 'editor'])
        ->call('updateRoles')
        ->assertHasErrors('selectedRoles.1')
        ->assertSee(__('Anda hanya bisa memberi role yang semua izinnya Anda miliki.'));

    expect($this->admin->fresh()->hasRole('editor'))->toBeFalse();

    $this->member->assignRole('editor');

    Livewire::actingAs($this->admin)
        ->test(UserEdit::class, ['id' => $this->member->id])
        ->set('selectedRoles', ['admin', 'editor'])
        ->call('updateRoles')
        ->assertHasNoErrors();

    expect($this->member->fresh()->hasAllRoles(['admin', 'editor']))->toBeTrue();
});

it('menutup akun dan role root dari admin', function () {
    $this->actingAs($this->admin);

    Livewire::test(UserEdit::class, ['id' => $this->root->id])->assertForbidden();
    Livewire::test(UserIndex::class)->call('deleteUser', $this->root->id)->assertForbidden();
    Livewire::test(RoleEdit::class, ['id' => $this->rootRole->id])->assertForbidden();
    Livewire::test(RoleIndex::class)->call('deleteRole', $this->rootRole->id)->assertForbidden();

    expect($this->root->fresh())->not->toBeNull()
        ->and($this->rootRole->fresh())->not->toBeNull();
});

it('menolak admin memberi izin yang tidak dimilikinya', function () {
    $foreign = Permission::findOrCreate('bale-post.delete', 'web');
    $role = Role::findByName('admin', 'web');

    foreach ([$foreign->name, $foreign->id] as $value) {
        Livewire::actingAs($this->admin)
            ->test(RoleEdit::class, ['id' => $role->id])
            ->set('selectedPermissions', ['role.update', $value])
            ->call('save')
            ->assertHasErrors('selectedPermissions.1')
            ->assertSee(__('Anda hanya bisa memberikan izin yang Anda miliki.'));
    }

    expect($role->fresh()->hasPermissionTo('bale-post.delete'))->toBeFalse();
});

it('mempertahankan izin lama role dan membiarkan root memberi izin apa pun', function () {
    Permission::findOrCreate('bale-post.delete', 'web');
    $role = Role::findOrCreate('editor', 'web')->givePermissionTo('bale-post.delete');

    Livewire::actingAs($this->admin)
        ->test(RoleEdit::class, ['id' => $role->id])
        ->set('selectedPermissions', ['bale-post.delete', 'role.read'])
        ->call('save')
        ->assertHasNoErrors();

    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['bale-post.delete', 'role.read']);

    Livewire::actingAs($this->root)
        ->test(RoleEdit::class, ['id' => Role::findByName('admin', 'web')->id])
        ->set('selectedPermissions', ['bale-post.delete'])
        ->call('save')
        ->assertHasNoErrors();
});

it('mengunci id user yang sedang diedit', function () {
    Livewire::actingAs($this->admin)
        ->test(UserEdit::class, ['id' => $this->member->id])
        ->set('userId', $this->root->id);
})->throws(CannotUpdateLockedPropertyException::class);

it('menolak admin mengubah data login akun yang izinnya lebih tinggi', function (string $field, string $value) {
    Permission::findOrCreate('bale-post.delete', 'web');
    $this->member->givePermissionTo('bale-post.delete');
    $before = $this->member->fresh()->only(['username', 'email', 'password']);

    Livewire::actingAs($this->admin)
        ->test(UserEdit::class, ['id' => $this->member->id])
        ->set($field, $value)
        ->set('password_confirmation', $field === 'password' ? $value : '')
        ->call('updateBasicInfo')
        ->assertHasErrors($field);

    expect($this->member->fresh()->only(['username', 'email', 'password']))->toBe($before);
})->with([
    ['username', 'username-baru'],
    ['email', 'baru@example.test'],
    ['password', 'sandi-baru-123'],
]);

it('tetap mengizinkan ubah nama, ubah akun setara, dan ubah oleh root', function () {
    Permission::findOrCreate('bale-post.delete', 'web');
    $higher = User::factory()->create()->givePermissionTo('bale-post.delete');

    Livewire::actingAs($this->admin)
        ->test(UserEdit::class, ['id' => $higher->id])
        ->set('name', 'Nama Baru')
        ->call('updateBasicInfo')
        ->assertHasNoErrors();

    Livewire::actingAs($this->admin)
        ->test(UserEdit::class, ['id' => $this->member->id])
        ->set('username', 'anggota-baru')
        ->call('updateBasicInfo')
        ->assertHasNoErrors();

    Livewire::actingAs($this->root)
        ->test(UserEdit::class, ['id' => $higher->id])
        ->set('username', 'dari-root')
        ->call('updateBasicInfo')
        ->assertHasNoErrors();

    expect($higher->fresh()->only(['name', 'username']))->toBe(['name' => 'Nama Baru', 'username' => 'dari-root'])
        ->and($this->member->fresh()->username)->toBe('anggota-baru');
});

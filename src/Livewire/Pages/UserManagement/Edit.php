<?php

namespace Bale\Core\Livewire\Pages\UserManagement;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('core::layouts.app')]
#[Title('Edit User')]
class Edit extends Component
{
    #[Locked]
    public $userId;

    public $name;

    public $username;

    public $email;

    public $password;

    public $password_confirmation;

    // Role assignment — a user can hold multiple roles (permission groups)
    public $selectedRoles = [];

    // Active tab
    public $activeTab = 'profile';

    public function mount($id)
    {
        if (! auth()->user()->can('user-management.update')) {
            abort(403, 'Unauthorized action.');
        }

        $user = $this->findEditableUser($id);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->email = $user->email;

        // Load current roles
        $this->selectedRoles = $user->roles->pluck('name')->toArray();
    }

    public function render()
    {
        if (! auth()->user()->can('user-management.update')) {
            abort(403, 'Unauthorized action.');
        }

        return view('core::livewire.pages.user-management.edit');
    }

    #[Computed]
    public function user()
    {
        return User::findOrFail($this->userId);
    }

    #[Computed]
    public function availableRoles()
    {
        $roles = Role::with('permissions')->get();

        if (auth()->user()->hasRole('root')) {
            return $roles;
        }

        // Selain root hanya boleh memberi role yang semua izinnya ia miliki; role yang sudah dipegang user tetap boleh dipertahankan.
        $owned = auth()->user()->getAllPermissions()->pluck('name');
        $current = $this->user->roles->pluck('name');

        return $roles->filter(fn (Role $role) => $role->name !== 'root'
            && ($current->contains($role->name) || $role->permissions->pluck('name')->diff($owned)->isEmpty()))
            ->values();
    }

    public function updateBasicInfo()
    {
        if (! auth()->user()->can('user-management.update')) {
            abort(403, 'Unauthorized action.');
        }

        $user = $this->findEditableUser($this->userId);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($this->userId)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->fill($data);

        // SSO mencocokkan akun lewat username, jadi mengubah data login akun yang izinnya lebih tinggi sama dengan mengambil alih akun itu.
        $locked = array_keys(Arr::only($user->getDirty(), ['username', 'email', 'password']));

        if ($locked !== [] && ! $this->ownsAllPermissionsOf($user)) {
            throw ValidationException::withMessages(array_fill_keys(
                $locked,
                __('Anda tidak bisa mengubah data login akun yang izinnya lebih tinggi dari Anda.')
            ));
        }

        $user->save();

        $this->dispatch('toast', message: 'User basic info updated successfully.', type: 'success');
    }

    public function updateRoles()
    {
        if (! auth()->user()->can('user-management.update')) {
            abort(403, 'Unauthorized action.');
        }

        $user = $this->findEditableUser($this->userId);

        $this->validate([
            'selectedRoles' => ['array'],
            'selectedRoles.*' => [Rule::in($this->availableRoles->pluck('name'))],
        ], ['selectedRoles.*.in' => __('Anda hanya bisa memberi role yang semua izinnya Anda miliki.')]);

        // Sync multiple roles using Spatie's syncRoles method
        $user->syncRoles($this->selectedRoles);

        $this->dispatch('toast', message: 'User roles updated successfully.', type: 'success');
    }

    private function ownsAllPermissionsOf(User $user): bool
    {
        return auth()->user()->hasRole('root')
            || $user->getAllPermissions()->pluck('name')->diff(auth()->user()->getAllPermissions()->pluck('name'))->isEmpty();
    }

    private function findEditableUser($id): User
    {
        $user = User::with('roles')->findOrFail($id);

        abort_if($user->hasRole('root') && ! auth()->user()->hasRole('root'), 403);

        return $user;
    }

    public function cancel()
    {
        return $this->redirect(route('user-management'), navigate: true);
    }
}

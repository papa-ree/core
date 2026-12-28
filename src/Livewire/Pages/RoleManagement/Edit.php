<?php

namespace Bale\Core\Livewire\Pages\RoleManagement;

use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('core::layouts.app')]
#[Title('Edit Role')]
class Edit extends Component
{
    #[Locked]
    public $roleId;

    public $name;

    public $guard_name;

    // Permission assignment
    public $selectedPermissions = [];

    public function mount($id)
    {
        if (! auth()->user()->can('role.update')) {
            abort(403, 'Unauthorized action.');
        }

        $role = Role::with('permissions')->findOrFail($id);
        abort_if($role->name === 'root' && ! auth()->user()->hasRole('root'), 403);

        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->guard_name = $role->guard_name;

        // Load current permissions
        $this->selectedPermissions = $role->permissions->pluck('name')->toArray();
    }

    #[Computed]
    public function availablePermissions()
    {
        $permissions = Permission::all();

        if (auth()->user()->hasRole('root')) {
            return $permissions;
        }

        // Selain root hanya boleh memberikan izin yang dimilikinya; izin yang sudah ada di role tetap boleh dipertahankan.
        $grantable = auth()->user()->getAllPermissions()
            ->merge(Role::findOrFail($this->roleId)->permissions)
            ->pluck('name');

        return $permissions->whereIn('name', $grantable)->values();
    }

    public function save()
    {
        if (! auth()->user()->can('role.update')) {
            abort(403, 'Unauthorized action.');
        }

        $role = Role::findOrFail($this->roleId);
        abort_if($role->name === 'root' && ! auth()->user()->hasRole('root'), 403);

        $this->validate([
            'name' => 'required|unique:roles,name,'.$this->roleId,
            'guard_name' => 'required',
            'selectedPermissions.*' => Rule::in($this->availablePermissions->pluck('name')),
        ], ['selectedPermissions.*.in' => __('Anda hanya bisa memberikan izin yang Anda miliki.')]);

        $role->update([
            'name' => $this->name,
            'guard_name' => $this->guard_name,
        ]);

        // Sync permissions
        $role->syncPermissions($this->selectedPermissions);

        session()->flash('message', 'Role updated successfully.');

        return $this->redirect(route('role.index'), navigate: true);
    }

    public function render()
    {
        return view('core::livewire.pages.role-management.edit');
    }
}

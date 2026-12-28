<?php

namespace Bale\Core\Traits;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

trait HasDeleteOption
{
    #[Locked]
    public $deleteId;

    #[On('deleteItem')]
    public function deleteItem($id)
    {
        $this->deleteId = $id;
        $this->performDelete();
    }

    /**
     * Komponen WAJIB mengisi:
     * protected string $modelClass = Model::class;
     * protected string $deletePermission = 'fitur.delete';
     */
    protected function getModelClass(): string
    {
        if (! property_exists($this, 'modelClass')) {
            throw new \Exception('Property $modelClass belum didefinisikan pada komponen Livewire.');
        }

        return $this->modelClass;
    }

    public function performDelete(string $message = 'Item deleted successfully!')
    {
        // `deleteItem` bisa dipanggil langsung dari browser, jadi izin dicek di sini.
        abort_unless(auth()->user()?->can($this->deletePermission ?? ''), 403);

        $modelClass = $this->getModelClass();

        $item = (new $modelClass)->find($this->deleteId);

        if (! $item) {
            $this->dispatch('toast', message: 'Item not found', type: 'error');

            return;
        }

        $item->delete();

        $this->dispatch('toast', message: $message, type: 'success');
    }
}

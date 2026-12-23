<?php

namespace App\Livewire\Templates;

use App\Models\Template;
use App\Services\Templates;
use Livewire\Component;

class Index extends Component
{
    public ?int $renaming = null;

    public string $name = '';

    protected function mine(string $uuid): Template
    {
        return Template::where('uuid', $uuid)->where('user_id', auth()->id())->firstOrFail();
    }

    public function useTemplate(string $uuid, Templates $templates)
    {
        $e = $templates->use($this->mine($uuid));

        return $this->redirect(route('envelopes.edit', $e).'?step=recipients');
    }

    public function startRename(string $uuid): void
    {
        $t = $this->mine($uuid);
        $this->renaming = $t->id;
        $this->name = $t->name;
    }

    public function rename(string $uuid): void
    {
        $this->validate(['name' => 'required|string|max:190']);
        $this->mine($uuid)->update(['name' => trim($this->name)]);
        $this->renaming = null;
    }

    public function delete(string $uuid, Templates $templates): void
    {
        $templates->delete($this->mine($uuid));
        $this->dispatch('toast', type: 'success', text: __('Template deleted.'));
    }

    public function render()
    {
        return view('livewire.templates.index', [
            'templates' => Template::where('user_id', auth()->id())->orderByDesc('updated_at')->get(),
        ])->title(__('Templates'));
    }
}

<?php

namespace App\Livewire;

use App\Models\Resource;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ResourceSearch extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $access = '';

    public function updated($property): void
    {
        if (in_array($property, ['search', 'type', 'access'], true)) {
            $this->resetPage();
        }
    }

    public function clear(): void
    {
        $this->reset('search', 'type', 'access');
        $this->resetPage();
    }

    public function render()
    {
        $term = trim(mb_substr($this->search, 0, 100));
        $resources = Resource::live()->locale()
            ->when(array_key_exists($this->type, Resource::TYPES), fn ($q) => $q->where('type', $this->type))
            ->when(in_array($this->access, ['public', 'members'], true), fn ($q) => $q->where('visibility', $this->access))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
                ->orWhere('summary', 'like', "%{$term}%")->orWhere('authors', 'like', "%{$term}%")->orWhere('tags', 'like', "%{$term}%")))
            ->orderByDesc('published_at')
            ->paginate(12);

        return view('livewire.resource-search', ['resources' => $resources, 'types' => Resource::TYPES]);
    }
}

<?php

namespace App\Livewire\Chat;

use App\Models\Conversation;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class Sidebar extends Component
{
    public string $query = '';

    #[On('refreshConversations')]
    public function refreshList(): void {}

    public function newConversation(): void
    {
        // Minimal demo: create a new 1:1 conversation with self if none exists
        $user = Auth::user();
        $conversation = Conversation::firstOrCreate([
            'title' => 'Notes',
            'is_group' => false,
        ]);
        $conversation->participants()->syncWithoutDetaching([$user->id]);

        $this->dispatch('openConversation', $conversation->id)->to(App::class);
        $this->dispatch('refreshConversations');
    }

    public function select(int $conversationId): void
    {
        $this->dispatch('openConversation', $conversationId)->to(App::class);
    }

    public function getConversationsProperty()
    {
        $builder = Conversation::query()
            ->with(['latestMessage.user', 'participants'])
            ->forUser(Auth::id())
            ->latest();

        if ($this->query) {
            $builder->where(function ($q) {
                $q->where('title', 'like', '%'.$this->query.'%')
                  ->orWhereHas('participants', fn ($p) => $p->where('name', 'like', '%'.$this->query.'%'));
            });
        }

        return $builder->get();
    }

    public function render()
    {
        return view('livewire.chat.sidebar');
    }
}
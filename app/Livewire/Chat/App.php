<?php

namespace App\Livewire\Chat;

use Livewire\Attributes\Url;
use Livewire\Component;

class App extends Component
{
    #[Url(as: 'c')]
    public ?int $selectedConversationId = null;

    protected $listeners = [
        'openConversation' => 'openConversation',
    ];

    public function openConversation(int $conversationId): void
    {
        $this->selectedConversationId = $conversationId;
    }

    public function render()
    {
        return view('livewire.chat.app');
    }
}
<?php

namespace App\Livewire\Chat;

use App\Events\MessageCreated;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class Window extends Component
{
    public ?Conversation $conversation = null;

    public ?int $conversationId = null;

    public int $perPage = 30;

    protected $listeners = [
        'refreshMessages' => '$refresh',
        'messageSent' => 'onMessageSent',
    ];

    public function mount(?int $conversationId = null): void
    {
        $this->conversationId = $conversationId;
        $this->loadConversation();
    }

    #[On('openConversation')]
    public function opened(int $conversationId): void
    {
        $this->conversationId = $conversationId;
        $this->loadConversation();
    }

    protected function loadConversation(): void
    {
        $this->conversation = $this->conversationId
            ? Conversation::query()
                ->with(['participants', 'messages.user', 'messages.attachments'])
                ->forUser(Auth::id())
                ->find($this->conversationId)
            : null;
    }

    public function getMessagesProperty()
    {
        if (!$this->conversation) return collect();

        return Message::query()
            ->with(['user', 'attachments', 'replies.user', 'replies.attachments'])
            ->where('conversation_id', $this->conversation->id)
            ->whereNull('parent_id')
            ->latest('created_at')
            ->paginate($this->perPage);
    }

    public function reply(int $messageId): void
    {
        $this->dispatch('setReplyTo', $messageId)->to(Composer::class);
    }

    public function onMessageSent(Message $message): void
    {
        broadcast(new MessageCreated($message))->toOthers();
        $this->dispatch('refreshMessages');
        $this->dispatch('refreshConversations')->to(Sidebar::class);
    }

    public function render()
    {
        return view('livewire.chat.window');
    }
}
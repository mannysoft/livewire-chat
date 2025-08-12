<?php

namespace App\Livewire\Chat;

use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Thread extends Component
{
    public int $messageId;

    public function getMessageProperty(): Message
    {
        return Message::query()
            ->with(['user', 'attachments', 'replies.user', 'replies.attachments'])
            ->whereHas('conversation.participants', fn ($q) => $q->where('users.id', Auth::id()))
            ->findOrFail($this->messageId);
    }

    public function replyTo(int $messageId): void
    {
        $this->dispatch('setReplyTo', $messageId)->to(Composer::class);
    }

    public function render()
    {
        return view('livewire.chat.thread');
    }
}
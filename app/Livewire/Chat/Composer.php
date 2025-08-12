<?php

namespace App\Livewire\Chat;

use App\Events\MessageCreated;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class Composer extends Component
{
    use WithFileUploads;

    public int $conversationId;
    public ?int $replyTo = null;
    public string $text = '';
    public $photo;

    public array $emojiPicker = ['😀','😁','😂','🤣','😅','😊','😍','😘','🤔','😎','😢','😭','😡','👍','👏','🙏','🔥','🎉','❤️','💯'];

    #[On('setReplyTo')]
    public function setReplyTo(int $messageId): void
    {
        $this->replyTo = $messageId;
    }

    public function clearReply(): void
    {
        $this->replyTo = null;
    }

    public function addEmoji(string $emoji): void
    {
        $this->text .= $emoji;
    }

    public function send(): void
    {
        $this->validate([
            'text' => 'nullable|string|max:8000',
            'photo' => 'nullable|image|max:8192',
        ]);

        if (!$this->text && !$this->photo) {
            return;
        }

        $message = Message::create([
            'conversation_id' => $this->conversationId,
            'user_id' => Auth::id(),
            'body' => $this->text ?: null,
            'type' => $this->photo ? 'image' : 'text',
            'parent_id' => $this->replyTo,
        ]);

        if ($this->photo) {
            $path = $this->photo->store('chat', 'public');
            $message->attachments()->create([
                'path' => $path,
                'mime' => Storage::disk('public')->mimeType($path) ?: null,
                'size' => Storage::disk('public')->size($path) ?: null,
            ]);
        }

        $this->text = '';
        $this->photo = null;
        $this->replyTo = null;

        broadcast(new MessageCreated($message))->toOthers();
        $this->dispatch('messageSent', $message)->to(Window::class);
    }

    public function render()
    {
        return view('livewire.chat.composer');
    }
}
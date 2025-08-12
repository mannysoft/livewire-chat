<?php

namespace App\Livewire\Chat;

use App\Events\CallSignal;
use App\Models\Call;
use App\Models\Conversation;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class CallPanel extends Component
{
    public int $conversationId;
    public ?Call $activeCall = null;

    public function mount(int $conversationId): void
    {
        $this->conversationId = $conversationId;
    }

    public function sendSignal(string $type, array $data = []): void
    {
        $conversation = Conversation::findOrFail($this->conversationId);

        broadcast(new CallSignal($conversation, [
            'type' => $type,
            'from' => Auth::id(),
            'data' => $data,
        ]))->toOthers();
    }

    #[On('startCallRecord')]
    public function startCallRecord(): void
    {
        $this->activeCall = Call::create([
            'conversation_id' => $this->conversationId,
            'initiator_id' => Auth::id(),
            'status' => 'ringing',
        ]);
    }

    #[On('markCallActive')]
    public function markCallActive(): void
    {
        if ($this->activeCall && $this->activeCall->status !== 'active') {
            $this->activeCall->update([
                'status' => 'active',
                'started_at' => now(),
            ]);
        }
    }

    #[On('endCallRecord')]
    public function endCallRecord(): void
    {
        if ($this->activeCall) {
            $this->activeCall->update([
                'status' => 'ended',
                'ended_at' => now(),
            ]);
            $this->activeCall = null;
        }
    }

    public function render()
    {
        return view('livewire.chat.call-panel');
    }
}
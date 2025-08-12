<div x-data x-init="
    if (window.Echo) {
        window.Echo.join('conversation.{{ $conversationId }}')
            .listen('.MessageCreated', (e) => {
                window.Livewire.dispatch('refreshMessages');
            })
            .listen('.CallSignal', (e) => {
                window.dispatchEvent(new CustomEvent('chat:call-signal', { detail: e }));
            });
    }
" class="h-full flex flex-col">
    <div class="px-4 py-3 border-b bg-white flex items-center justify-between">
        <div>
            <div class="font-semibold">
                {{ $conversation?->title ?: ($conversation?->participants->pluck('name')->implode(', ') ?? 'Unknown') }}
            </div>
            <div class="text-xs text-gray-500">
                {{ $conversation?->participants->count() ?? 0 }} participants
            </div>
        </div>
        <div class="flex items-center gap-2">
            @if($conversation)
                @livewire(\App\Livewire\Chat\CallPanel::class, ['conversationId' => $conversation->id], key('call-'.$conversation->id))
            @endif
        </div>
    </div>

    <div class="flex-1 overflow-y-auto p-4 space-y-6">
        @foreach($this->messages as $root)
            <div class="space-y-2">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-indigo-100 grid place-items-center text-indigo-700 text-sm">{{ strtoupper(substr($root->user->name, 0, 1)) }}</div>
                    <div class="flex-1">
                        <div class="text-sm"><span class="font-medium">{{ $root->user->name }}</span> <span class="text-gray-500 text-xs">{{ $root->created_at->diffForHumans() }}</span></div>
                        <div class="mt-1">
                            @if($root->type === 'image' && $root->attachments->first())
                                <img src="{{ $root->attachments->first()->url() }}" class="max-w-xs rounded border" alt="image">
                                @if($root->body)
                                    <div class="mt-1 text-sm">{{ $root->body }}</div>
                                @endif
                            @else
                                <div class="text-sm whitespace-pre-wrap">{{ $root->body }}</div>
                            @endif
                        </div>
                        <div class="mt-1">
                            <button class="text-xs text-indigo-600 hover:underline" wire:click="reply({{ $root->id }})">Reply</button>
                        </div>
                        @if($root->replies->count())
                            <div class="mt-2 border-l-2 border-gray-200 pl-3">
                                @livewire(\App\Livewire\Chat\Thread::class, ['messageId' => $root->id], key('thread-'.$root->id))
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        @if($this->messages->hasMorePages())
            <div>
                <button wire:click="$set('perPage', {{ $perPage + 30 }})" class="text-sm text-indigo-600 hover:underline">Load more</button>
            </div>
        @endif
    </div>

    @if($conversation)
        <div class="border-t bg-white">
            @livewire(\App\Livewire\Chat\Composer::class, ['conversationId' => $conversation->id], key('composer-'.$conversation->id))
        </div>
    @endif
</div>
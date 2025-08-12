<div class="h-full flex flex-col">
    <div class="p-3 border-b">
        <div class="flex gap-2">
            <input type="text" wire:model.live.debounce.300ms="query" placeholder="Search" class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring focus:ring-indigo-200">
            <button class="px-3 py-2 bg-indigo-600 text-white rounded-md" wire:click="newConversation">New</button>
        </div>
    </div>
    <div class="flex-1 overflow-y-auto">
        @forelse($this->conversations as $conv)
            <button class="w-full text-left px-3 py-3 hover:bg-gray-50 border-b" wire:click="select({{ $conv->id }})">
                <div class="font-medium">{{ $conv->title ?: implode(', ', $conv->participants->pluck('name')->all()) }}</div>
                <div class="text-xs text-gray-500 truncate">
                    @if($conv->latestMessage)
                        <span>{{ $conv->latestMessage->user->name }}:</span>
                        <span>
                            @if($conv->latestMessage->type === 'image')
                                [Image]
                            @else
                                {{ $conv->latestMessage->body }}
                            @endif
                        </span>
                    @else
                        <span>No messages yet</span>
                    @endif
                </div>
            </button>
        @empty
            <div class="p-4 text-sm text-gray-500">No conversations yet.</div>
        @endforelse
    </div>
</div>
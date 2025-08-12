<div class="space-y-3">
    @foreach($this->message->replies as $reply)
        <div class="flex items-start gap-3">
            <div class="w-6 h-6 rounded-full bg-indigo-100 grid place-items-center text-indigo-700 text-xs">{{ strtoupper(substr($reply->user->name, 0, 1)) }}</div>
            <div class="flex-1">
                <div class="text-xs"><span class="font-medium">{{ $reply->user->name }}</span> <span class="text-gray-500">{{ $reply->created_at->diffForHumans() }}</span></div>
                <div class="mt-0.5 text-sm">
                    @if($reply->type === 'image' && $reply->attachments->first())
                        <img src="{{ $reply->attachments->first()->url() }}" class="max-w-xs rounded border" alt="image">
                        @if($reply->body)
                            <div class="mt-1 text-sm">{{ $reply->body }}</div>
                        @endif
                    @else
                        <div class="whitespace-pre-wrap">{{ $reply->body }}</div>
                    @endif
                </div>
                <div class="mt-0.5">
                    <button class="text-xs text-indigo-600 hover:underline" wire:click="replyTo({{ $this->message->id }})">Reply in thread</button>
                </div>
            </div>
        </div>
    @endforeach
</div>
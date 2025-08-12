<div class="p-3" x-data="{ showEmoji: false }">
    @if($replyTo)
        <div class="mb-2 px-3 py-2 bg-indigo-50 text-indigo-800 text-xs rounded flex items-center justify-between">
            <div>Replying to message #{{ $replyTo }}</div>
            <button class="text-indigo-700 hover:underline" wire:click="clearReply">Cancel</button>
        </div>
    @endif

    <div class="flex items-end gap-2">
        <label class="px-3 py-2 border rounded-md bg-white cursor-pointer hover:bg-gray-50">
            <input type="file" class="hidden" wire:model="photo" accept="image/*">
            <span class="text-sm">Image</span>
        </label>

        <div class="relative flex-1">
            <textarea wire:model.live="text" rows="1" placeholder="Type a message" class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring focus:ring-indigo-200 resize-none"></textarea>

            <div class="absolute right-2 bottom-2">
                <button type="button" class="px-2 py-1 text-xl" @click="showEmoji = !showEmoji">😊</button>
                <div class="absolute right-0 bottom-8 z-10 bg-white border rounded shadow p-2 grid grid-cols-8 gap-1" x-show="showEmoji" @click.outside="showEmoji=false">
                    @foreach($emojiPicker as $emo)
                        <button type="button" class="hover:bg-gray-100 rounded" wire:click="addEmoji('{{ $emo }}')">{{ $emo }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- <button class="px-4 py-2 bg-indigo-600 text-white rounded-md disabled:opacity-50" wire:click="send" @disabled="{{ !$photo && !$text ? 'true' : 'false' }}">
            Send
        </button> --}}

        <button class="px-4 py-2 bg-indigo-600 text-white rounded-md disabled:opacity-50" wire:click="send">
            Send
        </button>
    </div>

    @error('photo')
        <div class="mt-2 text-xs text-red-600">{{ $message }}</div>
    @enderror
</div>
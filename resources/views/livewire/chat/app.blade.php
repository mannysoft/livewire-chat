<div class="h-screen flex">
    <div class="w-80 border-r border-gray-200 bg-white">
        @livewire(\App\Livewire\Chat\Sidebar::class, [], key('sidebar'))
    </div>

    <div class="flex-1 flex flex-col">
        @if($selectedConversationId)
            @livewire(\App\Livewire\Chat\Window::class, ['conversationId' => $selectedConversationId], key('window-'.$selectedConversationId))
        @else
            <div class="h-full grid place-items-center text-gray-500">
                <div class="text-center">
                    <div class="text-xl font-semibold">Select or start a conversation</div>
                    <div class="mt-2 text-sm">Your messages will appear here.</div>
                </div>
            </div>
        @endif
    </div>
</div>
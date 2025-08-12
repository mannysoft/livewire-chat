# Livewire + Tailwind Chat System (Messages, Threads, Images, Emojis, Voice Calls)

This is a starter implementation for a real-time chat using Laravel, Livewire, Tailwind CSS, and WebRTC for voice calls.

Features:
- Conversations with participants
- Text messages, emojis, and image uploads
- Threaded replies
- Real-time updates via Laravel Broadcasting (Pusher/Ably/Soketi)
- Voice calls via WebRTC with server-side signaling (no external TURN provided)

## Requirements

- Laravel 10/11 app with authentication (e.g., `laravel new app && php artisan breeze:install`)
- Livewire v3 (`composer require livewire/livewire`)
- Tailwind CSS (`php artisan preset: none` then add Tailwind via Vite as below)
- Broadcasting configured (Pusher, Ably, or Soketi)
- PHP 8.2+, Node 18+, a modern browser with microphone permissions

## Install

1. Install dependencies:
   ```bash
   composer require livewire/livewire
   npm install
   ```

2. Tailwind/Vite
   - Ensure `resources/css/app.css`, `tailwind.config.js`, `postcss.config.js` exist (included here).
   - In your `resources/views/layouts/app.blade.php`, ensure `@vite(['resources/css/app.css','resources/js/app.js'])` is present.

3. Broadcasting
   - In `.env`, add (for Pusher):
     ```
     BROADCAST_DRIVER=pusher

     PUSHER_APP_ID=your-app-id
     PUSHER_APP_KEY=your-app-key
     PUSHER_APP_SECRET=your-app-secret
     PUSHER_HOST=
     PUSHER_PORT=
     PUSHER_SCHEME=https
     PUSHER_APP_CLUSTER=mt1

     VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
     VITE_PUSHER_HOST="${PUSHER_HOST}"
     VITE_PUSHER_PORT="${PUSHER_PORT}"
     VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
     VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
     ```
   - Run: `php artisan config:clear`

4. Migrate and storage:
   ```bash
   php artisan migrate
   php artisan storage:link
   ```

5. Build assets:
   ```bash
   npm run dev
   ```

6. Authentication:
   - Ensure users exist and you are logged in. You can install Breeze if needed:
     ```bash
     composer require laravel/breeze --dev
     php artisan breeze:install
     npm install && npm run dev
     php artisan migrate
     ```

7. Visit:
   - Go to `/chat` while authenticated.
   - Click "New" in the sidebar to create a sample conversation with yourself, or wire your own conversation creation logic.

## Notes

- Real-time messaging: When a message is sent, `MessageCreated` broadcasts to `presence-conversation.{id}`. The Window component listens and refreshes messages.
- Images: Uploaded via Livewire to `storage/app/public/chat`. Ensure `php artisan storage:link`.
- Threads: Replies are messages with `parent_id` referencing a root message.
- Emojis: A simple picker is provided; you can swap it with a richer library like Emoji Mart if desired.
- Voice calls: WebRTC uses STUN only. For NAT traversal reliability, integrate a TURN server and add it to the ICE servers list in `call-panel.blade.php`.
- Security: Channel auth ensures only conversation participants can subscribe. Ensure your conversation creation logic attaches participants correctly.

## Extending

- Add UI to create group conversations and manage participants.
- Add read receipts, typing indicators, message edit/delete.
- Persist call logs more extensively; add push notifications.
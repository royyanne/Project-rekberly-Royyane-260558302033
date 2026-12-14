<?php

namespace App\Livewire;

use App\Models\SupportMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class SupportChat extends Component
{
    public string $message = '';

    #[On('connection-restored')]
    public function syncOnReconnect(): void
    {
        // Re-render automatically fetches fresh support messages from DB
    }

    public function mount(): void
    {
        $user = Auth::user();

        if (! $user || $user->isAdmin()) {
            abort(403);
        }

        $this->markIncomingAsRead($user->id);
    }

    public function sendMessage(): void
    {
        $user = Auth::user();

        if (! $user || $user->isAdmin()) {
            abort(403);
        }

        $validated = $this->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Tulis pesan terlebih dahulu sebelum mengirim.',
        ]);

        SupportMessage::create([
            'user_id' => $user->id,
            'sender_id' => $user->id,
            'message' => trim($validated['message']),
            'is_read_by_admin' => false,
            'is_read_by_user' => true,
        ]);

        $this->reset('message');
    }

    public function render(): View
    {
        $user = Auth::user();
        $this->markIncomingAsRead($user->id);

        $messages = SupportMessage::query()
            ->where('user_id', $user->id)
            ->with('sender')
            ->orderBy('id')
            ->get();

        return view('livewire.support-chat', [
            'messages' => $messages,
            'user' => $user,
        ]);
    }

    private function markIncomingAsRead(int $userId): void
    {
        SupportMessage::query()
            ->where('user_id', $userId)
            ->where('is_read_by_user', false)
            ->update(['is_read_by_user' => true]);
    }
}

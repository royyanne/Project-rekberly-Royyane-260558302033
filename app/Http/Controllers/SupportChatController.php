<?php

namespace App\Http\Controllers;

use App\Models\SupportMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportChatController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.support-chats.index');
        }

        SupportMessage::query()
            ->where('user_id', $user->id)
            ->where('is_read_by_user', false)
            ->update(['is_read_by_user' => true]);

        $messages = $this->formatMessages($user->id);

        return view('support.chat', compact('messages'));
    }

    public function messages(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            abort(403);
        }

        SupportMessage::query()
            ->where('user_id', $user->id)
            ->where('is_read_by_user', false)
            ->update(['is_read_by_user' => true]);

        return response()->json([
            'messages' => $this->formatMessages($user->id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        SupportMessage::create([
            'user_id' => $user->id,
            'sender_id' => $user->id,
            'message' => $validated['message'],
            'is_read_by_admin' => false,
            'is_read_by_user' => true,
        ]);

        return back()->with('success', 'Pesan Anda telah dikirim ke Admin REKBERLY.');
    }

    /**
     * @return list<array{id: int, sender_id: int, is_admin: bool, sender_name: string, message: string, created_at: string}>
     */
    private function formatMessages(int $userId): array
    {
        return SupportMessage::query()
            ->where('user_id', $userId)
            ->with('sender')
            ->orderBy('id')
            ->get()
            ->map(fn (SupportMessage $msg): array => [
                'id' => $msg->id,
                'sender_id' => $msg->sender_id,
                'is_admin' => $msg->sender_id !== $userId,
                'sender_name' => $msg->sender?->name ?? 'Pengguna Terhapus',
                'message' => $msg->message,
                'created_at' => $msg->created_at->format('d M Y H:i'),
            ])
            ->values()
            ->all();
    }
}

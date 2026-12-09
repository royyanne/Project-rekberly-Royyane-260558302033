<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportChatController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $conversations = User::query()
            ->whereHas('supportMessages')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('supportMessages', function ($msgQuery) use ($search): void {
                            $msgQuery->where('message', 'like', "%{$search}%");
                        });
                });
            })
            ->withCount([
                'supportMessages as unread_count' => fn ($query) => $query->where('is_read_by_admin', false),
            ])
            ->withMax('supportMessages as latest_message_id', 'id')
            ->with(['supportMessages' => fn ($query) => $query->latest('id')->limit(1)])
            ->orderByDesc('latest_message_id')
            ->paginate(15)
            ->withQueryString();

        $selectedUserId = $request->integer('user');
        $activeUser = $selectedUserId > 0
            ? ($conversations->getCollection()->firstWhere('id', $selectedUserId)
                ?? User::query()->whereKey($selectedUserId)->whereHas('supportMessages')->first())
            : $conversations->getCollection()->first();

        $messages = [];

        if ($activeUser) {
            SupportMessage::query()
                ->where('user_id', $activeUser->id)
                ->where('is_read_by_admin', false)
                ->update(['is_read_by_admin' => true]);

            $activeUser->unread_count = 0;
            $messages = $this->formatMessages($activeUser->id);
        }

        return view('admin.support-chats.index', compact('conversations', 'activeUser', 'messages', 'search'));
    }

    public function messages(User $user): JsonResponse
    {
        SupportMessage::query()
            ->where('user_id', $user->id)
            ->where('is_read_by_admin', false)
            ->update(['is_read_by_admin' => true]);

        return response()->json([
            'messages' => $this->formatMessages($user->id),
        ]);
    }

    public function store(Request $request, User $user, NotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $admin = $request->user();

        SupportMessage::query()
            ->where('user_id', $user->id)
            ->where('is_read_by_admin', false)
            ->update(['is_read_by_admin' => true]);

        SupportMessage::create([
            'user_id' => $user->id,
            'sender_id' => $admin->id,
            'message' => $validated['message'],
            'is_read_by_admin' => true,
            'is_read_by_user' => false,
        ]);

        $notificationService->send(
            $user,
            'support_reply',
            'Balasan Baru dari Admin CS',
            "Admin REKBERLY membalas pesan bantuan Anda: \"{$validated['message']}\"",
            route('support.chat'),
            ['admin_id' => $admin->id],
        );

        return redirect()->route('admin.support-chats.index', ['user' => $user->id])
            ->with('success', "Balasan berhasil dikirim ke {$user->name}.");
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

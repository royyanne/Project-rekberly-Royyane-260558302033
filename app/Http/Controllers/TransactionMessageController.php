<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionMessageRequest;
use App\Models\Transaction;
use App\Models\TransactionMessage;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TransactionMessageController extends Controller
{
    public function index(Transaction $transaction): JsonResponse
    {
        Gate::authorize('view', $transaction);

        $messages = $transaction->messages()
            ->with('user')
            ->orderBy('id')
            ->get()
            ->map(fn (TransactionMessage $msg): array => [
                'id' => $msg->id,
                'user_id' => $msg->user_id,
                'user_name' => $msg->user?->name ?? 'Pengguna Terhapus',
                'role_label' => $msg->user?->role->label() ?? '-',
                'message' => $msg->message,
                'created_at' => $msg->created_at->format('d M Y H:i'),
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function store(TransactionMessageRequest $request, Transaction $transaction, NotificationService $notificationService): RedirectResponse
    {
        Gate::authorize('sendMessage', $transaction);

        $sender = $request->user();

        TransactionMessage::create([
            'transaction_id' => $transaction->id,
            'user_id' => $sender->id,
            'message' => $request->validated('message'),
        ]);

        $recipient = $sender->id === $transaction->seller_id ? $transaction->buyer : $transaction->seller;

        if ($recipient) {
            $route = $recipient->isSeller()
                ? route('seller.transactions.show', $transaction)
                : route('buyer.transactions.show', $transaction);

            $notificationService->send(
                $recipient,
                'transaction_message',
                'Pesan Baru pada Transaksi',
                "{$sender->name} mengirim pesan pada transaksi {$transaction->code}.",
                $route,
                ['transaction_id' => $transaction->id],
            );
        }

        return back()->with('success', 'Pesan berhasil dikirim.');
    }
}

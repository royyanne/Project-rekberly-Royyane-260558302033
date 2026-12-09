<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionMessageRequest;
use App\Models\Transaction;
use App\Models\TransactionMessage;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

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
                'attachment_url' => $msg->attachment_path
                    ? route('transactions.messages.attachment', [$transaction, $msg])
                    : null,
                'is_image' => $msg->attachment_path !== null && ! str_ends_with(strtolower($msg->attachment_path), '.pdf'),
                'created_at' => $msg->created_at->format('d M Y H:i'),
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function store(TransactionMessageRequest $request, Transaction $transaction, NotificationService $notificationService): RedirectResponse
    {
        Gate::authorize('sendMessage', $transaction);

        $sender = $request->user();
        $attachmentPath = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $extension = strtolower($file->extension() ?: 'bin');
            $filename = Str::uuid().'.'.$extension;
            $attachmentPath = $file->storeAs("transaction-messages/{$transaction->id}", $filename, 'local');
        }

        try {
            TransactionMessage::create([
                'transaction_id' => $transaction->id,
                'user_id' => $sender->id,
                'message' => trim((string) ($request->validated('message') ?? '')),
                'attachment_path' => $attachmentPath,
            ]);
        } catch (Throwable $exception) {
            if ($attachmentPath !== null) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }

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

    public function attachment(Transaction $transaction, TransactionMessage $message): StreamedResponse
    {
        Gate::authorize('view', $transaction);

        if ($message->transaction_id !== $transaction->id
            || ! $message->attachment_path
            || ! Storage::disk('local')->exists($message->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($message->attachment_path);
    }
}

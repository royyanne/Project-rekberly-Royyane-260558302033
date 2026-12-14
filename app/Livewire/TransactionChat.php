<?php

namespace App\Livewire;

use App\Models\Transaction;
use App\Models\TransactionMessage;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class TransactionChat extends Component
{
    use WithFileUploads;

    public Transaction $transaction;

    public string $accent = 'blue';

    public string $placeholder = 'Tulis pesan atau kirim bukti transaksi...';

    public ?string $counterpartyName = null;

    public string $message = '';

    /** @var mixed */
    public $attachment = null;

    public function mount(
        Transaction $transaction,
        string $accent = 'blue',
        string $placeholder = 'Tulis pesan atau kirim bukti transaksi...',
        ?string $counterpartyName = null,
    ): void {
        Gate::authorize('view', $transaction);

        $this->transaction = $transaction;
        $this->accent = $accent;
        $this->placeholder = $placeholder;
        $this->counterpartyName = $counterpartyName;
    }

    public function removeAttachment(): void
    {
        $this->reset('attachment');
    }

    #[On('connection-restored')]
    public function syncOnReconnect(): void
    {
        $this->transaction->refresh();
    }

    public function sendMessage(NotificationService $notificationService): void
    {
        Gate::authorize('sendMessage', $this->transaction);

        $this->validate([
            'message' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ], [
            'message.required_without' => 'Tulis pesan atau lampirkan file bukti terlebih dahulu.',
            'attachment.mimes' => 'Format lampiran harus JPG, PNG, WEBP, atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 2 MB.',
        ]);

        $sender = Auth::user();
        $attachmentPath = null;

        if ($this->attachment !== null) {
            $extension = strtolower($this->attachment->extension() ?: 'bin');
            $filename = Str::uuid().'.'.$extension;
            $attachmentPath = $this->attachment->storeAs("transaction-messages/{$this->transaction->id}", $filename, 'local');
        }

        try {
            TransactionMessage::create([
                'transaction_id' => $this->transaction->id,
                'user_id' => $sender->id,
                'message' => trim($this->message),
                'attachment_path' => $attachmentPath,
            ]);
        } catch (Throwable $exception) {
            if ($attachmentPath !== null) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }

        $recipient = $sender->id === $this->transaction->seller_id
            ? $this->transaction->buyer
            : $this->transaction->seller;

        if ($recipient) {
            $route = $recipient->isSeller()
                ? route('seller.transactions.show', $this->transaction)
                : route('buyer.transactions.show', $this->transaction);

            $notificationService->send(
                $recipient,
                'transaction_message',
                'Pesan Baru pada Transaksi',
                "{$sender->name} mengirim pesan pada transaksi {$this->transaction->code}.",
                $route,
                ['transaction_id' => $this->transaction->id],
            );
        }

        $this->reset(['message', 'attachment']);
    }

    public function render(): View
    {
        $this->transaction->loadMissing(['seller', 'buyer', 'shipment']);

        $messages = $this->transaction->messages()
            ->with('user')
            ->orderBy('id')
            ->get();

        return view('livewire.transaction-chat', [
            'messages' => $messages,
        ]);
    }
}

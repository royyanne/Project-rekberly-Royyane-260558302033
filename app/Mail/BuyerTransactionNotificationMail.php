<?php

namespace App\Mail;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BuyerTransactionNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $notificationTitle,
        public string $notificationMessage,
        public ?string $actionUrl = null,
        public ?Transaction $transaction = null,
    ) {}

    public function envelope(): Envelope
    {
        $subjectPrefix = $this->transaction
            ? "[REKBERLY - {$this->transaction->code}] "
            : '[REKBERLY] ';

        return new Envelope(
            subject: $subjectPrefix.$this->notificationTitle,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.buyer-transaction-notification',
        );
    }
}

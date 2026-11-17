<?php

namespace App\Mail;

use App\Enums\NotificationEventType;
use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TransactionalNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Notification $notification,
        public ?string $actionUrl = null,
        public ?string $actionText = null,
        public ?string $itemTitle = null,
        public ?string $amountFormatted = null
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $eventType = NotificationEventType::tryFrom($this->notification->event_type);
        $label = $eventType ? $eventType->label() : 'Notifikasi Akun';
        $txPart = $this->notification->transaction_id ? ' #'.$this->notification->transaction_id : '';
        $subject = "[MarketTrust] {$label}{$txPart}";

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.notifications.transactional',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
